<?php
/**
 * Pomocne funkcije za pisanje teksta stranica u obliku koji editor u adminu ume da uredjuje (blokovi).
 * Koriste ih pages.php (osnovne stranice) i pages-sr.php (srpski tekst koji se vidi na sajtu).
 */

function zp_h2( $text ) {
	return "<!-- wp:heading -->\n<h2 class=\"wp-block-heading\">{$text}</h2>\n<!-- /wp:heading -->\n\n";
}
function zp_p( $html, $class = '' ) {
	$attr = $class ? " {\"className\":\"{$class}\"}" : '';
	$cls  = $class ? " class=\"{$class}\"" : '';
	return "<!-- wp:paragraph{$attr} -->\n<p{$cls}>{$html}</p>\n<!-- /wp:paragraph -->\n\n";
}
function zp_ul( $items ) {
	$out = "<!-- wp:list -->\n<ul class=\"wp-block-list\">";
	foreach ( $items as $item ) {
		$out .= "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n\n";
	}
	return $out . "</ul>\n<!-- /wp:list -->\n\n";
}
function zp_html( $html ) {
	return "<!-- wp:html -->\n{$html}\n<!-- /wp:html -->\n\n";
}
/**
 * Na postojecoj stranici menja jedan deo teksta drugim. Radi samo ako stari deo stoji netaknut,
 * pa ne gazi ono sto je u adminu vec prepravljeno. Vraca true ako je zamena uradjena.
 */
function zp_swap_block( $page_id, $old, $new ) {
	$post = get_post( $page_id );
	$old  = trim( $old );
	if ( ! $post || false === strpos( $post->post_content, $old ) ) {
		return false;
	}
	$content = str_replace( $old, trim( $new ), $post->post_content );
	return ! is_wp_error( wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content ) ), true ) );
}
/** Pitanje i odgovor: blok "Details" (naslov = pitanje). */
function zp_qa( $question, $answer_html, $open = false ) {
	$attr = $open ? ' {"showContent":true}' : '';
	$flag = $open ? ' open' : '';
	return "<!-- wp:details{$attr} -->\n<details class=\"wp-block-details\"{$flag}><summary>{$question}</summary>" . trim( zp_p( $answer_html ) ) . "</details>\n<!-- /wp:details -->\n\n";
}
