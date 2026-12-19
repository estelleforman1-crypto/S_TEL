<?php
/**
 * The maker's first real pieces, with their photos (scripts/seed-assets/products/).
 * Run with: wp eval-file scripts/seed-products.php
 * Idempotent: a product whose slug exists is left as it is.
 *
 * PRICES ARE PLACEHOLDERS until the maker confirms them (search "PLACEHOLDER PRICE").
 * Ring sizes are a proposed range to confirm.
 */

if ( ! function_exists( 'jw_seed_attribute_term' ) ) {
	/** Make sure an attribute term exists, with Hebrew and French names. */
	function jw_seed_attribute_term( string $attr_slug, string $label, string $slug, array $names ): int {
		$tax = wc_attribute_taxonomy_name( $attr_slug );
		if ( ! wc_attribute_taxonomy_id_by_name( $attr_slug ) ) {
			wc_create_attribute( array( 'name' => $label, 'slug' => $attr_slug, 'type' => 'select', 'has_archives' => false ) );
		}
		if ( ! taxonomy_exists( $tax ) ) {
			register_taxonomy( $tax, array( 'product' ), array( 'hierarchical' => false ) );
		}
		$t = term_exists( $slug, $tax ) ?: wp_insert_term( $names[0], $tax, array( 'slug' => $slug ) );
		update_term_meta( (int) $t['term_id'], '_jw_he_name', $names[1] );
		update_term_meta( (int) $t['term_id'], '_jw_fr_name', $names[2] );
		return (int) $t['term_id'];
	}
}

/** Import a photo from the repository into the media library. */
function jw_seed_photo( string $file, string $alt ): int {
	$src = dirname( __FILE__ ) . '/seed-assets/products/' . $file;
	if ( ! is_readable( $src ) ) {
		WP_CLI::warning( "Photo missing: {$src}" );
		return 0;
	}
	$upload = wp_upload_dir();
	$dest   = trailingslashit( $upload['path'] ) . wp_unique_filename( $upload['path'], $file );
	copy( $src, $dest );
	$id = wp_insert_attachment( array( 'post_mime_type' => wp_check_filetype( $dest )['type'], 'post_title' => $alt, 'post_status' => 'inherit' ), $dest );
	require_once ABSPATH . 'wp-admin/includes/image.php';
	wp_update_attachment_metadata( $id, wp_generate_attachment_metadata( $id, $dest ) );
	update_post_meta( $id, '_wp_attachment_image_alt', $alt );
	return $id;
}

/** HE and FR name, short description and description, in the meta the workflow plugin reads. */
function jw_seed_product_texts( int $id, array $he, array $fr ): void {
	foreach ( array( 'he' => $he, 'fr' => $fr ) as $code => $t ) {
		update_post_meta( $id, "_jw_{$code}_title", $t[0] );
		update_post_meta( $id, "_jw_{$code}_excerpt", $t[1] );
		update_post_meta( $id, "_jw_{$code}_content", $t[2] );
	}
}

$cat = static fn( string $slug ) => (int) ( get_term_by( 'slug', $slug, 'product_cat' )->term_id ?? 0 );

$silver_tax = wc_attribute_taxonomy_name( 'material' );
$silver_id  = jw_seed_attribute_term( 'material', 'Material', 'sterling-silver', array( 'Sterling silver', 'כסף סטרלינג', 'Argent sterling' ) );
$material   = static function () use ( $silver_tax, $silver_id ): WC_Product_Attribute {
	$a = new WC_Product_Attribute();
	$a->set_id( wc_attribute_taxonomy_id_by_name( 'material' ) );
	$a->set_name( $silver_tax );
	$a->set_options( array( $silver_id ) );
	$a->set_visible( true );
	$a->set_variation( false );
	return $a;
};

// ---------- Earrings: one of a kind, ready to ship ----------
if ( ! get_page_by_path( 'petal-drop-earrings', OBJECT, 'product' ) ) {
	$en_short = 'One of a kind, in sterling silver: a hammered bar, a cast organic form with a rough texture and an iridescent drop, on open hoops. A similar pair can be made to order.';
	$p        = new WC_Product_Simple();
	$p->set_name( 'Petal drop earrings' );
	$p->set_slug( 'petal-drop-earrings' );
	$p->set_regular_price( '450' ); // PLACEHOLDER PRICE: to confirm.
	$p->set_manage_stock( true );
	$p->set_stock_quantity( 1 );
	$p->set_sold_individually( true );
	$p->set_category_ids( array( $cat( 'earrings' ) ) );
	$p->set_short_description( $en_short );
	$p->set_description( '<p>' . $en_short . '</p><p>Material: sterling silver.</p>' );
	$p->set_attributes( array( $material() ) );
	$p->set_image_id( jw_seed_photo( 'petal-drop-earrings.webp', 'Sterling silver drop earrings: hammered bar, textured petal form and iridescent drop' ) );
	$p->update_meta_data( '_jw_sale_type', 'ready' );
	$id = $p->save();
	jw_seed_product_texts(
		$id,
		array( 'עגילי עלה וטיפה', 'יחידים במינם, מכסף סטרלינג: מוט מרוקע, צורה אורגנית יצוקה במרקם גס וטיפה בגוון קשת, על חישוק פתוח. אפשר להזמין זוג דומה.', '<p>יחידים במינם, מכסף סטרלינג: מוט מרוקע, צורה אורגנית יצוקה במרקם גס וטיפה בגוון קשת, על חישוק פתוח. אפשר להזמין זוג דומה.</p><p>חומר: כסף סטרלינג.</p>' ),
		array( 'Boucles d’oreilles pétale et goutte', 'Pièce unique en argent sterling : une barrette martelée, une forme organique coulée à la texture brute et une goutte irisée, sur créoles ouvertes. Une paire similaire peut être réalisée sur commande.', '<p>Pièce unique en argent sterling : une barrette martelée, une forme organique coulée à la texture brute et une goutte irisée, sur créoles ouvertes. Une paire similaire peut être réalisée sur commande.</p><p>Matière : argent sterling.</p>' )
	);
	WP_CLI::log( 'Added: Petal drop earrings' );
}

// ---------- Ring: made to order, in the customer's size ----------
if ( ! get_page_by_path( 'flower-signet-ring', OBJECT, 'product' ) ) {
	$sizes    = array( '48', '50', '52', '54', '56', '58', '60' ); // Proposed range: to confirm.
	$size_tax = wc_attribute_taxonomy_name( 'ring-size' );
	$size_ids = array();
	foreach ( $sizes as $s ) {
		$size_ids[] = jw_seed_attribute_term( 'ring-size', 'Ring size', $s, array( $s, $s, $s ) );
	}
	$size_attr = new WC_Product_Attribute();
	$size_attr->set_id( wc_attribute_taxonomy_id_by_name( 'ring-size' ) );
	$size_attr->set_name( $size_tax );
	$size_attr->set_options( $size_ids );
	$size_attr->set_visible( true );
	$size_attr->set_variation( true );

	$en_short = 'Sterling silver signet ring with a recessed six-petal flower, darkened inside, and ridged shoulders. Made to order in your size.';
	$p        = new WC_Product_Variable();
	$p->set_name( 'Flower signet ring' );
	$p->set_slug( 'flower-signet-ring' );
	$p->set_category_ids( array( $cat( 'rings' ) ) );
	$p->set_short_description( $en_short );
	$p->set_description( '<p>' . $en_short . '</p><p>Material: sterling silver.</p>' );
	$p->set_attributes( array( $size_attr, $material() ) );
	$p->set_image_id( jw_seed_photo( 'flower-signet-ring.webp', 'Sterling silver signet ring with a recessed six-petal flower' ) );
	$p->update_meta_data( '_jw_sale_type', 'made_to_order' );
	$id = $p->save();
	foreach ( $sizes as $s ) {
		$v = new WC_Product_Variation();
		$v->set_parent_id( $id );
		$v->set_attributes( array( $size_tax => $s ) );
		$v->set_regular_price( '520' ); // PLACEHOLDER PRICE: to confirm.
		$v->save();
	}
	WC_Product_Variable::sync( $id );
	jw_seed_product_texts(
		$id,
		array( 'טבעת חותם פרח', 'טבעת חותם מכסף סטרלינג עם פרח שקוע בעל שישה עלי כותרת, מושחר מבפנים, וכתפיים מחורצות. מיוצרת לפי הזמנה במידה שלך.', '<p>טבעת חותם מכסף סטרלינג עם פרח שקוע בעל שישה עלי כותרת, מושחר מבפנים, וכתפיים מחורצות. מיוצרת לפי הזמנה במידה שלך.</p><p>חומר: כסף סטרלינג.</p>' ),
		array( 'Chevalière fleur', 'Chevalière en argent sterling, fleur à six pétales en creux, patinée à l’intérieur, épaules nervurées. Réalisée sur commande à votre taille.', '<p>Chevalière en argent sterling, fleur à six pétales en creux, patinée à l’intérieur, épaules nervurées. Réalisée sur commande à votre taille.</p><p>Matière : argent sterling.</p>' )
	);
	WP_CLI::log( 'Added: Flower signet ring' );
}

WP_CLI::success( 'Products ready. Prices are placeholders until confirmed.' );
