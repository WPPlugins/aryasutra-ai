<?php
if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$aryasutra_settings = get_option( 'aryasutra_settings', array() );
if ( is_array( $aryasutra_settings ) && ! empty( $aryasutra_settings['preserve_data_uninstall'] ) ) {
	return;
}

delete_option( 'aryasutra_settings' );
delete_option( 'aryasutra_mcp_history' );
delete_option( 'aryasutra_usage_logs' );

global $wpdb;
if ( is_object( $wpdb ) ) {
	$aryasutra_like_t = $wpdb->esc_like( '_transient_aryasutra_rl_' ) . '%';
	$aryasutra_like_x = $wpdb->esc_like( '_transient_timeout_aryasutra_rl_' ) . '%';
	// phpcs:ignore WordPress.DB.DirectDatabaseQuery.DirectQuery, WordPress.DB.DirectDatabaseQuery.NoCaching -- Removing plugin-owned rate-limit transients on uninstall.
	$wpdb->query( $wpdb->prepare( "DELETE FROM {$wpdb->options} WHERE option_name LIKE %s OR option_name LIKE %s", $aryasutra_like_t, $aryasutra_like_x ) );
}
