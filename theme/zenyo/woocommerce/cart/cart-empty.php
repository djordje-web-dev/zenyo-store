<?php
/**
 * Prazna korpa. Klase "wc-empty-cart-message" i "cart-empty" moraju da ostanu:
 * WooCommerce-ova skripta ih trazi kad se iz korpe ukloni poslednja stavka.
 *
 * Poruke se ispisuju ovde (npr. "Proizvod uklonjen. Ponisti?"). Bez toga bi poruka o uklanjanju poslednje
 * stavke ostala da ceka i pojavila se kasnije, na prvoj stranici proizvoda koju kupac otvori.
 */

defined( 'ABSPATH' ) || exit;

wc_print_notices();
?>
<div class="zy-flow__empty wc-empty-cart-message">
	<p class="cart-empty"><?php esc_html_e( 'Your cart is empty.', 'zenyo' ); ?></p>
	<a class="zy-summary__btn zy-summary__btn--inline" href="<?php echo esc_url( zenyo_shop_url() ); ?>"><?php esc_html_e( 'Continue shopping', 'zenyo' ); ?></a>
</div>
