<?php

/**
 * Uninstall routine for Kayce Custom Archive Sections.
 *
 * Removes all CPT posts and their post meta when the plugin is deleted.
 * This file is executed automatically by WordPress on plugin deletion.
 *
 * @package Kayce_Custom_Archive_Sections
 */

// Safety check: only run when WordPress calls this file directly.
if (! defined('WP_UNINSTALL_PLUGIN')) {
	exit;
}

// Fetch all kcas_section post IDs via the WP API (no direct DB query needed).
$kcas_post_ids = get_posts(
	array(
		'post_type'      => 'kcas_section',
		'post_status'    => array_keys(get_post_stati()),
		'posts_per_page' => -1,
		'fields'         => 'ids',
		'no_found_rows'  => true,
	)
);

foreach ($kcas_post_ids as $kcas_post_id) {
	wp_delete_post((int) $kcas_post_id, true); // true = force delete, skip trash.
}

// Remove any leftover cache version options.
$kcas_locations = array(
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

foreach ($kcas_locations as $kcas_location) {
	delete_option('kcas_cache_v_' . $kcas_location);
}

delete_option('kcas_cache_expiry_hours');

// v2.5.0 — install date and review-request state.
delete_option('kcas_review');

// Cached section lists use hashed names, so they can only be found by prefix.
global $wpdb;
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- one-off cleanup on uninstall.
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like('_transient_kcas_') . '%',
		$wpdb->esc_like('_transient_timeout_kcas_') . '%'
	)
);
