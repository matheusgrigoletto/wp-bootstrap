<?php
/**
 * Template Name: Política de Privacidade (LGPD)
 * Template Post Type: page
 *
 * Template editorial dedicado para Política de Privacidade, Termos de Uso e LGPD.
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
		<article id="post-<?php the_ID(); ?>" <?php post_class( 'sec sec--dark page-shell page-shell--legal' ); ?> aria-labelledby="titulo-legal">
			<div class="page-shell__inner">
				<p class="t-eyebrow"><?php esc_html_e( 'Privacidade & LGPD', '{{THEME_SLUG}}' ); ?></p>
				<h1 class="t-big" id="titulo-legal"><?php the_title(); ?></h1>
				<p class="t-note">
					<?php
					printf(
						/* translators: %s: data da última atualização */
						esc_html__( 'Última atualização em %s.', '{{THEME_SLUG}}' ),
						esc_html( get_the_modified_date( 'd/m/Y' ) )
					);
					?>
				</p>
				<div class="page-shell__body">
					<?php the_content(); ?>
				</div>
				<p class="error-404__actions">
					<a class="link" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Voltar para o início', '{{THEME_SLUG}}' ); ?></a>
				</p>
			</div>
		</article>
	<?php endwhile; ?>
</main>
<?php
get_footer();
