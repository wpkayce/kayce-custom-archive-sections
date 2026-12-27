<?php
/**
 * Main plugin class for Kayce Custom Archive Sections.
 *
 * @package Kayce_Custom_Archive_Sections
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Class KCAS_Plugin
 */
class KCAS_Plugin {

	/** Custom post type slug. @var string */
	const POST_TYPE = 'kcas_section';

	/** Meta key: display location. @var string */
	const META_LOCATION = '_kcas_location';

	/** Meta key: display position (before/after). @var string */
	const META_POSITION = '_kcas_position';

	/** Meta key: active toggle (1 = active, 0 = inactive). @var string */
	const META_ACTIVE = '_kcas_active';

	/** Meta key: login-state visibility. @var string */
	const META_VISIBILITY = '_kcas_visibility';

	/** Meta key: specific category IDs (serialised array). @var string */
	const META_CATEGORIES = '_kcas_categories';

	/**
	 * Constructor — load files and bootstrap components.
	 *
	 * Note: translations are loaded automatically by WordPress when the plugin
	 * is hosted on WordPress.org (since WP 4.6). No manual textdomain call needed.
	 */
	public function __construct() {
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-cpt.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-cache.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-admin.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-frontend.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-settings.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-block.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-preview.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-review.php';
		require_once KCAS_PLUGIN_DIR . 'includes/class-kcas-patterns.php';

		new KCAS_CPT( self::POST_TYPE );
		new KCAS_Settings( self::POST_TYPE );

		new KCAS_Cache(
			self::POST_TYPE,
			self::META_LOCATION,
			self::META_POSITION
		);

		new KCAS_Admin(
			self::POST_TYPE,
			self::META_LOCATION,
			self::META_POSITION,
			self::META_ACTIVE,
			self::META_VISIBILITY,
			self::META_CATEGORIES
		);

		$frontend = new KCAS_Frontend(
			self::POST_TYPE,
			self::META_LOCATION,
			self::META_POSITION,
			self::META_ACTIVE,
			self::META_VISIBILITY,
			self::META_CATEGORIES
		);

		// The block renders through the frontend instance so that embedding a
		// section with the block and with [kcas_section] cannot diverge.
		new KCAS_Block( $frontend, self::POST_TYPE );

		new KCAS_Preview( self::POST_TYPE );

		new KCAS_Review( self::POST_TYPE );

		// Ready made starting points, shown in the editor when a section is
		// created or edited. Registration only, so it costs nothing on the
		// front end beyond the array itself.
		new KCAS_Patterns( self::POST_TYPE );
	}

}
