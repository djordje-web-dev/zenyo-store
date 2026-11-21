<?php
/**
 * Obavestenje o kolacicima, u dnu ekrana pri prvoj poseti.
 *
 * Sajt koristi samo neophodne kolacice (korpa i naplata) i nema analitiku ni reklame.
 * Za takve kolacice ne trazi se pristanak, pa je ovo samo obavestenje sa dugmetom "U redu".
 * VAZNO: ako se jednog dana doda analitika (Google Analytics, Meta Pixel...), ovo mora da postane
 * pravo pitanje "Prihvatam / Odbijam", a analitika sme da se ukljuci tek posle pristanka.
 *
 * Prikaz i pamcenje klika radi assets/js/site.js; izgled je u assets/css/base.css.
 */

add_action(
	'wp_footer',
	function () {
		?>
		<div class="zy-cookie" id="zy-cookie" role="region" aria-label="<?php esc_attr_e( 'Cookies', 'zenyo' ); ?>" hidden>
			<p>
				<?php esc_html_e( 'This website uses only the cookies needed for the cart and checkout to work. There are no analytics or advertising cookies.', 'zenyo' ); ?>
				<a href="<?php echo esc_url( zenyo_page_url( 'cookie-policy' ) ); ?>"><?php esc_html_e( 'Cookie Policy', 'zenyo' ); ?></a>
			</p>
			<button type="button" class="zy-cookie__ok" data-zy-cookie-ok><?php esc_html_e( 'OK', 'zenyo' ); ?></button>
		</div>
		<?php
	},
	5
);
