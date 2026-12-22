<?php
/**
 * Placanje karticama: Raiffeisen banka, sistem eCommerce Connect (procesor UPC).
 * Samo placanje je u temi (theme/zenyo/inc/payment-upc.php); ova skripta ga samo podesava.
 * Pokrece se kroz setup.sh. Podatke cita iz fajla .env, da ne budu u kodu ni u Git-u:
 *
 *   UPC_MERCHANT_ID   broj trgovca (MerchantID)
 *   UPC_TERMINAL_ID   terminal (TerminalID)
 *   UPC_GATEWAY_URL   adresa stranice banke (probna: https://ecg.test.upc.ua/rbrs/pay)
 *   UPC_KEYS_DIR      folder na serveru u kom su kljucevi (podrazumevano: /secrets/upc)
 *   UPC_SERVER_CERT   naziv fajla sa sertifikatom banke u tom folderu (podrazumevano: test-server.cert)
 *   UPC_DELAY         1 = predautorizacija (novac se rezervise, naplata se potvrdjuje u portalu); 0 = odmah
 *
 * U folderu sa kljucevima moraju da budu: <MerchantID>.pem (nas privatni kljuc) i sertifikat banke.
 * Dok nesto od ovoga nedostaje, kartice se na naplati ne prikazuju i ostaje samo pouzece.
 */

if ( ! class_exists( 'Zenyo_UPC_Gateway' ) ) {
	WP_CLI::warning( 'Tema ZENYO nije ukljucena ili WooCommerce ne radi; kartice preskocene.' );
	return;
}

$zp_env = function ( $key, $fallback = '' ) {
	$value = trim( (string) getenv( $key ) );
	return '' !== $value ? $value : $fallback;
};

$zp_merchant = $zp_env( 'UPC_MERCHANT_ID' );
$zp_terminal = $zp_env( 'UPC_TERMINAL_ID' );
$zp_url      = $zp_env( 'UPC_GATEWAY_URL' );
$zp_dir      = rtrim( $zp_env( 'UPC_KEYS_DIR', '/secrets/upc' ), '/' );
$zp_key      = $zp_dir . '/' . $zp_merchant . '.pem';
$zp_cert     = $zp_dir . '/' . $zp_env( 'UPC_SERVER_CERT', 'test-server.cert' );

$zp_missing = array();
if ( '' === $zp_merchant || '' === $zp_terminal || '' === $zp_url ) {
	$zp_missing[] = 'u .env nema UPC_MERCHANT_ID, UPC_TERMINAL_ID ili UPC_GATEWAY_URL';
} else {
	if ( ! is_readable( $zp_key ) ) {
		$zp_missing[] = 'nema privatnog kljuca ' . $zp_key;
	}
	if ( ! is_readable( $zp_cert ) ) {
		$zp_missing[] = 'nema sertifikata banke ' . $zp_cert;
	}
}
$zp_on = ! $zp_missing;

$zp_old = get_option( 'woocommerce_zenyo_upc_settings', array() );
$zp_new = array_merge(
	is_array( $zp_old ) ? $zp_old : array(),
	array(
		'enabled'     => $zp_on ? 'yes' : 'no',
		// Nazivi su ovde engleski (kljuc); tekst koji kupac vidi je u theme/zenyo/languages/sr.php (odeljak dynamic).
		'title'       => 'Card payment',
		'description' => 'Visa, Mastercard, DinaCard. You enter your card details on the secure page of Raiffeisen Bank.',
		'merchant_id' => $zp_merchant,
		'terminal_id' => $zp_terminal,
		'gateway_url' => $zp_url,
		'key_file'    => $zp_key,
		'server_cert' => $zp_cert,
		'delay'       => '0' === $zp_env( 'UPC_DELAY', '1' ) ? 'no' : 'yes',
	)
);
update_option( 'woocommerce_zenyo_upc_settings', $zp_new );

// Raniji dodatak banke (RaiAccept) vise se ne koristi; gasimo ga da kupac ne vidi dva placanja karticom.
$zp_rai = get_option( 'woocommerce_raiaccept_settings' );
if ( is_array( $zp_rai ) ) {
	$zp_rai['enabled']       = 'no';
	$zp_rai['enable_plugin'] = 'no';
	update_option( 'woocommerce_raiaccept_settings', $zp_rai );
}

// Kartica je prva na spisku, pouzece drugo.
update_option( 'woocommerce_gateway_order', array( 'zenyo_upc' => 0, 'cod' => 1 ) );

if ( $zp_on ) {
	$zp_base = untrailingslashit( get_option( 'home' ) );
	WP_CLI::log( 'Kartice ukljucene (Raiffeisen / UPC, trgovac ' . $zp_merchant . ', ' . ( 'yes' === $zp_new['delay'] ? 'predautorizacija' : 'naplata odmah' ) . ').' );
	WP_CLI::log( '  Adrese za Trgovacki portal banke (kartica Terminal):' );
	WP_CLI::log( '    SUCCESS_URL i FAILURE_URL: ' . $zp_base . '/wc-api/zenyo_upc_return/' );
	WP_CLI::log( '    NOTIFY_URL:                ' . $zp_base . '/wc-api/zenyo_upc_notify/' );
} else {
	WP_CLI::log( 'Kartice iskljucene: ' . implode( '; ', $zp_missing ) . '.' );
}
