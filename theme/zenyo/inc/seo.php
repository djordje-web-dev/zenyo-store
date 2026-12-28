<?php
/**
 * Ono sto citaju pretrazivaci (Google) i drustvene mreze kad neko podeli link:
 *   - naslov kartice u pregledacu
 *   - kratak opis stranice (ispisuje se u rezultatima pretrage)
 *   - "glavna" adresa stranice (canonical), da ista stranica ne bude upisana dvaput
 *   - slika i tekst za deljenje linka (Viber, Instagram, Facebook...)
 *   - mapa sajta (spisak stranica za Google): /wp-sitemap.xml
 *
 * Naslov i opis pocetne menjaju se u adminu: Appearance -> Customize -> "ZENYO - kontakt i firma".
 * Ostale stranice opis uzimaju iz svog sadrzaja (kratak opis proizvoda, opis kategorije, pocetak teksta).
 */

/* ---------- Naslov ---------- */

// "Trening kimono za džudo | ZENYO" umesto "... – ZENYO Store".
add_filter(
	'document_title_separator',
	function () {
		return '|';
	}
);
add_filter(
	'document_title_parts',
	function ( $parts ) {
		if ( is_front_page() ) {
			return array( 'title' => zenyo_opt( 'seo_title' ) );
		}
		$parts['site'] = 'ZENYO';
		unset( $parts['tagline'] );
		return $parts;
	}
);

/* ---------- Opis ---------- */

/** Skracuje tekst na oko 155 znakova (toliko Google prikaze), bez secenja usred reci. */
function zenyo_seo_trim( $text ) {
	$text = trim( preg_replace( '/\s+/u', ' ', wp_strip_all_tags( strip_shortcodes( (string) $text ) ) ) );
	if ( mb_strlen( $text ) <= 155 ) {
		return $text;
	}
	$cut = mb_substr( $text, 0, 153 );
	$pos = mb_strrpos( $cut, ' ' );
	return rtrim( $pos ? mb_substr( $cut, 0, $pos ) : $cut, ' ,;:-–—' ) . '…';
}

/** Opis trenutne stranice. Prazno za stranice koje ne treba da budu u pretrazi (korpa, naplata). */
function zenyo_seo_description() {
	if ( function_exists( 'is_cart' ) && ( is_cart() || is_checkout() || is_account_page() ) ) {
		return '';
	}
	if ( is_front_page() || ( function_exists( 'is_shop' ) && is_shop() ) ) {
		return zenyo_seo_trim( zenyo_opt( 'seo_description' ) );
	}
	if ( function_exists( 'is_product' ) && is_product() ) {
		$product = wc_get_product( get_queried_object_id() );
		if ( $product ) {
			$text = $product->get_short_description();
			if ( '' === trim( wp_strip_all_tags( $text ) ) ) {
				$text = $product->get_description();
			}
			$text = zenyo_seo_trim( $text );
			// Uz opis ide i naziv, da se zna o cemu je rec i kad je opis kratak (npr. samo "Tezina tkanine: 500 g").
			if ( '' !== $text && ! preg_match( '/[.!?…]$/u', $text ) ) {
				$text .= '.';
			}
			return zenyo_seo_trim( $product->get_name() . '. ' . $text . ( '' !== $text ? ' ' : '' ) . zenyo_opt( 'delivery_line' ) . '.' );
		}
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$term = get_queried_object();
		$text = $term ? zenyo_seo_trim( $term->description ) : '';
		// Kategorija bez svog opisa dobija naziv i opsti opis prodavnice.
		return $term ? zenyo_seo_trim( $term->name . '. ' . ( '' !== $text ? $text : zenyo_opt( 'seo_description' ) ) ) : '';
	}
	if ( is_singular() ) {
		$post = get_queried_object();
		if ( $post instanceof WP_Post ) {
			$text = has_excerpt( $post ) ? get_the_excerpt( $post ) : apply_filters( 'the_content', $post->post_content ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
			return zenyo_seo_trim( $text );
		}
	}
	return '';
}

/* ---------- Glavna adresa stranice ---------- */

/** Adresa trenutne stranice bez suvisnih dodataka. WordPress je sam ispisuje za proizvode i stranice. */
function zenyo_seo_url() {
	if ( is_front_page() ) {
		return home_url( '/' );
	}
	if ( function_exists( 'is_shop' ) && is_shop() ) {
		return zenyo_is_view_all() ? add_query_arg( 'view', 'all', zenyo_shop_url() ) : zenyo_shop_url();
	}
	if ( is_tax() || is_category() ) {
		$link = get_term_link( get_queried_object() );
		return is_wp_error( $link ) ? '' : $link;
	}
	if ( is_singular() ) {
		return (string) wp_get_canonical_url();
	}
	return '';
}

/* ---------- Slika za deljenje linka ---------- */

function zenyo_seo_image() {
	if ( function_exists( 'is_product' ) && is_product() ) {
		$id = get_post_thumbnail_id( get_queried_object_id() );
		if ( $id ) {
			return (string) wp_get_attachment_image_url( $id, 'large' );
		}
	}
	if ( function_exists( 'is_product_category' ) && is_product_category() ) {
		$id = (int) get_term_meta( get_queried_object_id(), 'thumbnail_id', true );
		if ( $id ) {
			return (string) wp_get_attachment_image_url( $id, 'large' );
		}
	}
	return zenyo_hero_poster_url();
}

/* ---------- Ispis u <head> ---------- */

add_action(
	'wp_head',
	function () {
		$description = zenyo_seo_description();
		$url         = zenyo_seo_url();
		$title       = wp_get_document_title();

		// Google Search Console: dokaz da je sajt nas. Google ga trazi na pocetnoj strani.
		$verification = preg_replace( '/^google-site-verification=/', '', trim( zenyo_opt( 'google_verification' ) ) );
		if ( is_front_page() && '' !== $verification ) {
			printf( '<meta name="google-site-verification" content="%s">' . "\n", esc_attr( $verification ) );
		}

		if ( '' !== $description ) {
			printf( '<meta name="description" content="%s">' . "\n", esc_attr( $description ) );
		}
		// Za proizvode i stranice WordPress sam ispisuje canonical; mi dodajemo za pocetnu, prodavnicu i kategorije.
		if ( '' !== $url && ! is_singular() ) {
			printf( '<link rel="canonical" href="%s">' . "\n", esc_url( $url ) );
		}

		$og = array(
			'og:site_name'   => 'ZENYO',
			'og:locale'      => 'sr_RS',
			'og:type'        => ( function_exists( 'is_product' ) && is_product() ) ? 'product' : 'website',
			'og:title'       => $title,
			'og:description' => $description,
			'og:url'         => $url,
			'og:image'       => zenyo_seo_image(),
		);
		foreach ( $og as $property => $content ) {
			if ( '' !== (string) $content ) {
				printf( '<meta property="%s" content="%s">' . "\n", esc_attr( $property ), esc_attr( $content ) );
			}
		}
		echo '<meta name="twitter:card" content="summary_large_image">' . "\n";

		// Pocetna: podaci o prodavnici u obliku koji Google razume (naziv, adresa sajta, Instagram).
		if ( is_front_page() ) {
			$org = array(
				'@context' => 'https://schema.org',
				'@type'    => 'OnlineStore',
				'name'     => 'ZENYO',
				'url'      => home_url( '/' ),
				'email'    => zenyo_opt( 'email' ),
				'sameAs'   => array( zenyo_opt( 'instagram_url' ) ),
			);
			echo '<script type="application/ld+json">' . wp_json_encode( $org, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE ) . '</script>' . "\n";
		}
	},
	5
);

/* ---------- Mapa sajta ---------- */

// Sajt nema blog ni javne korisnike, pa ih izbacujemo iz mape sajta.
add_filter(
	'wp_sitemaps_add_provider',
	function ( $provider, $name ) {
		return 'users' === $name ? false : $provider;
	},
	10,
	2
);
add_filter(
	'wp_sitemaps_post_types',
	function ( $types ) {
		unset( $types['post'] );
		return $types;
	}
);
add_filter(
	'wp_sitemaps_taxonomies',
	function ( $taxonomies ) {
		return array_intersect_key( $taxonomies, array( 'product_cat' => true ) );
	}
);
// Korpa, naplata i nalog nisu stranice za pretragu.
add_filter(
	'wp_sitemaps_posts_query_args',
	function ( $args, $post_type ) {
		if ( 'page' === $post_type && function_exists( 'wc_get_page_id' ) ) {
			$skip                 = array_filter( array_map( 'wc_get_page_id', array( 'cart', 'checkout', 'myaccount' ) ), function ( $id ) { return $id > 0; } );
			$args['post__not_in'] = array_merge( isset( $args['post__not_in'] ) ? (array) $args['post__not_in'] : array(), $skip );
		}
		return $args;
	},
	20,
	2
);
