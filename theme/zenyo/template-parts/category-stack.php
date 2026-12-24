<?php
/**
 * Kategorija u kojoj se proizvodi kupuju sa stranice kategorije (dizajn: Belts).
 * Ukljucuje se u adminu: Products -> Categories -> izmena kategorije -> "ZENYO: izgled stranice".
 *
 * Prvo se vide plocice proizvoda, jedna pored druge (pojasevi u boji, crni pojas), kao potkategorije.
 * Klik na plocicu otvara taj proizvod na istoj adresi sa dodatkom ?item=...: slika levo, izbor, cena i dugme desno.
 * Kategorija sa samo jednim proizvodom preskace plocice.
 */

$zenyo_term     = get_queried_object();
$zenyo_guide    = zenyo_term_meta( $zenyo_term->term_id, 'zenyo_size_guide' );
$zenyo_delivery = zenyo_opt( 'delivery_line' );
$zenyo_ship_url = zenyo_page_url( 'shipping-returns' );

$zenyo_products = array();
while ( have_posts() ) {
	the_post();
	$zenyo_p = wc_get_product( get_the_ID() );
	if ( $zenyo_p ) {
		$zenyo_products[] = $zenyo_p;
	}
}
$zenyo_item = zenyo_stack_item();
if ( ! $zenyo_item && 1 === count( $zenyo_products ) ) {
	$zenyo_item = $zenyo_products[0];
}

// Plocice: izbor proizvoda.
if ( ! $zenyo_item ) :
	get_header( null, array( 'screen' => true ) );
	?>
	<div class="zy-tiles zy-tiles--pick">
		<div class="zy-tiles__intro">
			<h1 class="zy-title"><?php echo esc_html( $zenyo_term->name ); ?></h1>
			<?php if ( $zenyo_term->description ) : ?>
				<p class="zy-tiles__desc"><?php echo esc_html( $zenyo_term->description ); ?></p>
			<?php endif; ?>
		</div>
		<nav class="zy-tiles__grid zy-tiles__grid--pick" aria-label="<?php echo esc_attr( $zenyo_term->name ); ?>">
			<?php
			foreach ( $zenyo_products as $zenyo_p ) :
				$zenyo_img   = $zenyo_p->get_image_id() ? wp_get_attachment_image_url( $zenyo_p->get_image_id(), 'full' ) : '';
				$zenyo_focus = (string) $zenyo_p->get_meta( '_zenyo_focus' );
				?>
				<a class="zy-tile zy-tile--dark" href="<?php echo esc_url( zenyo_stack_item_url( $zenyo_term, $zenyo_p ) ); ?>">
					<?php if ( $zenyo_img ) : ?>
						<span class="zy-tile__media"><img class="zy-tile__img" src="<?php echo esc_url( $zenyo_img ); ?>" alt=""<?php echo $zenyo_focus ? ' style="object-position: ' . esc_attr( $zenyo_focus ) . ';"' : ''; ?>></span>
					<?php endif; ?>
					<span class="zy-tile__label">
						<span class="zy-tile__name"><?php echo esc_html( $zenyo_p->get_name() ); ?></span>
						<span class="zy-tile__dash" aria-hidden="true"></span>
						<svg class="zy-tile__arrow" width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true"><path d="M3 12h17"></path><path d="M14 6l6 6-6 6"></path></svg>
					</span>
				</a>
			<?php endforeach; ?>
		</nav>
	</div>
	<?php
	get_footer();
	return;
endif;

get_header();
?>
<div class="zy-stack">

	<div class="zy-stack__items">
		<?php
		foreach ( array( $zenyo_item ) as $zenyo_product ) :
			// Sve slike proizvoda: slicice sa strane (na telefonu ispod), kao na stranicama kimona. Izbor boje nista ne sakriva.
			$zenyo_images = array_values( array_filter( array_merge( array( (int) $zenyo_product->get_image_id() ), $zenyo_product->get_gallery_image_ids() ) ) );
			?>
			<section class="zy-stack__item" data-zy-product aria-labelledby="zy-buy-title-<?php echo (int) $zenyo_product->get_id(); ?>">
				<div class="zy-gallery">
					<?php if ( count( $zenyo_images ) > 1 ) : ?>
						<div class="zy-gallery__thumbs" role="group" aria-label="<?php esc_attr_e( 'Choose image', 'zenyo' ); ?>">
							<?php foreach ( $zenyo_images as $zenyo_i => $zenyo_id ) : ?>
								<button type="button" class="zy-gallery__thumb" data-zy-thumb data-full="<?php echo esc_url( wp_get_attachment_image_url( $zenyo_id, 'full' ) ); ?>" data-alt="<?php echo esc_attr( get_post_meta( $zenyo_id, '_wp_attachment_image_alt', true ) ); ?>" aria-pressed="<?php echo 0 === $zenyo_i ? 'true' : 'false'; ?>" aria-label="<?php echo esc_attr( sprintf( /* translators: %d: redni broj slike */ __( 'Image %d', 'zenyo' ), $zenyo_i + 1 ) ); ?>">
									<?php echo wp_get_attachment_image( $zenyo_id, 'woocommerce_thumbnail', false, array( 'alt' => '' ) ); ?>
								</button>
							<?php endforeach; ?>
						</div>
					<?php endif; ?>
					<div class="zy-gallery__main">
						<?php if ( $zenyo_images ) : ?>
							<div class="zy-gallery__frame">
								<img class="zy-gallery__img" data-zy-main src="<?php echo esc_url( wp_get_attachment_image_url( $zenyo_images[0], 'full' ) ); ?>" alt="<?php echo esc_attr( get_post_meta( $zenyo_images[0], '_wp_attachment_image_alt', true ) ?: $zenyo_product->get_name() ); ?>">
								<button type="button" class="zy-gallery__zoom" data-zy-open="zy-zoom" aria-label="<?php esc_attr_e( 'Enlarge image', 'zenyo' ); ?>">
									<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true"><circle cx="10.5" cy="10.5" r="6.5"></circle><path d="M15.5 15.5L21 21"></path></svg>
								</button>
							</div>
						<?php endif; ?>
					</div>
				</div>
				<?php
				get_template_part(
					'template-parts/product-buy',
					null,
					array(
						'product'      => $zenyo_product,
						'heading'      => 'h1',
						'guide_id'     => $zenyo_guide ? 'zy-guide' : '',
						'colour_style' => 'row',
					)
				);
				?>
			</section>
		<?php endforeach; ?>
	</div>

	<?php if ( $zenyo_delivery ) : ?>
		<div class="zy-stack__foot">
			<span></span>
			<p class="zy-buy__meta">
				<a href="<?php echo esc_url( $zenyo_ship_url ); ?>"><?php echo esc_html( $zenyo_delivery ); ?></a>
				<span aria-hidden="true">|</span>
				<a href="<?php echo esc_url( $zenyo_ship_url ); ?>"><?php esc_html_e( 'Returns & exchanges', 'zenyo' ); ?></a>
			</p>
		</div>
	<?php endif; ?>

	<?php
	// "Detalji proizvoda" (opis iz admina; tu stoji i deklaracija), isto kao na stranici proizvoda.
	$GLOBALS['post'] = get_post( $zenyo_item->get_id() ); // phpcs:ignore WordPress.WP.GlobalVariablesOverride
	setup_postdata( $GLOBALS['post'] );
	$zenyo_details = (string) apply_filters( 'the_content', get_the_content() ); // phpcs:ignore WordPress.NamingConventions.PrefixAllGlobals
	wp_reset_postdata();
	if ( trim( wp_strip_all_tags( $zenyo_details ) ) ) :
		?>
		<section class="zy-acc zy-acc--stack" aria-label="<?php esc_attr_e( 'Product information sections', 'zenyo' ); ?>">
			<details class="zy-acc__item">
				<summary><h2><?php esc_html_e( 'Product details', 'zenyo' ); ?></h2></summary>
				<div class="zy-acc__body"><?php echo wp_kses_post( $zenyo_details ); ?></div>
			</details>
		</section>
	<?php endif; ?>

	<?php // Uvecana slika. ?>
	<dialog class="zy-dialog zy-dialog--zoom" id="zy-zoom" aria-label="<?php esc_attr_e( 'Enlarged image', 'zenyo' ); ?>">
		<img data-zy-zoom-img src="" alt="">
		<button type="button" class="zy-dialog__close zy-dialog__close--corner" data-zy-close aria-label="<?php esc_attr_e( 'Close enlarged image', 'zenyo' ); ?>">
			<svg width="16" height="16" viewBox="0 0 18 18" fill="none" stroke="currentColor" stroke-width="1.5" aria-hidden="true"><path d="M2 2L16 16M16 2L2 16"></path></svg>
		</button>
	</dialog>

	<?php
	if ( $zenyo_guide ) {
		get_template_part(
			'template-parts/size-guide-dialog',
			null,
			array(
				'id'      => 'zy-guide',
				/* translators: %s: naziv kategorije */
				'title'   => sprintf( __( '%s size guide', 'zenyo' ), $zenyo_term->name ),
				'content' => $zenyo_guide,
			)
		);
	}
	?>

</div>
<?php
get_footer();
