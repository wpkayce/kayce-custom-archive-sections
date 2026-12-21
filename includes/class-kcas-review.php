<?php

/**
 * Review request for Kayce Custom Archive Sections.
 *
 * Asks, once, whether the person would leave a review, and then gets out of the
 * way. The rules it follows are deliberately strict, because a plugin that nags
 * is worse than a plugin with no reviews:
 *
 *  - Only on this plugin's own admin screens, never across wp-admin.
 *  - Only after the plugin has been installed for a fortnight, so there has
 *    been time to form an opinion.
 *  - Only once at least one section is published, so there is something to have
 *    an opinion about.
 *  - Only for users who could act on it.
 *  - "Not now" hides it for a month. "Don't ask again" and following the review
 *    link both hide it for good.
 *
 * @package Kayce_Custom_Archive_Sections
 */

if (! defined('ABSPATH')) {
	exit;
}

/**
 * Class KCAS_Review
 */
class KCAS_Review
{

	/** Option holding the install timestamp and the dismissal state. */
	const OPTION = 'kcas_review';

	/** Days the plugin must have been installed before asking. */
	const DELAY_DAYS = 14;

	/** Days "Not now" hides the request for. */
	const SNOOZE_DAYS = 30;

	/** Where the review is left. */
	const REVIEW_URL = 'https://wordpress.org/support/plugin/kayce-custom-archive-sections/reviews/#new-post';

	/** @var string Section post type slug. */
	private $post_type;

	/**
	 * @param string $post_type Section post type slug.
	 */
	public function __construct($post_type)
	{
		$this->post_type = $post_type;

		if (! is_admin()) {
			return;
		}

		add_action('admin_init', array($this, 'record_install_time'));
		add_action('admin_notices', array($this, 'maybe_render'));
		add_action('admin_post_kcas_review_action', array($this, 'handle_action'));
	}

	/**
	 * Remember when the plugin was first seen in wp-admin.
	 *
	 * Recorded here rather than on the activation hook so that sites which
	 * already had the plugin before this version still get a sensible starting
	 * point instead of being asked the moment they update.
	 */
	public function record_install_time()
	{
		$state = $this->get_state();

		if (empty($state['installed'])) {
			$state['installed'] = time();
			$this->save_state($state);
		}
	}

	/**
	 * Render the request when every condition is met.
	 */
	public function maybe_render()
	{
		if (! $this->should_ask()) {
			return;
		}

		$review_link  = $this->action_url('review');
		$later_link   = $this->action_url('later');
		$dismiss_link = $this->action_url('dismiss');
		?>
		<div class="notice notice-info kcas-review-notice">
			<p>
				<strong><?php esc_html_e('Enjoying Kayce Sections?', 'kayce-custom-archive-sections'); ?></strong>
				<?php esc_html_e('A quick review on WordPress.org helps other people find the plugin, and tells me what to build next. It takes a minute.', 'kayce-custom-archive-sections'); ?>
			</p>
			<p>
				<a href="<?php echo esc_url($review_link); ?>" class="button button-primary" target="_blank" rel="noopener noreferrer">
					<?php esc_html_e('Leave a review', 'kayce-custom-archive-sections'); ?>
				</a>
				<a href="<?php echo esc_url($later_link); ?>" class="button">
					<?php esc_html_e('Not now', 'kayce-custom-archive-sections'); ?>
				</a>
				<a href="<?php echo esc_url($dismiss_link); ?>" class="button-link">
					<?php esc_html_e('Don&rsquo;t ask again', 'kayce-custom-archive-sections'); ?>
				</a>
			</p>
		</div>
		<?php
	}

	/**
	 * Handle the three buttons.
	 */
	public function handle_action()
	{
		$mode = isset($_GET['mode']) ? sanitize_key(wp_unslash($_GET['mode'])) : '';

		if (! in_array($mode, array('review', 'later', 'dismiss'), true)) {
			wp_safe_redirect($this->return_url());
			exit;
		}

		check_admin_referer('kcas_review_' . $mode);

		if (! $this->user_can_act()) {
			wp_safe_redirect($this->return_url());
			exit;
		}

		$state = $this->get_state();

		if ('later' === $mode) {
			$state['snooze_until'] = time() + (self::SNOOZE_DAYS * DAY_IN_SECONDS);
			$this->save_state($state);
			wp_safe_redirect($this->return_url());
			exit;
		}

		// Both "Leave a review" and "Don't ask again" end the request for good.
		// Someone who followed the link should not be asked again whether or not
		// they actually went through with it; asking twice is the thing this is
		// trying to avoid.
		$state['dismissed'] = 1;
		$this->save_state($state);

		if ('review' === $mode) {
			// Off-site, so wp_safe_redirect() would refuse it.
			wp_redirect(self::REVIEW_URL); // phpcs:ignore WordPress.Security.SafeRedirect.wp_redirect_wp_redirect -- a fixed WordPress.org URL, not user input
			exit;
		}

		wp_safe_redirect($this->return_url());
		exit;
	}

	// -------------------------------------------------------------------------
	// Conditions
	// -------------------------------------------------------------------------

	/**
	 * Whether the request should be shown on this request.
	 *
	 * @return bool
	 */
	private function should_ask()
	{
		if (! $this->user_can_act() || ! $this->is_plugin_screen()) {
			return false;
		}

		$state = $this->get_state();

		if (! empty($state['dismissed'])) {
			return false;
		}

		if (! empty($state['snooze_until']) && time() < (int) $state['snooze_until']) {
			return false;
		}

		$installed = isset($state['installed']) ? (int) $state['installed'] : 0;

		if (! $installed || (time() - $installed) < (self::DELAY_DAYS * DAY_IN_SECONDS)) {
			return false;
		}

		// Nothing published means the plugin has not actually been used yet.
		$counts = wp_count_posts($this->post_type);

		if (empty($counts->publish)) {
			return false;
		}

		/**
		 * Filter whether the review request may be shown.
		 *
		 * Returning false switches it off entirely, which is the supported way
		 * for a site to suppress it without touching the option.
		 *
		 * @param bool $show
		 */
		return (bool) apply_filters('kcas_show_review_request', true);
	}

	/**
	 * Whether the current screen belongs to this plugin.
	 *
	 * @return bool
	 */
	private function is_plugin_screen()
	{
		if (! function_exists('get_current_screen')) {
			return false;
		}

		$screen = get_current_screen();

		if (! $screen) {
			return false;
		}

		return isset($screen->post_type) && $screen->post_type === $this->post_type;
	}

	/**
	 * Whether the current user is someone worth asking.
	 *
	 * @return bool
	 */
	private function user_can_act()
	{
		$post_type = get_post_type_object($this->post_type);

		if ($post_type && isset($post_type->cap->edit_posts)) {
			return current_user_can($post_type->cap->edit_posts);
		}

		return current_user_can('edit_posts');
	}

	// -------------------------------------------------------------------------
	// Helpers
	// -------------------------------------------------------------------------

	/**
	 * Build a nonced URL for one of the buttons.
	 *
	 * @param string $mode 'review', 'later' or 'dismiss'.
	 * @return string
	 */
	private function action_url($mode)
	{
		return wp_nonce_url(
			add_query_arg(
				array(
					'action' => 'kcas_review_action',
					'mode'   => $mode,
				),
				admin_url('admin-post.php')
			),
			'kcas_review_' . $mode
		);
	}

	/**
	 * Where to send the browser after a button is used.
	 *
	 * @return string
	 */
	private function return_url()
	{
		$referer = wp_get_referer();

		return $referer ? $referer : admin_url('edit.php?post_type=' . $this->post_type);
	}

	/**
	 * Read the stored state.
	 *
	 * @return array
	 */
	private function get_state()
	{
		$state = get_option(self::OPTION, array());

		return is_array($state) ? $state : array();
	}

	/**
	 * Write the stored state.
	 *
	 * @param array $state
	 */
	private function save_state($state)
	{
		update_option(self::OPTION, $state, false);
	}
}
