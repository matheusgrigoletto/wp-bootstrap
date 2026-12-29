<?php
/**
 * Conteúdo padrão da página inicial e seed idempotente para os campos CMB2 no banco.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Retorna o mapa completo de valores padrão (SEO + seções editáveis via CMB2).
 *
 * @return array<string, mixed>
 */
function {{PHP_PREFIX}}_get_front_page_defaults(): array {
	return array(
		'_{{PHP_PREFIX}}_seo_title'        => '{{CLIENT_NAME}}',
		'_{{PHP_PREFIX}}_meta_description' => 'Descrição institucional de {{CLIENT_NAME}}.',
		'_{{PHP_PREFIX}}_og_title'         => '{{CLIENT_NAME}}',
		'_{{PHP_PREFIX}}_og_description'   => 'Descrição institucional de {{CLIENT_NAME}}.',
		'_{{PHP_PREFIX}}_og_image'         => set_url_scheme( {{CONST_PREFIX}}_THEME_URI . '/assets/brand/og-image.jpg' ),
		'_{{PHP_PREFIX}}_og_image_alt'     => '{{CLIENT_NAME}}',

		// Adicione aqui os campos padrão de cada seção da Landing Page.
	);
}

/**
 * Grava no banco os campos padrão CMB2 que ainda estiverem vazios.
 * Idempotente: nunca sobrescreve conteúdo já editado no wp-admin.
 *
 * @param int $post_id ID da página inicial.
 * @return int Quantidade de campos gravados.
 */
function {{PHP_PREFIX}}_seed_front_page_defaults( int $post_id ): int {
	if ( ! $post_id || 'page' !== get_post_type( $post_id ) ) {
		return 0;
	}

	$defaults = {{PHP_PREFIX}}_get_front_page_defaults();
	$seeded   = 0;

	foreach ( $defaults as $meta_key => $default_value ) {
		$current  = get_post_meta( $post_id, $meta_key, true );
		$is_empty = is_string( $current ) ? '' === trim( $current ) : empty( $current );

		if ( $is_empty ) {
			update_post_meta( $post_id, $meta_key, $default_value );
			++$seeded;
		}
	}

	return $seeded;
}

/**
 * Executa o seed automático ao ativar o tema quando a página inicial já existe.
 */
function {{PHP_PREFIX}}_seed_defaults_on_theme_switch(): void {
	$front_id = (int) get_option( 'page_on_front' );
	if ( $front_id ) {
		{{PHP_PREFIX}}_seed_front_page_defaults( $front_id );
	}
}
add_action( 'after_switch_theme', '{{PHP_PREFIX}}_seed_defaults_on_theme_switch', 20 );
