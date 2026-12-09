<?php
/**
 * Página 404 — Conteúdo não encontrado.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

get_header();
?>
<main id="conteudo">
	<section class="sec sec--dark page-shell error-404" aria-labelledby="titulo-404">
		<div class="page-shell__inner">
			<p class="t-eyebrow"><?php esc_html_e( 'Erro 404', '{{THEME_SLUG}}' ); ?></p>
			<h1 class="t-big" id="titulo-404">
				<?php
				echo {{PHP_PREFIX}}_kses_inline(
					__( 'Página não encontrada.<br><em>Vamos retomar o caminho.</em>', '{{THEME_SLUG}}' )
				); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
				?>
			</h1>
			<p class="t-sub"><?php esc_html_e( 'O endereço que você procurou não existe ou foi movido. Volte para a página inicial.', '{{THEME_SLUG}}' ); ?></p>
			<p class="error-404__actions">
				<a class="btn" href="<?php echo esc_url( home_url( '/' ) ); ?>"><?php esc_html_e( 'Voltar para o início', '{{THEME_SLUG}}' ); ?></a>
			</p>
		</div>
	</section>
</main>
<?php
get_footer();
