<?php
namespace WSD\Reports;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Report generator.
 */
class WSD_Report_Generator {

	/**
	 * Generate and send the digest.
	 *
	 * @param bool $is_manual Whether the digest was manually triggered.
	 * @return void
	 * @throws \Exception When email dispatch fails.
	 */
	public static function generate_and_send_digest( $is_manual = false ) {
		$frequency = get_option( 'wsd_frequency', 'weekly' );
		$timezone  = wp_timezone();
		$now       = new \DateTimeImmutable( 'now', $timezone );

		if ( 'monthly' === $frequency ) {
			$start = $now->modify( '-1 month' )->setTime( 0, 0, 0 );
		} else {
			$start = $now->modify( '-7 days' )->setTime( 0, 0, 0 );
		}

		$end        = $now->setTime( 23, 59, 59 );
		$start_date = $start->format( 'Y-m-d H:i:s' );
		$end_date   = $end->format( 'Y-m-d H:i:s' );
		$data       = \WSD\Data\WSD_Data_Aggregator::get_report_data( $start_date, $end_date );

		$csv_file_path = self::generate_csv_attachment( $data, $start_date, $end_date );

		ob_start();
		wc_get_template(
			'emails/sales-digest.php',
			array(
				'data'       => $data,
				'start_date' => $start_date,
				'end_date'   => $end_date,
				'frequency'  => $frequency,
			),
			'',
			WSD_PLUGIN_DIR . 'templates/'
		);
		$html_content = ob_get_clean();

		$recipient = get_option( 'wsd_recipient_email', get_option( 'admin_email' ) );
		$subject   = sprintf( __( '[%1$s] Sales Digest for WooCommerce (%2$s)', 'woocommerce-sales-digest' ), get_bloginfo( 'name' ), ucfirst( $frequency ) );
		if ( $is_manual ) {
			$subject = '[TEST] ' . $subject;
		}

		$attachments = array();
		if ( $csv_file_path && file_exists( $csv_file_path ) ) {
			$attachments[] = $csv_file_path;
		}

		$sent = \WSD\Emails\WSD_Email_Service::send( $recipient, $subject, $html_content, $attachments );

		if ( $csv_file_path && file_exists( $csv_file_path ) ) {
			wp_delete_file( $csv_file_path );
		}

		if ( ! $sent ) {
			throw new \Exception( __( 'Email service rejected the dispatch.', 'woocommerce-sales-digest' ) );
		}
	}

	/**
	 * Generate the CSV attachment.
	 *
	 * @param array  $data  Report payload.
	 * @param string $start Report start date.
	 * @param string $end   Report end date.
	 * @return string|false
	 */
	private static function generate_csv_attachment( $data, $start, $end ) {
		$upload_dir = wp_upload_dir();
		if ( ! empty( $upload_dir['error'] ) ) {
			return false;
		}

		$file_path = wp_normalize_path( trailingslashit( $upload_dir['basedir'] ) . 'wsd-export-' . time() . '.csv' );
		$handle    = fopen( $file_path, 'w' );
		if ( ! $handle ) {
			return false;
		}

		fputs( $handle, chr( 0xEF ) . chr( 0xBB ) . chr( 0xBF ) );
		fputcsv( $handle, array( 'Report Type', 'Start Date', 'End Date' ) );
		fputcsv( $handle, array( 'Sales Digest', $start, $end ) );
		fputcsv( $handle, array( '' ) );
		fputcsv( $handle, array( 'Metric', 'Value' ) );
		fputcsv( $handle, array( 'Total Orders', $data['metrics']['total_orders'] ) );
		fputcsv( $handle, array( 'Gross Sales', wc_format_decimal( $data['metrics']['gross_sales'], 2 ) ) );
		fputcsv( $handle, array( 'Net Sales', wc_format_decimal( $data['metrics']['net_sales'], 2 ) ) );
		fputcsv( $handle, array( 'Total Refunds', wc_format_decimal( $data['metrics']['total_refunds'], 2 ) ) );
		fputcsv( $handle, array( 'Average Order Value', wc_format_decimal( $data['metrics']['aov'], 2 ) ) );
		fputcsv( $handle, array( '' ) );
		fputcsv( $handle, array( 'Top Products', 'Quantity Sold', 'Net Revenue' ) );

		if ( ! empty( $data['top_products'] ) ) {
			foreach ( $data['top_products'] as $product_stat ) {
				$product_id = is_object( $product_stat ) ? $product_stat->product_id : ( $product_stat['product_id'] ?? 0 );
				$quantity   = is_object( $product_stat ) ? $product_stat->items_sold : ( $product_stat['items_sold'] ?? 0 );
				$revenue    = is_object( $product_stat ) ? $product_stat->net_revenue : ( $product_stat['net_revenue'] ?? 0 );
				if ( ! $product_id ) {
					continue;
				}

				$product = wc_get_product( $product_id );
				$name    = $product ? $product->get_name() : sprintf( 'Product #%d', $product_id );
				fputcsv( $handle, array( $name, $quantity, wc_format_decimal( $revenue, 2 ) ) );
			}
		} else {
			fputcsv( $handle, array( __( 'No product data found for this period.', 'woocommerce-sales-digest' ), 0, 0 ) );
		}

		fclose( $handle );
		return $file_path;
	}
}
