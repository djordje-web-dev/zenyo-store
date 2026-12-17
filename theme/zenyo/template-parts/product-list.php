<?php
/**
 * Lista proizvoda: kategorija sa vise proizvoda, "View all" i pretraga.
 *
 * Kategorija ima dizajn (Oprema): opis ispod naslova, polozene slike po tri u redu, naziv i strelica, bez cene.
 * "View all" i pretraga nemaju svoj dizajn: slozene su od elemenata sa ostalih stranica
 * (naslov sa crvenom crticom, slika, naziv, cena).
 */

$zenyo_is_cat = is_product_category();
$zenyo_desc   = $zenyo_is_cat ? (string) get_queried_object()->description : '';

if ( is_product_category() ) {
	$zenyo_heading = single_term_title( '', false );
} elseif ( is_search() ) {
	/* translators: %s: trazeni pojam */
	$zenyo_heading = sprintf( __( 'Search: %s', 'zenyo' ), get_search_query() );
} else {
	$zenyo_heading = __( 'All products', 'zenyo' );
}

get_header();
?>
<div class="zy-list<?php echo $zenyo_is_cat ? ' zy-list--cat' : ''; ?>">

	<h1 class="zy-title"><?php echo esc_html( $zenyo_heading ); ?></h1>
	<?php if ( '' !== $zenyo_desc ) : ?>
		<p class="zy-list__desc"><?php echo esc_html( $zenyo_desc ); ?></p>
	<?php endif; ?>

	<?php if ( have_posts() ) : ?>
		<ul class="zy-list__grid">
			<?php
			while ( have_posts() ) :
				the_post();
				$zenyo_product = wc_get_product( get_the_ID() );
				if ( ! $zenyo_product ) {
					continue;
				}
				$zenyo_price = zenyo_price_label( $zenyo_product );
				// Kategorija: okvir je polozen. Polozena slika ga popunjava (malo se opsece gore i dole).
				// Uspravna ili skoro kvadratna se vidi cela, a levo i desno od nje se produzava njena pozadina (ivica slike, razvucena).
				$zenyo_meta     = $zenyo_is_cat ? wp_get_attachment_metadata( (int) $zenyo_product->get_image_id() ) : array();
				$zenyo_upright  = ! empty( $zenyo_meta['width'] ) && ! empty( $zenyo_meta['height'] ) && $zenyo_meta['width'] < 1.15 * $zenyo_meta['height'];
				$zenyo_img_url  = $zenyo_upright ? (string) wp_get_attachment_image_url( (int) $zenyo_product->get_image_id(), 'woocommerce_single' ) : '';
				$zenyo_focus    = $zenyo_is_cat && ! $zenyo_upright ? (string) $zenyo_product->get_meta( '_zenyo_focus' ) : '';
				$zenyo_img_attr = array( 'class' => 'zy-card__img', 'alt' => '' );
				if ( $zenyo_focus ) {
					$zenyo_img_attr['style'] = 'object-position: ' . $zenyo_focus . ';';
				}
				?>
				<li>
					<a class="zy-card" href="<?php the_permalink(); ?>">
						<span class="zy-card__media<?php echo $zenyo_upright ? ' zy-card__media--whole' : ''; ?>">
							<?php if ( $zenyo_img_url ) : ?>
								<span class="zy-card__edge zy-card__edge--l" aria-hidden="true"><img src="<?php echo esc_url( $zenyo_img_url ); ?>" alt=""></span>
								<span class="zy-card__edge zy-card__edge--r" aria-hidden="true"><img src="<?php echo esc_url( $zenyo_img_url ); ?>" alt=""></span>
							<?php endif; ?>
							<?php
							if ( has_post_thumbnail() ) {
								the_post_thumbnail( 'woocommerce_single', $zenyo_img_attr );
							}
							?>
						</span>
						<?php if ( $zenyo_is_cat ) : ?>
							<span class="zy-card__row">
								<span class="zy-card__name"><?php the_title(); ?></span>
								<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true"><path d="M3 12h17"></path><path d="M14 6l6 6-6 6"></path></svg>
							</span>
						<?php else : ?>
							<span class="zy-card__name"><?php the_title(); ?></span>
							<span class="zy-card__dash" aria-hidden="true"></span>
						<?php endif; ?>
						<?php if ( ! $zenyo_product->is_in_stock() ) : ?>
							<span class="zy-card__price"><?php esc_html_e( 'Sold out', 'zenyo' ); ?></span>
						<?php elseif ( $zenyo_price && ! $zenyo_is_cat ) : ?>
							<span class="zy-card__price"><?php echo wp_kses_post( $zenyo_price ); ?></span>
						<?php endif; ?>
					</a>
				</li>
			<?php endwhile; ?>
		</ul>
		<?php woocommerce_pagination(); ?>
	<?php else : ?>
		<p class="zy-list__empty"><?php esc_html_e( 'No products found.', 'zenyo' ); ?></p>
		<p><a class="zy-btn" href="<?php echo esc_url( zenyo_shop_url() ); ?>"><?php esc_html_e( 'Return to shop', 'zenyo' ); ?></a></p>
	<?php endif; ?>

</div>
<?php
get_footer();
