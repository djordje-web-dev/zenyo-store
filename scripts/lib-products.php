<?php
/**
 * Kako skripte prepoznaju proizvod.
 *
 * Svaki proizvod iz kataloga ima stalnu oznaku u polju _zenyo_key (npr. "ZY-GI-IJF"). To je prvobitna sifra iz
 * catalog.php i sluzi samo skriptama. Sifra artikla (SKU) koju vidi kupac je posebno polje i slobodno se menja
 * u adminu (npr. u sifre dobavljaca): skripte proizvod i dalje nalaze, pa ga ne unose ponovo.
 */

/** Adrese (slug) pod kojima su proizvodi prvobitno uneti; po njima se nalazi proizvod koji jos nema oznaku. */
function zenyo_product_slugs() {
	return array(
		'ZY-GI-IJF'   => array( 'ijf-competition-judo-gi' ),
		'ZY-GI-TRN'   => array( 'training-judo-gi' ),
		'ZY-GI-KIDS'  => array( 'kids-judo-gi' ),
		'ZY-BELT-COL' => array( 'coloured-judo-belt' ),
		'ZY-BELT-IJF' => array( 'ijf-black-belt' ),
		'ZY-ART-01'   => array( 'ikigai' ),
		'ZY-ART-02'   => array( 'do' ),
		'ZY-ART-03'   => array( 'kaizen' ),
		'ZY-ART-04'   => array( 'wabi-sabi' ),
		'ZY-ART-05'   => array( 'ibasho' ),
		'ZY-ART-06'   => array( 'bushido' ),
		'ZY-ART-SET'  => array( 'complete-set-all-6-artworks' ),
		'ZY-JW-01'    => array( 'kimono-necklace' ),
		'ZY-JW-02'    => array( 'torii-necklace' ),
		'ZY-JW-03'    => array( 'belt-necklace' ),
		'ZY-JW-04'    => array( 'judo-bracelet' ),
		'ZY-ACC-01'   => array( 'water-bottle' ),
		'ZY-ACC-02'   => array( 'cap' ),
		'ZY-ACC-03'   => array( 'keychain' ),
		'ZY-EQ-BAG'   => array( 'sports-bag', 'training-bag' ),
		'ZY-EQ-GRIP'  => array( 'pull-up-grip-balls' ),
		'ZY-EQ-ROPE'  => array( 'battle-rope' ),
		'ZY-EQ-JUMP'  => array( 'jump-rope', 'speed-rope' ),
		'ZY-EQ-BOARD' => array( 'balance-board' ),
	);
}

/**
 * ID proizvoda sa datom oznakom, ili 0.
 * Trazi redom: po oznaci, po sifri artikla, po prvobitnoj adresi. Proizvodu nadjenom na drugi ili treci nacin
 * upisuje oznaku, pa ga sledeci put nalazi i ako mu se promene i sifra i adresa.
 */
function zenyo_product_id( $key ) {
	$found = get_posts(
		array(
			'post_type'   => 'product',
			'post_status' => array( 'publish', 'draft', 'pending', 'private', 'future' ),
			'meta_key'    => '_zenyo_key',
			'meta_value'  => $key,
			'orderby'     => 'ID',
			'order'       => 'ASC',
			'numberposts' => 1,
			'fields'      => 'ids',
		)
	);
	if ( $found ) {
		return (int) $found[0];
	}

	$id = (int) wc_get_product_id_by_sku( $key );
	if ( $id && 'product' !== get_post_type( $id ) ) {
		$id = 0; // sifru nosi varijacija, a ne proizvod
	}
	if ( ! $id ) {
		foreach ( zenyo_product_slugs()[ $key ] ?? array() as $slug ) {
			$post = get_page_by_path( $slug, OBJECT, 'product' );
			if ( $post && 'trash' !== $post->post_status && '' === (string) get_post_meta( $post->ID, '_zenyo_key', true ) ) {
				$id = (int) $post->ID;
				break;
			}
		}
	}
	if ( $id ) {
		update_post_meta( $id, '_zenyo_key', $key );
	}
	return $id;
}
