<?php
/**
 * Remove plugin data on uninstall.
 *
 * @package ExpertsGrowSpeedBoost
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

delete_option( 'egsb_settings' );
delete_option( 'egsb_psi_settings' );
delete_option( 'egsb_psi_history' );

global $wpdb;
// Remove cached PageSpeed results (transients created by this plugin).
// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching
$wpdb->query(
	$wpdb->prepare(
		"DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s",
		$wpdb->esc_like( '_transient_egsb_psi_' ) . '%',
		$wpdb->esc_like( '_transient_timeout_egsb_psi_' ) . '%'
	)
);
