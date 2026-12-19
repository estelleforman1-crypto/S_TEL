<?php
/**
 * Development seed: the Portfolio page, three DEMO works and its menu entry.
 * Run with: wp eval-file scripts/seed-portfolio.php
 * Idempotent: an existing Portfolio page, work or menu entry is left as it is,
 * so it also adds the Portfolio to a development shop built before it existed.
 */

if ( get_page_by_path( 'portfolio' ) && get_option( 'jw_portfolio_seeded' ) ) {
	WP_CLI::log( 'Portfolio already present.' );
	return;
}

/** Abstract demo image: overlapping outlines, labeled as a placeholder. */
function jw_portfolio_image( string $slug, int $seed, string $label ): int {
	if ( ! function_exists( 'imagecreatetruecolor' ) ) {
		return 0;
	}
	$w   = 1200;
	$h   = 1500;
	$img = imagecreatetruecolor( $w, $h );
	mt_srand( $seed );
	$base = 150 + mt_rand( 0, 50 );
	for ( $y = 0; $y < $h; $y++ ) {
		$c = (int) ( $base - 70 * ( $y / $h ) );
		imageline( $img, 0, $y, $w, $y, imagecolorallocate( $img, $c, $c - 3, $c - 8 ) );
	}
	imagesetthickness( $img, 4 );
	$dark = imagecolorallocate( $img, 30, 30, 30 );
	$lite = imagecolorallocate( $img, 245, 242, 236 );
	for ( $i = 0; $i < 5; $i++ ) {
		$cx = mt_rand( 300, 900 );
		$cy = mt_rand( 400, 1100 );
		imagearc( $img, $cx, $cy, mt_rand( 200, 600 ), mt_rand( 200, 700 ), mt_rand( 0, 180 ), mt_rand( 200, 360 ), $i % 2 ? $lite : $dark );
	}
	imagestring( $img, 5, 16, $h - 30, 'DEMO IMAGE - ' . $label, $dark );
	$upload = wp_upload_dir();
	$file   = $upload['path'] . "/demo-work-{$slug}.jpg";
	imagejpeg( $img, $file, 85 );
	imagedestroy( $img );
	$id = wp_insert_attachment( array( 'post_mime_type' => 'image/jpeg', 'post_title' => "Demo image: {$label}", 'post_status' => 'inherit' ), $file );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $file ) );
	update_post_meta( $id, '_wp_attachment_image_alt', "Demo placeholder image ({$label}). Not a real work." );
	return $id;
}

/** A page with HE and FR text in the meta fields the workflow plugin reads. */
function jw_portfolio_page( string $slug, int $parent, int $order, array $en, array $he, array $fr ): int {
	$existing = get_page_by_path( $parent ? 'portfolio/' . $slug : $slug );
	if ( $existing ) {
		return $existing->ID;
	}
	$id = wp_insert_post(
		array(
			'post_type'    => 'page',
			'post_status'  => 'publish',
			'post_name'    => $slug,
			'post_parent'  => $parent,
			'menu_order'   => $order,
			'post_title'   => $en[0],
			'post_excerpt' => $en[1],
			'post_content' => $en[2],
		)
	);
	foreach ( array( 'he' => $he, 'fr' => $fr ) as $code => $f ) {
		update_post_meta( $id, "_jw_{$code}_title", $f[0] );
		update_post_meta( $id, "_jw_{$code}_excerpt", $f[1] );
		update_post_meta( $id, "_jw_{$code}_content", $f[2] );
	}
	return $id;
}

$portfolio = jw_portfolio_page(
	'portfolio',
	0,
	0,
	array( 'Portfolio', '', '<p><strong>[Owner to supply: a few words on the experimental work]</strong></p><p>Experimental pieces, shown here and not for sale.</p>' ),
	array( 'פורטפוליו', '', '<p><strong>[בעלת העסק תכתוב: כמה מילים על העבודות הניסיוניות]</strong></p><p>יצירות ניסיוניות, מוצגות כאן ואינן למכירה.</p>' ),
	array( 'Portfolio', '', '<p><strong>[Texte de la créatrice : quelques mots sur le travail expérimental]</strong></p><p>Pièces expérimentales, présentées ici et non vendues.</p>' )
);

$demo_note = array(
	'en' => '<p><strong>[Owner to supply: idea, technique, materials, year]</strong></p><p>Demonstration work for development. Not a real piece.</p>',
	'he' => '<p><strong>[בעלת העסק תכתוב: רעיון, טכניקה, חומרים, שנה]</strong></p><p>עבודת הדגמה לפיתוח. אינה יצירה אמיתית.</p>',
	'fr' => '<p><strong>[Texte de la créatrice : idée, technique, matières, année]</strong></p><p>Œuvre de démonstration pour le développement. Pas une vraie pièce.</p>',
);
foreach ( array(
	array( 'demo-study-1', 'Demo study I', 'מחקר הדגמה I', 'Étude démo I', 'Oxidised wax form', 'צורת שעווה מחומצנת', 'Forme en cire oxydée' ),
	array( 'demo-study-2', 'Demo study II', 'מחקר הדגמה II', 'Étude démo II', 'Fragment series', 'סדרת שברים', 'Série de fragments' ),
	array( 'demo-study-3', 'Demo study III', 'מחקר הדגמה III', 'Étude démo III', 'Wearable sculpture', 'פסל לביש', 'Sculpture à porter' ),
) as $i => $w ) {
	$id = jw_portfolio_page(
		$w[0],
		$portfolio,
		$i + 1,
		array( $w[1], $w[4], $demo_note['en'] ),
		array( $w[2], $w[5], $demo_note['he'] ),
		array( $w[3], $w[6], $demo_note['fr'] )
	);
	if ( ! has_post_thumbnail( $id ) ) {
		$img = jw_portfolio_image( $w[0], 70 + $i * 7, $w[1] );
		if ( $img ) {
			set_post_thumbnail( $id, $img );
		}
	}
}

// Menu: Portfolio goes just before About, or last when About is not in the menu.
$locations = get_theme_mod( 'nav_menu_locations', array() );
$menu_id   = (int) ( $locations['primary'] ?? 0 );
if ( $menu_id ) {
	$items    = wp_get_nav_menu_items( $menu_id ) ?: array();
	$has_item = (bool) array_filter( $items, static fn( $it ) => 'page' === $it->object && (int) $it->object_id === $portfolio );
	if ( ! $has_item ) {
		$about    = get_page_by_path( 'about' );
		$position = count( $items ) + 1;
		foreach ( $items as $it ) {
			if ( $about && 'page' === $it->object && (int) $it->object_id === $about->ID ) {
				$position = (int) $it->menu_order;
			}
		}
		foreach ( $items as $it ) { // Make room: move About and everything after it down one place.
			if ( (int) $it->menu_order >= $position ) {
				wp_update_post( array( 'ID' => $it->ID, 'menu_order' => (int) $it->menu_order + 1 ) );
			}
		}
		wp_update_nav_menu_item(
			$menu_id,
			0,
			array(
				'menu-item-object-id' => $portfolio,
				'menu-item-object'    => 'page',
				'menu-item-type'      => 'post_type',
				'menu-item-status'    => 'publish',
				'menu-item-position'  => $position,
			)
		);
	}
}

update_option( 'jw_portfolio_seeded', time() );
WP_CLI::success( 'Portfolio created with three demo works. Texts and images are placeholders.' );
