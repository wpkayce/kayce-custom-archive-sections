<?php

/**
 * Ready made block patterns for sections.
 *
 * A blank editor is the hardest part of this plugin to get past: people know
 * they want something above their category feed, but not what. These patterns
 * give them a working starting point in one click, which they then edit.
 *
 * Two deliberate decisions:
 *
 *  - They register through WordPress core's own pattern API rather than a
 *    bespoke importer, so they appear in the inserter and in the "choose a
 *    pattern" screen with previews, search and insertion already handled.
 *    Scoping them to the section post type keeps them out of posts and pages.
 *  - The markup uses core blocks only, carries no bundled images and sets no
 *    brand colours. A pattern that hardcodes a palette looks broken on half the
 *    themes it lands on, and bundled images bloat the download for artwork
 *    nobody keeps. Image blocks are left empty on purpose so the editor shows
 *    its own upload placeholder.
 *
 * One thing that looks out of date and is not. Centring is written as the
 * older top level attribute, {"textAlign":"center"} on headings and
 * {"align":"center"} on paragraphs, rather than the current
 * style.typography.textAlign form. The plugin still supports WordPress 6.0,
 * which does not understand the newer form and would mark those blocks as
 * having invalid content. The older form is understood everywhere: 6.0 reads
 * it natively and later versions migrate it on first save. Verified on 7.2,
 * where all ten patterns parse with zero invalid blocks. Do not modernise
 * these without raising Requires at least to 6.1.
 *
 * @package Kayce_Custom_Archive_Sections
 */

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Class KCAS_Patterns
 */
class KCAS_Patterns
{

	/** Pattern category slug. */
	const CATEGORY = 'kayce-sections';

	/** Prefix for every pattern name this plugin registers. */
	const PREFIX = 'kayce-sections';

	/** @var string Section post type slug. */
	private $post_type;

	/**
	 * @param string $post_type Section post type slug.
	 */
	public function __construct($post_type)
	{
		$this->post_type = $post_type;

		// Priority 20 so core's own categories exist first. Registration is
		// unconditional: the editor reads patterns over the REST API, where
		// is_admin() is false, so an admin-only guard would hide them.
		add_action('init', array($this, 'register'), 20);
	}

	/**
	 * Register the category and every pattern.
	 */
	public function register()
	{
		if (! function_exists('register_block_pattern')) {
			return;
		}

		if (function_exists('register_block_pattern_category')) {
			register_block_pattern_category(
				self::CATEGORY,
				array(
					'label'       => __('Kayce Sections', 'kayce-custom-archive-sections'),
					'description' => __('Starting points for content you add to archives, pages and posts.', 'kayce-custom-archive-sections'),
				)
			);
		}

		foreach ($this->patterns() as $slug => $pattern) {
			register_block_pattern(
				self::PREFIX . '/' . $slug,
				array(
					'title'       => $pattern['title'],
					'description' => $pattern['description'],
					'content'     => $pattern['content'],
					'categories'  => array(self::CATEGORY),
					'keywords'    => isset($pattern['keywords']) ? $pattern['keywords'] : array(),

					// Confines them to sections, so they never clutter the
					// inserter while editing an ordinary post or page.
					'postTypes'   => array($this->post_type),

					// Makes them the choices on the "choose a pattern" screen
					// that opens with a new, empty section.
					'blockTypes'  => array('core/post-content'),
				)
			);
		}
	}

	/**
	 * Every pattern, in the order they should appear.
	 *
	 * @return array Slug => ['title', 'description', 'content', 'keywords'].
	 */
	private function patterns()
	{
		return array(
			// Headings.
			'page-heading'           => $this->page_heading(),
			'page-heading-band'      => $this->page_heading_band(),
			'archive-heading'        => $this->archive_heading(),

			// Banners.
			'promo-banner'           => $this->promo_banner(),
			'split-banner'           => $this->split_banner(),
			'image-banner'           => $this->image_banner(),
			'page-top-announcement'  => $this->page_top_announcement(),

			// Sign ups.
			'newsletter-form'        => $this->newsletter_form(),
			'newsletter-signup'      => $this->newsletter_signup(),

			// Everything else.
			'archive-intro'          => $this->archive_intro(),
			'content-notice'         => $this->content_notice(),
			'end-of-feed-cta'        => $this->end_of_feed_cta(),
			'browse-topics'          => $this->browse_topics(),
			'contact-cta'            => $this->contact_cta(),
			'about-the-author'       => $this->about_the_author(),
			'page-footer-links'      => $this->page_footer_links(),
		);
	}

	// =========================================================================
	// Shared markup helpers
	// =========================================================================

	/**
	 * Opening tag for a bordered, padded, constrained group.
	 *
	 * The border colour is left unset on purpose so it inherits the theme's
	 * text colour, which reads correctly on light and dark themes alike.
	 *
	 * @param string $radius Border radius, e.g. "8px".
	 * @return string
	 */
	private function open_box($radius = '8px')
	{
		return '<!-- wp:group {"style":{"spacing":{"padding":{"top":"2rem","bottom":"2rem","left":"1.5rem","right":"1.5rem"}},"border":{"width":"1px","radius":"' . $radius . '"}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group" style="border-width:1px;border-radius:' . $radius . ';padding-top:2rem;padding-right:1.5rem;padding-bottom:2rem;padding-left:1.5rem">' . "\n";
	}

	/** Closing tag for open_box(). @return string */
	private function close_box()
	{
		return "</div>\n<!-- /wp:group -->";
	}

	/**
	 * A single centred button with no link set.
	 *
	 * Pass colours only where the surrounding block forces them. Left empty the
	 * button inherits the theme's own button style, which is what you want
	 * almost everywhere. Over the dark overlay of the image banner it is not:
	 * a dark theme button on a dark overlay is close to invisible.
	 *
	 * @param string $label Button text.
	 * @param string $bg    Optional background colour, e.g. "#ffffff".
	 * @param string $fg    Optional text colour. Both are needed, or neither.
	 * @return string
	 */
	private function centred_button($label, $bg = '', $fg = '')
	{
		if ($bg && $fg) {
			$attrs = ' {"style":{"color":{"background":"' . $bg . '","text":"' . $fg . '"}}}';
			$link  = '<a class="wp-block-button__link has-text-color has-background wp-element-button" style="color:' . $fg . ';background-color:' . $bg . '">' . $label . '</a>';
		} else {
			$attrs = '';
			$link  = '<a class="wp-block-button__link wp-element-button">' . $label . '</a>';
		}

		return '<!-- wp:buttons {"layout":{"type":"flex","justifyContent":"center"}} -->' . "\n"
			. '<div class="wp-block-buttons">' . "\n"
			. '<!-- wp:button' . $attrs . ' -->' . "\n"
			. '<div class="wp-block-button">' . $link . '</div>' . "\n"
			. '<!-- /wp:button -->' . "\n"
			. '</div>' . "\n"
			. '<!-- /wp:buttons -->' . "\n";
	}

	/**
	 * A heading.
	 *
	 * @param string $text  Heading text.
	 * @param int    $level Heading level.
	 * @param string $align "center" or "" for default.
	 * @return string
	 */
	private function heading($text, $level = 3, $align = '')
	{
		$attrs   = $align ? '{"textAlign":"' . $align . '","level":' . $level . '}' : '{"level":' . $level . '}';
		$classes = 'wp-block-heading' . ($align ? ' has-text-align-' . $align : '');

		return '<!-- wp:heading ' . $attrs . ' -->' . "\n"
			. '<h' . $level . ' class="' . $classes . '">' . $text . '</h' . $level . '>' . "\n"
			. '<!-- /wp:heading -->' . "\n";
	}

	/**
	 * A paragraph.
	 *
	 * @param string $text  Paragraph text, may contain inline markup.
	 * @param string $align "center" or "" for default.
	 * @return string
	 */
	private function paragraph($text, $align = '')
	{
		$attrs = $align ? ' {"align":"' . $align . '"}' : '';
		$class = $align ? ' class="has-text-align-' . $align . '"' : '';

		return '<!-- wp:paragraph' . $attrs . ' -->' . "\n"
			. '<p' . $class . '>' . $text . '</p>' . "\n"
			. '<!-- /wp:paragraph -->' . "\n";
	}

	// =========================================================================
	// The patterns
	// =========================================================================

	/**
	 * Newsletter sign up box.
	 *
	 * Deliberately a button rather than a form: this plugin has no opinion
	 * about which mailing list service you use, and a fake input that posts
	 * nowhere is worse than an honest link. Swap the button for your mail
	 * plugin's own block once it is in place.
	 *
	 * @return array
	 */
	private function newsletter_signup()
	{
		$content = $this->open_box()
			. $this->heading(esc_html__('Never miss a post', 'kayce-custom-archive-sections'), 3, 'center')
			. $this->paragraph(esc_html__('New articles land in your inbox as soon as they go up. No spam, and you can unsubscribe whenever you like.', 'kayce-custom-archive-sections'), 'center')
			. $this->centred_button(esc_html__('Subscribe', 'kayce-custom-archive-sections'))
			. $this->close_box();

		return array(
			'title'       => __('Newsletter sign up', 'kayce-custom-archive-sections'),
			'description' => __('A bordered box inviting readers to subscribe. Works well after the posts on a blog or category archive.', 'kayce-custom-archive-sections'),
			'keywords'    => array('newsletter', 'subscribe', 'email', 'signup'),
			'content'     => $content,
		);
	}

	/**
	 * Promotional banner.
	 *
	 * @return array
	 */
	private function promo_banner()
	{
		$content = '<!-- wp:group {"style":{"color":{"background":"#f0f4f8","text":"#1e1e1e"},"spacing":{"padding":{"top":"2.5rem","bottom":"2.5rem","left":"1.5rem","right":"1.5rem"}},"border":{"radius":"8px"}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group has-text-color has-background" style="color:#1e1e1e;background-color:#f0f4f8;border-radius:8px;padding-top:2.5rem;padding-right:1.5rem;padding-bottom:2.5rem;padding-left:1.5rem">' . "\n"
			. $this->heading(esc_html__('Winter sale, up to 40 percent off', 'kayce-custom-archive-sections'), 2, 'center')
			. $this->paragraph(esc_html__('Add your own offer here. Set a start and end date on this section and it will retire itself when the sale is over.', 'kayce-custom-archive-sections'), 'center')
			. $this->centred_button(esc_html__('Shop the sale', 'kayce-custom-archive-sections'))
			. $this->close_box();

		return array(
			'title'       => __('Promotional banner', 'kayce-custom-archive-sections'),
			'description' => __('A coloured banner with a heading and a button. Pair it with the schedule so it appears and disappears on its own.', 'kayce-custom-archive-sections'),
			'keywords'    => array('banner', 'promo', 'sale', 'offer'),
			'content'     => $content,
		);
	}

	/**
	 * Archive introduction with an image.
	 *
	 * @return array
	 */
	private function archive_intro()
	{
		$content = '<!-- wp:media-text {"mediaType":"image","mediaWidth":40} -->' . "\n"
			. '<div class="wp-block-media-text is-stacked-on-mobile" style="grid-template-columns:40% auto">' . "\n"
			. '<figure class="wp-block-media-text__media"></figure>' . "\n"
			. '<div class="wp-block-media-text__content">' . "\n"
			. $this->heading(esc_html__('About this section', 'kayce-custom-archive-sections'), 2)
			. $this->paragraph(esc_html__('Tell readers what they will find here and why it is worth their time. Two or three sentences is usually plenty, and it gives search engines something to work with on a page that is otherwise just a list of links.', 'kayce-custom-archive-sections'))
			. '</div>' . "\n"
			. '</div>' . "\n"
			. '<!-- /wp:media-text -->';

		return array(
			'title'       => __('Archive introduction', 'kayce-custom-archive-sections'),
			'description' => __('An image beside a short introduction. Good above the posts on a category or tag archive.', 'kayce-custom-archive-sections'),
			'keywords'    => array('intro', 'introduction', 'category', 'description'),
			'content'     => $content,
		);
	}

	/**
	 * Notice or disclosure strip.
	 *
	 * @return array
	 */
	private function content_notice()
	{
		$content = '<!-- wp:group {"style":{"spacing":{"padding":{"top":"1rem","bottom":"1rem","left":"1.25rem","right":"1.25rem"}},"border":{"left":{"width":"4px"}}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group" style="border-left-width:4px;padding-top:1rem;padding-right:1.25rem;padding-bottom:1rem;padding-left:1.25rem">' . "\n"
			. '<!-- wp:paragraph {"style":{"typography":{"fontSize":"0.9rem"}}} -->' . "\n"
			. '<p style="font-size:0.9rem"><strong>' . esc_html__('Please note:', 'kayce-custom-archive-sections') . '</strong> ' . esc_html__('some of the links below are affiliate links. If you buy through them we may earn a commission, at no extra cost to you.', 'kayce-custom-archive-sections') . '</p>' . "\n"
			. '<!-- /wp:paragraph -->' . "\n"
			. $this->close_box();

		return array(
			'title'       => __('Notice or disclosure', 'kayce-custom-archive-sections'),
			'description' => __('A small strip for an affiliate disclosure, a disclaimer or a standing notice. Sits neatly above the posts.', 'kayce-custom-archive-sections'),
			'keywords'    => array('notice', 'disclosure', 'disclaimer', 'affiliate'),
			'content'     => $content,
		);
	}

	/**
	 * Call to action for the end of a feed.
	 *
	 * @return array
	 */
	private function end_of_feed_cta()
	{
		$content = '<!-- wp:separator -->' . "\n"
			. '<hr class="wp-block-separator has-alpha-channel-opacity"/>' . "\n"
			. '<!-- /wp:separator -->' . "\n"
			. '<!-- wp:group {"style":{"spacing":{"padding":{"top":"1.5rem","bottom":"1.5rem"}}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group" style="padding-top:1.5rem;padding-bottom:1.5rem">' . "\n"
			. $this->heading(esc_html__('That is everything, for now', 'kayce-custom-archive-sections'), 3, 'center')
			. $this->paragraph(esc_html__('Reached the end of the list? There is more to read elsewhere on the site.', 'kayce-custom-archive-sections'), 'center')
			. $this->centred_button(esc_html__('Browse all articles', 'kayce-custom-archive-sections'))
			. $this->close_box();

		return array(
			'title'       => __('End of feed call to action', 'kayce-custom-archive-sections'),
			'description' => __('A divider and a prompt for readers who scrolled to the bottom. Use it in the after the posts position.', 'kayce-custom-archive-sections'),
			'keywords'    => array('cta', 'call to action', 'end', 'after posts'),
			'content'     => $content,
		);
	}

	/**
	 * Three columns of topic links.
	 *
	 * @return array
	 */
	private function browse_topics()
	{
		$column = function ($heading, $one, $two, $three) {
			return '<!-- wp:column -->' . "\n"
				. '<div class="wp-block-column">' . "\n"
				. $this->heading($heading, 4)
				. '<!-- wp:list -->' . "\n"
				. '<ul class="wp-block-list">'
				. '<!-- wp:list-item --><li>' . $one . '</li><!-- /wp:list-item -->'
				. '<!-- wp:list-item --><li>' . $two . '</li><!-- /wp:list-item -->'
				. '<!-- wp:list-item --><li>' . $three . '</li><!-- /wp:list-item -->'
				. '</ul>' . "\n"
				. '<!-- /wp:list -->' . "\n"
				. '</div>' . "\n"
				. '<!-- /wp:column -->' . "\n";
		};

		$content = $this->heading(esc_html__('Browse by topic', 'kayce-custom-archive-sections'), 2)
			. '<!-- wp:columns -->' . "\n"
			. '<div class="wp-block-columns">' . "\n"
			. $column(
				esc_html__('Getting started', 'kayce-custom-archive-sections'),
				esc_html__('First steps', 'kayce-custom-archive-sections'),
				esc_html__('Setting up', 'kayce-custom-archive-sections'),
				esc_html__('Common questions', 'kayce-custom-archive-sections')
			)
			. $column(
				esc_html__('Guides', 'kayce-custom-archive-sections'),
				esc_html__('How to guides', 'kayce-custom-archive-sections'),
				esc_html__('Tutorials', 'kayce-custom-archive-sections'),
				esc_html__('Walkthroughs', 'kayce-custom-archive-sections')
			)
			. $column(
				esc_html__('More', 'kayce-custom-archive-sections'),
				esc_html__('Reviews', 'kayce-custom-archive-sections'),
				esc_html__('News', 'kayce-custom-archive-sections'),
				esc_html__('Resources', 'kayce-custom-archive-sections')
			)
			. '</div>' . "\n"
			. '<!-- /wp:columns -->';

		return array(
			'title'       => __('Browse by topic', 'kayce-custom-archive-sections'),
			'description' => __('Three columns of links to your main categories. Helps readers who landed on one archive find the others.', 'kayce-custom-archive-sections'),
			'keywords'    => array('topics', 'categories', 'links', 'columns'),
			'content'     => $content,
		);
	}

	/**
	 * Slim announcement bar for the top of a page.
	 *
	 * @return array
	 */
	private function page_top_announcement()
	{
		$content = '<!-- wp:group {"style":{"color":{"background":"#f0f4f8","text":"#1e1e1e"},"spacing":{"padding":{"top":"0.75rem","bottom":"0.75rem","left":"1rem","right":"1rem"}}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group has-text-color has-background" style="color:#1e1e1e;background-color:#f0f4f8;padding-top:0.75rem;padding-right:1rem;padding-bottom:0.75rem;padding-left:1rem">' . "\n"
			. $this->paragraph(
				'<strong>' . esc_html__('Free delivery this week.', 'kayce-custom-archive-sections') . '</strong> '
					. esc_html__('Put your announcement here, then set this section to the pages you want it on.', 'kayce-custom-archive-sections'),
				'center'
			)
			. $this->close_box();

		return array(
			'title'       => __('Page top announcement', 'kayce-custom-archive-sections'),
			'description' => __('A slim bar for the top of a page. Choose the after the header position and point it at specific pages, or all pages.', 'kayce-custom-archive-sections'),
			'keywords'    => array('announcement', 'bar', 'header', 'notice', 'top'),
			'content'     => $content,
		);
	}

	/**
	 * Contact call to action.
	 *
	 * @return array
	 */
	private function contact_cta()
	{
		$content = $this->open_box()
			. '<!-- wp:columns {"verticalAlignment":"center"} -->' . "\n"
			. '<div class="wp-block-columns are-vertically-aligned-center">' . "\n"
			. '<!-- wp:column {"verticalAlignment":"center","width":"60%"} -->' . "\n"
			. '<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:60%">' . "\n"
			. $this->heading(esc_html__('Still have a question?', 'kayce-custom-archive-sections'), 3)
			. $this->paragraph(esc_html__('We usually reply within one working day. Tell us what you are trying to do and we will point you the right way.', 'kayce-custom-archive-sections'))
			. '</div>' . "\n"
			. '<!-- /wp:column -->' . "\n"
			. '<!-- wp:column {"verticalAlignment":"center","width":"40%"} -->' . "\n"
			. '<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:40%">' . "\n"
			. $this->centred_button(esc_html__('Get in touch', 'kayce-custom-archive-sections'))
			. '</div>' . "\n"
			. '<!-- /wp:column -->' . "\n"
			. '</div>' . "\n"
			. '<!-- /wp:columns -->' . "\n"
			. $this->close_box();

		return array(
			'title'       => __('Contact call to action', 'kayce-custom-archive-sections'),
			'description' => __('A short prompt beside a button. Sits well at the foot of an about page, a service page or a support archive.', 'kayce-custom-archive-sections'),
			'keywords'    => array('contact', 'cta', 'support', 'enquiry'),
			'content'     => $content,
		);
	}

	/**
	 * About the author strip.
	 *
	 * @return array
	 */
	private function about_the_author()
	{
		$content = '<!-- wp:media-text {"mediaType":"image","mediaWidth":25} -->' . "\n"
			. '<div class="wp-block-media-text is-stacked-on-mobile" style="grid-template-columns:25% auto">' . "\n"
			. '<figure class="wp-block-media-text__media"></figure>' . "\n"
			. '<div class="wp-block-media-text__content">' . "\n"
			. $this->heading(esc_html__('Written by your name', 'kayce-custom-archive-sections'), 4)
			. $this->paragraph(esc_html__('A sentence or two about who you are and why you write about this. Add a photo on the left and a link to your other work.', 'kayce-custom-archive-sections'))
			. '</div>' . "\n"
			. '</div>' . "\n"
			. '<!-- /wp:media-text -->';

		return array(
			'title'       => __('About the author', 'kayce-custom-archive-sections'),
			'description' => __('A small photo and biography. Use it after the posts on an author archive, or at the foot of single posts.', 'kayce-custom-archive-sections'),
			'keywords'    => array('author', 'bio', 'about', 'profile'),
			'content'     => $content,
		);
	}

	/**
	 * Footer style link band.
	 *
	 * @return array
	 */
	private function page_footer_links()
	{
		$column = function ($heading, $one, $two, $three) {
			return '<!-- wp:column -->' . "\n"
				. '<div class="wp-block-column">' . "\n"
				. $this->heading($heading, 4)
				. '<!-- wp:list -->' . "\n"
				. '<ul class="wp-block-list">'
				. '<!-- wp:list-item --><li>' . $one . '</li><!-- /wp:list-item -->'
				. '<!-- wp:list-item --><li>' . $two . '</li><!-- /wp:list-item -->'
				. '<!-- wp:list-item --><li>' . $three . '</li><!-- /wp:list-item -->'
				. '</ul>' . "\n"
				. '<!-- /wp:list -->' . "\n"
				. '</div>' . "\n"
				. '<!-- /wp:column -->' . "\n";
		};

		$content = '<!-- wp:separator -->' . "\n"
			. '<hr class="wp-block-separator has-alpha-channel-opacity"/>' . "\n"
			. '<!-- /wp:separator -->' . "\n"
			. '<!-- wp:columns {"style":{"spacing":{"padding":{"top":"1.5rem"}}}} -->' . "\n"
			. '<div class="wp-block-columns" style="padding-top:1.5rem">' . "\n"
			. $column(
				esc_html__('Company', 'kayce-custom-archive-sections'),
				esc_html__('About us', 'kayce-custom-archive-sections'),
				esc_html__('Contact', 'kayce-custom-archive-sections'),
				esc_html__('Careers', 'kayce-custom-archive-sections')
			)
			. $column(
				esc_html__('Help', 'kayce-custom-archive-sections'),
				esc_html__('Support', 'kayce-custom-archive-sections'),
				esc_html__('Delivery', 'kayce-custom-archive-sections'),
				esc_html__('Returns', 'kayce-custom-archive-sections')
			)
			. $column(
				esc_html__('Legal', 'kayce-custom-archive-sections'),
				esc_html__('Privacy policy', 'kayce-custom-archive-sections'),
				esc_html__('Terms of service', 'kayce-custom-archive-sections'),
				esc_html__('Cookies', 'kayce-custom-archive-sections')
			)
			. '</div>' . "\n"
			. '<!-- /wp:columns -->';

		return array(
			'title'       => __('Footer link band', 'kayce-custom-archive-sections'),
			'description' => __('Columns of links with a divider above. Use the after the posts position on all pages for a band above the theme footer.', 'kayce-custom-archive-sections'),
			'keywords'    => array('footer', 'links', 'columns', 'band'),
			'content'     => $content,
		);
	}

	/**
	 * Page heading: breadcrumbs above the page title.
	 *
	 * core/post-title and core/breadcrumbs are dynamic, so they resolve against
	 * whatever page the section lands on. KCAS_Frontend already injects postId
	 * and postType as block context on singular pages, which is what makes this
	 * work from inside a section rather than a template.
	 *
	 * The title is left at heading level 2 on purpose. Most themes already
	 * print the page title as the h1, and a second h1 is worse than a smaller
	 * heading. Raise it in the block settings if your theme hides the title.
	 *
	 * @return array
	 */
	private function page_heading()
	{
		$content = '<!-- wp:group {"style":{"spacing":{"padding":{"top":"1rem","bottom":"1.5rem"}},"border":{"bottom":{"width":"1px"}}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group" style="border-bottom-width:1px;padding-top:1rem;padding-bottom:1.5rem">' . "\n"
			. '<!-- wp:breadcrumbs /-->' . "\n"
			. '<!-- wp:post-title /-->' . "\n"
			. $this->close_box();

		return array(
			'title'       => __('Page heading with breadcrumbs', 'kayce-custom-archive-sections'),
			'description' => __('Breadcrumbs above the page title, with a rule underneath. Use the after the header position. Best on themes that do not print the title themselves, or you will see it twice.', 'kayce-custom-archive-sections'),
			'keywords'    => array('heading', 'title', 'breadcrumbs', 'page'),
			'content'     => $content,
		);
	}

	/**
	 * Page heading on a tinted band, with room for a standfirst.
	 *
	 * @return array
	 */
	private function page_heading_band()
	{
		$content = '<!-- wp:group {"style":{"color":{"background":"#f0f4f8","text":"#1e1e1e"},"spacing":{"padding":{"top":"3rem","bottom":"3rem","left":"1.5rem","right":"1.5rem"}}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group has-text-color has-background" style="color:#1e1e1e;background-color:#f0f4f8;padding-top:3rem;padding-right:1.5rem;padding-bottom:3rem;padding-left:1.5rem">' . "\n"
			. '<!-- wp:post-title {"textAlign":"center"} /-->' . "\n"
			. $this->paragraph(esc_html__('One line under the title saying what the page is for. Delete this if the title says enough on its own.', 'kayce-custom-archive-sections'), 'center')
			. $this->close_box();

		return array(
			'title'       => __('Page heading band', 'kayce-custom-archive-sections'),
			'description' => __('The page title centred on a tinted band with a line underneath. A hero strip for pages whose theme heading looks bare. Hide the theme title first, or it will appear twice.', 'kayce-custom-archive-sections'),
			'keywords'    => array('heading', 'title', 'hero', 'band', 'page'),
			'content'     => $content,
		);
	}

	/**
	 * Archive heading: breadcrumbs, the archive title, and a description.
	 *
	 * core/query-title reads the main query rather than block context, so it
	 * prints "Category: News", "Search results for: ..." and so on by itself.
	 *
	 * @return array
	 */
	private function archive_heading()
	{
		$content = '<!-- wp:group {"style":{"spacing":{"padding":{"top":"1rem","bottom":"1.5rem"}},"border":{"bottom":{"width":"1px"}}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group" style="border-bottom-width:1px;padding-top:1rem;padding-bottom:1.5rem">' . "\n"
			. '<!-- wp:breadcrumbs /-->' . "\n"
			. '<!-- wp:query-title {"type":"archive","level":2} /-->' . "\n"
			. $this->paragraph(esc_html__('A sentence about this archive. Readers who arrive from search often land here first, so tell them what the list below covers.', 'kayce-custom-archive-sections'))
			. $this->close_box();

		return array(
			'title'       => __('Archive heading with breadcrumbs', 'kayce-custom-archive-sections'),
			'description' => __('Breadcrumbs, the archive title and a short description. The title fills itself in, for example Category: News. Use it above the posts.', 'kayce-custom-archive-sections'),
			'keywords'    => array('heading', 'archive', 'breadcrumbs', 'category', 'title'),
			'content'     => $content,
		);
	}

	/**
	 * Newsletter sign up with a working email field.
	 *
	 * This is a real form, so it needs somewhere to post to. The action is a
	 * placeholder and the HTML carries a comment saying so, visible the moment
	 * anyone opens the block to edit it. Every mailing list service gives you
	 * the URL to paste in.
	 *
	 * Styling is inline rather than a stylesheet, because a pattern cannot rely
	 * on the plugin's own CSS being loaded in whatever context it is dropped
	 * into, and currentColor keeps the field border legible on any theme.
	 *
	 * Note for non-administrators: form, input and button are stripped by
	 * wp_kses on save for users without the unfiltered_html capability.
	 *
	 * @return array
	 */
	private function newsletter_form()
	{
		$label  = esc_html__('Email address', 'kayce-custom-archive-sections');
		$place  = esc_attr__('you@example.com', 'kayce-custom-archive-sections');
		$button = esc_html__('Subscribe', 'kayce-custom-archive-sections');
		$hidden = 'position:absolute;width:1px;height:1px;margin:-1px;padding:0;overflow:hidden;white-space:nowrap;border:0';

		$form = '<!-- wp:html -->' . "\n"
			. '<!-- Replace the action below with the form URL from your mailing list provider. -->' . "\n"
			. '<form class="kcas-subscribe" action="https://example.com/subscribe" method="post" style="display:flex;gap:0.5rem;flex-wrap:wrap;align-items:center;justify-content:center">' . "\n"
			. '<label for="kcas-subscribe-email" style="' . $hidden . '">' . $label . '</label>' . "\n"
			. '<input id="kcas-subscribe-email" type="email" name="email" required placeholder="' . $place . '" style="flex:1 1 14rem;max-width:22rem;padding:0.65rem 0.8rem;border:1px solid #767676;border-radius:6px;font:inherit;color:inherit;background:transparent" />' . "\n"
			. '<button type="submit" style="padding:0.65rem 1.25rem;border:0;border-radius:6px;background:#1e1e1e;color:#fff;font:inherit;cursor:pointer">' . $button . '</button>' . "\n"
			. '</form>' . "\n"
			. '<!-- /wp:html -->' . "\n";

		$content = $this->open_box()
			. $this->heading(esc_html__('Get the next one by email', 'kayce-custom-archive-sections'), 3, 'center')
			. $this->paragraph(esc_html__('One email per post, nothing else, and unsubscribing takes one click.', 'kayce-custom-archive-sections'), 'center')
			. $form
			. $this->close_box();

		return array(
			'title'       => __('Newsletter sign up with email field', 'kayce-custom-archive-sections'),
			'description' => __('A real sign up form with an email field. Point the HTML block\'s action at your mailing list provider before publishing. Needs an administrator account: WordPress strips form fields when anyone else saves.', 'kayce-custom-archive-sections'),
			'keywords'    => array('newsletter', 'subscribe', 'email', 'form', 'input'),
			'content'     => $content,
		);
	}

	/**
	 * Banner with space for a background image.
	 *
	 * A cover block with an overlay colour and no image, so it is valid and
	 * readable straight away. Adding a background image is one click in the
	 * block toolbar, and the overlay keeps the text legible once you do.
	 *
	 * @return array
	 */
	private function image_banner()
	{
		$content = '<!-- wp:cover {"customOverlayColor":"#1e1e1e","isUserOverlayColor":true,"dimRatio":100,"minHeight":320,"style":{"border":{"radius":"8px"}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-cover" style="border-radius:8px;min-height:320px">'
			. '<span aria-hidden="true" class="wp-block-cover__background has-background-dim-100 has-background-dim" style="background-color:#1e1e1e"></span>' . "\n"
			. '<div class="wp-block-cover__inner-container">' . "\n"
			. '<!-- wp:heading {"textAlign":"center","level":2,"style":{"color":{"text":"#ffffff"}}} -->' . "\n"
			. '<h2 class="wp-block-heading has-text-align-center has-text-color" style="color:#ffffff">' . esc_html__('Something worth announcing', 'kayce-custom-archive-sections') . '</h2>' . "\n"
			. '<!-- /wp:heading -->' . "\n"
			. '<!-- wp:paragraph {"align":"center","style":{"color":{"text":"#ffffff"}}} -->' . "\n"
			. '<p class="has-text-align-center has-text-color" style="color:#ffffff">' . esc_html__('Add a background image from the toolbar, then write your own line here.', 'kayce-custom-archive-sections') . '</p>' . "\n"
			. '<!-- /wp:paragraph -->' . "\n"
			. $this->centred_button(esc_html__('Find out more', 'kayce-custom-archive-sections'), '#ffffff', '#1e1e1e')
			. '</div>' . "\n"
			. '</div>' . "\n"
			. '<!-- /wp:cover -->';

		return array(
			'title'       => __('Image banner', 'kayce-custom-archive-sections'),
			'description' => __('A full width banner ready for a background image, with a heading and a button over it. Works as it is until you add the picture.', 'kayce-custom-archive-sections'),
			'keywords'    => array('banner', 'cover', 'image', 'hero'),
			'content'     => $content,
		);
	}

	/**
	 * Split banner: a message on one side, a button on the other.
	 *
	 * @return array
	 */
	private function split_banner()
	{
		$content = '<!-- wp:group {"style":{"color":{"background":"#f0f4f8","text":"#1e1e1e"},"spacing":{"padding":{"top":"1.75rem","bottom":"1.75rem","left":"1.5rem","right":"1.5rem"}},"border":{"radius":"8px"}},"layout":{"type":"constrained"}} -->' . "\n"
			. '<div class="wp-block-group has-text-color has-background" style="color:#1e1e1e;background-color:#f0f4f8;border-radius:8px;padding-top:1.75rem;padding-right:1.5rem;padding-bottom:1.75rem;padding-left:1.5rem">' . "\n"
			. '<!-- wp:columns {"verticalAlignment":"center"} -->' . "\n"
			. '<div class="wp-block-columns are-vertically-aligned-center">' . "\n"
			. '<!-- wp:column {"verticalAlignment":"center","width":"65%"} -->' . "\n"
			. '<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:65%">' . "\n"
			. $this->heading(esc_html__('Free delivery over 5000 rupees', 'kayce-custom-archive-sections'), 3)
			. $this->paragraph(esc_html__('One line of detail, small print or a deadline goes here.', 'kayce-custom-archive-sections'))
			. '</div>' . "\n"
			. '<!-- /wp:column -->' . "\n"
			. '<!-- wp:column {"verticalAlignment":"center","width":"35%"} -->' . "\n"
			. '<div class="wp-block-column is-vertically-aligned-center" style="flex-basis:35%">' . "\n"
			. $this->centred_button(esc_html__('Start shopping', 'kayce-custom-archive-sections'))
			. '</div>' . "\n"
			. '<!-- /wp:column -->' . "\n"
			. '</div>' . "\n"
			. '<!-- /wp:columns -->' . "\n"
			. $this->close_box();

		return array(
			'title'       => __('Split banner', 'kayce-custom-archive-sections'),
			'description' => __('A message beside a button on a tinted band. Shorter than the promotional banner, so it suits the top of a shop or category page.', 'kayce-custom-archive-sections'),
			'keywords'    => array('banner', 'split', 'offer', 'delivery'),
			'content'     => $content,
		);
	}

}
