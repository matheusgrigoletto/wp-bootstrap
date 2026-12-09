<?php
/**
 * Estratégia de cache nativa em PHP (sem plugins):
 * - Cache de fragmentos via WordPress Transients (seções estáticas, mantendo CF7 dinâmico)
 * - Cabeçalhos HTTP Cache-Control, Last-Modified, ETag e 304 Not Modified para anônimos
 * - Invalidação automática nos hooks de salvamento
 * - Pode ser desativado em produção (ex.: LiteSpeed/Cloudflare) via:
 *   define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

define( '{{CONST_PREFIX}}_CACHE_TTL', 12 * HOUR_IN_SECONDS );
define( '{{CONST_PREFIX}}_CACHE_VERSION_OPT', '{{PHP_PREFIX}}_cache_version' );

/**
 * Verifica se o cache PHP do tema está habilitado.
 *
 * @return bool
 */
function {{PHP_PREFIX}}_is_cache_enabled(): bool {
	return ! defined( '{{CONST_PREFIX}}_ENABLE_CACHE' ) || (bool) {{CONST_PREFIX}}_ENABLE_CACHE;
}

/**
 * Retorna a versão atual do cache do tema para compor chaves e ETags.
 *
 * @return string
 */
function {{PHP_PREFIX}}_get_cache_version(): string {
	$version = get_option( {{CONST_PREFIX}}_CACHE_VERSION_OPT, '' );

	if ( '' === $version ) {
		$version = (string) time();
		update_option( {{CONST_PREFIX}}_CACHE_VERSION_OPT, $version, true );
	}

	return (string) $version;
}

/**
 * Verifica se a requisição atual pode utilizar cache de saída.
 *
 * @return bool
 */
function {{PHP_PREFIX}}_is_cacheable_request(): bool {
	if ( ! {{PHP_PREFIX}}_is_cache_enabled() ) {
		return false;
	}

	if ( is_admin() || is_user_logged_in() || is_preview() || is_404() ) {
		return false;
	}

	if ( wp_doing_ajax() || wp_doing_cron() || ( defined( 'REST_REQUEST' ) && REST_REQUEST ) ) {
		return false;
	}

	$method = isset( $_SERVER['REQUEST_METHOD'] ) ? strtoupper( sanitize_text_field( wp_unslash( $_SERVER['REQUEST_METHOD'] ) ) ) : 'GET';
	if ( ! in_array( $method, array( 'GET', 'HEAD' ), true ) ) {
		return false;
	}

	if ( ! empty( $_GET ) ) { // phpcs:ignore WordPress.Security.NonceVerification.Recommended
		return false;
	}

	return true;
}

/**
 * Renderiza uma lista de seções editoriais com cache em transient (12h).
 * Mantenha seções com Contact Form 7 ou conteúdo dinâmico fora deste helper.
 *
 * @param int   $post_id  ID da página.
 * @param array $sections Slugs das seções em template-parts/sections/.
 */
function {{PHP_PREFIX}}_render_cached_sections( int $post_id, array $sections ): void {
	$args = array( 'post_id' => $post_id );

	if ( ! {{PHP_PREFIX}}_is_cache_enabled() || is_user_logged_in() || is_preview() ) {
		foreach ( $sections as $slug ) {
			get_template_part( 'template-parts/sections/' . $slug, null, $args );
		}
		return;
	}

	$cache_key = '{{PHP_PREFIX}}_sections_' . $post_id . '_' . {{PHP_PREFIX}}_get_cache_version();
	$cached    = get_transient( $cache_key );

	if ( is_string( $cached ) && '' !== $cached ) {
		echo $cached; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		return;
	}

	ob_start();
	foreach ( $sections as $slug ) {
		get_template_part( 'template-parts/sections/' . $slug, null, $args );
	}
	$html = (string) ob_get_clean();

	if ( '' !== $html ) {
		set_transient( $cache_key, $html, {{CONST_PREFIX}}_CACHE_TTL );
	}

	echo $html; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}

/**
 * Envia cabeçalhos HTTP de cache e responde 304 Not Modified quando aplicável.
 */
function {{PHP_PREFIX}}_send_cache_headers(): void {
	if ( headers_sent() ) {
		return;
	}

	if ( is_user_logged_in() || is_preview() ) {
		header( 'Cache-Control: private, no-store, no-cache, must-revalidate' );
		return;
	}

	if ( ! {{PHP_PREFIX}}_is_cacheable_request() ) {
		return;
	}

	$post_id      = get_queried_object_id();
	$modified_gmt = $post_id ? (int) get_post_modified_time( 'U', true, $post_id ) : 0;
	$cache_ver    = {{PHP_PREFIX}}_get_cache_version();
	$last_mod_ts  = max( $modified_gmt, (int) $cache_ver );
	$last_mod_str = gmdate( 'D, d M Y H:i:s', $last_mod_ts ) . ' GMT';
	$etag         = '"' . md5( $post_id . '|' . $cache_ver . '|' . {{CONST_PREFIX}}_THEME_VERSION ) . '"';

	header( 'Vary: Accept-Encoding' );
	header( 'Cache-Control: public, max-age=300, stale-while-revalidate=60' );
	header( 'Last-Modified: ' . $last_mod_str );
	header( 'ETag: ' . $etag );

	$if_none_match     = isset( $_SERVER['HTTP_IF_NONE_MATCH'] ) ? trim( sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_NONE_MATCH'] ) ) ) : '';
	$if_modified_since = isset( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ? strtotime( sanitize_text_field( wp_unslash( $_SERVER['HTTP_IF_MODIFIED_SINCE'] ) ) ) : false;

	$etag_matches = '' !== $if_none_match && ( $if_none_match === $etag || $if_none_match === 'W/' . $etag );
	$not_modified = false !== $if_modified_since && $if_modified_since >= $last_mod_ts;

	if ( $etag_matches || $not_modified ) {
		status_header( 304 );
		exit;
	}
}
add_action( 'template_redirect', '{{PHP_PREFIX}}_send_cache_headers', 5 );

/**
 * Invalida transients antigos e rotaciona a versão do cache.
 */
function {{PHP_PREFIX}}_flush_theme_cache(): void {
	$old_version = get_option( {{CONST_PREFIX}}_CACHE_VERSION_OPT, '' );
	$front_id    = (int) get_option( 'page_on_front' );

	if ( $front_id && '' !== $old_version ) {
		delete_transient( '{{PHP_PREFIX}}_sections_' . $front_id . '_' . $old_version );
	}

	update_option( {{CONST_PREFIX}}_CACHE_VERSION_OPT, (string) time(), true );
}
add_action( 'save_post', '{{PHP_PREFIX}}_flush_theme_cache' );
add_action( 'deleted_post', '{{PHP_PREFIX}}_flush_theme_cache' );
add_action( 'cmb2_save_post_fields', '{{PHP_PREFIX}}_flush_theme_cache' );
add_action( 'cmb2_save_options-page_fields', '{{PHP_PREFIX}}_flush_theme_cache' );
add_action( 'wpcf7_after_save', '{{PHP_PREFIX}}_flush_theme_cache' );
add_action( 'switch_theme', '{{PHP_PREFIX}}_flush_theme_cache' );
add_action( 'upgrader_process_complete', '{{PHP_PREFIX}}_flush_theme_cache' );
