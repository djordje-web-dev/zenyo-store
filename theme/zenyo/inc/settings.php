<?php
/**
 * Kontakt i podaci firme.
 *
 * Menjaju se u adminu: Appearance -> Customize -> "ZENYO - kontakt i firma".
 * Vrednosti ispod su podaci firme dobijeni 14. 11. 2026; telefon, skraceno poslovno ime i postanski broj ispravljeni 23. 12. 2026. Ako se nesto promeni, menja se u adminu, ne ovde.
 */

function zenyo_settings_fields() {
	return array(
		'call_phone'    => array( 'Telefon u zaglavlju (slusalica)', '+381 65 32 66 900' ),
		'company_name'  => array( 'Naziv firme', 'MILIVOJ ĆUK PR ZEUGMA' ),
		'company_pib'   => array( 'PIB', '112796305' ),
		'company_mb'    => array( 'Maticni broj', '66360822' ),
		'email'         => array( 'Mejl', 'zenyofightstore@gmail.com' ),
		'office_phone'  => array( 'Telefon u futeru', '+381 65 32 66 900' ),
		'instagram_url' => array( 'Instagram link', 'https://www.instagram.com/zenyostore/' ),
		// Google Search Console: vrednost iz oznake "google-site-verification" (samo kod, bez "google-site-verification=").
		'google_verification' => array( 'Google Search Console: kod za proveru sajta', 'RNfMFcK2yJs0XIOpTyVSKtcPSgyUbTiqwQluO8jW0XE' ),
		// Ovih sest polja se u bazi cuva pod imenom sa "_sr" na kraju (ostalo iz vremena kad je sajt imao i engleski).
		// U kodu se traze bez toga: zenyo_opt( 'address' ).
		'address_sr'         => array( 'Adresa', 'Karagačka 134A, 11224 Vrčin, Srbija' ),
		'delivery_line_sr'   => array( 'Proizvod: rok isporuke', 'Isporuka za 1–3 radna dana' ),
		'returns_summary_sr' => array( 'Proizvod: kratko o povracaju i zameni', '' ),
		'hero_text_sr'       => array( 'Pocetna: recenica iznad dugmeta Prodavnica', 'adidas Combat Sports oprema za džudo.' ),
		// Za Google: naslov kartice na pocetnoj i kratak opis sajta (do 155 znakova) koji se vidi u rezultatima pretrage.
		'seo_title_sr'       => array( 'Google: naslov pocetne', 'ZENYO | Oprema za džudo i predmeti japanske inspiracije' ),
		'seo_description_sr' => array( 'Google: opis sajta (do 155 znakova)', 'ZENYO internet prodavnica: kimona i pojasevi za džudo, umetnost, nakit i dodaci inspirisani džudoom i japanskom kulturom. Dostava u Srbiji.' ),
	);
}

/** Ime pod kojim se podesavanje cuva: "address" -> "address_sr" za polja koja se tako cuvaju; prazno ako ne postoji. */
function zenyo_settings_key( $key ) {
	$fields = zenyo_settings_fields();
	if ( isset( $fields[ $key . '_sr' ] ) ) {
		return $key . '_sr';
	}
	return isset( $fields[ $key ] ) ? $key : '';
}

/** Video na pocetnoj: onaj izabran u adminu, ili fajl iz teme ako nista nije izabrano. */
function zenyo_hero_video_url() {
	$id  = (int) get_theme_mod( 'zenyo_hero_video', 0 );
	$url = $id ? wp_get_attachment_url( $id ) : '';
	return $url ? $url : ZENYO_URI . '/assets/video/hero.mp4';
}

/** Slika koja se vidi dok se video ucitava. */
function zenyo_hero_poster_url() {
	$id  = (int) get_theme_mod( 'zenyo_hero_poster', 0 );
	$url = $id ? wp_get_attachment_image_url( $id, 'full' ) : '';
	return $url ? $url : ZENYO_URI . '/assets/img/hero-poster.jpg';
}

/** Uspravan video za telefon: onaj izabran u adminu, ili fajl iz teme ako nista nije izabrano. */
function zenyo_hero_phone_video_url() {
	$id  = (int) get_theme_mod( 'zenyo_hero_video_phone', 0 );
	$url = $id ? (string) wp_get_attachment_url( $id ) : '';
	return $url ? $url : ZENYO_URI . '/assets/video/hero-phone.mp4';
}

/** Uspravna slika za telefon dok se video ucitava: ona izabrana u adminu, ili fajl iz teme. */
function zenyo_hero_phone_poster_url() {
	$id  = (int) get_theme_mod( 'zenyo_hero_poster_phone', 0 );
	$url = $id ? (string) wp_get_attachment_image_url( $id, 'full' ) : '';
	return $url ? $url : ZENYO_URI . '/assets/img/hero-poster-phone.jpg';
}

/** Vrednost podesavanja, ili primer iz dizajna ako nista nije uneto. */
function zenyo_opt( $key ) {
	$fields = zenyo_settings_fields();
	$stored = zenyo_settings_key( $key );
	if ( '' === $stored ) {
		return (string) get_theme_mod( 'zenyo_' . $key, '' );
	}
	return (string) get_theme_mod( 'zenyo_' . $stored, $fields[ $stored ][1] );
}

/** Instagram nalog iz linka: "https://www.instagram.com/zenyostore/" -> "@zenyostore" */
function zenyo_instagram_handle() {
	$path = trim( (string) wp_parse_url( zenyo_opt( 'instagram_url' ), PHP_URL_PATH ), '/' );
	return '' !== $path ? '@' . $path : 'Instagram';
}

/**
 * Kratak kod za tekstove stranica, da se podaci firme pisu na jednom mestu (Customizer):
 *   [zenyo key="company_name"]   naziv firme        [zenyo key="email_link"]  mejl kao link
 *   [zenyo key="address"]        adresa             [zenyo key="phone_link"]  telefon kao link
 *   [zenyo key="company_pib"]    PIB                [zenyo key="instagram_link"]
 *   [zenyo key="company_mb"]     maticni broj
 */
add_shortcode(
	'zenyo',
	function ( $atts ) {
		$key = isset( $atts['key'] ) ? sanitize_key( $atts['key'] ) : '';
		if ( 'email_link' === $key ) {
			$email = zenyo_opt( 'email' );
			return '<a href="' . esc_attr( 'mailto:' . $email ) . '">' . esc_html( $email ) . '</a>';
		}
		if ( 'phone_link' === $key ) {
			$phone = zenyo_opt( 'office_phone' );
			return '<a href="' . esc_attr( zenyo_tel_href( $phone ) ) . '">' . esc_html( $phone ) . '</a>';
		}
		if ( 'instagram_link' === $key ) {
			return '<a href="' . esc_url( zenyo_opt( 'instagram_url' ) ) . '" rel="noopener">' . esc_html( zenyo_instagram_handle() ) . '</a>';
		}
		return '' !== zenyo_settings_key( $key ) ? esc_html( zenyo_opt( $key ) ) : '';
	}
);

/** "+381 60 555 0123" -> "tel:+381605550123" */
function zenyo_tel_href( $phone ) {
	return 'tel:' . preg_replace( '/[^0-9+]/', '', $phone );
}

add_action(
	'customize_register',
	function ( $wp_customize ) {
		$wp_customize->add_section(
			'zenyo_contact',
			array(
				'title'    => 'ZENYO - kontakt i firma',
				'priority' => 30,
			)
		);
		foreach ( zenyo_settings_fields() as $key => $field ) {
			$wp_customize->add_setting(
				'zenyo_' . $key,
				array(
					'default'           => $field[1],
					'sanitize_callback' => 'instagram_url' === $key ? 'esc_url_raw' : 'sanitize_text_field',
				)
			);
			$wp_customize->add_control(
				'zenyo_' . $key,
				array(
					'label'   => $field[0],
					'section' => 'zenyo_contact',
					'type'    => 'instagram_url' === $key ? 'url' : 'text',
				)
			);
		}

		// Pocetna strana: video i slika dok se video ucitava.
		$wp_customize->add_setting( 'zenyo_hero_video', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'zenyo_hero_video',
				array(
					'label'       => 'Pocetna: video u pozadini',
					'description' => 'MP4, 1920x1080, bez zvuka, 12-15 sekundi, do 10 MB.',
					'section'     => 'zenyo_contact',
					'mime_type'   => 'video',
				)
			)
		);
		$wp_customize->add_setting( 'zenyo_hero_poster', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'zenyo_hero_poster',
				array(
					'label'       => 'Pocetna: slika dok se video ucitava',
					'section'     => 'zenyo_contact',
					'mime_type'   => 'image',
				)
			)
		);

		// Isto to, ali uspravno, za telefon i uspravno okrenut tablet. Oba polja su neobavezna.
		$wp_customize->add_setting( 'zenyo_hero_video_phone', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'zenyo_hero_video_phone',
				array(
					'label'       => 'Pocetna: video za telefon (uspravan)',
					'description' => 'MP4, 1080x1920 (uspravno), bez zvuka, do 4 MB. Prazno = uspravan video iz teme.',
					'section'     => 'zenyo_contact',
					'mime_type'   => 'video',
				)
			)
		);
		$wp_customize->add_setting( 'zenyo_hero_poster_phone', array( 'default' => 0, 'sanitize_callback' => 'absint' ) );
		$wp_customize->add_control(
			new WP_Customize_Media_Control(
				$wp_customize,
				'zenyo_hero_poster_phone',
				array(
					'label'       => 'Pocetna: slika za telefon dok se video ucitava (uspravna)',
					'description' => 'Prvi kadar uspravnog videa. Prazno = uspravna slika iz teme.',
					'section'     => 'zenyo_contact',
					'mime_type'   => 'image',
				)
			)
		);
	}
);
