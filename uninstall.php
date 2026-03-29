<?php
/**
 * Uninstall routine.
 *
 * @package WSD
 */

if ( ! defined( 'WP_UNINSTALL_PLUGIN' ) ) {
	exit;
}

$options = array(
	'wsd_enable_digest',
	'wsd_frequency',
	'wsd_day_of_week',
	'wsd_recipient_email',
	'wsd_last_activity_status',
	'wsd_next_run',
);

foreach ( $options as $option ) {
	delete_option( $option );
}

if ( function_exists( 'as_unschedule_all_actions' ) ) {
	as_unschedule_all_actions( 'wsd_generate_digest_event' );
}

wp_clear_scheduled_hook( 'wsd_generate_digest_event' );
