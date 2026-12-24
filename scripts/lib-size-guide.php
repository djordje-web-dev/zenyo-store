<?php
/**
 * Zvanicne adidas mere kimona i uputstvo za odrzavanje, prepisano sa ZENYO tabela velicina
 * (seed/images/gi-*-size-guide.jpg). Koriste ih product-content.php (glavna polja) i translations.php (srpski tekst koji se vidi na sajtu).
 *
 * Mere su u cm: A raspon rukava, B sirina gornjeg dela, C duzina gornjeg dela, D duzina pantalona.
 */

/** oznaka proizvoda (lib-products.php) => [ velicina => [ A, B, C, D ] ]. Cele tabele; na sajtu se prikazuju samo velicine koje se prodaju. */
function zenyo_size_charts() {
	return array(
		'ZY-GI-IJF'  => array( // IJF Regular
			145 => array( '140', '50', '74', '85' ),
			150 => array( '144', '51', '76', '86' ),
			155 => array( '149', '52', '78', '89' ),
			160 => array( '153', '54', '81', '92' ),
			165 => array( '158', '55', '83', '95' ),
			170 => array( '162', '57', '86', '98' ),
			175 => array( '167', '58', '88', '101' ),
			180 => array( '172', '60', '89,5', '104' ),
			185 => array( '176', '62', '91', '107' ),
			190 => array( '181', '64', '93', '110' ),
			195 => array( '185', '65', '95', '113' ),
			200 => array( '190', '67', '98', '116' ),
			205 => array( '192', '68', '100', '119' ),
			210 => array( '196', '70', '102', '123' ),
		),
		'ZY-GI-TRN'  => array( // J500
			130 => array( '119', '46', '63', '75' ),
			140 => array( '128', '48', '68', '80' ),
			150 => array( '137', '51', '73', '89' ),
			160 => array( '146', '54', '78', '95' ),
			170 => array( '155', '57', '82', '101' ),
			180 => array( '164', '60', '86', '107' ),
			190 => array( '173', '65', '90', '113' ),
			200 => array( '182', '68', '95', '119' ),
		),
		'ZY-GI-KIDS' => array( // J350
			100 => array( '84', '36', '45', '56' ),
			110 => array( '94', '38', '50', '62' ),
			120 => array( '104', '42', '55', '68' ),
			130 => array( '114', '46', '60', '74' ),
			140 => array( '124', '48', '66', '81' ),
			150 => array( '134', '51', '71', '87' ),
			160 => array( '144', '54', '75', '93' ),
			170 => array( '154', '57', '80', '100' ),
			180 => array( '164', '60', '85', '106' ),
			190 => array( '174', '65', '90', '112' ),
			200 => array( '184', '68', '95', '118' ),
		),
	);
}

/** HTML tabele velicina za dati proizvod i velicine koje se prodaju. $lang: 'en' ili 'sr'. */
function zenyo_size_guide_html( $sku, $sizes, $lang = 'en' ) {
	$chart = zenyo_size_charts()[ $sku ] ?? array();
	$sr    = 'sr' === $lang;
	$rows  = '';
	foreach ( $sizes as $size ) {
		$m     = $chart[ $size ] ?? array( '—', '—', '—', '—' );
		$rows .= '<tr><th scope="row">' . $size . '</th><td>' . implode( '</td><td>', $sr ? $m : str_replace( ',', '.', $m ) ) . '</td></tr>';
	}
	return '<p>' . ( $sr ? 'Mere kimona u cm, po veličini.' : 'Garment measurements in cm, by size.' ) . '</p>'
		. '<table><thead><tr><th scope="col">' . ( $sr ? 'Veličina' : 'Size' ) . '</th><th scope="col">A</th><th scope="col">B</th><th scope="col">C</th><th scope="col">D</th></tr></thead>'
		. '<tbody>' . $rows . '</tbody></table>'
		. '<p>' . ( $sr
			? '<strong>A</strong> raspon rukava, <strong>B</strong> širina gornjeg dela, <strong>C</strong> dužina gornjeg dela, <strong>D</strong> dužina pantalona.'
			: '<strong>A</strong> sleeve span, <strong>B</strong> jacket width, <strong>C</strong> jacket length, <strong>D</strong> trouser length.' ) . '</p>'
		. '<p>' . ( $sr
			? 'Prilikom odabira veličine uzmite u obzir svoju visinu i telesnu težinu. Proverite da li kimono odgovara važećim takmičarskim pravilima.'
			: 'When choosing a size, consider both your height and body weight. Check that the gi complies with the current competition rules.' ) . '</p>'
		. '<p>' . ( $sr ? 'Zvanični adidas vodič za izbor veličine.' : 'Official adidas size guide.' ) . '</p>';
}

/** Stara, prazna tabela (sve crtice) sme da se zameni; sve drugo je izmena iz admina i ne dira se. */
function zenyo_size_guide_is_placeholder( $html ) {
	$html = (string) $html;
	return '' === $html || ( false !== strpos( $html, '<td>—</td><td>—</td><td>—</td><td>—</td>' ) && ! preg_match( '/<td>\s*\d/', $html ) );
}

/** Uputstvo za odrzavanje kimona. */
function zenyo_gi_care( $lang = 'en' ) {
	return 'sr' === $lang
		? "Perite u mašini na najviše 30°C.\nNe koristite izbeljivače ni agresivne deterdžente, da ne biste oštetili kimono.\nOstavite kimono da se suši na sobnoj temperaturi.\nIzbegavajte direktne izvore toplote i izlaganje ekstremnim temperaturama."
		: "Machine wash at a maximum of 30°C.\nDo not use bleach or harsh detergents, as they can damage the gi.\nLeave the gi to dry at room temperature.\nAvoid direct heat sources and exposure to extreme temperatures.";
}
