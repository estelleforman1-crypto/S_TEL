<?php
/**
 * Portfolio: experimental work, shown but not sold.
 * Each work is a page whose parent is this page (Pages > Add New > Parent: Portfolio),
 * with a featured image, a title and an excerpt. Order follows "Order" in Page Attributes.
 */
defined( 'ABSPATH' ) || exit;
get_header();
$works = get_pages(
	array(
		'parent'      => get_queried_object_id(),
		'sort_column' => 'menu_order,post_date',
		'sort_order'  => 'ASC',
		'post_status' => 'publish',
	)
);
?>
<main id="main" class="jwt-page jwt-portfolio">
	<?php while ( have_posts() ) : the_post(); ?>
		<div class="jwt-container jwt-container--narrow">
			<h1 class="jwt-page__title"><?php the_title(); ?></h1>
			<div class="jwt-prose jwt-portfolio__intro"><?php the_content(); ?></div>
		</div>
	<?php endwhile; ?>

	<div class="jwt-container">
		<?php if ( $works ) : ?>
			<ul class="jwt-tiles jwt-tiles--portfolio">
				<?php foreach ( $works as $work ) : ?>
					<li class="jwt-tile">
						<a class="jwt-tile__link" href="<?php echo esc_url( get_permalink( $work ) ); ?>">
							<?php echo jwt_image( (int) get_post_thumbnail_id( $work ), 'jwt-portrait', '(min-width: 900px) 33vw, 50vw', false, 'jwt-tile__img' ); // phpcs:ignore WordPress.Security.EscapeOutput ?>
							<span class="jwt-tile__name"><?php echo esc_html( get_the_title( $work ) ); ?></span>
						</a>
						<?php if ( has_excerpt( $work ) ) : ?>
							<span class="jwt-tile__tag"><?php echo esc_html( get_the_excerpt( $work ) ); ?></span>
						<?php endif; ?>
					</li>
				<?php endforeach; ?>
			</ul>
		<?php else : ?>
			<p class="jwt-center"><?php esc_html_e( 'No works yet.', 'jewelry-store' ); ?></p>
		<?php endif; ?>
		<?php jwt_portfolio_commission_prompt(); ?>
	</div>
</main>
<?php
get_footer();
