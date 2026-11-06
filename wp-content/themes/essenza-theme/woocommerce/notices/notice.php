<?php
/**
 * Essenza Furniture - Luxury Notice Template (Info/Status)
 *
 * Prevents text collision by explicitly isolating notice messages
 * from call-to-action buttons (e.g. "Resend", "View Cart").
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 10.4.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $notices ) {
	return;
}
?>

<?php foreach ( $notices as $notice ) : ?>
	<?php
	$raw_notice  = $notice['notice'];
	$button_html = '';

	// Extract button if present to enforce bulletproof flex separation
	if ( preg_match( '/<a\s+[^>]*class=["\'][^"\']*button[^"\']*["\'][^>]*>.*?<\/a>/is', $raw_notice, $matches ) ) {
		$button_html = $matches[0];
		$text_html   = trim( str_replace( $button_html, '', $raw_notice ) );
	} else {
		$text_html   = $raw_notice;
	}
	?>
	<div class="woocommerce-info"<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?> role="status">
		<div class="essenza-notice-content">
			<span class="essenza-notice-icon" aria-hidden="true">ℹ️</span>
			<span class="essenza-notice-text"><?php echo wc_kses_notice( $text_html ); ?></span>
		</div>
		<?php if ( ! empty( $button_html ) ) : ?>
			<div class="essenza-notice-action">
				<?php echo wc_kses_notice( $button_html ); ?>
			</div>
		<?php endif; ?>
	</div>
<?php endforeach; ?>

