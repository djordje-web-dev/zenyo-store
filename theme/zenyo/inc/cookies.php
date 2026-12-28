<?php
/**
 * Obavestenje o kolacicima, u dnu ekrana pri prvoj poseti.
 *
 * Sama tema koristi samo neophodne kolacice (korpa i naplata), pa je ovo obavestenje sa dugmetom "U redu".
 *
 * Meta Pixel NIJE u temi: na pravom sajtu ga dodaje poseban dodatak "zenyo-pixel" (wp-content/plugins/zenyo-pixel;
 * postoji samo na serveru, nije u ovom repou). Taj dodatak sakriva ovo obavestenje i prikazuje svoje pitanje
 * "Prihvatam / Odbijam"; Pixel ucitava tek posle pristanka. Zato se Pixel NE dodaje i ovde: slao bi sve duplo.
 * Tamo gde dodatka nema (lokalno, probni sajt) vidi se ovo obavestenje i Pixela nema.
 * VAZNO: svaki drugi alat za analitiku ili reklame (npr. Google Analytics) sme da se ukljuci tek posle pristanka.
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
