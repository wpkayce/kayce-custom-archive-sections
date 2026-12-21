<?php

/**
 * Frontend output for Kayce Custom Archive Sections.
 *
 * Supports two rendering pipelines:
 *  1. Classic themes  — hooks into loop_start / loop_end after get_header fires.
 *  2. Block/FSE themes — filters the rendered core/query block that inherits
 *     the main archive query (e.g. Twenty Twenty-Five).
 *
 * Additional features:
 *  - All archive types: blog index, all categories, specific categories,
 *    tag archives, author archives, search results, date archives.
 *  - Active toggle: only active sections are shown.
 *  - Login-state visibility: per-section control over who sees it.
 *  - Transient caching: cache hits skip the WP_Query entirely.
 *  - Developer hooks: filters and actions at every key output point.
 *
 * @package Kayce_Custom_Archive_Sections
 */

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Class KCAS_Frontend
 */
class KCAS_Frontend
{

	/** @var string */
	protected $post_type;
	/** @var string */
	protected $meta_location;
	/** @var string */
	protected $meta_position;
	/** @var string */
	protected $meta_active;
	/** @var string */
	protected $meta_visibility;
	/** @var string */
	protected $meta_categories;

	/**
	 * Meta key holding how many posts a "between" section sits below.
	 *
	 * @var string
	 */
	const META_AFTER_POST = '_kcas_after_post';

	/**
	 * Fallback used when a "between" section has no stored offset, or a stored
	 * offset that is out of range.
	 *
	 * @var int
	 */
	const DEFAULT_AFTER_POST = 3;

	/**
	 * Re-entrancy guard for between-posts output.
	 *
	 * Rendering a section calls setup_postdata(), which fires `the_post` on the
	 * main query again. Without this flag that would re-enter the between-posts
	 * callback from inside itself and recurse.
	 *
	 * @var bool
	 */
	protected $in_between_output = false;

	/**
	 * Between-posts slots already emitted this request, keyed
	 * "location|extra|offset", so no slot can render twice.
	 *
	 * @var array
	 */
	protected $between_output = array();

	/**
	 * Highest zero-based index reached in the main loop, used to work out how
	 * many posts actually rendered. -1 means the loop never ran.
	 *
	 * @var int
	 */
	protected $between_last_index = -1;

	/**
	 * Constructor.
	 *
	 * @param string $post_type
	 * @param string $meta_location
	 * @param string $meta_position
	 * @param string $meta_active
	 * @param string $meta_visibility
	 * @param string $meta_categories
	 */
	public function __construct($post_type, $meta_location, $meta_position, $meta_active, $meta_visibility, $meta_categories)
	{
		$this->post_type       = $post_type;
		$this->meta_location   = $meta_location;
		$this->meta_position   = $meta_position;
		$this->meta_active     = $meta_active;
		$this->meta_visibility = $meta_visibility;
		$this->meta_categories = $meta_categories;

		// Shortcode is registered for all contexts (admin + frontend) so it works
		// in Gutenberg previews, REST API calls, and Classic Editor previews.
		add_action('init', array($this, 'register_shortcodes'));

		if (is_admin()) {
			return;
		}

		add_action('wp_enqueue_scripts', array($this, 'enqueue_frontend_assets'));

		if (wp_is_block_theme()) {
			add_filter('render_block', array($this, 'inject_around_query_block'), 10, 3);
		} else {
			add_action('get_header', array($this, 'register_loop_hooks'));
			add_action('get_header', array($this, 'register_before_content_hooks'));
		}
	}

	/**
	 * Enqueue the minimal frontend stylesheet.
	 * Only loaded once a section is published, and only on archive/singular
	 * pages where sections can appear.
	 */
	public function enqueue_frontend_assets()
	{
		$counts = wp_count_posts($this->post_type);
		if (empty($counts->publish)) {
			return;
		}

		if (
			! is_home() &&
			! is_front_page() &&
			! is_category() &&
			! is_tag() &&
			! is_tax() &&
			! is_author() &&
			! is_search() &&
			! is_date() &&
			! is_post_type_archive() &&
			! is_singular()
		) {
			return;
		}

		wp_enqueue_style(
			'kcas-frontend',
			KCAS_PLUGIN_URL . 'assets/css/frontend.css',
			array(),
			KCAS_PLUGIN_VERSION
		);

		// Block themes place sections from PHP, so they never need the script below.
		if (wp_is_block_theme()) {
			return;
		}

		// Repositioning script for 'before_content' sections on themes that
		// don't provide an 'after header' action hook. Runs before first paint
		// so the section moves before the user sees the wrong position.
		wp_enqueue_script(
			'kcas-frontend',
			KCAS_PLUGIN_URL . 'assets/js/frontend.js',
			array(),
			KCAS_PLUGIN_VERSION,
			array( 'strategy' => 'defer' )
		);
	}

	// =========================================================================
	// Classic theme pipeline
	// =========================================================================

	/**
	 * Register loop hooks after get_header so sections can never appear
	 * before the page header (classic themes only).
	 */
	public function register_loop_hooks()
	{
		add_action('loop_start', array($this, 'maybe_output_sections_before'));

		// "Between posts" (v2.5.0). `the_post` fires from WP_Query::setup_postdata()
		// after next_post() has incremented the counter, so inside the callback
		// $query->current_post is the index of the post that is about to render —
		// and therefore also the count of posts already rendered above it. That
		// makes it the exact boundary between two posts.
		add_action('the_post', array($this, 'maybe_output_sections_between'), 10, 2);

		// Priority 9 so a between section that outlived a short archive is flushed
		// above any "After posts" section rather than below it.
		add_action('loop_end', array($this, 'flush_pending_between_sections'), 9);
		add_action('loop_end', array($this, 'maybe_output_sections_after'));
	}

	/**
	 * Register the "after header / before content area" injection point for
	 * classic themes (the `before_content` position value).
	 *
	 * There is no universal WordPress hook that fires between </header> and the
	 * opening content wrapper. Major themes each expose their own named action
	 * for this spot. We try a cascade of known hooks so the section renders in
	 * the structurally correct place on popular themes.
	 *
	 * If none of the theme-specific hooks fire (unknown theme), we fall back to
	 * `loop_start` at priority 1 — placing the section at the very top of the
	 * post loop, which is the closest universally available equivalent.
	 *
	 * Known hook map:
	 *   astra_header_after          — Astra
	 *   genesis_after_header        — Genesis Framework
	 *   ocean_after_header          — OceanWP
	 *   kadence_after_header        — Kadence
	 *   neve_after_header_wrapper   — Neve
	 *   storefront_after_header     — WooCommerce Storefront
	 *   hestia_after_header         — Hestia
	 *   bimber_site_after_header    — Bimber / Newspaper-family
	 */
	public function register_before_content_hooks()
	{
		// One-shot flag: prevents double output if two theme hooks both fire.
		$fired = false;
		$self  = $this;

		$output = function () use (&$fired, $self) {
			if ($fired || is_admin()) {
				return;
			}
			$fired = true;
			foreach ($self->resolve_locations() as $loc) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $self->get_sections_html($loc['location'], 'before_content', $loc['extra']);
			}
		};

		// ── Theme-specific "after header" hooks ───────────────────────────────
		$theme_hooks = array(
			'astra_header_after',              // Astra
			'genesis_after_header',            // Genesis Framework
			'ocean_after_header',              // OceanWP
			'kadence_after_header',            // Kadence
			'neve_after_header_wrapper',       // Neve
			'storefront_after_header',         // WooCommerce Storefront
			'hestia_after_header',             // Hestia
			'bimber_site_after_header',        // Bimber
			'colormag_before_primary_content',  // ColorMag (ThemeGrill) — inside #cm-primary; JS lifts to full-width
			'tg_before_primary',                // ThemeGrill family fallback
			'blocksy:header:after',            // Blocksy
			'hello_elementor_after_header',    // Hello Elementor
			'divi_after_header',               // Divi
			'enfold_after_header',             // Enfold
		);

		foreach ($theme_hooks as $hook) {
			add_action($hook, $output, 10);
		}

		// ── Universal fallback: top of main loop ──────────────────────────────
		// Fires only if none of the above theme hooks triggered.
		add_action(
			'loop_start',
			function ($query) use (&$fired, $output) {
				if (! $fired && $query->is_main_query() && ! is_admin()) {
					$output();
				}
			},
			1   // Priority 1 — runs before our regular 'before' output at default priority.
		);
	}

	/**
	 * Output sections before the post loop (classic themes).
	 *
	 * @param WP_Query $query
	 */
	public function maybe_output_sections_before($query)
	{
		if (! $query->is_main_query() || is_admin()) {
			return;
		}

		foreach ($this->resolve_locations() as $loc) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $this->get_sections_html($loc['location'], 'before', $loc['extra']);
		}
	}

	/**
	 * Output sections after the post loop (classic themes).
	 *
	 * @param WP_Query $query
	 */
	public function maybe_output_sections_after($query)
	{
		if (! $query->is_main_query() || is_admin()) {
			return;
		}

		foreach ($this->resolve_locations() as $loc) {
			// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
			echo $this->get_sections_html($loc['location'], 'after', $loc['extra']);
		}
	}

	/**
	 * Output "between posts" sections inside the loop (classic themes, v2.5.0).
	 *
	 * Fires once per post, immediately before that post's markup. Emitting here
	 * at index N places the section after the N posts already rendered and
	 * before the one about to render — the boundary a user means by
	 * "after post N".
	 *
	 * @param WP_Post  $post  Post about to be rendered (unused).
	 * @param WP_Query $query Query the post belongs to.
	 */
	public function maybe_output_sections_between($post, $query = null)
	{
		unset($post);

		if (is_admin() || $this->in_between_output) {
			return;
		}

		// Section rendering runs its own WP_Query, and setup_postdata() re-fires
		// this hook on the main query. Both are excluded: the first by the
		// is_main_query() test, the second by the re-entrancy flag above.
		if (! $query instanceof WP_Query || ! $query->is_main_query()) {
			return;
		}

		// Singular pages run a one-post loop; there is no "between" there.
		if (is_singular()) {
			return;
		}

		$index = (int) $query->current_post;
		if ($index < 0) {
			return;
		}

		if ($index > $this->between_last_index) {
			$this->between_last_index = $index;
		}

		// Nothing can sit above the first post — that is what "Before posts" is.
		if (0 === $index) {
			return;
		}

		$this->output_between_slot($index);
	}

	/**
	 * Flush between-posts sections whose offset the archive never reached.
	 *
	 * A section set to "after post 5" on a category holding three posts would
	 * otherwise never appear, which reads as the plugin silently failing. It is
	 * emitted after the last post instead, so the section is always visible
	 * somewhere in the archive it was assigned to.
	 *
	 * @param WP_Query $query
	 */
	public function flush_pending_between_sections($query = null)
	{
		if (is_admin() || $this->in_between_output) {
			return;
		}

		if (! $query instanceof WP_Query || ! $query->is_main_query()) {
			return;
		}

		if (is_singular()) {
			return;
		}

		$rendered = $this->between_last_index + 1;
		if ($rendered < 1) {
			return;
		}

		foreach ($this->resolve_locations() as $loc) {
			foreach ($this->get_between_offsets($loc['location'], $loc['extra']) as $offset) {
				// Offsets below the rendered count already had their slot.
				if ($offset < $rendered) {
					continue;
				}
				$this->output_between_slot($offset, array($loc));
			}
		}
	}

	/**
	 * Emit the between-posts sections belonging to one slot, once per request.
	 *
	 * @param int        $offset    Number of posts the section sits below.
	 * @param array|null $locations Locations to check, or null for the current page's.
	 */
	protected function output_between_slot($offset, $locations = null)
	{
		if (null === $locations) {
			$locations = $this->resolve_locations();
		}

		if (empty($locations)) {
			return;
		}

		$offset = (int) $offset;

		$this->in_between_output = true;

		foreach ($locations as $loc) {
			$key = $loc['location'] . '|' . $loc['extra'] . '|' . $offset;
			if (isset($this->between_output[$key])) {
				continue;
			}
			$this->between_output[$key] = true;

			$html = $this->get_sections_html($loc['location'], 'between', $loc['extra'], $offset);
			if ('' !== $html) {
				// phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				echo $html;
			}
		}

		$this->in_between_output = false;
	}

	// =========================================================================
	// Block / FSE theme pipeline
	// =========================================================================

	/**
	 * Wrap FSE blocks with archive sections (block/FSE themes).
	 *
	 * Three injection points are handled:
	 *
	 *  1. core/query (inherit:true) — archive pages (blog, category, tag, etc.)
	 *     Injects before_content + before BEFORE the block, after AFTER the block.
	 *     Works because the Query block is the first content element after the
	 *     header template part on archive templates.
	 *
	 *  2. core/template-part (slug/area = "header") on singular pages
	 *     Injects before_content AFTER the header template part — this is the
	 *     true "after header, before page content" position. Runs before any
	 *     post-specific blocks (title, featured image, etc.) are rendered.
	 *
	 *  3. core/post-content on singular pages
	 *     Injects before BEFORE the block, after AFTER the block — so sections
	 *     appear immediately before/after the post body text, not the featured
	 *     image or title blocks that precede it in the template.
	 *
	 *  4. core/post-template and woocommerce/product-template (v2.5.0)
	 *     Injects "between" sections into the rendered post list, before the
	 *     item that follows the chosen post.
	 *
	 * @param string        $block_content Rendered block HTML.
	 * @param array         $block         Parsed block data.
	 * @param WP_Block|null $instance      Block instance, for inherited context.
	 * @return string
	 */
	public function inject_around_query_block($block_content, $block, $instance = null)
	{
		$block_name = isset($block['blockName']) ? $block['blockName'] : '';

		// ── Path 4: "between posts" inside the rendered post list (v2.5.0) ───────
		// Inner blocks render before their parent, so this runs before Path 1
		// wraps the surrounding Query block. The two are independent.
		if ('core/post-template' === $block_name || 'woocommerce/product-template' === $block_name) {
			if (is_singular()) {
				return $block_content;
			}

			// Only the list driven by the main archive query. The enclosing
			// core/query or woocommerce/product-collection block passes its
			// `query` attributes down as block context.
			if (
				! $instance instanceof WP_Block ||
				empty($instance->context['query']['inherit'])
			) {
				return $block_content;
			}

			static $between_injected = false;
			if ($between_injected) {
				return $block_content;
			}

			$injected = $this->inject_between_into_list($block_content);

			if ($injected !== $block_content) {
				$between_injected = true;
			}

			return $injected;
		}

		// ── Path 1: archive pages via core/query (inherit:true) ──────────────────
		// WooCommerce block templates list products with its own Product Collection
		// block instead, so shop and product category archives are matched the same way.
		if ('core/query' === $block_name || 'woocommerce/product-collection' === $block_name) {
			// Only wrap Query blocks that inherit the main archive query.
			if (empty($block['attrs']['query']['inherit'])) {
				return $block_content;
			}

			// Prevent injecting sections more than once per page load — some FSE themes
			// place multiple core/query blocks with inherit:true on the same archive page.
			static $archive_injected = false;
			if ($archive_injected) {
				return $block_content;
			}

			$locations = $this->resolve_locations();
			if (empty($locations)) {
				return $block_content;
			}

			$before = '';
			$after  = '';

			foreach ($locations as $loc) {
				// 'before_content' on FSE archive templates: the Query block is the
				// first content element after the header template part, so injecting
				// before it is structurally equivalent to "after header".
				$before .= $this->get_sections_html($loc['location'], 'before_content', $loc['extra']);
				$before .= $this->get_sections_html($loc['location'], 'before', $loc['extra']);
				$after  .= $this->get_sections_html($loc['location'], 'after',  $loc['extra']);
			}

			if (! $before && ! $after) {
				return $block_content;
			}

			$archive_injected = true;
			return $before . $block_content . $after;
		}

		// ── Path 2: "after header" + "before posts" on singular FSE pages ──────────
		// On FSE single-post templates the featured image and post title/meta blocks
		// sit between the header template part and core/post-content. Injecting
		// before core/post-content therefore lands between the featured image and
		// the post body — not what "before posts" means to a user.
		//
		// Instead we inject BOTH before_content and before sections right after
		// the header template part (before the title, featured image, everything).
		// Only the 'after' position stays anchored to core/post-content.
		if ('core/template-part' === $block_name && is_singular()) {
			$slug = isset($block['attrs']['slug']) ? $block['attrs']['slug'] : '';
			$area = isset($block['attrs']['area']) ? $block['attrs']['area'] : '';

			if ('header' !== $slug && 'header' !== $area) {
				return $block_content;
			}

			static $header_injected = false;
			if ($header_injected) {
				return $block_content;
			}

			$locations = $this->resolve_locations();
			if (empty($locations)) {
				return $block_content;
			}

			$after_header = '';
			foreach ($locations as $loc) {
				// Both "After header" and "Before posts" inject here on singular pages —
				// right after the site header, before the post title and featured image.
				$after_header .= $this->get_sections_html($loc['location'], 'before_content', $loc['extra']);
				$after_header .= $this->get_sections_html($loc['location'], 'before', $loc['extra']);
			}

			if (! $after_header) {
				return $block_content;
			}

			$header_injected = true;
			return $block_content . $after_header;
		}

		// ── Path 3: "after posts" on singular FSE pages ───────────────────────────
		// Only the 'after' position hooks onto core/post-content — it appears right
		// below the post body text, above the comments/navigation blocks.
		if ('core/post-content' === $block_name && is_singular()) {
			static $singular_injected = false;
			if ($singular_injected) {
				return $block_content;
			}

			$locations = $this->resolve_locations();
			if (empty($locations)) {
				return $block_content;
			}

			$after = '';
			foreach ($locations as $loc) {
				$after .= $this->get_sections_html($loc['location'], 'after', $loc['extra']);
			}

			if (! $after) {
				return $block_content;
			}

			$singular_injected = true;
			return $block_content . $after;
		}

		return $block_content;
	}

	/**
	 * Insert "between posts" sections into a rendered post list (v2.5.0).
	 *
	 * Sections are placed immediately BEFORE the item that follows the chosen
	 * post rather than after that post's own closing tag. The two are the same
	 * place on screen, and anchoring to an opening tag avoids having to pair
	 * closing tags — post content routinely contains its own nested lists, so
	 * counting `</li>` would land in the wrong spot.
	 *
	 * Each section is wrapped in its own list item: the post list is a <ul>, and
	 * a bare <div> between list items is invalid markup that browsers reflow.
	 *
	 * @param string $block_content Rendered post list HTML.
	 * @return string
	 */
	protected function inject_between_into_list($block_content)
	{
		$locations = $this->resolve_locations();
		if (empty($locations)) {
			return $block_content;
		}

		$item_offsets = $this->find_post_item_offsets($block_content);
		$total        = count($item_offsets);

		if (0 === $total) {
			return $block_content;
		}

		// Collected as offset => HTML so several sections sharing one slot are
		// inserted together and in order.
		$inserts = array();
		$tail    = '';

		foreach ($locations as $loc) {
			foreach ($this->get_between_offsets($loc['location'], $loc['extra']) as $offset) {
				$html = $this->get_sections_html($loc['location'], 'between', $loc['extra'], $offset);
				if ('' === $html) {
					continue;
				}

				$html = '<li class="kcas-between-item">' . $html . '</li>';

				if ($offset < $total) {
					$at = $item_offsets[$offset];
					if (! isset($inserts[$at])) {
						$inserts[$at] = '';
					}
					$inserts[$at] .= $html;
				} else {
					// Offset past the last post: fall through to the end of the
					// list, mirroring the classic-theme flush, so a section on a
					// short archive still appears instead of silently vanishing.
					$tail .= $html;
				}
			}
		}

		if (empty($inserts) && '' === $tail) {
			return $block_content;
		}

		// Apply back to front so the earlier offsets are still accurate.
		krsort($inserts, SORT_NUMERIC);
		foreach ($inserts as $at => $html) {
			$block_content = substr_replace($block_content, $html, $at, 0);
		}

		if ('' !== $tail) {
			$close = strripos($block_content, '</ul>');
			if (false !== $close) {
				$block_content = substr_replace($block_content, $tail, $close, 0);
			} else {
				$block_content .= $tail;
			}
		}

		return $block_content;
	}

	/**
	 * Byte offsets of each top-level post item's opening <li> in a rendered list.
	 *
	 * Matched on the exact class token core and WooCommerce put on their list
	 * items. A whole-token comparison matters: a substring test for
	 * "wp-block-post" also matches "wp-block-post-title" and would count
	 * elements inside a post rather than the posts themselves.
	 *
	 * @param string $html Rendered post list HTML.
	 * @return int[] Offsets in document order.
	 */
	protected function find_post_item_offsets($html)
	{
		$offsets = array();

		/**
		 * Class tokens that mark one post in a rendered list.
		 *
		 * @param string[] $item_classes
		 */
		$item_classes = (array) apply_filters(
			'kcas_post_item_classes',
			array('wp-block-post', 'wc-block-product')
		);

		if (! preg_match_all('/<li\b[^>]*>/i', $html, $matches, PREG_OFFSET_CAPTURE)) {
			return $offsets;
		}

		foreach ($matches[0] as $match) {
			if (! preg_match('/\bclass\s*=\s*("|\')(.*?)\1/is', $match[0], $class_attr)) {
				continue;
			}

			$tokens = preg_split('/\s+/', trim($class_attr[2]));
			if (! is_array($tokens)) {
				continue;
			}

			if (array_intersect($item_classes, $tokens)) {
				$offsets[] = (int) $match[1];
			}
		}

		return $offsets;
	}

	/**
	 * Distinct offsets that "between" sections at this location ask for.
	 *
	 * @param string $location
	 * @param string $extra
	 * @return int[] Sorted ascending.
	 */
	protected function get_between_offsets($location, $extra = '')
	{
		$offsets = array();

		foreach ($this->get_sections_data($location, 'between', $extra) as $section_data) {
			$post_id = isset($section_data['id']) ? (int) $section_data['id'] : 0;
			if (! $post_id) {
				continue;
			}
			$offsets[] = $this->get_after_post_count($post_id);
		}

		$offsets = array_values(array_unique($offsets));
		sort($offsets, SORT_NUMERIC);

		return $offsets;
	}

	/**
	 * How many posts a "between" section sits below.
	 *
	 * @param int $post_id Section post ID.
	 * @return int At least 1.
	 */
	protected function get_after_post_count($post_id)
	{
		$after = (int) get_post_meta($post_id, self::META_AFTER_POST, true);

		if ($after < 1) {
			$after = self::DEFAULT_AFTER_POST;
		}

		return $after;
	}

	// =========================================================================
	// Location resolution
	// =========================================================================

	/**
	 * Determine which location slugs apply to the current page.
	 *
	 * Returns an array of arrays, each with:
	 *  - 'location' string  The location slug to query.
	 *  - 'extra'    string  Extra context for the cache key (e.g. category ID).
	 *
	 * Checks are ordered from most-specific to least-specific so that a page
	 * that satisfies multiple conditions (e.g. is_front_page() + is_home()) is
	 * matched by the right slug first.
	 *
	 * @return array
	 */
	private function resolve_locations()
	{
		// ── Static front page ─────────────────────────────────────────────────
		// Must come before is_page() — the front page satisfies both conditions.
		if (is_front_page() && ! is_home()) {
			$page_id = (int) get_queried_object_id();
			return array(
				array('location' => 'front_page',      'extra' => ''),
				array('location' => 'all_pages',        'extra' => ''),
				array('location' => 'specific_pages',   'extra' => (string) $page_id),
			);
		}

		// ── Blog index ────────────────────────────────────────────────────────
		if (is_home()) {
			return array(array('location' => 'blog_index', 'extra' => ''));
		}

		// ── Category archives ─────────────────────────────────────────────────
		if (is_category()) {
			$cat_id = (int) get_queried_object_id();
			return array(
				array('location' => 'category_archives',   'extra' => ''),
				array('location' => 'specific_categories', 'extra' => (string) $cat_id),
			);
		}

		// ── Tag archives ──────────────────────────────────────────────────────
		if (is_tag()) {
			return array(array('location' => 'tag_archives', 'extra' => ''));
		}

		// ── Custom taxonomy archives (v2.1.0) ─────────────────────────────────
		// is_tax() is deliberately false on category and tag archives, which are
		// handled above, so this branch only ever matches custom taxonomies —
		// WooCommerce product categories, or any taxonomy registered by a theme
		// or plugin. The taxonomy slug goes in the cache key so two taxonomies
		// never share cached output.
		if (is_tax()) {
			$term     = get_queried_object();
			$taxonomy = ($term instanceof WP_Term) ? sanitize_key($term->taxonomy) : '';
			$term_id  = ($term instanceof WP_Term) ? (int) $term->term_id : 0;

			// Mirrors the category pair above: the whole-taxonomy location and
			// the specific-term location are both resolved, and each section's
			// own settings decide which of them it answers to. The term ID is
			// the cache suffix for specific_terms because term IDs are unique
			// across taxonomies.
			return array(
				array('location' => 'taxonomy_archives', 'extra' => $taxonomy),
				array('location' => 'specific_terms',    'extra' => (string) $term_id),
			);
		}

		// ── Author archives ───────────────────────────────────────────────────
		if (is_author()) {
			return array(array('location' => 'author_archives', 'extra' => ''));
		}

		// ── Search results ────────────────────────────────────────────────────
		if (is_search()) {
			return array(array('location' => 'search_results', 'extra' => ''));
		}

		// ── Date archives ─────────────────────────────────────────────────────
		if (is_date()) {
			return array(array('location' => 'date_archives', 'extra' => ''));
		}

		// ── WooCommerce Shop page (v2.5.0) ────────────────────────────────────
		// The shop page is either a product post-type archive or an ordinary
		// page, depending on whether the active theme declares WooCommerce
		// support: WooCommerce only gives the product post type an archive when
		// it does. Both of those were the only ways to target the shop page
		// before this location existed, so both are still returned alongside it
		// and sections built that way keep working untouched.
		//
		// Placed ahead of is_post_type_archive() and is_page() for that reason.
		// is_search() is resolved above, so a product search still counts as
		// search results rather than as the shop.
		if (function_exists('is_shop') && is_shop()) {
			$locations = array(
				array('location' => 'shop_page', 'extra' => ''),
			);

			if (is_post_type_archive()) {
				$locations[] = array('location' => 'cpt_archives', 'extra' => 'product');
			}

			if (is_page()) {
				$locations[] = array('location' => 'all_pages',      'extra' => '');
				$locations[] = array('location' => 'specific_pages', 'extra' => (string) get_queried_object_id());
			}

			return $locations;
		}

		// ── CPT archives ──────────────────────────────────────────────────────
		// is_post_type_archive() must come before is_singular() since CPT
		// archive pages are not singular.
		if (is_post_type_archive()) {
			$cpt = get_query_var('post_type');
			// get_query_var may return an array for multi-type queries.
			if (is_array($cpt)) {
				$cpt = reset($cpt);
			}
			$cpt = sanitize_key($cpt);
			return array(
				array('location' => 'cpt_archives', 'extra' => $cpt),
			);
		}

		// ── Static pages ──────────────────────────────────────────────────────
		// Must come before is_singular() to match page-specific slugs.
		if (is_page()) {
			$page_id = (int) get_queried_object_id();
			return array(
				array('location' => 'all_pages',      'extra' => ''),
				array('location' => 'specific_pages', 'extra' => (string) $page_id),
			);
		}

		// ── Standard single posts ─────────────────────────────────────────────
		// is_singular('post'), not is_single(): is_single() is also true for
		// custom post types, which would route every CPT single here and keep
		// the cpt_singles branch below from ever matching.
		if (is_singular('post')) {
			// Include the post ID in the cache key so each post gets its own
			// cached copy — required because dynamic blocks (e.g. core/post-title)
			// resolve to the specific post being viewed.
			return array(array('location' => 'single_post', 'extra' => (string) get_queried_object_id()));
		}

		// ── CPT single posts ──────────────────────────────────────────────────
		// Any singular that is not a standard post, page, or attachment.
		if (is_singular()) {
			$queried = get_queried_object();
			if ($queried instanceof WP_Post) {
				$cpt = sanitize_key($queried->post_type);
				if (
					$cpt &&
					! in_array($cpt, array('post', 'page', 'attachment', $this->post_type), true)
				) {
					return array(
						array('location' => 'cpt_singles', 'extra' => $cpt),
					);
				}
			}
		}

		return array();
	}

	// =========================================================================
	// Core HTML builder
	// =========================================================================

	/** Location slugs that may be rendered. */
	const LOCATIONS = array(
		'blog_index',
		'category_archives',
		'specific_categories',
		'single_post',
		'tag_archives',
		'author_archives',
		'search_results',
		'date_archives',
		// v1.2.0
		'front_page',
		'all_pages',
		'specific_pages',
		'cpt_archives',
		'cpt_singles',
		// v2.1.0
		'taxonomy_archives',
		// v2.2.0
		'specific_terms',
		// v2.5.0
		'shop_page',
	);

	/** Position slugs that may be rendered. */
	const POSITIONS = array('before_content', 'before', 'after', 'between');

	/**
	 * Fetch the section records for a location + position.
	 *
	 * This is phase 1 of the two-phase strategy described on get_sections_html():
	 * the post IDs and raw block markup, read from the transient cache when
	 * warm and from a WP_Query when not. Split out so the between-posts renderer
	 * can read the offsets each section asks for without rendering anything.
	 *
	 * @param string $location
	 * @param string $position
	 * @param string $extra
	 * @return array Items of ['id' => int, 'content' => string, 'force' => bool].
	 */
	protected function get_sections_data($location, $position, $extra = '')
	{
		if (
			! in_array($location, self::LOCATIONS, true) ||
			! in_array($position, self::POSITIONS, true)
		) {
			return array();
		}

		// Returns an array of ['id' => int, 'content' => string], or false on miss.
		$sections_data = KCAS_Cache::get($location, $position, $extra);

		if (false === $sections_data) {
			// ── Developer hook: allow query arg modification (feature 5) ──────
			$query_args = apply_filters(
				'kcas_query_args',
				$this->build_query_args($location, $position),
				$location,
				$position
			);

			$sections_query = new WP_Query($query_args);
			$sections_data  = array();

			if ($sections_query->have_posts()) {
				while ($sections_query->have_posts()) {
					$sections_query->the_post();
					$sections_data[] = array(
						'id'      => get_the_ID(),
						'content' => get_the_content(),
					);
				}
				wp_reset_postdata();
			}

			// Cache the data array (empty array for no results is a valid cache hit).
			KCAS_Cache::set($location, $position, $sections_data, $extra);
		}

		/**
		 * Last chance to add or remove sections for this location and position.
		 *
		 * Applied after the cache is written, so anything added here is never
		 * stored. An item may carry 'force' => true to skip the published and
		 * visibility gates applied during rendering. The preview uses that to
		 * show a draft or deactivated section to the person editing it, and
		 * nothing else should.
		 *
		 * @param array  $sections_data Items of ['id' => int, 'content' => string, 'force' => bool].
		 * @param string $location
		 * @param string $position
		 * @param string $extra
		 */
		return (array) apply_filters('kcas_sections_data', $sections_data, $location, $position, $extra);
	}

	/**
	 * Build and return the HTML for all sections matching a location + position.
	 *
	 * Caching strategy — two-phase:
	 *
	 *   Phase 1 (cached): WP_Query results — section post IDs and raw block
	 *   markup. This is stored in a transient to eliminate repeated DB queries.
	 *
	 *   Phase 2 (always fresh): block rendering — apply_filters('the_content')
	 *   is called on every request, never cached. This is intentional: WordPress
	 *   generates dynamic layout class names (e.g. wp-container-*-is-layout-N)
	 *   whose counter increments across blocks on the page. The corresponding CSS
	 *   is output to wp_footer in the same request. If rendered HTML is cached and
	 *   served on a later request, the class names no longer match the CSS — the
	 *   layout breaks. Rendering fresh each time keeps class names and CSS in sync.
	 *
	 * Developer hooks are applied at every key stage.
	 *
	 * @param string   $location   One of the supported location slugs.
	 * @param string   $position   'before_content', 'before', 'after' or 'between'.
	 * @param string   $extra      Extra cache-key context (e.g. category ID).
	 * @param int|null $after_post For 'between' only: return just the sections
	 *                             sitting below this many posts.
	 * @return string HTML string, or empty string if nothing to show.
	 */
	public function get_sections_html($location, $position, $extra = '', $after_post = null)
	{
		$sections_data = $this->get_sections_data($location, $position, $extra);

		// ── Between posts: keep only the sections belonging to this slot ──────
		// Each between section carries its own offset, so one location holds
		// several slots and they must not be rendered as one group.
		if ('between' === $position && null !== $after_post) {
			$after_post = (int) $after_post;
			$slot       = array();

			foreach ($sections_data as $section_data) {
				$post_id = isset($section_data['id']) ? (int) $section_data['id'] : 0;
				if ($post_id && $this->get_after_post_count($post_id) === $after_post) {
					$slot[] = $section_data;
				}
			}

			$sections_data = $slot;
		}

		if (empty($sections_data)) {
			return '';
		}

		// ── Phase 2: render fresh ─────────────────────────────────────────────
		// Blocks are rendered on every request so WordPress's dynamic layout
		// class names (and their matching inline CSS) are always in sync.

		// ── Developer action: fires before any sections HTML (feature 5) ─────
		ob_start();
		do_action('kcas_before_sections', $location, $position);
		$before_action = ob_get_clean();

		$inner = '';

		foreach ($sections_data as $section_data) {
			$post_id      = (int) $section_data['id'];
			$section_post = get_post($post_id);
			$force        = ! empty($section_data['force']);

			if (! $section_post) {
				continue;
			}

			// A forced item is a preview of the section being edited, so it is
			// shown whatever its status or visibility settings say.
			if (! $force && 'publish' !== $section_post->post_status) {
				continue;
			}

			// ── Visibility check (feature 1e) ─────────────────────────────────
			if (! $force && ! $this->passes_visibility_check($post_id)) {
				continue;
			}

			$content = $section_data['content'];

			// ── Dynamic block context ──────────────────────────────────────────
			// Dynamic blocks read post data from either:
			//   (a) the global $post             — classic / fallback path
			//   (b) $block->context['postId']    — block context path (Gutenberg)
			//
			// While iterating our sections data, $post is undefined / stale.
			//
			// Singular pages (single posts, pages):
			//   Swap $post to the viewed post AND inject its ID into block context.
			//
			// Archive pages (category, tag, author, search, date, blog index):
			//   Clear postId/postType from block context so post-specific blocks
			//   return '' rather than showing unexpected data.
			$page_context_post    = null;
			$block_context_filter = null;

			if (is_singular()) {
				$queried = get_queried_object();
				if ($queried instanceof WP_Post) {
					$page_context_post = $queried;
					$GLOBALS['post']   = $page_context_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- intentional; restored below
					setup_postdata($page_context_post);

					$ctx_id   = $page_context_post->ID;
					$ctx_type = $page_context_post->post_type;

					$block_context_filter = static function ($context) use ($ctx_id, $ctx_type) {
						$context['postId']   = $ctx_id;
						$context['postType'] = $ctx_type;
						return $context;
					};
				}
			} else {
				$block_context_filter = static function ($context) {
					unset($context['postId'], $context['postType']);
					return $context;
				};
			}

			if ($block_context_filter) {
				add_filter('render_block_context', $block_context_filter, 5); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			}

			$content = apply_filters('the_content', $content); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			$content = str_replace(']]>', ']]&gt;', $content);

			if ($block_context_filter) {
				remove_filter('render_block_context', $block_context_filter, 5); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
			}

			if ($page_context_post) {
				$GLOBALS['post'] = $section_post; // phpcs:ignore WordPress.WP.GlobalVariablesOverride.Prohibited -- restoring context
				setup_postdata($section_post);
			}

			$device_class  = $this->get_device_class($post_id);
			$section_html  = '<section class="kcas-archive-section' . esc_attr($device_class) . '" id="kcas-section-' . esc_attr($post_id) . '">';
			$section_html .= $content;
			$section_html .= '</section>';

			// ── Developer filter: per-section HTML (feature 5) ────────────────
			$section_html = apply_filters('kcas_section_html', $section_html, $post_id, $location, $position);

			$inner .= $section_html;
		}

		// Restore the global $post to the main query's current post.
		// setup_postdata() was called inside the loop; without this reset the
		// theme would read the wrong $post and the actual page content disappears.
		wp_reset_postdata();

		if ('' === $inner) {
			return '';
		}

		$wrapper  = '<div class="kcas-archive-sections kcas-archive-sections--' . esc_attr($position) . '">';
		$wrapper .= $inner;
		$wrapper .= '</div>';

		// ── Developer action: fires after sections HTML (feature 5) ──────────
		ob_start();
		do_action('kcas_after_sections', $location, $position);
		$after_action = ob_get_clean();

		$html = $before_action . $wrapper . $after_action;

		// ── Developer filter: full output (feature 5) ─────────────────────────
		$html = apply_filters('kcas_sections_html', $html, $location, $position);

		// Rendered HTML is intentionally NOT cached — see docblock above.
		return $html;
	}

	// =========================================================================
	// Helpers
	// =========================================================================

	/**
	 * Build the WP_Query args for fetching sections.
	 *
	 * For 'specific_categories', the query fetches ALL specific-category
	 * sections and relies on PHP filtering (passes_visibility_check + category
	 * matching) to narrow the result — avoids unreliable LIKE queries on
	 * serialised meta.
	 *
	 * @param string $location
	 * @param string $position
	 * @return array
	 */
	private function build_query_args($location, $position)
	{
		$meta_query = array(
			'relation' => 'AND',
			array(
				'key'     => $this->meta_location,
				'value'   => $location,
				'compare' => '=',
			),
			array(
				'key'     => $this->meta_position,
				'value'   => $position,
				'compare' => '=',
			),
			array(
				'key'     => $this->meta_active,
				'value'   => '1',
				'compare' => '=',
			),
		);

		return array(
			'post_type'              => $this->post_type,
			'post_status'            => 'publish',
			'posts_per_page'         => -1,
			'orderby'                => array(
				'menu_order' => 'ASC',
				'title'      => 'ASC',
			),
			'no_found_rows'          => true,
			'update_post_term_cache' => false,
			'meta_query'             => $meta_query, // phpcs:ignore WordPress.DB.SlowDBQuery.slow_db_query_meta_query
		);
	}

	/**
	 * Check whether the current visitor and page context match the section's
	 * settings. Returns false (hide) if any check fails, true (show) otherwise.
	 *
	 * Checks performed:
	 *  1. Login-state visibility (everyone / logged-in / logged-out).
	 *  2. Specific-item matching for picker-based locations:
	 *       specific_categories — current category in the saved cat IDs list.
	 *       specific_pages      — current page in the saved page IDs list.
	 *       cpt_archives        — current CPT matches the saved CPT slug.
	 *       cpt_singles         — current post type matches the saved CPT slug.
	 *  3. (v1.3.0) Schedule — current date must be within the optional date range.
	 *  4. (v1.3.0) User roles — if roles are set, the visitor must hold at least one.
	 *
	 * Device visibility (v1.3.0) is handled via CSS classes — not checked here.
	 *
	 * @param int $post_id Section post ID.
	 * @return bool
	 */
	private function passes_visibility_check($post_id)
	{
		// ── 1. Login-state check ──────────────────────────────────────────────
		$visibility = get_post_meta($post_id, $this->meta_visibility, true);

		if ('logged_in' === $visibility && ! is_user_logged_in()) {
			return false;
		}

		if ('logged_out' === $visibility && is_user_logged_in()) {
			return false;
		}

		// ── 2. Specific-item checks ───────────────────────────────────────────
		$location = get_post_meta($post_id, $this->meta_location, true);

		// Specific categories — current category ID must be in the saved list.
		if ('specific_categories' === $location && is_category()) {
			$saved  = get_post_meta($post_id, $this->meta_categories, true);
			$cur_id = (int) get_queried_object_id();
			if (! is_array($saved) || ! in_array($cur_id, array_map('intval', $saved), true)) {
				return false;
			}
		}

		// Specific pages — current page ID must be in the saved list.
		if ('specific_pages' === $location && is_page()) {
			$saved  = get_post_meta($post_id, '_kcas_pages', true);
			$cur_id = (int) get_queried_object_id();
			if (! is_array($saved) || ! in_array($cur_id, array_map('intval', $saved), true)) {
				return false;
			}
		}

		// CPT archives — saved CPT slug must match the current archive's post type.
		if ('cpt_archives' === $location && is_post_type_archive()) {
			$saved_cpt   = sanitize_key((string) get_post_meta($post_id, '_kcas_cpt', true));
			$current_cpt = get_query_var('post_type');
			if (is_array($current_cpt)) {
				$current_cpt = reset($current_cpt);
			}
			$current_cpt = sanitize_key($current_cpt);
			if (! $saved_cpt || $saved_cpt !== $current_cpt) {
				return false;
			}
		}

		// Taxonomy archives (v2.1.0) — saved taxonomy must match the current one.
		// Without this a section set to one taxonomy would show on every custom
		// taxonomy archive on the site.
		if ('taxonomy_archives' === $location && is_tax()) {
			$saved_tax = sanitize_key((string) get_post_meta($post_id, '_kcas_taxonomy', true));
			$term      = get_queried_object();
			if (! $term instanceof WP_Term) {
				return false;
			}
			if (! $saved_tax || $saved_tax !== $term->taxonomy) {
				return false;
			}
		}

		// Specific terms (v2.2.0) — the current term must be one of the saved
		// ones. The taxonomy is checked too: term IDs are unique, but a section
		// whose taxonomy was switched after terms were picked would otherwise
		// keep matching terms belonging to the old taxonomy.
		if ('specific_terms' === $location && is_tax()) {
			$term = get_queried_object();
			if (! $term instanceof WP_Term) {
				return false;
			}

			$saved_tax = sanitize_key((string) get_post_meta($post_id, '_kcas_taxonomy', true));
			if ($saved_tax && $saved_tax !== $term->taxonomy) {
				return false;
			}

			$saved_terms = get_post_meta($post_id, '_kcas_terms', true);
			if (
				! is_array($saved_terms) ||
				! in_array((int) $term->term_id, array_map('intval', $saved_terms), true)
			) {
				return false;
			}
		}

		// CPT singles — saved CPT slug must match the current singular's post type.
		if ('cpt_singles' === $location && is_singular()) {
			$saved_cpt = sanitize_key((string) get_post_meta($post_id, '_kcas_cpt', true));
			$queried   = get_queried_object();
			if (! $queried instanceof WP_Post) {
				return false;
			}
			if (! $saved_cpt || $saved_cpt !== $queried->post_type) {
				return false;
			}
		}

		// ── 3. Schedule check (v1.3.0) ────────────────────────────────────────
		// Compare against WordPress's configured timezone so the admin's intuition
		// of "today" matches the site's timezone, not the server's system clock.
		$date_from = get_post_meta($post_id, '_kcas_date_from', true);
		$date_to   = get_post_meta($post_id, '_kcas_date_to',   true);

		if ('' !== $date_from || '' !== $date_to) {
			$today = current_time('Y-m-d'); // Site timezone.
			if ('' !== $date_from && $today < $date_from) {
				return false; // Section hasn't started yet.
			}
			if ('' !== $date_to && $today > $date_to) {
				return false; // Section has expired.
			}
		}

		// ── 4. User role check (v1.3.0) ───────────────────────────────────────
		// If specific roles are set, the visitor must be logged in and hold at
		// least one of those roles. An empty roles array means no restriction.
		$roles = get_post_meta($post_id, '_kcas_roles', true);

		if (is_array($roles) && ! empty($roles)) {
			if (! is_user_logged_in()) {
				return false; // Role check requires a logged-in user.
			}
			$user       = wp_get_current_user();
			$user_roles = (array) $user->roles;
			if (empty(array_intersect($roles, $user_roles))) {
				return false; // None of the user's roles are in the allowed list.
			}
		}

		return true;
	}

	// =========================================================================
	// Shortcode (v1.4.0)
	// =========================================================================

	/**
	 * Register the [kcas_section] shortcode.
	 *
	 * Called on 'init' so the shortcode is available in Gutenberg block previews,
	 * the Classic Editor, REST API, and all frontend contexts.
	 */
	public function register_shortcodes()
	{
		add_shortcode('kcas_section', array($this, 'render_shortcode'));
	}

	/**
	 * Render a single archive section via shortcode.
	 *
	 * Usage:
	 *   [kcas_section id="123"]
	 *
	 * The section is rendered exactly as it would appear on the frontend:
	 *   - Active flag must be '1' (or unset — backward-compatible default).
	 *   - Login-state, date-range, and role checks from passes_visibility_check() apply.
	 *   - Location-specific checks (specific categories / pages / CPT) are evaluated
	 *     against the current page context; on a non-matching page they pass silently,
	 *     giving the shortcode author full explicit control.
	 *   - Device CSS classes are applied server-side, identical to automatic injection.
	 *   - Output is NOT cached — shortcodes are already inside a page's cached HTML.
	 *
	 * @param array $atts Shortcode attributes.
	 * @return string Rendered HTML, or empty string if the section should not show.
	 */
	public function render_shortcode($atts)
	{
		$atts    = shortcode_atts(array('id' => 0), $atts, 'kcas_section');
		$post_id = absint($atts['id']);

		if (! $post_id) {
			return '';
		}

		$section_post = get_post($post_id);
		if (! $section_post || $section_post->post_type !== $this->post_type) {
			return '';
		}

		if ('publish' !== $section_post->post_status) {
			return '';
		}

		// Active check: '0' = explicitly inactive; '' or '1' = active.
		$active = get_post_meta($post_id, $this->meta_active, true);
		if ('0' === $active) {
			return '';
		}

		// Visibility, scheduling, and role checks.
		if (! $this->passes_visibility_check($post_id)) {
			return '';
		}

		// ── Block context (same logic as Phase 2 in get_sections_html) ────────
		// On singular pages inject the viewed post as block context so dynamic
		// blocks (core/post-title etc.) resolve correctly against the page.
		// On archive/other pages clear postId/postType from context.
		$block_context_filter = null;

		if (is_singular()) {
			$queried = get_queried_object();
			if ($queried instanceof WP_Post) {
				$ctx_id   = $queried->ID;
				$ctx_type = $queried->post_type;

				$block_context_filter = static function ($context) use ($ctx_id, $ctx_type) {
					$context['postId']   = $ctx_id;
					$context['postType'] = $ctx_type;
					return $context;
				};
			}
		} else {
			$block_context_filter = static function ($context) {
				unset($context['postId'], $context['postType']);
				return $context;
			};
		}

		if ($block_context_filter) {
			add_filter('render_block_context', $block_context_filter, 5); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}

		$content = apply_filters('the_content', $section_post->post_content); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		$content = str_replace(']]>', ']]&gt;', $content);

		if ($block_context_filter) {
			remove_filter('render_block_context', $block_context_filter, 5); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
		}

		$device_class = $this->get_device_class($post_id);
		$html  = '<section class="kcas-archive-section' . esc_attr($device_class) . '" id="kcas-section-' . esc_attr($post_id) . '">';
		$html .= $content;
		$html .= '</section>';

		/** This filter is documented in includes/class-kcas-frontend.php */
		return apply_filters('kcas_section_html', $html, $post_id, 'shortcode', ''); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals.NonPrefixedHooknameFound
	}

	/**
	 * Build CSS hide-classes for device targeting (v1.3.0).
	 *
	 * Returns a string of space-prefixed class names (e.g. ' kcas-hide-mobile')
	 * for every device NOT in the section's saved device list.
	 *
	 * Applied directly to the <section> element so it always reflects the saved
	 * meta value — no caching concerns since Phase 2 renders fresh each request.
	 *
	 * @param int $post_id Section post ID.
	 * @return string Space-prefixed class string, or '' for no restriction.
	 */
	private function get_device_class($post_id)
	{
		$devices = get_post_meta($post_id, '_kcas_devices', true);

		// Empty / non-array = legacy section (pre-v1.3.0) or "all devices" — no restriction.
		if (! is_array($devices) || empty($devices)) {
			return '';
		}

		$hide = array();
		foreach (array('desktop', 'tablet', 'mobile') as $device) {
			if (! in_array($device, $devices, true)) {
				$hide[] = 'kcas-hide-' . $device;
			}
		}

		return ! empty($hide) ? ' ' . implode(' ', $hide) : '';
	}
}