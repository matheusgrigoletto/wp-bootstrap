<?php
/**
 * Configuração base do tema, desativação do Gutenberg, hardening e helpers.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Configura suportes básicos do tema.
 */
function {{PHP_PREFIX}}_setup_theme(): void {
	add_theme_support( 'title-tag' );
	add_theme_support( 'menus' );
	add_theme_support( 'post-thumbnails' );
	add_theme_support(
		'html5',
		array(
			'search-form',
			'comment-form',
			'comment-list',
			'gallery',
			'caption',
			'style',
			'script',
		)
	);

	register_nav_menus(
		array(
			'primary' => __( 'Navegação Principal', '{{THEME_SLUG}}' ),
			'footer'  => __( 'Rodapé', '{{THEME_SLUG}}' ),
		)
	);
}
add_action( 'after_setup_theme', '{{PHP_PREFIX}}_setup_theme' );

/**
 * Aplica configurações padrão recomendadas ao ativar o tema:
 * - Não organizar uploads em pastas de ano/mês
 * - Fuso horário America/Sao_Paulo
 */
function {{PHP_PREFIX}}_apply_default_wp_options(): void {
	update_option( 'uploads_use_yearmonth_folders', 0 );
	update_option( 'timezone_string', 'America/Sao_Paulo' );
}
add_action( 'after_switch_theme', '{{PHP_PREFIX}}_apply_default_wp_options' );

/**
 * Desabilita o Gutenberg (editor de blocos) por padrão.
 */
add_filter( 'use_block_editor_for_post', '__return_false', 10 );
add_filter( 'use_block_editor_for_post_type', '__return_false', 10 );
add_filter( 'use_widgets_block_editor', '__return_false' );

/**
 * Remove o editor de texto padrão apenas na página inicial estática
 * (onde todo o conteúdo é estruturado via campos CMB2).
 */
function {{PHP_PREFIX}}_hide_editor_on_front_page(): void {
	$post_id = 0;

	if ( isset( $_GET['post'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = absint( wp_unslash( $_GET['post'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	} elseif ( isset( $_POST['post_ID'] ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		$post_id = absint( wp_unslash( $_POST['post_ID'] ) ); // phpcs:ignore WordPress.Security.NonceVerification.Recommended
	}

	if ( $post_id && (int) get_option( 'page_on_front' ) === $post_id ) {
		remove_post_type_support( 'page', 'editor' );
	}
}
add_action( 'admin_init', '{{PHP_PREFIX}}_hide_editor_on_front_page' );

/**
 * Limpa metadados desnecessários do <head>, emojis e estilos globais de blocos.
 */
function {{PHP_PREFIX}}_clean_head_and_blocks(): void {
	remove_action( 'wp_head', 'rsd_link' );
	remove_action( 'wp_head', 'wlwmanifest_link' );
	remove_action( 'wp_head', 'start_post_rel_link' );
	remove_action( 'wp_head', 'adjacent_posts_rel_link_wp_head' );
	remove_action( 'wp_head', 'feed_links_extra', 3 );
	remove_action( 'wp_head', 'wp_generator' );

	remove_action( 'wp_head', 'print_emoji_detection_script', 7 );
	remove_action( 'admin_print_scripts', 'print_emoji_detection_script' );
	remove_action( 'wp_print_styles', 'print_emoji_styles' );
	remove_action( 'admin_print_styles', 'print_emoji_styles' );

	remove_action( 'wp_enqueue_scripts', 'wp_enqueue_global_styles' );
	remove_action( 'wp_footer', 'wp_enqueue_global_styles', 1 );
	remove_action( 'wp_body_open', 'wp_global_styles_render_svg_filters' );
}
add_action( 'init', '{{PHP_PREFIX}}_clean_head_and_blocks' );

/**
 * Libera upload de MP4 e (apenas para administradores) SVG na Biblioteca de Mídia.
 *
 * @param array $file_types Tipos MIME permitidos atualmente.
 * @return array
 */
function {{PHP_PREFIX}}_add_upload_mimes( array $file_types ): array {
	$file_types['mp4'] = 'video/mp4';

	if ( current_user_can( 'manage_options' ) ) {
		$file_types['svg'] = 'image/svg+xml';
	}

	return $file_types;
}
add_filter( 'upload_mimes', '{{PHP_PREFIX}}_add_upload_mimes' );

/**
 * Garante reconhecimento de arquivos .svg enviados por administradores.
 *
 * @param array  $data     Dados detectados.
 * @param string $file     Caminho temporário.
 * @param string $filename Nome do arquivo.
 * @param array  $mimes    MIMEs permitidos.
 * @return array
 */
function {{PHP_PREFIX}}_fix_svg_filetype_check( $data, $file, $filename, $mimes ) {
	if ( ! current_user_can( 'manage_options' ) ) {
		return $data;
	}

	if ( 'svg' === strtolower( pathinfo( $filename, PATHINFO_EXTENSION ) ) ) {
		$data['ext']  = 'svg';
		$data['type'] = 'image/svg+xml';
	}

	return $data;
}
add_filter( 'wp_check_filetype_and_ext', '{{PHP_PREFIX}}_fix_svg_filetype_check', 10, 4 );

/**
 * Após atualizações do core, renomeia license.txt/readme.html e remove wp-config-sample.php.
 */
function {{PHP_PREFIX}}_handle_wp_files(): void {
	$root_path       = ABSPATH;
	$files_to_rename = array(
		'license.txt' => 'wp-license.txt',
		'readme.html' => 'wp-readme.html',
	);

	foreach ( $files_to_rename as $old_name => $new_name ) {
		$old_file = $root_path . $old_name;
		$new_file = $root_path . $new_name;

		if ( file_exists( $old_file ) ) {
			rename( $old_file, $new_file ); // phpcs:ignore WordPress.WP.AlternativeFunctions.rename_rename
		}
	}

	$config_file = $root_path . 'wp-config-sample.php';
	if ( file_exists( $config_file ) ) {
		wp_delete_file( $config_file );
	}
}
add_action( 'upgrader_process_complete', '{{PHP_PREFIX}}_handle_wp_files', 10, 0 );

/**
 * Oculta a admin bar no front-end para não sobrepor cabeçalhos fixos.
 */
add_filter( 'show_admin_bar', '__return_false' );

/**
 * Retorna um post meta com fallback seguro caso esteja vazio.
 *
 * @param int    $post_id ID do post.
 * @param string $key     Chave do meta.
 * @param mixed  $default Valor padrão.
 * @return mixed
 */
function {{PHP_PREFIX}}_get_meta( int $post_id, string $key, $default = '' ) {
	if ( ! $post_id ) {
		return $default;
	}

	$value = get_post_meta( $post_id, $key, true );

	if ( is_string( $value ) ) {
		return '' !== trim( $value ) ? $value : $default;
	}

	return ! empty( $value ) ? $value : $default;
}

/**
 * Retorna um grupo repetível CMB2 com fallback seguro.
 *
 * @param int    $post_id ID do post.
 * @param string $key     Chave do grupo.
 * @param array  $default Lista padrão.
 * @return array
 */
function {{PHP_PREFIX}}_get_group_meta( int $post_id, string $key, array $default = array() ): array {
	if ( ! $post_id ) {
		return $default;
	}

	$value = get_post_meta( $post_id, $key, true );

	return ( is_array( $value ) && ! empty( $value ) ) ? $value : $default;
}

/**
 * Sanitiza HTML inline editorial (permite apenas tags tipográficas seguras).
 *
 * @param string $html Trecho editorial.
 * @return string
 */
function {{PHP_PREFIX}}_kses_inline( string $html ): string {
	return wp_kses(
		$html,
		array(
			'br'     => array(),
			'em'     => array(),
			'strong' => array(),
			'sup'    => array(),
			'span'   => array(
				'class'       => array(),
				'aria-hidden' => array(),
			),
		)
	);
}

/**
 * Converte texto multilinha (um item por linha) em array limpo.
 *
 * @param string $text Texto com quebras de linha.
 * @return array<int, string>
 */
function {{PHP_PREFIX}}_lines_to_array( string $text ): array {
	$lines = preg_split( '/\r\n|\r|\n/', $text );
	$items = array();

	foreach ( $lines as $line ) {
		$trimmed = trim( $line );
		if ( '' !== $trimmed ) {
			$items[] = $trimmed;
		}
	}

	return $items;
}

/**
 * Formata texto de copyright substituindo o token {ano} pelo ano atual no fuso do site.
 *
 * @param string $text Texto de rodapé contendo opcionalmente {ano}.
 * @return string
 */
function {{PHP_PREFIX}}_format_copyright( string $text ): string {
	return str_replace( '{ano}', wp_date( 'Y' ), $text );
}

/**
 * Carrega um arquivo SVG local do tema para renderização inline de logotipo,
 * removendo atributos fixos width/height/id da tag <svg> e removendo <title>
 * (evita estouro de altura em SVGs exportados de Figma/Illustrator e colisão de IDs).
 *
 * @param string                $relative_path Caminho relativo à raiz do tema (ex.: 'assets/brand/logo.svg').
 * @param array<string, string> $attrs         Atributos opcionais para a tag <svg> (ex.: class, aria-hidden, role, aria-label).
 * @return string Markup SVG pronto para saída ou string vazia se o arquivo não existir.
 */
function {{PHP_PREFIX}}_inline_logo_svg( string $relative_path, array $attrs = array() ): string {
	$theme_root = realpath( {{CONST_PREFIX}}_THEME_DIR );
	$full_path  = realpath( {{CONST_PREFIX}}_THEME_DIR . '/' . ltrim( $relative_path, '/' ) );

	if (
		false === $theme_root ||
		false === $full_path ||
		! str_starts_with( $full_path, $theme_root . DIRECTORY_SEPARATOR ) ||
		'svg' !== strtolower( pathinfo( $full_path, PATHINFO_EXTENSION ) ) ||
		! is_readable( $full_path )
	) {
		return '';
	}

	$svg = file_get_contents( $full_path ); // phpcs:ignore WordPress.WP.AlternativeFunctions.file_get_contents_file_get_contents
	if ( ! is_string( $svg ) || '' === trim( $svg ) ) {
		return '';
	}

	// Remove declaração XML, DOCTYPE e tags <title> exportadas por ferramentas vetoriais.
	$svg = (string) preg_replace( '/<\?xml[^>]*\?>/i', '', $svg );
	$svg = (string) preg_replace( '/<!DOCTYPE[^>]*>/i', '', $svg );
	$svg = (string) preg_replace( '#<title\b[^>]*>.*?</title>#is', '', $svg );

	// Remove atributos fixos width, height e id da tag <svg> raiz e injeta atributos seguros.
	$allowed_attr_keys = array( 'class', 'aria-hidden', 'focusable', 'role', 'aria-label' );
	$extra_attrs       = '';
	foreach ( $attrs as $key => $value ) {
		$attr_key = strtolower( (string) $key );
		if ( in_array( $attr_key, $allowed_attr_keys, true ) && '' !== (string) $value ) {
			$extra_attrs .= sprintf( ' %s="%s"', $attr_key, esc_attr( (string) $value ) );
		}
	}

	$svg = (string) preg_replace_callback(
		'/<svg\b([^>]*)>/i',
		static function ( array $matches ) use ( $extra_attrs ): string {
			$cleaned = (string) preg_replace( '/\s+(?:width|height|id)\s*=\s*(?:"[^"]*"|\'[^\']*\')/i', '', $matches[1] );
			return '<svg' . $cleaned . $extra_attrs . '>';
		},
		$svg,
		1
	);

	return trim( $svg );
}
