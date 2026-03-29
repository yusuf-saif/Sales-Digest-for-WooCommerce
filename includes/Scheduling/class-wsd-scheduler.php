<?php
namespace WSD\Scheduling;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Digest scheduler.
 */
class WSD_Scheduler {

	/**
	 * Scheduler hook name.
	 */
	const HOOK_NAME = 'wsd_generate_digest_event';

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_action( 'woocommerce_update_options_sales_digest', array( $this, 'handle_settings_update' ) );
		add_action( self::HOOK_NAME, array( $this, 'execute_digest' ) );
	}

	/**
	 * Handle settings updates.
	 *
	 * @return void
	 */
	public function handle_settings_update() {
		self::reschedule();
	}

	/**
	 * Clear all jobs and schedule the next one if enabled.
	 *
	 * @return void
	 */
	public static function reschedule() {
		self::clear_scheduled_jobs();

		if ( 'yes' !== get_option( 'wsd_enable_digest', 'no' ) ) {
			\WSD\WSD_Bootstrap::log( __( 'Digest disabled. No jobs scheduled.', 'woocommerce-sales-digest' ), 'info', 'info' );
			return;
		}

		self::schedule_next_job();
	}

	/**
	 * Remove all pending jobs.
	 *
	 * @return void
	 */
	public static function clear_scheduled_jobs() {
		if ( function_exists( 'as_unschedule_all_actions' ) ) {
			as_unschedule_all_actions( self::HOOK_NAME );
		}

		wp_clear_scheduled_hook( self::HOOK_NAME );
		delete_option( 'wsd_next_run' );

		\WSD\WSD_Bootstrap::log( __( 'Cleared existing scheduler jobs.', 'woocommerce-sales-digest' ), 'info', 'info' );
	}

	/**
	 * Schedule the next single run.
	 *
	 * @return void
	 */
	public static function schedule_next_job() {
		$timestamp = self::get_next_run_timestamp();

		if ( ! $timestamp ) {
			\WSD\WSD_Bootstrap::log( __( 'Unable to calculate the next digest schedule.', 'woocommerce-sales-digest' ), 'error', 'error' );
			return;
		}

		update_option( 'wsd_next_run', $timestamp );

		if ( function_exists( 'as_schedule_single_action' ) ) {
			if ( ! function_exists( 'as_next_scheduled_action' ) || false === as_next_scheduled_action( self::HOOK_NAME ) ) {
				as_schedule_single_action( $timestamp, self::HOOK_NAME, array(), 'wsd_digest' );
			}
			\WSD\WSD_Bootstrap::log(
				sprintf( __( 'Scheduled next digest with Action Scheduler for %s.', 'woocommerce-sales-digest' ), wp_date( 'Y-m-d H:i:s', $timestamp ) ),
				'info',
				'info'
			);
			return;
		}

		if ( ! wp_next_scheduled( self::HOOK_NAME ) ) {
			wp_schedule_single_event( $timestamp, self::HOOK_NAME );
		}

		\WSD\WSD_Bootstrap::log(
			sprintf( __( 'Scheduled next digest with WP-Cron for %s.', 'woocommerce-sales-digest' ), wp_date( 'Y-m-d H:i:s', $timestamp ) ),
			'info',
			'info'
		);
	}

	/**
	 * Execute and reschedule the digest.
	 *
	 * @return void
	 */
	public function execute_digest() {
		\WSD\WSD_Bootstrap::log( __( 'Scheduler triggered automated digest execution.', 'woocommerce-sales-digest' ), 'info', 'info' );

		try {
			\WSD\Reports\WSD_Report_Generator::generate_and_send_digest( false );
			\WSD\WSD_Bootstrap::log( __( 'Automated digest executed successfully.', 'woocommerce-sales-digest' ), 'notice', 'success' );
		} catch ( \Exception $exception ) {
			\WSD\WSD_Bootstrap::log( sprintf( __( 'Automated digest execution failed: %s', 'woocommerce-sales-digest' ), $exception->getMessage() ), 'error', 'error' );
		}

		if ( 'yes' === get_option( 'wsd_enable_digest', 'no' ) ) {
			self::schedule_next_job();
		}
	}

	/**
	 * Calculate the next run timestamp in the site timezone.
	 *
	 * @return int
	 */
	private static function get_next_run_timestamp() {
		$timezone  = wp_timezone();
		$now       = new \DateTimeImmutable( 'now', $timezone );
		$frequency = get_option( 'wsd_frequency', 'weekly' );

		if ( 'monthly' === $frequency ) {
			$target = $now->setTime( 8, 0, 0 )->modify( 'first day of next month' );
			if ( $target <= $now ) {
				$target = $target->modify( 'first day of next month' );
			}
		} else {
			$selected_day = absint( get_option( 'wsd_day_of_week', '1' ) );
			$current_day  = (int) $now->format( 'w' );
			$days_ahead   = ( $selected_day - $current_day + 7 ) % 7;
			$target       = $now->setTime( 8, 0, 0 );

			if ( 0 === $days_ahead && $target <= $now ) {
				$days_ahead = 7;
			}

			if ( $days_ahead > 0 ) {
				$target = $target->modify( '+' . $days_ahead . ' days' );
			}
		}

		return $target->getTimestamp();
	}
}
