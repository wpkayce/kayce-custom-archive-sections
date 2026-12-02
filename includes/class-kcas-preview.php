<?php

/**
 * Front-end preview of a single section.
 *
 * A section has no URL of its own, and it only renders once it is published
 * and active and inside its schedule, devices and roles. That is exactly the
 * wrong moment for a preview, because the thing you want to look at is usually
 * the draft you are still writing.
 *
 * So a preview link carries the section ID and a nonce. For a user who can edit
 * that section, the section is rendered on the target archive page whatever its
 * status or visibility settings say, outlined so it is obvious which part of
 * the page it is. For everyone else the request is an ordinary page view.
 *
 * @package Kayce_Custom_Archive_Sections
 */

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Class KCAS_Preview
 */
class KCAS_Preview
{

	/** Query arg holding the section ID. */
	const QUERY_ARG = 'kcas_preview';

	/** @var string Section post type slug. */
	private $post_type;

	/** @var int Section being previewed, 0 when not previewing. */
	private $section_id = 0;

	/** @var bool Whether the section actually rendered on this page. */
	private $rendered = false;

	/**
	 * @param string $post_type Section post type slug.
	 */
	public function __construct($post_type)
	{
		$this->post_type = $post_type;

		// 'wp' runs after the main query, so the conditional tags the frontend
		// relies on are settled by the time the preview decides to take part.
		add_action('wp', array($this, 'maybe_start'));
	}

	/**
	 * Build a preview URL for a section.
	 *
	 * @param int    $post_id  Section ID.
	 * @param string $base_url Front-end URL the section should appear on.
	 * @return string Empty string when either input is missing.
	 */
	public static function url($post_id, $base_url)
	{
		$post_id = (int) $post_id;

		if (! $post_id || ! $base_url) {
			return '';
		}

		return add_query_arg(
			array(
				self::QUERY_ARG => $post_id,
				'_wpnonce'      => wp_create_nonce('kcas_preview_' . $post_id),
			),
			$base_url
		);
	}

	/**
	 * Validate the request and, if it holds up, switch preview mode on.
	 */
	public function maybe_start()
	{
		if (is_admin() || empty($_GET[ self::QUERY_ARG ])) {
			return;
		}

		$section_id = absint(wp_unslash($_GET[ self::QUERY_ARG ]));
		$nonce      = isset($_GET['_wpnonce']) ? sanitize_text_field(wp_unslash($_GET['_wpnonce'])) : '';

		if (! $section_id || ! wp_verify_nonce($nonce, 'kcas_preview_' . $section_id)) {
			return;
		}

		// The nonce proves the link was made in this site's admin; the
		// capability check proves this visitor is allowed to see the section.
		// Both are needed: a nonce travels in a URL that can be shared.
		if (! current_user_can('edit_post', $section_id)) {
			return;
		}

		$section = get_post($section_id);

		if (! $section || $section->post_type !== $this->post_type) {
			return;
		}

		$this->section_id = $section_id;

		add_filter('kcas_sections_data', array($this, 'add_section'), 10, 3);
		add_filter('kcas_section_html', array($this, 'highlight'), 10, 2);
		add_filter('wp_robots', 'wp_robots_no_robots');
		add_action('wp_head', array($this, 'styles'));
		add_action('wp_footer', array($this, 'notice'));
	}

	public function is_previewing()
	{
		return $this->section_id > 0;
	}

	/**
	 * Add the previewed section to this location and position.
	 *
	 * Only to the one it belongs to, so it lands where the merchant configured
	 * it rather than at the top of whatever ran first.
	 *
	 * @param array  $sections_data
	 * @param string $location
	 * @param string $position
	 * @return array
	 */
	public function add_section($sections_data, $location, $position)
	{
		if (! $this->section_id) {
			return $sections_data;
		}

		$section_location = (string) get_post_meta($this->section_id, '_kcas_location', true);
		$section_position = (string) get_post_meta($this->section_id, '_kcas_position', true);

		// A section saved before a position was chosen still deserves a preview.
		if ('' === $section_position) {
			$section_position = 'before';
		}

		if ($section_location !== $location || $section_position !== $position) {
			return $sections_data;
		}

		// Already in the list because it is live: leave it alone so it is not
		// rendered twice, and let the highlight filter mark that copy instead.
		foreach ($sections_data as $item) {
			if ((int) $item['id'] === $this->section_id) {
				return $sections_data;
			}
		}

		$section = get_post($this->section_id);

		if (! $section) {
			return $sections_data;
		}

		$sections_data[] = array(
			'id'      => $this->section_id,
			'content' => $section->post_content,
			'force'   => true,
		);

		return $sections_data;
	}

	/**
	 * Outline the previewed section so it is obvious on a busy page.
	 *
	 * @param string $html
	 * @param int    $post_id
	 * @return string
	 */
	public function highlight($html, $post_id)
	{
		if ((int) $post_id !== $this->section_id) {
			return $html;
		}

		$this->rendered = true;

		return '<div class="kcas-preview-wrap" id="kcas-preview-target">' . $html . '</div>';
	}

	public function styles()
	{
		?>
<style id="kcas-preview-css">
.kcas-preview-wrap{position:relative;outline:2px dashed #2271b1;outline-offset:6px}
.kcas-preview-wrap::before{content:"<?php echo esc_attr__('Preview', 'kayce-custom-archive-sections'); ?>";position:absolute;top:-2.1em;left:0;background:#2271b1;color:#fff;font:600 12px/1.8 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;letter-spacing:.04em;text-transform:uppercase;padding:0 .7em;border-radius:3px}
.kcas-preview-bar{position:fixed;left:50%;transform:translateX(-50%);bottom:20px;z-index:99999;max-width:min(92vw,640px);background:#1d2327;color:#f0f0f1;font:14px/1.5 -apple-system,BlinkMacSystemFont,"Segoe UI",sans-serif;padding:12px 16px;border-radius:6px;box-shadow:0 6px 24px rgba(0,0,0,.3);display:flex;gap:14px;align-items:center;flex-wrap:wrap}
.kcas-preview-bar strong{font-weight:600}
.kcas-preview-bar a{color:#72aee6}
.kcas-preview-bar__note{opacity:.8}
@media (prefers-reduced-motion:reduce){html{scroll-behavior:auto}}
</style>
		<?php
	}

	/**
	 * Footer bar saying what is being previewed, and scroll it into view.
	 */
	public function notice()
	{
		if (! $this->section_id) {
			return;
		}

		$title     = get_the_title($this->section_id);
		$edit_link = get_edit_post_link($this->section_id);
		?>
<div class="kcas-preview-bar">
	<span>
		<strong><?php echo esc_html__('Previewing:', 'kayce-custom-archive-sections'); ?></strong>
		<?php echo esc_html($title); ?>
	</span>
	<?php if ($this->rendered) : ?>
		<span class="kcas-preview-bar__note"><?php esc_html_e('Only you can see this. Visitors see the section only when it is published and active.', 'kayce-custom-archive-sections'); ?></span>
	<?php else : ?>
		<span class="kcas-preview-bar__note"><?php esc_html_e('This section does not appear on this page. Check its location and position.', 'kayce-custom-archive-sections'); ?></span>
	<?php endif; ?>
	<?php if ($edit_link) : ?>
		<a href="<?php echo esc_url($edit_link); ?>"><?php esc_html_e('Edit section', 'kayce-custom-archive-sections'); ?></a>
	<?php endif; ?>
</div>
<?php if ($this->rendered) : ?>
<script id="kcas-preview-js">
( function () {
	var target = document.getElementById( 'kcas-preview-target' );
	if ( ! target ) { return; }
	var reduce = window.matchMedia && window.matchMedia( '(prefers-reduced-motion: reduce)' ).matches;
	target.scrollIntoView( { behavior: reduce ? 'auto' : 'smooth', block: 'center' } );
} )();
</script>
<?php endif;
	}
}
