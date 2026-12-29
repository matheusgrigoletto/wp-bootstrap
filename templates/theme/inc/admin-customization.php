<?php
/**
 * Customização do wp-admin (esquema de cor selecionável da marca, fonte local,
 * CMB2 estilizado e rodapé {{AGENCY_NAME}}) e da tela de login (/wp-login.php sem
 * seletor de idiomas e com gradiente flare).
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
 * Registra o esquema de cor personalizado da marca em Usuários → Perfil.
 *
 * Nota: o CSS consome os tokens de tokens.css; ao adaptar a paleta do cliente,
 * atualize apenas os 4 hexadecimais de prévia abaixo para refletir a marca.
 */
function {{PHP_PREFIX}}_register_admin_color_scheme(): void {
	wp_admin_css_color(
		'{{THEME_SLUG}}',
		'{{THEME_NAME}}',
		add_query_arg(
			'ver',
			{{PHP_PREFIX}}_asset_version( 'assets/css/admin-color-scheme.css' ),
			{{CONST_PREFIX}}_THEME_URI . '/assets/css/admin-color-scheme.css'
		),
		array(
			'{{THEME_COLOR}}',
			'#3b3a24',
			'#bc9444',
			'#efe8d9',
		),
		array(
			'base'    => '#c6bca6',
			'focus'   => '#ffffff',
			'current' => '#ffffff',
		)
	);
}
add_action( 'admin_init', '{{PHP_PREFIX}}_register_admin_color_scheme' );

/**
 * Define o esquema de cor da marca como padrão para novos usuários,
 * mantendo a escolha livre em Usuários → Perfil.
 *
 * @param int $user_id ID do usuário recém-criado.
 */
function {{PHP_PREFIX}}_set_default_admin_color( int $user_id ): void {
	update_user_meta( $user_id, 'admin_color', '{{THEME_SLUG}}' );
}
add_action( 'user_register', '{{PHP_PREFIX}}_set_default_admin_color' );

/**
 * Aplica o esquema da marca aos usuários ainda nos esquemas padrão do WP ("modern" no WP 7.2+ ou "fresh")
 * ao ativar o tema, sem impedir que cada usuário altere depois no perfil.
 */
function {{PHP_PREFIX}}_apply_default_admin_color_on_switch(): void {
	$user_ids = get_users(
		array(
			'fields'     => 'ID',
			'number'     => 100,
			'meta_query' => array(
				'relation' => 'OR',
				array(
					'key'     => 'admin_color',
					'value'   => array( 'modern', 'fresh' ),
					'compare' => 'IN',
				),
				array(
					'key'     => 'admin_color',
					'compare' => 'NOT EXISTS',
				),
			),
		)
	);

	foreach ( $user_ids as $user_id ) {
		update_user_meta( (int) $user_id, 'admin_color', '{{THEME_SLUG}}' );
	}
}
add_action( 'after_switch_theme', '{{PHP_PREFIX}}_apply_default_admin_color_on_switch' );

/**
 * Rodapé padrão {{AGENCY_NAME}} no wp-admin.
 *
 * @return string
 */
function {{PHP_PREFIX}}_admin_footer_text(): string {
	return sprintf(
		/* translators: %s: link para a agência responsável */
		__( 'Desenvolvido com &hearts; por %s', '{{THEME_SLUG}}' ),
		'<a href="{{AGENCY_URL}}" target="_blank" rel="noopener noreferrer">{{AGENCY_NAME}}</a>'
	);
}
add_filter( 'admin_footer_text', '{{PHP_PREFIX}}_admin_footer_text' );
