<?php
namespace WSD\Emails;

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

/**
 * Email service wrapper.
 */
class WSD_Email_Service {

	/**
	 * Send the digest email.
	 *
	 * @param string $to          Recipient email address.
	 * @param string $subject     Email subject.
	 * @param string $message     HTML message body.
	 * @param array  $attachments Files to attach.
	 * @return bool
	 */
	public static function send( $to, $subject, $message, $attachments = array() ) {
		$recipient = sanitize_email( $to );
		if ( ! is_email( $recipient ) ) {
			\WSD\WSD_Bootstrap::log( __( 'Email failed: invalid recipient email address.', 'woocommerce-sales-digest' ), 'error', 'error' );
			return false;
		}

		$headers = array(
			'Content-Type: text/html; charset=UTF-8',
			'From: ' . get_bloginfo( 'name' ) . ' <' . get_option( 'admin_email' ) . '>',
		);

		$sent = wp_mail( $recipient, wp_strip_all_tags( $subject ), $message, $headers, $attachments );

		if ( ! $sent ) {
			\WSD\WSD_Bootstrap::log( sprintf( __( 'Email failed to dispatch via wp_mail(). Recipient: %s', 'woocommerce-sales-digest' ), $recipient ), 'error', 'error' );
		}

		return $sent;
	}
}
