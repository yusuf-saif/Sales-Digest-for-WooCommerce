<?php
namespace WSD;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Main Bootstrap Class.
 */
class WSD_Bootstrap {

	/**
	 * Main instance.
	 *
	 * @var WSD_Bootstrap|null
	 */
	private static $instance = null;

	/**
	 * Get main instance.
	 *
	 * @return WSD_Bootstrap
	 */
	public static function get_instance() {
		if ( null === self::$instance ) {
			self::$instance = new self();
		}

		return self::$instance;
	}

	/**
	 * Constructor.
	 */
	private function __construct() {
		if ( $this->check_dependencies() ) {
			$this->load_textdomain();
			$this->includes();
			$this->init_hooks();
		} else {
			add_action( 'admin_notices', array( $this, 'admin_notice_missing_dependencies' ) );
		}
	}

	/**
	 * Activation callback.
	 *
	 * @return void
	 */
	public static function on_activation() {
		if ( self::dependencies_available() ) {
			require_once WSD_PLUGIN_DIR . 'includes/Scheduling/class-wsd-scheduler.php';
			\WSD\Scheduling\WSD_Scheduler::reschedule();
		}
	}

	/**
	 * Deactivation callback.
	 *
	 * @return void
	 */
	public static function on_deactivation() {
		if ( self::dependencies_available() ) {
			require_once WSD_PLUGIN_DIR . 'includes/Scheduling/class-wsd-scheduler.php';
			\WSD\Scheduling\WSD_Scheduler::clear_scheduled_jobs();
		}
	}

	/**
	 * Check if WooCommerce is active.
	 *
	 * @return bool
	 */
	private function check_dependencies() {
		return self::dependencies_available();
	}

	/**
	 * Check dependencies in a static-safe way.
	 *
	 * @return bool
	 */
	private static function dependencies_available() {
		if ( ! function_exists( 'is_plugin_active' ) ) {
			require_once ABSPATH . 'wp-admin/includes/plugin.php';
		}

		return class_exists( 'WooCommerce' ) || is_plugin_active( 'woocommerce/woocommerce.php' );
	}

	/**
	 * Admin notice when WooCommerce is not active.
	 *
	 * @return void
	 */
	public function admin_notice_missing_dependencies() {
		$class   = 'notice notice-error';
		$message = __( 'Sales Digest for WooCommerce requires WooCommerce to be installed and active.', 'woocommerce-sales-digest' );
		printf( '<div class="%1$s"><p>%2$s</p></div>', esc_attr( $class ), esc_html( $message ) );
	}

	/**
	 * Load translations.
	 *
	 * @return void
	 */
	private function load_textdomain() {
		load_plugin_textdomain( 'woocommerce-sales-digest', false, dirname( plugin_basename( WSD_FILE ) ) . '/languages' );
	}

	/**
	 * Include required files.
	 *
	 * @return void
	 */
	private function includes() {
		require_once WSD_PLUGIN_DIR . 'includes/Admin/class-wsd-settings-manager.php';
		require_once WSD_PLUGIN_DIR . 'includes/Scheduling/class-wsd-scheduler.php';
		require_once WSD_PLUGIN_DIR . 'includes/Data/class-wsd-data-aggregator.php';
		require_once WSD_PLUGIN_DIR . 'includes/Reports/class-wsd-report-generator.php';
		require_once WSD_PLUGIN_DIR . 'includes/Emails/class-wsd-email-service.php';
	}

	/**
	 * Initialize hooks and classes.
	 *
	 * @return void
	 */
	private function init_hooks() {
		if ( is_admin() ) {
			new Admin\WSD_Settings_Manager();
		}

		new Scheduling\WSD_Scheduler();
	}

	/**
	 * Store last activity and write to WooCommerce log.
	 *
	 * @param string $message Log message.
	 * @param string $level   Log level.
	 * @param string $ui_type UI status type.
	 * @return void
	 */
	public static function log( $message, $level = 'info', $ui_type = 'info' ) {
		$valid_levels = array( 'emergency', 'alert', 'critical', 'error', 'warning', 'notice', 'info', 'debug' );
		$wc_level     = in_array( $level, $valid_levels, true ) ? $level : 'info';
		$valid_ui     = array( 'success', 'error', 'warning', 'info' );
		$ui_status    = in_array( $ui_type, $valid_ui, true ) ? $ui_type : ( 'error' === $wc_level ? 'error' : 'info' );

		update_option(
			'wsd_last_activity_status',
			array(
				'time'    => time(),
				'message' => sanitize_text_field( $message ),
				'level'   => $ui_status,
			)
		);

		if ( function_exists( 'wc_get_logger' ) ) {
			$logger  = wc_get_logger();
			$context = array( 'source' => 'sales-digest-for-woocommerce' );
			$logger->log( $wc_level, $message, $context );
		}
	}
}
