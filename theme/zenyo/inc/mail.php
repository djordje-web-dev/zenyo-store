<?php
/**
 * Slanje mejlova preko postanskog sanduceta na nasem domenu (SMTP).
 *
 * Bez ovoga server salje mejlove sam, bez potpisa domena, pa ih Gmail i drugi stavljaju u nezeljenu postu.
 * Ukljucuje se kad u wp-config.php postoje ZENYO_SMTP_HOST, ZENYO_SMTP_USER i ZENYO_SMTP_PASSWORD
 * (na probnom sajtu ih iz fajla .env upisuje tools/deploy-staging.sh). Dok ih nema, sve radi kao i do sada.
 * Lokalno se ne koristi: tamo mejlove hvata Mailpit (local/mu-plugins).
 */

function zenyo_smtp_on() {
	return defined( 'ZENYO_SMTP_HOST' ) && defined( 'ZENYO_SMTP_USER' ) && defined( 'ZENYO_SMTP_PASSWORD' )
		&& '' !== ZENYO_SMTP_HOST && '' !== ZENYO_SMTP_USER && '' !== ZENYO_SMTP_PASSWORD;
}

add_action(
	'phpmailer_init',
	function ( $phpmailer ) {
		if ( ! zenyo_smtp_on() ) {
			return;
		}
		$port = defined( 'ZENYO_SMTP_PORT' ) ? (int) ZENYO_SMTP_PORT : 465;
		$phpmailer->isSMTP();
		$phpmailer->Host       = ZENYO_SMTP_HOST;
		$phpmailer->Port       = $port;
		$phpmailer->SMTPAuth   = true;
		$phpmailer->Username   = ZENYO_SMTP_USER;
		$phpmailer->Password   = ZENYO_SMTP_PASSWORD;
		$phpmailer->SMTPSecure = 465 === $port ? 'ssl' : 'tls';
		$phpmailer->Timeout    = 15;
	},
	20
);

// Posiljalac mora da bude bas to sanduce, inace ga server odbija ili mejl opet ide u nezeljenu postu.
add_filter(
	'wp_mail_from',
	function ( $from ) {
		return zenyo_smtp_on() ? ZENYO_SMTP_USER : $from;
	},
	20
);

// Ime posiljaoca. Mejlovi o porudzbinama vec nose ime iz WooCommerce -> Settings -> Emails ("From" name).
// Ostali mejlovi sajta (nova lozinka, obavestenja administratoru) bi stigli pod imenom "WordPress", pa dobijaju isto ime.
add_filter(
	'wp_mail_from_name',
	function ( $name ) {
		if ( 'WordPress' !== $name ) {
			return $name;
		}
		$shop = trim( (string) get_option( 'woocommerce_email_from_name' ) );
		return '' !== $shop ? wp_specialchars_decode( $shop, ENT_QUOTES ) : 'ZENYO';
	},
	20
);

// Neuspelo slanje se upisuje u WooCommerce -> Status -> Logs, pod "zenyo-mail".
add_action(
	'wp_mail_failed',
	function ( $error ) {
		if ( function_exists( 'wc_get_logger' ) ) {
			wc_get_logger()->error( 'Mejl nije poslat: ' . $error->get_error_message(), array( 'source' => 'zenyo-mail' ) );
		}
	}
);
