<?php

/**
 * Plugin Name:       Kayce Sections: Add Content to Category, Shop & Archive Pages
 * Plugin URI:        https://wpkayce.io/plugins/kayce-custom-archive-sections/
 * Description:       Add banners, sign-up forms and other content before, between or after the posts on category, blog, tag, search and WooCommerce archive pages. Build sections with the block editor or Elementor.
 * Version:           2.6.1
 * Author:            wpkayce
 * Author URI:        https://wpkayce.io
 * Text Domain:       kayce-custom-archive-sections
 * Domain Path:       /languages
 * License:           GPL-2.0+
 * License URI:       https://www.gnu.org/licenses/gpl-2.0.html
 * Requires at least: 6.0
 * Requires PHP:      7.4
 *
 * @package Kayce_Custom_Archive_Sections
 */

if (! defined('ABSPATH')) {
	exit;
}

define('KCAS_PLUGIN_VERSION', '2.6.1');
define('KCAS_PLUGIN_FILE', __FILE__);
define('KCAS_PLUGIN_DIR', plugin_dir_path(__FILE__));
define('KCAS_PLUGIN_URL', plugin_dir_url(__FILE__));

/**
 * Flush rewrite rules on activation so the CPT is immediately available.
 */
function kcas_activate()
{
	require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-cpt.php';
	$cpt = new KCAS_CPT('kcas_section');
	$cpt->register_archive_section_cpt();
	flush_rewrite_rules();

	// Flag to show the welcome admin notice on first activation.
	set_transient('kcas_activation_notice', true, 30);
}
register_activation_hook(__FILE__, 'kcas_activate');

/**
 * Show a one-time welcome notice after plugin activation.
 */
function kcas_activation_notice()
{
	if (! get_transient('kcas_activation_notice') || ! current_user_can('edit_posts')) {
		return;
	}
	delete_transient('kcas_activation_notice');

	$add_new_url = admin_url('post-new.php?post_type=kcas_section');
	?>
	<div class="notice notice-success is-dismissible">
		<p>
			<strong><?php esc_html_e('Kayce Sections is active!', 'kayce-custom-archive-sections'); ?></strong>
			<?php esc_html_e('Ready to add content to your archive pages.', 'kayce-custom-archive-sections'); ?>
			&nbsp;<a href="<?php echo esc_url($add_new_url); ?>" class="button button-primary button-small">
				<?php esc_html_e('Create your first section →', 'kayce-custom-archive-sections'); ?>
			</a>
		</p>
	</div>
	<?php
}
add_action('admin_notices', 'kcas_activation_notice');

/**
 * Links on the Plugins screen.
 *
 * @param string[] $links Existing links.
 * @return string[]
 */
function kcas_action_links($links)
{
	$extra = array(
		'<a href="' . esc_url(admin_url('edit.php?post_type=kcas_section')) . '">' . esc_html__('Sections', 'kayce-custom-archive-sections') . '</a>',
		'<a href="' . esc_url(admin_url('edit.php?post_type=kcas_section&page=kcas-settings')) . '">' . esc_html__('Settings', 'kayce-custom-archive-sections') . '</a>',
	);
	return array_merge($extra, $links);
}
add_filter('plugin_action_links_' . plugin_basename(__FILE__), 'kcas_action_links');

/**
 * Documentation and support links under the plugin's description.
 *
 * @param string[] $links Existing links.
 * @param string   $file  Plugin file.
 * @return string[]
 */
function kcas_row_meta($links, $file)
{
	if (plugin_basename(__FILE__) !== $file) {
		return $links;
	}
	$links[] = '<a href="https://wpkayce.io/docs/kayce-custom-archive-sections/" target="_blank" rel="noopener noreferrer">' . esc_html__('Documentation', 'kayce-custom-archive-sections') . '</a>';
	$links[] = '<a href="https://wpkayce.io/support/?plugin=kayce-custom-archive-sections" target="_blank" rel="noopener noreferrer">' . esc_html__('Support', 'kayce-custom-archive-sections') . '</a>';
	return $links;
}
add_filter('plugin_row_meta', 'kcas_row_meta', 10, 2);

/**
 * Flush rewrite rules on deactivation for a clean slate.
 */
function kcas_deactivate()
{
	if (class_exists('KCAS_Cache')) {
		KCAS_Cache::bust_all();
	}
	flush_rewrite_rules();
}
register_deactivation_hook(__FILE__, 'kcas_deactivate');

/**
 * Bootstrap the plugin on plugins_loaded so all dependencies are available.
 */
function kcas_run_plugin()
{
	require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-plugin.php';
	new KCAS_Plugin();
}
add_action('plugins_loaded', 'kcas_run_plugin');
