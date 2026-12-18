<?php
/**
 * Placanje karticama preko Raiffeisen banke: sistem "eCommerce Connect" (procesor UPC).
 *
 * Kako tece placanje:
 *   1. Kupac na naplati izabere karticu i potvrdi porudzbinu. Porudzbina se sacuva kao "ceka placanje".
 *   2. Saljemo ga na stranicu banke sa podacima o porudzbini (broj, iznos...) i nasim POTPISOM.
 *      Potpis se pravi privatnim kljucem (fajl .pem) i banci dokazuje da zahtev stize od nas.
 *   3. Kupac na stranici banke unese karticu. Podatke o kartici sajt nikad ne vidi.
 *   4. Banka sama javlja rezultat nasem sajtu (adresa NOTIFY_URL). Proverimo potpis banke
 *      (fajl test-server.cert), uporedimo iznos i porudzbinu oznacimo kao placenu ili neuspelu.
 *   5. Banka vraca kupca kod nas (SUCCESS_URL / FAILURE_URL), a mi ga saljemo na stranicu "Hvala"
 *      ili nazad na naplatu.
 *
 * Tri adrese koje se upisuju u Trgovackom portalu banke (kartica "Terminal") vide se u adminu:
 * WooCommerce -> Settings -> Payments -> "Kartice (Raiffeisen banka)".
 *
 * Podesavanja (broj trgovca, terminal, adresa banke, putanje do kljuceva) upisuje scripts/payments.php
 * iz fajla .env. Uputstvo banke: "Shop_Gateway_Interface_Token_eng.pdf".
 */

if ( ! class_exists( 'WC_Payment_Gateway' ) ) {
	return;
}

add_filter(
	'woocommerce_payment_gateways',
	function ( $gateways ) {
		$gateways[] = 'Zenyo_UPC_Gateway';
		return $gateways;
	}
);

class Zenyo_UPC_Gateway extends WC_Payment_Gateway {

	const ID = 'zenyo_upc';

	/** Dinar po standardu ISO 4217. Banka naplacuje samo u dinarima. */
	const CURRENCY_RSD = '941';

	public function __construct() {
		$this->id                 = self::ID;
		$this->method_title       = 'Kartice (Raiffeisen banka)';
		$this->method_description = 'Placanje karticama na stranici Raiffeisen banke (eCommerce Connect / UPC).';
		$this->has_fields         = false;
		$this->supports           = array( 'products' );

		$this->init_form_fields();
		$this->init_settings();
		$this->title       = $this->get_option( 'title' );
		$this->description = $this->get_option( 'description' );

		add_action( 'woocommerce_update_options_payment_gateways_' . $this->id, array( $this, 'process_admin_options' ) );
		add_action( 'woocommerce_api_zenyo_upc_pay', array( $this, 'page_pay' ) );
		add_action( 'woocommerce_api_zenyo_upc_notify', array( $this, 'handle_notify' ) );
		add_action( 'woocommerce_api_zenyo_upc_return', array( $this, 'handle_return' ) );
	}

	/* ---------- Podesavanja u adminu ---------- */

	public function init_form_fields() {
		$base = untrailingslashit( set_url_scheme( get_option( 'home' ) ) );
		$urls = '<br><code>SUCCESS_URL: ' . esc_html( $base . '/wc-api/zenyo_upc_return/' ) . '</code>'
			. '<br><code>FAILURE_URL: ' . esc_html( $base . '/wc-api/zenyo_upc_return/' ) . '</code>'
			. '<br><code>NOTIFY_URL: ' . esc_html( $base . '/wc-api/zenyo_upc_notify/' ) . '</code>';

		$this->form_fields = array(
			'enabled'     => array(
				'title'   => 'Ukljuceno',
				'type'    => 'checkbox',
				'label'   => 'Prikazi placanje karticom na naplati',
				'default' => 'no',
			),
			'title'       => array(
				'title'   => 'Naziv',
				'type'    => 'text',
				'default' => 'Card payment',
			),
			'description' => array(
				'title'   => 'Opis',
				'type'    => 'textarea',
				'default' => 'Visa, Mastercard, DinaCard. You enter your card details on the secure page of Raiffeisen Bank.',
			),
			'merchant_id' => array(
				'title'       => 'MerchantID',
				'type'        => 'text',
				'description' => 'Broj trgovca; stize od banke.',
			),
			'terminal_id' => array(
				'title' => 'TerminalID',
				'type'  => 'text',
			),
			'gateway_url' => array(
				'title'       => 'Adresa banke (Gateway address)',
				'type'        => 'text',
				'description' => 'Probna: https://ecg.test.upc.ua/rbrs/pay. Pravu salje banka posle testiranja.',
			),
			'key_file'    => array(
				'title'       => 'Privatni kljuc (.pem)',
				'type'        => 'text',
				'description' => 'Putanja do fajla na serveru. Fajl ne sme da bude dostupan sa interneta.',
			),
			'server_cert' => array(
				'title'       => 'Sertifikat banke',
				'type'        => 'text',
				'description' => 'Putanja do fajla kojim se proverava potpis banke (probni: test-server.cert).',
			),
			'delay'       => array(
				'title'       => 'Predautorizacija',
				'type'        => 'checkbox',
				'label'       => 'Novac se samo rezervise; naplata se potvrdjuje u Trgovackom portalu posle slanja paketa',
				'default'     => 'yes',
				'description' => 'Banka je u uputstvu trazila ovaj model (Delay=1). Iskljuci samo ako je sa bankom dogovorena automatska naplata.',
			),
			'urls'        => array(
				'title'       => 'Adrese za Trgovacki portal',
				'type'        => 'title',
				'description' => 'U Trgovackom portalu banke, kartica "Terminal", upisi:' . $urls,
			),
		);
	}

	/** Karticu nudimo samo kad je sve podeseno i kad se naplacuje u dinarima. */
	public function is_available() {
		return 'yes' === $this->enabled
			&& '' !== $this->get_option( 'merchant_id' )
			&& '' !== $this->get_option( 'terminal_id' )
			&& '' !== $this->get_option( 'gateway_url' )
			&& is_readable( (string) $this->get_option( 'key_file' ) )
			&& is_readable( (string) $this->get_option( 'server_cert' ) )
			&& 'RSD' === get_woocommerce_currency();
	}

	private function delay() {
		return 'yes' === $this->get_option( 'delay', 'yes' ) ? '1' : '';
	}

	private function log( $message, $level = 'info' ) {
		wc_get_logger()->log( $level, $message, array( 'source' => 'zenyo-upc' ) );
	}

	/** Iznos u parama, kako ga banka ocekuje: 12.370,00 RSD -> "1237000". */
	private function amount_minor( $order ) {
		return (string) (int) round( (float) $order->get_total() * 100 );
	}

	/* ---------- 1. Kupac potvrdi porudzbinu ---------- */

	public function process_payment( $order_id ) {
		$order = wc_get_order( $order_id );

		// Svaki pokusaj placanja dobija svoj broj kod banke ("1234-1", "1234-2"...), jer banka isti broj ne prima dvaput.
		// Uz njega ide i tajna oznaka (SD) po kojoj kasnije prepoznajemo da odgovor pripada bas ovom pokusaju.
		$attempts = $order->get_meta( '_zenyo_upc_attempts' );
		$attempts = is_array( $attempts ) ? $attempts : array();
		$bank_id  = $order->get_id() . '-' . ( count( $attempts ) + 1 );

		$attempts[ $bank_id ] = bin2hex( random_bytes( 16 ) );
		$order->update_meta_data( '_zenyo_upc_attempts', $attempts );
		$order->update_meta_data( '_zenyo_upc_current', $bank_id );
		$order->save();

		// Korpu ne praznimo ovde: ako placanje ne uspe, kupac je zatice netaknutu.
		return array(
			'result'   => 'success',
			'redirect' => add_query_arg(
				array(
					'order' => $order->get_id(),
					'key'   => $order->get_order_key(),
				),
				WC()->api_request_url( 'zenyo_upc_pay' )
			),
		);
	}

	/** Nas potpis podataka koje saljemo banci (RSA, SHA-1, base64), po uputstvu banke. */
	private function sign( $data ) {
		$key = openssl_pkey_get_private( (string) file_get_contents( (string) $this->get_option( 'key_file' ) ) ); // phpcs:ignore
		if ( ! $key || ! openssl_sign( $data, $signature, $key ) ) {
			$this->log( 'Potpis nije napravljen: ' . openssl_error_string(), 'error' );
			return '';
		}
		return base64_encode( $signature ); // phpcs:ignore
	}

	/**
	 * Prelazna stranica: forma sa podacima za banku koja se sama posalje.
	 * Kupac je vidi na trenutak ("Prelazimo na stranicu banke...").
	 */
	public function page_pay() {
		$order = wc_get_order( isset( $_GET['order'] ) ? absint( $_GET['order'] ) : 0 ); // phpcs:ignore
		$key   = isset( $_GET['key'] ) ? sanitize_text_field( wp_unslash( $_GET['key'] ) ) : ''; // phpcs:ignore
		if ( ! $order || ! hash_equals( $order->get_order_key(), $key ) || self::ID !== $order->get_payment_method() ) {
			wp_die( esc_html__( 'There is no recent order to show.', 'zenyo' ), '', array( 'response' => 404 ) );
		}
		if ( ! $order->needs_payment() ) {
			wp_safe_redirect( $order->get_checkout_order_received_url() );
			exit;
		}

		$attempts = (array) $order->get_meta( '_zenyo_upc_attempts' );
		$bank_id  = (string) $order->get_meta( '_zenyo_upc_current' );
		$sd       = isset( $attempts[ $bank_id ] ) ? $attempts[ $bank_id ] : '';
		$time     = wp_date( 'ymdHis' ); // vreme po nasem casovniku (Beograd)
		$delay    = $this->delay();
		$amount   = $this->amount_minor( $order );

		// Redosled i znakovi su propisani; i najmanja razlika daje gresku 405 (pogresan potpis).
		//   MerchantId;TerminalId;PurchaseTime;OrderId,Delay;CurrencyId;Amount;SessionData;
		$data = implode(
			';',
			array(
				$this->get_option( 'merchant_id' ),
				$this->get_option( 'terminal_id' ),
				$time,
				$bank_id . ( '' !== $delay ? ',' . $delay : '' ),
				self::CURRENCY_RSD,
				$amount,
				$sd,
			)
		) . ';';

		$signature = $this->sign( $data );
		if ( '' === $sd || '' === $signature ) {
			wc_add_notice( __( 'Card payment is temporarily unavailable. Please choose another payment method or try again later.', 'zenyo' ), 'error' );
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		$fields = array(
			'Version'      => '1',
			'MerchantID'   => $this->get_option( 'merchant_id' ),
			'TerminalID'   => $this->get_option( 'terminal_id' ),
			'TotalAmount'  => $amount,
			'Currency'     => self::CURRENCY_RSD,
			'locale'       => 'en' === $order->get_meta( '_zenyo_lang' ) ? 'EN' : 'RS',
			'PurchaseTime' => $time,
			'OrderID'      => $bank_id,
			'SD'           => $sd,
			'PurchaseDesc' => 'ZENYO ' . $order->get_order_number(),
			'Signature'    => $signature,
		);
		if ( '' !== $delay ) {
			$fields['Delay'] = $delay;
		}
		$this->log( 'Kupac ide na stranicu banke: ' . $bank_id . ', iznos ' . $amount . ', vreme ' . $time );

		nocache_headers();
		header( 'Content-Type: text/html; charset=utf-8' );
		$text = __( 'Taking you to the secure payment page of Raiffeisen Bank…', 'zenyo' );
		?>
<!DOCTYPE html>
<html lang="<?php echo 'en' === zenyo_lang() ? 'en' : 'sr-Latn-RS'; ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<meta name="robots" content="noindex">
<title><?php echo esc_html( $text ); ?></title>
<style>body{margin:0;min-height:100vh;display:flex;flex-direction:column;align-items:center;justify-content:center;gap:20px;font:16px/1.5 system-ui,sans-serif;background:#f4f2ee;color:#111;text-align:center;padding:24px;box-sizing:border-box}button{font:inherit;padding:12px 28px;border:0;background:#111;color:#fff;cursor:pointer}</style>
</head>
<body>
<p><?php echo esc_html( $text ); ?></p>
<form id="zy-bank" method="post" action="<?php echo esc_url( $this->get_option( 'gateway_url' ) ); ?>">
		<?php foreach ( $fields as $name => $value ) : ?>
<input type="hidden" name="<?php echo esc_attr( $name ); ?>" value="<?php echo esc_attr( $value ); ?>">
		<?php endforeach; ?>
<noscript><button type="submit"><?php esc_html_e( 'Continue', 'zenyo' ); ?></button></noscript>
</form>
<script>document.getElementById('zy-bank').submit();</script>
</body>
</html>
		<?php
		exit;
	}

	/* ---------- 2. Odgovor banke ---------- */

	/** Polja koja banka salje, kao obican tekst. Nazivi su sa velikim slovima, tacno kako ih banka pise. */
	private function posted() {
		$out = array();
		foreach ( $_POST as $name => $value ) { // phpcs:ignore
			if ( is_string( $value ) ) {
				$out[ (string) $name ] = trim( wp_unslash( $value ) );
			}
		}
		if ( ! isset( $out['Rrn'] ) && isset( $out['RRN'] ) ) {
			$out['Rrn'] = $out['RRN'];
		}
		return $out;
	}

	private function field( $p, $name ) {
		return isset( $p[ $name ] ) ? (string) $p[ $name ] : '';
	}

	/**
	 * Provera potpisa banke. Podaci se redjaju tacno ovako:
	 *   MerchantId;TerminalId;PurchaseTime;OrderId,Delay;Xid;CurrencyId,AltCurrencyId;Amount,AltAmount;SessionData;TranCode;ApprovalCode;
	 * (Delay i "Alt" polja se dodaju, sa zarezom, samo kad postoje.)
	 */
	private function verify( $p ) {
		$signature = base64_decode( $this->field( $p, 'Signature' ), true ); // phpcs:ignore
		if ( ! $signature ) {
			return false;
		}
		$with = function ( $main, $extra ) use ( $p ) {
			$extra = $this->field( $p, $extra );
			return $this->field( $p, $main ) . ( '' !== $extra ? ',' . $extra : '' );
		};
		// Kad se kupac vraca preko pregledaca, banka polje Delay ne salje, ali ga je potpisala
		// (utvrdjeno na probnom sistemu). Tada probamo i sa vrednoscu koju mi saljemo.
		$orders = array( $with( 'OrderID', 'Delay' ) );
		$delay  = $this->delay();
		if ( '' === $this->field( $p, 'Delay' ) && '' !== $delay ) {
			$orders[] = $this->field( $p, 'OrderID' ) . ',' . $delay;
		}
		$cert = openssl_pkey_get_public( (string) file_get_contents( (string) $this->get_option( 'server_cert' ) ) ); // phpcs:ignore
		$data = '';
		foreach ( $orders as $order_part ) {
			$data = implode(
				';',
				array(
					$this->field( $p, 'MerchantID' ),
					$this->field( $p, 'TerminalID' ),
					$this->field( $p, 'PurchaseTime' ),
					$order_part,
					$this->field( $p, 'XID' ),
					$with( 'Currency', 'AltCurrency' ),
					$with( 'TotalAmount', 'AltTotalAmount' ),
					$this->field( $p, 'SD' ),
					$this->field( $p, 'TranCode' ),
					$this->field( $p, 'ApprovalCode' ),
				)
			) . ';';

			// Banka potpisuje sa SHA-512 (utvrdjeno na probnom sistemu); uputstvo algoritam ne navodi,
			// a njen stari primer koristi SHA1, pa ostaju i ostali. Kljuc banke je u svakom slucaju isti.
			foreach ( array( OPENSSL_ALGO_SHA512, OPENSSL_ALGO_SHA256, OPENSSL_ALGO_SHA1 ) as $algo ) {
				if ( $cert && 1 === openssl_verify( $data, $signature, $cert, $algo ) ) {
					return true;
				}
			}
		}
		// Za trazenje uzroka: tacno sta smo proveravali i koji potpis je stigao (potpis nije tajna).
		$this->log( 'Potpis banke ne odgovara. Podaci: ' . $data . ' | potpis (' . strlen( $signature ) . ' bajtova): ' . base64_encode( $signature ) . ' | polja: ' . implode( ',', array_keys( $p ) ), 'error' ); // phpcs:ignore
		return false;
	}

	/** Porudzbina iz broja koji smo poslali banci ("1234-2" -> porudzbina 1234). */
	private function order_from_bank_id( $bank_id ) {
		return preg_match( '/^(\d+)-\d+$/', (string) $bank_id, $m ) ? wc_get_order( (int) $m[1] ) : false;
	}

	/** Da li tajna oznaka (SD) odgovara pokusaju placanja koji smo mi zapoceli. */
	private function attempt_matches( $order, $bank_id, $sd ) {
		$attempts = (array) $order->get_meta( '_zenyo_upc_attempts' );
		return '' !== $sd && isset( $attempts[ $bank_id ] ) && hash_equals( (string) $attempts[ $bank_id ], (string) $sd );
	}

	/**
	 * Upisuje rezultat placanja u porudzbinu. Poziva se SAMO za podatke sa ispravnim potpisom banke.
	 * Vraca prazan tekst ako je sve u redu, inace razlog zbog kog placanje ne prihvatamo
	 * (tada banci javljamo da ga ponisti).
	 */
	private function apply_result( $order, $p ) {
		$bank_id = $this->field( $p, 'OrderID' );
		$code    = $this->field( $p, 'TranCode' );

		if ( $this->field( $p, 'MerchantID' ) !== (string) $this->get_option( 'merchant_id' ) || $this->field( $p, 'TerminalID' ) !== (string) $this->get_option( 'terminal_id' ) ) {
			return 'wrong merchant';
		}
		if ( ! $this->attempt_matches( $order, $bank_id, $this->field( $p, 'SD' ) ) ) {
			return 'unknown payment attempt';
		}

		$order->update_meta_data( '_zenyo_upc_trancode', $code );

		if ( '000' !== $code ) {
			// Placanje nije uspelo. Porudzbinu koja je vec placena (drugim pokusajem) ne diramo.
			if ( ! $order->is_paid() ) {
				if ( in_array( $code, array( '501', '502' ), true ) ) {
					// Kupac je odustao ili je predugo cekao: porudzbina ostaje "ceka placanje", da moze da pokusa ponovo.
					$order->add_order_note( 'Kartica: kupac je odustao na stranici banke (' . $bank_id . ', kod ' . $code . ').' );
					$order->save();
				} else {
					$order->update_status( 'failed', 'Kartica: placanje nije uspelo (' . $bank_id . ', kod ' . $code . ' - ' . self::code_text( $code ) . ').' );
				}
			}
			return '';
		}

		if ( $order->is_paid() ) {
			// Isti odgovor moze da stigne vise puta. Drugi placen pokusaj za istu porudzbinu ne prihvatamo.
			return $order->get_meta( '_zenyo_upc_paid_id' ) === $bank_id ? '' : 'order already paid';
		}
		if ( $this->field( $p, 'Currency' ) !== self::CURRENCY_RSD || $this->field( $p, 'TotalAmount' ) !== $this->amount_minor( $order ) ) {
			$order->add_order_note( 'Kartica: banka je javila iznos ' . $this->field( $p, 'TotalAmount' ) . ' (valuta ' . $this->field( $p, 'Currency' ) . '), a porudzbina je ' . $this->amount_minor( $order ) . '. Placanje NIJE prihvaceno.' );
			return 'amount mismatch';
		}

		// Pri povratku preko pregledaca banka ne salje Delay, pa tada vazi ono sto smo mi trazili.
		$preauth = '1' === ( isset( $p['Delay'] ) ? $this->field( $p, 'Delay' ) : $this->delay() );
		$order->update_meta_data( '_zenyo_upc_paid_id', $bank_id );
		$order->update_meta_data( '_zenyo_upc_xid', $this->field( $p, 'XID' ) );
		$order->update_meta_data( '_zenyo_upc_rrn', $this->field( $p, 'Rrn' ) );
		$order->update_meta_data( '_zenyo_upc_approval', $this->field( $p, 'ApprovalCode' ) );
		$order->update_meta_data( '_zenyo_upc_card', $this->field( $p, 'ProxyPan' ) );
		$order->update_meta_data( '_zenyo_upc_time', $this->field( $p, 'PurchaseTime' ) );
		$order->update_meta_data( '_zenyo_upc_preauth', $preauth ? 'yes' : 'no' );
		$order->add_order_note(
			sprintf(
				'Kartica: banka je odobrila placanje. Broj kod banke: %s, autorizacioni kod: %s, RRN: %s, kartica: %s.%s',
				$bank_id,
				$this->field( $p, 'ApprovalCode' ),
				$this->field( $p, 'Rrn' ),
				$this->field( $p, 'ProxyPan' ),
				$preauth ? ' NOVAC JE SAMO REZERVISAN: kad posaljes paket, potvrdi naplatu u Trgovackom portalu banke (najkasnije za 7 dana).' : ''
			)
		);
		// Porudzbina prelazi u "Processing", zaliha se skida, kupac i prodavac dobijaju mejl.
		$order->payment_complete( '' !== $this->field( $p, 'Rrn' ) ? $this->field( $p, 'Rrn' ) : $this->field( $p, 'XID' ) );
		return '';
	}

	/** Adresa na koju banka vraca kupca posle placanja. */
	private function return_url( $order ) {
		return add_query_arg(
			array(
				'order' => $order->get_id(),
				'key'   => $order->get_order_key(),
			),
			untrailingslashit( set_url_scheme( get_option( 'home' ) ) ) . '/wc-api/zenyo_upc_return/'
		);
	}

	/**
	 * NOTIFY_URL: banka nam direktno (bez kupcevog pregledaca) javlja rezultat placanja.
	 * Odgovaramo obicnim tekstom, red po red. "Response.action=approve" znaci da placanje prihvatamo;
	 * "reverse" znaci da banka treba da ga ponisti i vrati novac.
	 */
	public function handle_notify() {
		$p     = $this->posted();
		$order = $this->order_from_bank_id( $this->field( $p, 'OrderID' ) );

		$log = $p;
		unset( $log['Signature'] );
		$this->log( 'Banka javlja: ' . wp_json_encode( $log ) );

		if ( ! $this->verify( $p ) ) {
			$reason = 'invalid signature';
		} elseif ( ! $order ) {
			$reason = 'unknown order';
		} else {
			$reason = $this->apply_result( $order, $p );
		}
		if ( '' !== $reason ) {
			$this->log( 'Placanje nije prihvaceno (' . $this->field( $p, 'OrderID' ) . '): ' . $reason, 'error' );
		}

		$lines = array(
			'MerchantID'          => $this->field( $p, 'MerchantID' ),
			'TerminalID'          => $this->field( $p, 'TerminalID' ),
			'OrderID'             => $this->field( $p, 'OrderID' ),
			'Currency'            => $this->field( $p, 'Currency' ),
			'TotalAmount'         => $this->field( $p, 'TotalAmount' ),
			'XID'                 => $this->field( $p, 'XID' ),
			'PurchaseTime'        => $this->field( $p, 'PurchaseTime' ),
			'Response.action'     => '' === $reason ? 'approve' : 'reverse',
			'Response.reason'     => '' === $reason ? 'ok' : $reason,
			'Response.forwardUrl' => ( $order && '' === $reason ) ? $this->return_url( $order ) : '',
		);
		nocache_headers();
		header( 'Content-Type: text/plain; charset=utf-8' );
		foreach ( $lines as $name => $value ) {
			echo $name . '=' . str_replace( array( "\r", "\n" ), ' ', $value ) . "\n"; // phpcs:ignore
		}
		exit;
	}

	/* ---------- 3. Kupac se vraca sa stranice banke ---------- */

	/**
	 * SUCCESS_URL i FAILURE_URL (ista adresa): kupcev pregledac stize sa stranice banke.
	 * Rezultat je do tada obicno vec upisan (NOTIFY_URL). Ako nije, a banka je preko pregledaca
	 * poslala potpisane podatke, upisujemo ga ovde. Nepotpisani podaci nikad ne mogu da oznace
	 * porudzbinu kao placenu.
	 */
	public function handle_return() {
		$p       = $this->posted();
		$bank_id = $this->field( $p, 'OrderID' );
		$order   = false;

		if ( isset( $_GET['order'], $_GET['key'] ) ) { // phpcs:ignore
			$order = wc_get_order( absint( $_GET['order'] ) ); // phpcs:ignore
			if ( $order && ! hash_equals( $order->get_order_key(), sanitize_text_field( wp_unslash( $_GET['key'] ) ) ) ) { // phpcs:ignore
				$order = false;
			}
		}
		if ( ! $order && '' !== $bank_id ) {
			$order = $this->order_from_bank_id( $bank_id );
			if ( $order && ! $this->attempt_matches( $order, $bank_id, $this->field( $p, 'SD' ) ) ) {
				$order = false;
			}
		}
		if ( ! $order || self::ID !== $order->get_payment_method() ) {
			wp_safe_redirect( wc_get_checkout_url() );
			exit;
		}

		$code = $this->field( $p, 'TranCode' );
		if ( '' !== $this->field( $p, 'Signature' ) && $this->verify( $p ) ) {
			$order  = wc_get_order( $order->get_id() ); // sveze stanje
			$reason = $this->apply_result( $order, $p );
			if ( '' !== $reason ) {
				$this->log( 'Povratak kupca, placanje nije prihvaceno (' . $bank_id . '): ' . $reason, 'error' );
			}
		} elseif ( '' !== $code && '000' !== $code && ! $order->is_paid() && $order->has_status( 'pending' ) && $this->attempt_matches( $order, $bank_id, $this->field( $p, 'SD' ) ) ) {
			// Banka nije stigla da javi direktno, a kupac se vratio sa neuspehom. Belezimo ga, da ne ostane "ceka placanje".
			$order->update_meta_data( '_zenyo_upc_trancode', $code );
			if ( in_array( $code, array( '501', '502' ), true ) ) {
				$order->save();
			} else {
				$order->update_status( 'failed', 'Kartica: placanje nije uspelo (' . $bank_id . ', kod ' . $code . ' - ' . self::code_text( $code ) . ').' );
			}
		}

		// Kupca vracamo na jezik na kom je kupovao.
		$order    = wc_get_order( $order->get_id() );
		$switched = zenyo_switch_lang( 'en' === $order->get_meta( '_zenyo_lang' ) ? 'en' : 'sr' );
		if ( $order->is_paid() ) {
			$url = $order->get_checkout_order_received_url(); // "Hvala"
		} elseif ( $order->has_status( 'failed' ) ) {
			// Nazad na naplatu, gde je korpa netaknuta, pa kupac odmah moze da pokusa ponovo ili izabere pouzece.
			// (Stranica "porudzbina primljena" bi ispraznila korpu.) Nov pokusaj ide na istu porudzbinu.
			$url = add_query_arg( 'zy_card', 'failed', wc_get_checkout_url() );
		} else {
			// Odustao je (ili rezultat jos nije stigao): nazad na naplatu, korpa je netaknuta.
			$url = add_query_arg( 'zy_card', in_array( (string) $order->get_meta( '_zenyo_upc_trancode' ), array( '501', '502' ), true ) || in_array( $code, array( '501', '502' ), true ) ? 'cancelled' : 'pending', wc_get_checkout_url() );
		}
		if ( $switched ) {
			zenyo_restore_lang();
		}

		// 303: pregledac sledecu stranicu otvara obicnim GET zahtevom, pa ponovo salje i kolacic korpe.
		nocache_headers();
		wp_safe_redirect( $url, 303 );
		exit;
	}

	/** Kratko objasnjenje koda koji vraca banka (za belesku uz porudzbinu u adminu). */
	public static function code_text( $code ) {
		$codes = array(
			'000' => 'odobreno',
			'101' => 'neispravni podaci kartice',
			'105' => 'banka izdavalac nije odobrila',
			'108' => 'izgubljena ili ukradena kartica',
			'111' => 'kartica ne postoji',
			'116' => 'nema dovoljno sredstava',
			'130' => 'prekoracen limit',
			'290' => 'banka izdavalac nije dostupna',
			'291' => 'tehnicki problem',
			'401' => 'neispravan format zahteva',
			'402' => 'neispravni podaci trgovca',
			'403' => 'greska u komunikaciji',
			'404' => 'kupac nije potvrdio identitet (3-D Secure)',
			'405' => 'neispravan potpis',
			'407' => 'trgovac nije aktivan',
			'410' => 'porudzbina je vec placena',
			'411' => 'vreme zahteva je zastarelo',
			'412' => 'ponovljen broj porudzbine',
			'420' => 'prekoracen dnevni limit',
			'430' => 'banka je zabranila transakciju',
			'431' => '3-D Secure nije prihvacen',
			'432' => 'kartica je na stop listi',
			'501' => 'kupac je odustao',
			'502' => 'istekla sesija na stranici banke',
			'503' => 'prodavnica je ponistila transakciju',
			'504' => 'banka je ponistila transakciju',
		);
		return isset( $codes[ $code ] ) ? $codes[ $code ] : 'vidi tabelu kodova u uputstvu banke';
	}
}

// Kupac se vratio na naplatu bez placanja: kazemo mu sta se desilo i da nista nije naplaceno.
add_action(
	'template_redirect',
	function () {
		if ( empty( $_GET['zy_card'] ) || ! function_exists( 'is_checkout' ) || ! is_checkout() ) { // phpcs:ignore
			return;
		}
		$state = sanitize_key( wp_unslash( $_GET['zy_card'] ) ); // phpcs:ignore
		$type  = 'notice';
		if ( 'cancelled' === $state ) {
			$message = __( 'Payment was cancelled and nothing has been charged. Your cart has been kept, so you can try again or choose another payment method.', 'zenyo' );
		} elseif ( 'failed' === $state ) {
			$message = __( 'The card payment did not go through and nothing has been charged. Your cart has been kept, so you can try again or choose another payment method.', 'zenyo' );
			$type    = 'error';
		} else {
			$message = __( 'We have not received the payment result from the bank yet. If the payment went through, you will get a confirmation email shortly; otherwise you can try again.', 'zenyo' );
		}
		if ( ! wc_has_notice( $message, $type ) ) {
			wc_add_notice( $message, $type );
		}
	}
);
