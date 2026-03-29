<?php
namespace WSD\Data;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

use Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\Query as OrdersStatsQuery;
use Automattic\WooCommerce\Admin\API\Reports\Products\Query as ProductsQuery;

class WSD_Data_Aggregator {

	/**
	 * Get all aggregated report data for a date range.
	 *
	 * @param string $start_date ISO-8601 date string.
	 * @param string $end_date   ISO-8601 date string.
	 * @return array
	 */
	public static function get_report_data( $start_date, $end_date ) {
		return array(
			'metrics'      => self::get_order_metrics( $start_date, $end_date ),
			'top_products' => self::get_top_products( $start_date, $end_date, 5 ),
		);
	}

	/**
	 * Fetch overall order metrics.
	 */
	private static function get_order_metrics( $start_date, $end_date ) {
		if ( ! class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Orders\Stats\Query' ) ) {
			return self::get_fallback_metrics();
		}

		$args = array(
			'before'    => $end_date,
			'after'     => $start_date,
			'status_is' => array( 'completed', 'processing' ), // Strict status filter
		);

		$query = new OrdersStatsQuery( $args );
		$data  = $query->get_data();
		
		$totals = isset( $data->totals ) ? $data->totals : new \stdClass();

		$net_revenue   = isset( $totals->net_revenue ) ? $totals->net_revenue : 0;
		$gross_revenue = isset( $totals->gross_revenue ) ? $totals->gross_revenue : 0;
		$refunds       = isset( $totals->total_refunds ) ? $totals->total_refunds : 0;
		$orders_count  = isset( $totals->orders_count ) ? $totals->orders_count : 0;
		
		// Avoid division by zero
		$aov = $orders_count > 0 ? ( $net_revenue / $orders_count ) : 0;

		return array(
			'total_orders'  => $orders_count,
			'gross_sales'   => $gross_revenue,
			'net_sales'     => $net_revenue,
			'total_refunds' => $refunds,
			'aov'           => $aov,
		);
	}

	/**
	 * Fetch top products by quantity sold.
	 */
	private static function get_top_products( $start_date, $end_date, $limit = 5 ) {
		if ( ! class_exists( '\Automattic\WooCommerce\Admin\API\Reports\Products\Query' ) ) {
			return array();
		}

		$args = array(
			'before'   => $end_date,
			'after'    => $start_date,
			'orderby'  => 'items_sold',
			'order'    => 'desc',
			'per_page' => $limit,
			// The reports API limits to 'completed' & 'processing' globally automatically,
			// unless explicitly overridden.
		);

		$query = new ProductsQuery( $args );
		$data  = $query->get_data();

		// Handle the response: generally a stdClass with 'data' array.
		if ( is_object( $data ) && isset( $data->data ) ) {
			return $data->data;
		} elseif ( is_array( $data ) && isset( $data['data'] ) ) {
			return $data['data'];
		}

		// Fallback for safety.
		return is_array( $data ) ? $data : array();
	}

	private static function get_fallback_metrics() {
		return array(
			'total_orders'  => 0,
			'gross_sales'   => 0,
			'net_sales'     => 0,
			'total_refunds' => 0,
			'aov'           => 0,
		);
	}
}
