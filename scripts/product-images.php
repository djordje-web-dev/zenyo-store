<?php
/**
 * Prave fotografije proizvoda (seed/images): glavna slika, galerija i slika po boji.
 * Pokrece se kroz setup.sh posle kataloga, a moze i samostalno:
 *   docker compose run --rm cli eval-file /scripts/product-images.php
 *
 * Glavna slika i galerija se postavljaju jednom po proizvodu (pamti se u polju _zenyo_photos), a preskace se
 * i proizvod kome su slike rucno menjane u adminu. Slika po boji se upisuje samo varijaciji koja je nema.
 * Zato ponovno pokretanje ne gazi izmene iz admina.
 *
 * Slike su smanjene na najvise 1800 px po duzoj strani; originali su kod fotografa.
 */

require_once ( getenv( 'ZENYO_SCRIPTS' ) ?: '/scripts' ) . '/lib-image.php';

const ZENYO_PHOTOS_VERSION = '2026-12';

/** "gi-ijf", 3 => [ gi-ijf-01.jpg, gi-ijf-02.jpg, gi-ijf-03.jpg ] */
function zenyo_photo_series( $prefix, $count ) {
	$out = array();
	for ( $n = 1; $n <= $count; $n++ ) {
		$out[] = sprintf( '%s-%02d.jpg', $prefix, $n );
	}
	return $out;
}

// sifra => [ 'images' => prva je glavna, ostale su galerija,
//            'focus'  => koji deo glavne slike ostaje u kadru kad se slika opseca,
//            'colours'=> boja => slika koja se prikaze kad kupac izabere tu boju,
//            'gallery'=> prefiks => [ boja => brojevi slika te boje ]: u galeriji se vide samo slike izabrane boje;
//                        slika bez boje (tabela velicina, oba kimona zajedno) vidi se uvek,
//            'preview'=> slika za uvecani prikaz u galeriji (Art): cela slika sa vodenim zigom ]
$zenyo_photos = array(
	'ZY-GI-IJF'   => array(
		'images'  => array_merge( zenyo_photo_series( 'gi-ijf', 10 ), array( 'gi-ijf-size-guide.jpg' ) ),
		'focus'   => '50% 30%',
		'colours' => array( 'White' => 'gi-ijf-01.jpg', 'Blue' => 'gi-ijf-02.jpg' ),
		'gallery' => array( 'gi-ijf' => array( 'White' => array( 1, 3, 6, 7, 9, 10 ), 'Blue' => array( 2, 4, 5, 8 ) ) ),
	),
	'ZY-GI-TRN'   => array(
		'images'  => array_merge( zenyo_photo_series( 'gi-training', 8 ), array( 'gi-training-size-guide.jpg' ) ),
		'focus'   => '50% 30%',
		'colours' => array( 'White' => 'gi-training-01.jpg', 'Blue' => 'gi-training-02.jpg' ),
		'gallery' => array( 'gi-training' => array( 'White' => array( 1, 3, 5, 7 ), 'Blue' => array( 2, 4, 6, 8 ) ) ),
	),
	'ZY-GI-KIDS'  => array(
		'images'  => array_merge( zenyo_photo_series( 'gi-kids', 10 ), array( 'gi-kids-size-guide.jpg' ) ),
		'focus'   => '50% 30%',
		'colours' => array( 'White' => 'gi-kids-01.jpg', 'Blue' => 'gi-kids-02.jpg' ),
		// Slika 5 prikazuje oba kimona, pa se vidi uz obe boje.
		'gallery' => array( 'gi-kids' => array( 'White' => array( 1, 3, 7, 9 ), 'Blue' => array( 2, 4, 6, 8, 10 ) ) ),
	),
	'ZY-BELT-COL' => array(
		'images'  => zenyo_photo_series( 'belt-coloured', 5 ),
		'focus'   => '50% 50%',
		// Zuti i zeleni pojas nemaju svoju fotografiju: za njih se prikazuje pocetna, zajednicka slika.
		'colours' => array( 'White' => 'belt-coloured-02.jpg', 'Yellow' => 'belt-coloured-01.jpg', 'Orange' => 'belt-coloured-03.jpg', 'Green' => 'belt-coloured-01.jpg', 'Brown' => 'belt-coloured-04.jpg', 'Blue' => 'belt-coloured-05.jpg' ),
	),
	'ZY-BELT-IJF' => array(
		// Prva je fotografija samog pojasa (polozena): stranica Belts prikazuje samo glavnu sliku, u polozenom kadru.
		'images' => array( 'belt-ijf-03.jpg', 'belt-ijf-01.jpg', 'belt-ijf-02.jpg' ),
		'focus'  => '50% 50%',
	),
	// Oprema: nacrti iz catalog.php (jos nemaju cenu).
	'ZY-EQ-BAG'   => array( 'images' => zenyo_photo_series( 'bag', 4 ) ),
	'ZY-EQ-BOARD' => array( 'images' => zenyo_photo_series( 'balance-board', 2 ) ),
	'ZY-EQ-ROPE'  => array( 'images' => zenyo_photo_series( 'battle-rope', 2 ) ),
	'ZY-EQ-GRIP'  => array( 'images' => zenyo_photo_series( 'grip-balls', 2 ) ),
	// Slika 3 je crvena vijaca (stigla kasnije).
	'ZY-EQ-JUMP'  => array( 'images' => zenyo_photo_series( 'jump-rope', 3 ) ),
	// Art: slika na platnu u prostoru (art-mock) i cela slika sa vodenim zigom za uvecani prikaz (artNN-preview).
	// Uvecani prikaz je napravljen iz PDF-a za stampu: napust opsecen, najvise 1800 px, preko svega natpis ZENYO.
	// Sami PDF-ovi za stampu se ne stavljaju na sajt.
	'ZY-ART-01'   => array( 'images' => array( 'art-mock-01.jpg' ), 'preview' => 'art01-preview.jpg' ),
	'ZY-ART-02'   => array( 'images' => array( 'art-mock-02.jpg' ), 'preview' => 'art02-preview.jpg' ),
	'ZY-ART-03'   => array( 'images' => array( 'art-mock-03.jpg' ), 'preview' => 'art03-preview.jpg' ),
	'ZY-ART-04'   => array( 'images' => array( 'art-mock-04.jpg' ), 'preview' => 'art04-preview.jpg' ),
	'ZY-ART-05'   => array( 'images' => array( 'art-mock-05.jpg' ), 'preview' => 'art05-preview.jpg' ),
	'ZY-ART-06'   => array( 'images' => array( 'art-mock-06.jpg' ), 'preview' => 'art06-preview.jpg' ),
	'ZY-ART-SET'  => array( 'images' => array( 'art-mock-01.jpg' ) ),
);

/** Da li je slika iz seed/images vec ubacena u biblioteku medija. */
function zenyo_image_imported( $file ) {
	return (bool) get_posts( array( 'post_type' => 'attachment', 'meta_key' => '_zenyo_seed', 'meta_value' => $file, 'numberposts' => 1, 'fields' => 'ids' ) );
}

foreach ( $zenyo_photos as $sku => $set ) {
	$product = wc_get_product( wc_get_product_id_by_sku( $sku ) );
	if ( ! $product ) {
		WP_CLI::warning( 'Nema proizvoda: ' . $sku );
		continue;
	}
	// Glavna slika i galerija: jednom po proizvodu, i samo ako slike nisu menjane u adminu.
	$current = (int) $product->get_image_id();
	$count   = 0;
	if ( ZENYO_PHOTOS_VERSION === (string) $product->get_meta( '_zenyo_photos' ) ) {
		$note = 'vec ima fotografije';
		// Dopuna: slika dodata u spisak naknadno, koja jos nikad nije ubacena, ide na kraj galerije.
		// Desava se jednom po slici, pa ako se kasnije ukloni u adminu, ne vraca se.
		$new_ids = array();
		foreach ( array_slice( $set['images'], 1 ) as $file ) {
			if ( ! zenyo_image_imported( $file ) && ( $id = zenyo_image( $file ) ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', $product->get_name() );
				$new_ids[] = $id;
			}
		}
		if ( $new_ids ) {
			$product->set_gallery_image_ids( array_merge( $product->get_gallery_image_ids(), $new_ids ) );
			$product->save();
			$count = count( $new_ids );
			$note  = 'dodato u galeriju: ' . $count;
		}
	} elseif ( ( $current && '' === (string) get_post_meta( $current, '_zenyo_seed', true ) ) || $product->get_gallery_image_ids() ) {
		$note = 'slike menjane u adminu';
	} else {
		$ids = array_values( array_filter( array_map( 'zenyo_image', $set['images'] ) ) );
		foreach ( $ids as $id ) {
			if ( '' === (string) get_post_meta( $id, '_wp_attachment_image_alt', true ) ) {
				update_post_meta( $id, '_wp_attachment_image_alt', $product->get_name() );
			}
		}
		if ( $ids ) {
			$product->set_image_id( $ids[0] );
			$product->set_gallery_image_ids( array_slice( $ids, 1 ) );
			// Kadriranje je vazilo za staru sliku, pa se upisuje novo (ili brise).
			$product->update_meta_data( '_zenyo_focus', $set['focus'] ?? '' );
			$product->update_meta_data( '_zenyo_photos', ZENYO_PHOTOS_VERSION );
			$product->save();
		}
		$count = count( $ids );
		$note  = $count . ' slika';
	}

	// Slika za uvecani prikaz: upisuje se samo ako polje na proizvodu jos nije popunjeno.
	if ( ! empty( $set['preview'] ) && ! (int) $product->get_meta( '_zenyo_preview_id' ) ) {
		$preview_id = zenyo_image( $set['preview'] );
		if ( $preview_id ) {
			update_post_meta( $preview_id, '_wp_attachment_image_alt', $product->get_name() );
			update_post_meta( $product->get_id(), '_zenyo_preview_id', $preview_id );
			$note .= ', uvecani prikaz';
		}
	}

	// Kojoj boji pripada koja slika galerije (polje "ZENYO: boja" na slici). Upisuje se samo gde je prazno.
	foreach ( ( $set['gallery'] ?? array() ) as $prefix => $by_name ) {
		foreach ( $by_name as $colour_name => $numbers ) {
			$term = get_term_by( 'name', $colour_name, 'pa_colour' );
			foreach ( $term ? $numbers : array() as $n ) {
				$id = zenyo_image( sprintf( '%s-%02d.jpg', $prefix, $n ) );
				if ( $id && '' === (string) get_post_meta( $id, '_zenyo_colour', true ) ) {
					update_post_meta( $id, '_zenyo_colour', $term->slug );
				}
			}
		}
	}

	// Slika po boji: upisuje se samo varijaciji koja jos nema svoju sliku, pa se dopunjava i kasnije.
	$by_colour = 0;
	if ( ! empty( $set['colours'] ) && $product->is_type( 'variable' ) ) {
		foreach ( $product->get_children() as $variation_id ) {
			$variation = wc_get_product( $variation_id );
			$slug      = $variation ? (string) $variation->get_attribute( 'pa_colour' ) : '';
			if ( '' === $slug || $variation->get_image_id( 'edit' ) ) {
				continue;
			}
			// get_attribute vraca naziv ("Blue"); za svaki slucaj prihvatamo i slug ("blue").
			$term = get_term_by( 'name', $slug, 'pa_colour' ) ?: get_term_by( 'slug', $slug, 'pa_colour' );
			$file = $term ? ( $set['colours'][ $term->name ] ?? '' ) : '';
			if ( $file && zenyo_image( $file ) ) {
				$variation->set_image_id( zenyo_image( $file ) );
				$variation->save();
				$by_colour++;
			}
		}
	}
	WP_CLI::log( sprintf( '  %s %s: %s%s', $count || $by_colour ? '+' : ' ', $sku, $note, $by_colour ? ', po boji: ' . $by_colour . ' varijacija' : '' ) );
}

WP_CLI::success( 'Fotografije proizvoda postavljene.' );
