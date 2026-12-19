<?php
/**
 * Sendvic meni na telefonu: dugme levo od logoa otvara meni preko celog ekrana.
 *
 * Stavke se ne upisuju rucno. Meni cita iste kategorije, redosled i slike kao stranica Prodavnica
 * (Products -> Categories), pa se sa izmenom u adminu menja i on:
 *   - kategorija sa potkategorijama (ZENYO) otvara svoj ekran sa potkategorijama,
 *   - kategorija sa vise proizvoda (Pojasevi, Oprema) otvara svoj ekran sa proizvodima,
 *   - kategorija sa jednim proizvodom (kimona) vodi pravo na proizvod.
 * Uz grupu pise koliko stavki ima ("1 stavka", "3 stavke", "5 stavki").
 *
 * Nema ga na pocetnoj (nema zaglavlje) ni na naplati (namerno, da kupac ne odluta).
 */

/** Da li se na ovoj stranici prikazuje sendvic meni. */
function zenyo_has_menu() {
	if ( ! function_exists( 'is_checkout' ) ) {
		return false;
	}
	return ! ( is_checkout() && ! is_order_received_page() );
}

/**
 * Stavke menija.
 * Vraca: [ [ 'name', 'url', 'img', 'focus', 'soon', 'children' => [ [ 'name', 'url', 'img', 'focus', 'soon' ], ... ] ], ... ]
 * Stavka sa 'children' otvara svoj ekran. 'url' je prazan za ono sto je oznaceno kao "Uskoro".
 */
function zenyo_menu_items() {
	$items = array();
	foreach ( zenyo_top_categories() as $cat ) {
		$soon = zenyo_category_is_soon( $cat->term_id );
		$item = array(
			'name'     => $cat->name,
			'url'      => $soon ? '' : zenyo_category_url( $cat ),
			'img'      => zenyo_category_image_url( $cat->term_id, 'medium' ),
			'focus'    => zenyo_category_focus( $cat->term_id ),
			'soon'     => $soon,
			'children' => array(),
		);

		$subcats = $soon ? array() : zenyo_child_categories( $cat->term_id );
		foreach ( $subcats as $sub ) {
			$sub_soon           = zenyo_category_is_soon( $sub->term_id );
			$item['children'][] = array(
				'name'  => $sub->name,
				'url'   => $sub_soon ? '' : zenyo_category_url( $sub ),
				'img'   => zenyo_category_image_url( $sub->term_id, 'medium' ),
				'focus' => zenyo_category_focus( $sub->term_id ),
				'soon'  => $sub_soon,
			);
		}

		if ( ! $soon && ! $subcats && ! zenyo_category_single_product( $cat->term_id ) ) {
			$products = wc_get_products(
				array(
					'status'    => 'publish',
					'limit'     => 12,
					'orderby'   => 'menu_order',
					'order'     => 'ASC',
					'tax_query' => array(
						array(
							'taxonomy'         => 'product_cat',
							'field'            => 'term_id',
							'terms'            => array( $cat->term_id ),
							'include_children' => false,
						),
					),
				)
			);
			// Kod pojaseva proizvod se otvara na stranici kategorije (?item=...), kao kad se dodirne plocica.
			$stack = ( 'stack' === zenyo_category_layout( $cat->term_id ) );
			foreach ( $products as $product ) {
				$image_id           = (int) $product->get_image_id();
				$item['children'][] = array(
					'name'  => $product->get_name(),
					'url'   => $stack ? zenyo_stack_item_url( $cat, $product ) : get_permalink( $product->get_id() ),
					'img'   => $image_id ? (string) wp_get_attachment_image_url( $image_id, 'medium' ) : '',
					'focus' => '50% 50%',
					'soon'  => false,
				);
			}
			// Jedan proizvod ne zasluzuje poseban ekran.
			if ( count( $item['children'] ) < 2 ) {
				$item['children'] = array();
			}
		}

		$items[] = $item;
	}
	return $items;
}

/** Jedan red menija: slicica, naziv i strelica. $tag je "a" (vodi nekud), "button" (otvara ekran grupe) ili "div" (uskoro). */
function zenyo_menu_row( $item, $tag, $attrs = '', $meta = '' ) {
	$chevron = '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" aria-hidden="true"><path d="M9 5l7 7-7 7"></path></svg>';
	echo '<' . $tag . ' class="zy-menu__row' . ( 'div' === $tag ? ' zy-menu__row--soon' : '' ) . '"' . $attrs . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
	echo '<span class="zy-menu__thumb">';
	if ( $item['img'] ) {
		echo '<img src="' . esc_url( $item['img'] ) . '" alt="" loading="lazy" style="object-position: ' . esc_attr( $item['focus'] ) . ';">';
	}
	echo '</span>';
	echo '<span class="zy-menu__name">' . esc_html( $item['name'] );
	if ( $item['soon'] ) {
		echo '<span class="zy-menu__meta zy-menu__meta--soon">' . esc_html__( 'Coming soon', 'zenyo' ) . '</span>';
	} elseif ( '' !== $meta ) {
		echo '<span class="zy-menu__meta">' . esc_html( $meta ) . '</span>';
	}
	echo '</span>';
	if ( 'div' !== $tag ) {
		echo '<span class="zy-menu__chev">' . $chevron . '</span>'; // phpcs:ignore WordPress.Security.EscapeOutput
	}
	echo '</' . $tag . '>'; // phpcs:ignore WordPress.Security.EscapeOutput
}

/** Dugme sa tri crte, levo od logoa. Vidi se samo na telefonu (base.css). */
function zenyo_menu_button() {
	if ( ! zenyo_has_menu() ) {
		return;
	}
	?>
	<button type="button" class="zy-burger" data-zy-menu-open aria-expanded="false" aria-controls="zy-menu" aria-label="<?php esc_attr_e( 'Open menu', 'zenyo' ); ?>">
		<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true"><path d="M3 6.5h18"></path><path d="M3 12h18"></path><path d="M3 17.5h12"></path></svg>
	</button>
	<?php
}

/** Sam meni. Sakriven dok ga dugme ne otvori (assets/js/site.js). */
function zenyo_menu() {
	if ( ! zenyo_has_menu() ) {
		return;
	}
	$items = zenyo_menu_items();
	$phone = zenyo_opt( 'call_phone' );
	?>
	<nav id="zy-menu" class="zy-menu" aria-label="<?php esc_attr_e( 'Shop menu', 'zenyo' ); ?>" hidden>
		<div class="zy-menu__head">
			<a class="zy-menu__logo" href="<?php echo esc_url( home_url( '/' ) ); ?>" aria-label="<?php esc_attr_e( 'ZENYO — home', 'zenyo' ); ?>"><?php zenyo_logo( '#0a0a0a', 96 ); ?></a>
			<button type="button" class="zy-menu__x" data-zy-menu-close aria-label="<?php esc_attr_e( 'Close menu', 'zenyo' ); ?>">
				<svg width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" aria-hidden="true"><path d="M5 5l14 14"></path><path d="M19 5L5 19"></path></svg>
			</button>
		</div>

		<div class="zy-menu__panel" data-zy-menu-panel="top">
			<p class="zy-menu__title"><a href="<?php echo esc_url( zenyo_shop_url() ); ?>"><?php esc_html_e( 'Shop', 'zenyo' ); ?></a></p>
			<div class="zy-menu__dash" aria-hidden="true"></div>
			<ul class="zy-menu__list">
				<?php foreach ( $items as $i => $item ) : ?>
					<li>
						<?php
						if ( $item['children'] ) {
							$count = count( $item['children'] );
							/* translators: %d: broj stavki u grupi menija */
							zenyo_menu_row( $item, 'button', ' type="button" aria-haspopup="true" data-zy-menu-go="' . (int) $i . '"', sprintf( _n( '%d item', '%d items', $count, 'zenyo' ), $count ) );
						} elseif ( $item['soon'] || ! $item['url'] ) {
							zenyo_menu_row( $item, 'div' );
						} else {
							zenyo_menu_row( $item, 'a', ' href="' . esc_url( $item['url'] ) . '"' );
						}
						?>
					</li>
				<?php endforeach; ?>
			</ul>
		</div>

		<?php foreach ( $items as $i => $item ) : ?>
			<?php
			if ( ! $item['children'] ) {
				continue;
			}
			?>
			<div class="zy-menu__panel" data-zy-menu-panel="<?php echo (int) $i; ?>" hidden>
				<button type="button" class="zy-menu__back" data-zy-menu-back aria-label="<?php esc_attr_e( 'Back to Shop', 'zenyo' ); ?>">
					<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75" stroke-linecap="square" aria-hidden="true"><path d="M21 12H4"></path><path d="M10 6l-6 6 6 6"></path></svg>
					<span><?php esc_html_e( 'Back', 'zenyo' ); ?></span>
				</button>
				<p class="zy-menu__title"><?php echo esc_html( $item['name'] ); ?></p>
				<div class="zy-menu__dash" aria-hidden="true"></div>
				<ul class="zy-menu__list">
					<?php foreach ( $item['children'] as $child ) : ?>
						<li>
							<?php
							if ( $child['soon'] || ! $child['url'] ) {
								zenyo_menu_row( $child, 'div' );
							} else {
								zenyo_menu_row( $child, 'a', ' href="' . esc_url( $child['url'] ) . '"' );
							}
							?>
						</li>
					<?php endforeach; ?>
				</ul>
			</div>
		<?php endforeach; ?>

		<div class="zy-menu__foot">
			<a class="zy-menu__cart" href="<?php echo esc_url( wc_get_cart_url() ); ?>">
				<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="square" stroke-linejoin="miter" aria-hidden="true"><path d="M4.5 8.5h15l-1 12h-13z"></path><path d="M8.5 8.5V7a3.5 3.5 0 0 1 7 0v1.5"></path></svg>
				<span><?php esc_html_e( 'Cart', 'zenyo' ); ?> (<?php echo zenyo_cart_count_html(); // phpcs:ignore WordPress.Security.EscapeOutput ?>)</span>
			</a>
			<?php if ( $phone ) : ?>
				<a class="zy-menu__call" href="<?php echo esc_attr( zenyo_tel_href( $phone ) ); ?>" aria-label="<?php esc_attr_e( 'Call ZENYO', 'zenyo' ); ?>">
					<svg width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.35" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M22 16.92v3a2 2 0 0 1-2.18 2 19.79 19.79 0 0 1-8.63-3.07 19.5 19.5 0 0 1-6-6 19.79 19.79 0 0 1-3.07-8.67A2 2 0 0 1 4.11 2h3a2 2 0 0 1 2 1.72 12.84 12.84 0 0 0 .7 2.81 2 2 0 0 1-.45 2.11L8.09 9.91a16 16 0 0 0 6 6l1.27-1.27a2 2 0 0 1 2.11-.45 12.84 12.84 0 0 0 2.81.7A2 2 0 0 1 22 16.92z"></path></svg>
				</a>
			<?php endif; ?>
		</div>
	</nav>
	<?php
}
