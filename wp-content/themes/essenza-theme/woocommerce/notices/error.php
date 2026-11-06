<?php
/**
 * Essenza Furniture - Luxury Error Notice Template
 *
 * @package Essenza_Theme
 * @see     https://woocommerce.com/document/template-structure/
 * @version 8.6.0
 */

if ( ! defined( 'ABSPATH' ) ) {
	exit;
}

if ( ! $notices ) {
	return;
}
?>

<ul class="woocommerce-error" role="alert">
	<?php foreach ( $notices as $notice ) : ?>
		<li<?php echo wc_get_notice_data_attr( $notice ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped ?>>
			<span class="essenza-error-icon" aria-hidden="true">&times;</span>
			<span class="essenza-error-text"><?php echo wc_kses_notice( $notice['notice'] ); ?></span>
		</li>
	<?php endforeach; ?>
</ul>

