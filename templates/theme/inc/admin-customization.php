<?php
/**
 * Customização do wp-admin (fonte local + CMB2 estilizado + rodapé apêbrands)
 * e da tela de login (/wp-login.php sem seletor de idiomas e com gradiente flare).
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Remove o seletor de idiomas da tela de login.
 */
add_filter( 'login_display_language_dropdown', '__return_false' );

/**
 * Carrega tokens e CSS da tela de login.
 */
function {{PHP_PREFIX}}_enqueue_login_styles(): void {
	wp_enqueue_style(
		'{{THEME_SLUG}}-tokens',
		{{CONST_PREFIX}}_THEME_URI . '/assets/css/tokens.css',
		array(),
		{{PHP_PREFIX}}_asset_version( 'assets/css/tokens.css' )
	);

	wp_enqueue_style(
		'{{THEME_SLUG}}-login',
		{{CONST_PREFIX}}_THEME_URI . '/assets/css/login.css',
		array( '{{THEME_SLUG}}-tokens' ),
		{{PHP_PREFIX}}_asset_version( 'assets/css/login.css' )
	);
}
add_action( 'login_enqueue_scripts', '{{PHP_PREFIX}}_enqueue_login_styles' );

/**
 * Carrega fonte local e estilos modernos dos metaboxes CMB2 no wp-admin.
 */
function {{PHP_PREFIX}}_enqueue_admin_styles(): void {
	wp_enqueue_style(
		'{{THEME_SLUG}}-tokens',
		{{CONST_PREFIX}}_THEME_URI . '/assets/css/tokens.css',
		array(),
		{{PHP_PREFIX}}_asset_version( 'assets/css/tokens.css' )
	);

	wp_enqueue_style(
		'{{THEME_SLUG}}-admin',
		{{CONST_PREFIX}}_THEME_URI . '/assets/css/admin.css',
		array( '{{THEME_SLUG}}-tokens' ),
		{{PHP_PREFIX}}_asset_version( 'assets/css/admin.css' )
	);
}
add_action( 'admin_enqueue_scripts', '{{PHP_PREFIX}}_enqueue_admin_styles' );

/**
 * Link do logo na tela de login aponta para a home do site.
 *
 * @return string
 */
function {{PHP_PREFIX}}_login_header_url(): string {
	return home_url( '/' );
}
add_filter( 'login_headerurl', '{{PHP_PREFIX}}_login_header_url' );

/**
 * Texto acessível do logo na tela de login.
 *
 * @return string
 */
function {{PHP_PREFIX}}_login_header_text(): string {
	return '{{CLIENT_NAME}}';
}
add_filter( 'login_headertext', '{{PHP_PREFIX}}_login_header_text' );

/**
 * Rodapé padrão apêbrands no wp-admin.
 *
 * @return string
 */
function {{PHP_PREFIX}}_admin_footer_text(): string {
	return sprintf(
		/* translators: %s: link para a apêbrands */
		__( 'Desenvolvido com &hearts; por %s', '{{THEME_SLUG}}' ),
		'<a href="https://apebrands.com.br/" target="_blank" rel="noopener noreferrer">apêbrands</a>'
	);
}
add_filter( 'admin_footer_text', '{{PHP_PREFIX}}_admin_footer_text' );
