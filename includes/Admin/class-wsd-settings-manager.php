<?php
namespace WSD\Admin;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * WooCommerce settings manager.
 */
class WSD_Settings_Manager {

	/**
	 * Constructor.
	 */
	public function __construct() {
		add_filter( 'woocommerce_get_settings_pages', array( $this, 'add_settings_page' ) );
		add_action( 'admin_init', array( $this, 'handle_manual_digest_trigger' ) );
		add_action( 'admin_notices', array( $this, 'display_admin_notices' ) );
	}

	/**
	 * Add settings page.
	 *
	 * @param array $settings Existing WooCommerce settings pages.
	 * @return array
	 */
	public function add_settings_page( $settings ) {
		$settings[] = new class extends \WC_Settings_Page {

			/**
			 * Constructor.
			 */
			public function __construct() {
				$this->id    = 'sales_digest';
				$this->label = __( 'Sales Digest', 'woocommerce-sales-digest' );
				parent::__construct();
			}

			/**
			 * Settings fields.
			 *
			 * @return array
			 */
			public function get_settings() {
				$settings = array(
					array(
						'name' => __( 'Sales Digest for WooCommerce', 'woocommerce-sales-digest' ),
						'type' => 'title',
						'desc' => __( 'Configure your automated WooCommerce sales digest emails.', 'woocommerce-sales-digest' ),
						'id'   => 'wsd_settings_title',
					),
					array(
						'name'    => __( 'Enable Digest', 'woocommerce-sales-digest' ),
						'desc'    => __( 'Enable automated digest emails.', 'woocommerce-sales-digest' ),
						'id'      => 'wsd_enable_digest',
						'type'    => 'checkbox',
						'default' => 'no',
					),
					array(
						'name'    => __( 'Frequency', 'woocommerce-sales-digest' ),
						'desc'    => __( 'How often should the digest run?', 'woocommerce-sales-digest' ),
						'id'      => 'wsd_frequency',
						'type'    => 'select',
						'options' => array(
							'weekly'  => __( 'Weekly', 'woocommerce-sales-digest' ),
							'monthly' => __( 'Monthly', 'woocommerce-sales-digest' ),
						),
						'default' => 'weekly',
					),
					array(
						'name'    => __( 'Day of Week', 'woocommerce-sales-digest' ),
						'desc'    => __( 'Which day should the weekly digest run?', 'woocommerce-sales-digest' ),
						'id'      => 'wsd_day_of_week',
						'type'    => 'select',
						'options' => array(
							'1' => __( 'Monday', 'woocommerce-sales-digest' ),
							'2' => __( 'Tuesday', 'woocommerce-sales-digest' ),
							'3' => __( 'Wednesday', 'woocommerce-sales-digest' ),
							'4' => __( 'Thursday', 'woocommerce-sales-digest' ),
							'5' => __( 'Friday', 'woocommerce-sales-digest' ),
							'6' => __( 'Saturday', 'woocommerce-sales-digest' ),
							'0' => __( 'Sunday', 'woocommerce-sales-digest' ),
						),
						'default' => '1',
					),
					array(
						'name'     => __( 'Recipient Email', 'woocommerce-sales-digest' ),
						'desc_tip' => __( 'Email address that will receive the report.', 'woocommerce-sales-digest' ),
						'id'       => 'wsd_recipient_email',
						'type'     => 'email',
						'default'  => get_option( 'admin_email' ),
					),
					array(
						'type' => 'sectionend',
						'id'   => 'wsd_settings_end',
					),
				);

				return apply_filters( 'wsd_settings', $settings );
			}

			/**
			 * Save settings.
			 *
			 * @return void
			 */
			public function save() {
				parent::save();

				$email = sanitize_email( (string) get_option( 'wsd_recipient_email', get_option( 'admin_email' ) ) );
				if ( ! is_email( $email ) ) {
					$email = sanitize_email( (string) get_option( 'admin_email' ) );
				}
				update_option( 'wsd_recipient_email', $email );

				$frequency = get_option( 'wsd_frequency', 'weekly' );
				if ( ! in_array( $frequency, array( 'weekly', 'monthly' ), true ) ) {
					update_option( 'wsd_frequency', 'weekly' );
				}

				$day_of_week = absint( get_option( 'wsd_day_of_week', '1' ) );
				if ( $day_of_week > 6 ) {
					$day_of_week = 1;
				}
				update_option( 'wsd_day_of_week', (string) $day_of_week );
			}

			/**
			 * Output settings page.
			 *
			 * @return void
			 */
			public function output() {
				parent::output();

				$nonce_url     = wp_nonce_url( admin_url( 'admin.php?page=wc-settings&tab=sales_digest&wsd_action=send_test' ), 'wsd_send_test_email' );
				$last_activity = get_option( 'wsd_last_activity_status', array() );
				$next_run      = absint( get_option( 'wsd_next_run', 0 ) );

				echo '<h2>' . esc_html__( 'System Info & Actions', 'woocommerce-sales-digest' ) . '</h2>';

				if ( ! empty( $last_activity ) ) {
					$time_str = wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), absint( $last_activity['time'] ) );
					echo '<div class="notice notice-' . esc_attr( $last_activity['level'] ) . ' inline" style="margin-left:0; margin-bottom:1em;"><p>';
					echo '<strong>' . esc_html__( 'Last Activity:', 'woocommerce-sales-digest' ) . '</strong> ' . esc_html( $time_str ) . ' - ' . esc_html( $last_activity['message'] );
					echo '</p></div>';
				}

				if ( $next_run ) {
					echo '<p><strong>' . esc_html__( 'Next Scheduled Run:', 'woocommerce-sales-digest' ) . '</strong> ' . esc_html( wp_date( get_option( 'date_format' ) . ' ' . get_option( 'time_format' ), $next_run ) ) . '</p>';
				}

				echo '<p><a href="' . esc_url( $nonce_url ) . '" class="button button-primary">' . esc_html__( 'Send Test Email', 'woocommerce-sales-digest' ) . '</a></p>';
			}
		};

		return $settings;
	}

	/**
	 * Handle manual email trigger.
	 *
	 * @return void
	 */
	public function handle_manual_digest_trigger() {
		if ( ! isset( $_GET['wsd_action'], $_GET['tab'] ) ) {
			return;
		}

		if ( 'send_test' !== sanitize_key( wp_unslash( $_GET['wsd_action'] ) ) || 'sales_digest' !== sanitize_key( wp_unslash( $_GET['tab'] ) ) ) {
			return;
		}

		if ( ! current_user_can( 'manage_woocommerce' ) ) {
			return;
		}

		$nonce = isset( $_GET['_wpnonce'] ) ? sanitize_text_field( wp_unslash( $_GET['_wpnonce'] ) ) : '';
		if ( ! wp_verify_nonce( $nonce, 'wsd_send_test_email' ) ) {
			return;
		}

		\WSD\WSD_Bootstrap::log( __( 'Manual test email triggered by an administrator.', 'woocommerce-sales-digest' ), 'info', 'info' );

		try {
			\WSD\Reports\WSD_Report_Generator::generate_and_send_digest( true );
			\WSD\WSD_Bootstrap::log( __( 'Test digest processed successfully.', 'woocommerce-sales-digest' ), 'notice', 'success' );
			set_transient( 'wsd_admin_notice', array( 'type' => 'success', 'message' => __( 'Test sales digest email sent and logged.', 'woocommerce-sales-digest' ) ), 30 );
		} catch ( \Exception $exception ) {
			\WSD\WSD_Bootstrap::log( sprintf( __( 'Test digest failed: %s', 'woocommerce-sales-digest' ), $exception->getMessage() ), 'error', 'error' );
			set_transient( 'wsd_admin_notice', array( 'type' => 'error', 'message' => sprintf( __( 'Test failed: %s', 'woocommerce-sales-digest' ), $exception->getMessage() ) ), 30 );
		}

		wp_safe_redirect( admin_url( 'admin.php?page=wc-settings&tab=sales_digest' ) );
		exit;
	}

	/**
	 * Display admin notices.
	 *
	 * @return void
	 */
	public function display_admin_notices() {
		$notice = get_transient( 'wsd_admin_notice' );
		if ( false !== $notice ) {
			delete_transient( 'wsd_admin_notice' );
			$type    = isset( $notice['type'] ) ? sanitize_key( $notice['type'] ) : 'info';
			$message = isset( $notice['message'] ) ? $notice['message'] : '';
			if ( $message ) {
				echo '<div class="notice notice-' . esc_attr( $type ) . ' is-dismissible"><p>' . esc_html( $message ) . '</p></div>';
			}
		}
	}
}
