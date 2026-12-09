<?php
/**
 * Fallback padrão do WordPress.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

if ( is_home() && ! get_option( 'page_on_front' ) ) {
	get_template_part( 'front-page' );
	return;
}

get_header();
?>
<main id="conteudo">
	<section class="sec sec--dark page-shell">
		<div class="page-shell__inner">
			<?php if ( have_posts() ) : ?>
				<?php
				while ( have_posts() ) :
					the_post();
					?>
					<article id="post-<?php the_ID(); ?>" <?php post_class(); ?>>
						<h1 class="t-big"><?php the_title(); ?></h1>
						<div class="page-shell__body">
							<?php the_content(); ?>
						</div>
					</article>
				<?php endwhile; ?>
			<?php else : ?>
				<h1 class="t-big"><?php esc_html_e( 'Nenhum conteúdo encontrado.', '{{THEME_SLUG}}' ); ?></h1>
			<?php endif; ?>
		</div>
	</section>
</main>
<?php
get_footer();
