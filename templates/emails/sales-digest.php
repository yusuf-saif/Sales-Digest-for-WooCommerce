<?php
/**
 * Sales digest email template.
 *
 * @package WSD
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}
?>
<div style="font-family: Arial, sans-serif; color: #333; max-width: 600px; margin: 0 auto; border: 1px solid #e5e5e5; border-radius: 4px;">
	<div style="background-color: #7b1fa2; color: #fff; padding: 20px; border-radius: 4px 4px 0 0; text-align: center;">
		<h1 style="margin: 0; font-size: 24px;"><?php echo esc_html__( 'Sales Digest for WooCommerce', 'woocommerce-sales-digest' ); ?></h1>
		<p style="margin: 5px 0 0; opacity: 0.9;"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
	</div>

	<div style="padding: 20px;">
		<p style="font-size: 16px;"><?php echo esc_html__( 'Hello,', 'woocommerce-sales-digest' ); ?></p>
		<p style="font-size: 16px;">
			<?php
			echo esc_html(
				sprintf(
					/* translators: %s: frequency label. */
					__( 'Here is your %s sales summary for this reporting period.', 'woocommerce-sales-digest' ),
					$frequency
				)
			);
			?>
		</p>
		<p style="font-size: 14px; color: #666;">
			<strong><?php echo esc_html__( 'From:', 'woocommerce-sales-digest' ); ?></strong> <?php echo esc_html( $start_date ); ?><br>
			<strong><?php echo esc_html__( 'To:', 'woocommerce-sales-digest' ); ?></strong> <?php echo esc_html( $end_date ); ?>
		</p>

		<table style="width: 100%; border-collapse: collapse; margin: 25px 0;">
			<thead>
				<tr>
					<th style="border-bottom: 2px solid #eee; padding: 10px; text-align: left;"><?php echo esc_html__( 'Metric', 'woocommerce-sales-digest' ); ?></th>
					<th style="border-bottom: 2px solid #eee; padding: 10px; text-align: right;"><?php echo esc_html__( 'Value', 'woocommerce-sales-digest' ); ?></th>
				</tr>
			</thead>
			<tbody>
				<tr>
					<td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo esc_html__( 'Total Orders', 'woocommerce-sales-digest' ); ?></td>
					<td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; font-weight: bold;"><?php echo esc_html( $data['metrics']['total_orders'] ); ?></td>
				</tr>
				<tr>
					<td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo esc_html__( 'Gross Sales', 'woocommerce-sales-digest' ); ?></td>
					<td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; font-weight: bold;"><?php echo wp_kses_post( wc_price( $data['metrics']['gross_sales'] ) ); ?></td>
				</tr>
				<tr>
					<td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo esc_html__( 'Net Sales', 'woocommerce-sales-digest' ); ?></td>
					<td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; font-weight: bold;"><?php echo wp_kses_post( wc_price( $data['metrics']['net_sales'] ) ); ?></td>
				</tr>
				<tr>
					<td style="padding: 10px; border-bottom: 1px solid #eee;"><?php echo esc_html__( 'Refunds', 'woocommerce-sales-digest' ); ?></td>
					<td style="padding: 10px; border-bottom: 1px solid #eee; text-align: right; color: #d32f2f; font-weight: bold;"><?php echo wp_kses_post( wc_price( $data['metrics']['total_refunds'] ) ); ?></td>
				</tr>
				<tr>
					<td style="padding: 10px;"><?php echo esc_html__( 'Average Order Value (AOV)', 'woocommerce-sales-digest' ); ?></td>
					<td style="padding: 10px; text-align: right; font-weight: bold;"><?php echo wp_kses_post( wc_price( $data['metrics']['aov'] ) ); ?></td>
				</tr>
			</tbody>
		</table>

		<h3 style="margin-top: 30px; border-bottom: 1px solid #eee; padding-bottom: 5px;"><?php echo esc_html__( 'Top Performing Products', 'woocommerce-sales-digest' ); ?></h3>
		<ul style="padding-left: 20px;">
			<?php if ( ! empty( $data['top_products'] ) ) : ?>
				<?php foreach ( $data['top_products'] as $product_stat ) : ?>
					<?php
					$product_id = is_object( $product_stat ) ? $product_stat->product_id : ( $product_stat['product_id'] ?? 0 );
					$quantity   = is_object( $product_stat ) ? $product_stat->items_sold : ( $product_stat['items_sold'] ?? 0 );
					if ( ! $product_id ) {
						continue;
					}
					$product = wc_get_product( $product_id );
					$name    = $product ? $product->get_name() : sprintf( 'Product #%d', $product_id );
					?>
					<li style="margin-bottom: 8px;"><strong><?php echo esc_html( $name ); ?></strong> &mdash; <?php echo esc_html( $quantity ); ?> <?php echo esc_html__( 'items sold', 'woocommerce-sales-digest' ); ?></li>
				<?php endforeach; ?>
			<?php else : ?>
				<li style="color:#666; font-style:italic;"><?php echo esc_html__( 'No products sold in this period.', 'woocommerce-sales-digest' ); ?></li>
			<?php endif; ?>
		</ul>

		<p style="margin-top: 30px; font-size: 14px; color: #666; font-style: italic;"><?php echo esc_html__( 'A CSV file with the report data is attached.', 'woocommerce-sales-digest' ); ?></p>
	</div>
</div>
