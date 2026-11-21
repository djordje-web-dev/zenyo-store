<?php
/**
 * Plugin Name: ZENYO - probni sajt
 * Description: Samo za probni sajt (test.zenyostore.com). Svi mejlovi idu na jednu adresu, da nijedan probni mejl ne ode pravom kupcu.
 *
 * "mu-plugin" je dodatak koji WordPress ucitava sam, bez ukljucivanja u adminu.
 * Ovaj fajl postavlja tools/deploy-staging.sh. NE ide na pravi sajt.
 */

/**
 * Svaki mejl sa probnog sajta (i onaj za kupca) preusmeravamo na adresu iz wp-config.php
 * (ZENYO_STAGING_MAIL_TO). U naslovu ostaje kome je mejl bio namenjen.
 */
add_filter(
	'wp_mail',
	function ( $mail ) {
		$to = defined( 'ZENYO_STAGING_MAIL_TO' ) ? ZENYO_STAGING_MAIL_TO : get_option( 'admin_email' );

		$original        = is_array( $mail['to'] ) ? implode( ', ', $mail['to'] ) : (string) $mail['to'];
		$mail['to']      = $to;
		$mail['subject'] = '[TEST za: ' . $original . '] ' . $mail['subject'];

		// Kopije (Cc, Bcc) bi takodje otisle pravim ljudima, pa ih izbacujemo.
		$headers = is_array( $mail['headers'] ) ? $mail['headers'] : preg_split( '/\r\n|\r|\n/', (string) $mail['headers'] );
		$kept    = array();
		foreach ( (array) $headers as $header ) {
			if ( '' !== trim( (string) $header ) && ! preg_match( '/^\s*(cc|bcc)\s*:/i', (string) $header ) ) {
				$kept[] = $header;
			}
		}
		$mail['headers'] = $kept;
		return $mail;
	}
);

// Posiljalac mora da bude adresa na nasem domenu, inace mejl lako zavrsi u nezeljenoj posti.
add_filter(
	'wp_mail_from',
	function () {
		return defined( 'ZENYO_STAGING_MAIL_FROM' ) ? ZENYO_STAGING_MAIL_FROM : 'no-reply@zenyostore.com';
	}
);
add_filter(
	'wp_mail_from_name',
	function () {
		return 'ZENYO (test)';
	}
);

// U adminu stalno pise da je ovo probni sajt, da se ne pomesa sa pravim.
add_action(
	'admin_notices',
	function () {
		echo '<div class="notice notice-warning"><p><strong>PROBNI SAJT.</strong> Kartice su u probnom rezimu, a svi mejlovi idu na jednu adresu. Porudzbine ovde nisu prave.</p></div>';
	}
);
