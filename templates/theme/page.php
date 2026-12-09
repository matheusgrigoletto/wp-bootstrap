<?php
/**
 * Template padrão para páginas institucionais.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="conteudo">
	<?php
	while ( have_posts() ) :
		the_post();
		?>
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'sec sec--dark page-shell' ); ?>>
			<div class="page-shell__inner">
				<p class="t-eyebrow"><?php echo esc_html( get_bloginfo( 'name' ) ); ?></p>
				<h1 class="t-big"><?php the_title(); ?></h1>
				<div class="page-shell__body">
					<?php the_content(); ?>
				</div>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
