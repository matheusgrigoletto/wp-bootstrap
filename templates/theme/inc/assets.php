<?php
/**
 * Enfileiramento de CSS, JS e preload de fontes do tema.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retorna versão de cache-busting baseada no filemtime do arquivo.
 *
 * @param string $relative_path Caminho relativo à raiz do tema.
 * @return string
 */
function {{PHP_PREFIX}}_asset_version( string $relative_path ): string {
	$full_path = {{CONST_PREFIX}}_THEME_DIR . '/' . ltrim( $relative_path, '/' );

	if ( file_exists( $full_path ) ) {
		return (string) filemtime( $full_path );
	}

	return {{CONST_PREFIX}}_THEME_VERSION;
}

/**
 * Enfileira folhas de estilo e scripts do front-end.
 */
function {{PHP_PREFIX}}_enqueue_assets(): void {
	wp_enqueue_style(
		'{{THEME_SLUG}}-tokens',
		{{CONST_PREFIX}}_THEME_URI . '/assets/css/tokens.css',
		array(),
		{{PHP_PREFIX}}_asset_version( 'assets/css/tokens.css' )
	);

	wp_enqueue_style(
		'{{THEME_SLUG}}-main',
		{{CONST_PREFIX}}_THEME_URI . '/assets/css/main.css',
		array( '{{THEME_SLUG}}-tokens' ),
		{{PHP_PREFIX}}_asset_version( 'assets/css/main.css' )
	);

	wp_dequeue_style( 'wp-block-library' );
	wp_dequeue_style( 'wp-block-library-theme' );
	wp_dequeue_style( 'global-styles' );
	wp_dequeue_style( 'classic-theme-styles' );

	wp_enqueue_script(
		'{{THEME_SLUG}}-ui',
		{{CONST_PREFIX}}_THEME_URI . '/assets/js/ui.js',
		array(),
		{{PHP_PREFIX}}_asset_version( 'assets/js/ui.js' ),
		true
	);

	wp_localize_script(
		'{{THEME_SLUG}}-ui',
		'{{CONST_PREFIX}}_CONFIG',
		array(
			'homeUrl'     => home_url( '/' ),
			'themeUri'    => {{CONST_PREFIX}}_THEME_URI,
			'isFrontPage' => is_front_page(),
		)
	);
}
add_action( 'wp_enqueue_scripts', '{{PHP_PREFIX}}_enqueue_assets', 20 );
