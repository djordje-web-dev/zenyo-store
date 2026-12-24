<?php
/**
 * Pocetni sadrzaj za stranice kimona: "Product details" i tabela velicina.
 * Upisuje samo tamo gde je prazno, pa ne gazi izmene iz admina.
 * Mere i uputstvo za odrzavanje su zvanicni adidas podaci (lib-size-guide.php);
 * zamenjuju i staru praznu tabelu ("—"), ako u adminu nije menjana.
 */

require_once ( getenv( 'ZENYO_SCRIPTS' ) ?: '/scripts' ) . '/lib-size-guide.php';
require_once ( getenv( 'ZENYO_SCRIPTS' ) ?: '/scripts' ) . '/lib-products.php';

$zenyo_gis = array(
	'ZY-GI-IJF'  => array( '750 g', array( 165, 170, 175, 180, 185 ) ),
	'ZY-GI-TRN'  => array( '500 g', array( 150, 160, 170 ) ),
	'ZY-GI-KIDS' => array( '350 g', array( 120, 130, 140, 150, 160 ) ),
);

foreach ( $zenyo_gis as $sku => $gi ) {
	$product = wc_get_product( zenyo_product_id( $sku ) );
	if ( ! $product ) {
		continue;
	}
	if ( '' === trim( $product->get_description() ) ) {
		$product->set_description( '<p><strong>Fabric weight:</strong> ' . $gi[0] . '</p>' );
	}
	if ( zenyo_size_guide_is_placeholder( $product->get_meta( '_zenyo_size_guide' ) ) ) {
		$product->update_meta_data( '_zenyo_size_guide', zenyo_size_guide_html( $sku, $gi[1], 'en' ) );
	}
	if ( '' === (string) $product->get_meta( '_zenyo_care' ) ) {
		$product->update_meta_data( '_zenyo_care', zenyo_gi_care( 'en' ) );
	}
	$product->save();
	WP_CLI::log( '  ' . $product->get_name() );
}

// Redosled boja kao u dizajnu (White pa Blue...). Menja se i u adminu: Products -> Attributes -> Colour -> Configure terms.
foreach ( array( 'White', 'Yellow', 'Orange', 'Green', 'Blue', 'Brown', 'Black' ) as $i => $name ) {
	$term = get_term_by( 'name', $name, 'pa_colour' );
	if ( $term && '' === (string) get_term_meta( $term->term_id, 'order', true ) ) {
		update_term_meta( $term->term_id, 'order', $i + 1 );
	}
}

// IJF markica pored oznake: zelena na IJF kimonu, crvena na IJF pojasu. Samo ako u adminu jos nije birano.
foreach ( array( 'ZY-GI-IJF' => 'green', 'ZY-BELT-IJF' => 'red' ) as $sku => $label ) {
	$id = zenyo_product_id( $sku );
	if ( $id && ! metadata_exists( 'post', $id, '_zenyo_ijf_label' ) ) {
		update_post_meta( $id, '_zenyo_ijf_label', $label );
		WP_CLI::log( '  IJF markica (' . $label . '): ' . $sku );
	}
}

// IJF crni pojas: duzina 280 postoji u ponudi, ali je nema (na sajtu precrtana). Dodaje se jednom, proizvodu koji je uneti bez nje.
$zenyo_belt = wc_get_product( zenyo_product_id( 'ZY-BELT-IJF' ) );
$zenyo_280  = get_term_by( 'name', '280', 'pa_length' );
if ( $zenyo_belt && $zenyo_belt->is_type( 'variable' ) && $zenyo_280 ) {
	$attributes = $zenyo_belt->get_attributes();
	if ( isset( $attributes['pa_length'] ) && ! in_array( $zenyo_280->term_id, $attributes['pa_length']->get_options(), true ) ) {
		// Kopija, jer WooCommerce izmenu na istom objektu ne primeti i ne sacuva je.
		$length = clone $attributes['pa_length'];
		$length->set_options( array_merge( $length->get_options(), array( $zenyo_280->term_id ) ) );
		$attributes['pa_length'] = $length;
		$zenyo_belt->set_attributes( $attributes );
		$zenyo_belt->save();
	}
	// Da li varijacija za 280 vec postoji gleda se po duzini, a ne po sifri, jer se sifra menja u adminu.
	$has_280 = false;
	foreach ( $zenyo_belt->get_children() as $variation_id ) {
		if ( $zenyo_280->slug === (string) get_post_meta( $variation_id, 'attribute_pa_length', true ) ) {
			$has_280 = true;
		}
	}
	if ( isset( $attributes['pa_length'] ) && ! $has_280 ) {
		$prices    = $zenyo_belt->get_variation_regular_price( 'min' );
		$variation = new WC_Product_Variation();
		$variation->set_parent_id( $zenyo_belt->get_id() );
		$variation->set_attributes( array( 'pa_length' => $zenyo_280->slug ) );
		$variation->set_sku( 'ZY-BELT-IJF-280' );
		$variation->set_regular_price( (string) $prices );
		$variation->set_manage_stock( false );
		$variation->set_stock_status( 'outofstock' );
		$variation->set_status( 'publish' );
		$variation->save();
		WC_Product_Variable::sync( $zenyo_belt->get_id() );
		WP_CLI::log( '  IJF crni pojas: dodata duzina 280 (nema je na stanju)' );
	}
}

WP_CLI::success( 'Sadrzaj proizvoda upisan.' );
