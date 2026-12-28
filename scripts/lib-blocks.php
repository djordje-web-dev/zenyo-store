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
		$out .= zp_li( $item );
	}
	return $out . "</ul>\n<!-- /wp:list -->\n\n";
}
/** Jedna stavka liste, onako kako je zp_ul() upisuje. */
function zp_li( $item ) {
	return "<!-- wp:list-item -->\n<li>{$item}</li>\n<!-- /wp:list-item -->\n\n";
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
/**
 * Vise zamena na jednoj postojecoj stranici: $swaps je spisak parova [ stari deo, novi deo ].
 * Ako stranica vec sadrzi $marker (rec koja postoji samo u novom tekstu), ne dira se, pa ponovno
 * pustanje ne upisuje isto dvaput. Menja se samo ono sto stoji netaknuto.
 * Vraca broj uradjenih zamena, ili -1 ako je stranica vec dopunjena.
 */
function zp_swap_blocks( $page_id, $swaps, $marker ) {
	$post = get_post( $page_id );
	if ( ! $post || false !== strpos( $post->post_content, $marker ) ) {
		return -1;
	}
	$content = $post->post_content;
	$done    = 0;
	foreach ( $swaps as $swap ) {
		$old = trim( $swap[0] );
		if ( false === strpos( $content, $old ) ) {
			continue;
		}
		$content = str_replace( $old, trim( $swap[1] ), $content );
		$done++;
	}
	if ( $done && is_wp_error( wp_update_post( wp_slash( array( 'ID' => $post->ID, 'post_content' => $content ) ), true ) ) ) {
		return 0;
	}
	return $done;
}
/**
 * Dopuna za Meta Pixel na vec napravljenoj stranici (Politika privatnosti, Politika kolacica), sa ispisom
 * sta je uradjeno. Vraca true ako je stranica imala sta da se dopuni (pa pozivalac ne ispisuje "preskacem").
 */
function zp_apply_pixel_swaps( $page_id, $swaps, $title ) {
	$done = zp_swap_blocks( $page_id, $swaps, 'Meta Pixel' );
	if ( $done < 0 ) {
		return false;
	}
	if ( count( $swaps ) === $done ) {
		WP_CLI::log( '  dopunjeno (Meta Pixel): ' . $title );
	} else {
		WP_CLI::warning( $title . ': dopunjeno ' . $done . ' od ' . count( $swaps ) . ' delova o Meta Pixelu, jer je tekst menjan u adminu. Ostatak dopuniti rucno u adminu, po tekstu iz skripte.' );
	}
	return true;
}
/** Pitanje i odgovor: blok "Details" (naslov = pitanje). */
function zp_qa( $question, $answer_html, $open = false ) {
	$attr = $open ? ' {"showContent":true}' : '';
	$flag = $open ? ' open' : '';
	return "<!-- wp:details{$attr} -->\n<details class=\"wp-block-details\"{$flag}><summary>{$question}</summary>" . trim( zp_p( $answer_html ) ) . "</details>\n<!-- /wp:details -->\n\n";
}
