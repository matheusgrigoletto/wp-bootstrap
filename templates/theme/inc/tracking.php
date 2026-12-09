<?php
/**
 * Página de Opções do Tema (CMB2 Options Page) para Rastreamento:
 * Google Tag Manager (GTM), Google Analytics 4 (GA4) e Meta Pixel.
 * Sanitiza estritamente os IDs (evitando injeção arbitrária de scripts).
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

define( '{{CONST_PREFIX}}_TRACKING_OPT_KEY', '{{PHP_PREFIX}}_tracking_options' );

/**
 * Registra a página de opções de rastreamento em Aparência -> Rastreamento.
 */
function {{PHP_PREFIX}}_register_tracking_options_page(): void {
	if ( ! function_exists( 'new_cmb2_box' ) ) {
		return;
	}

	$cmb = new_cmb2_box(
		array(
			'id'           => '{{PHP_PREFIX}}_mb_tracking_options',
			'title'        => __( 'Rastreamento (GTM, GA4 & Meta Pixel)', '{{THEME_SLUG}}' ),
			'object_types' => array( 'options-page' ),
			'option_key'   => {{CONST_PREFIX}}_TRACKING_OPT_KEY,
			'parent_slug'  => 'themes.php',
			'capability'   => 'manage_options',
			'menu_title'   => __( 'Rastreamento', '{{THEME_SLUG}}' ),
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Google Tag Manager (Container ID)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Formato: GTM-XXXXXXX (deixe vazio para desativar).', '{{THEME_SLUG}}' ),
			'id'   => 'gtm_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Google Analytics 4 (Measurement ID)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Formato: G-XXXXXXXXXX (use apenas se não estiver carregando o GA4 pelo GTM).', '{{THEME_SLUG}}' ),
			'id'   => 'ga4_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Meta Pixel ID', '{{THEME_SLUG}}' ),
			'desc' => __( 'Somente números (use apenas se não estiver carregando pelo GTM).', '{{THEME_SLUG}}' ),
			'id'   => 'meta_pixel_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name'    => __( 'Ignorar administradores logados', '{{THEME_SLUG}}' ),
			'desc'    => __( 'Evita sujar métricas enquanto a equipe edita o site.', '{{THEME_SLUG}}' ),
			'id'      => 'skip_logged_admins',
			'type'    => 'checkbox',
			'default' => 'on',
		)
	);
}
add_action( 'cmb2_admin_init', '{{PHP_PREFIX}}_register_tracking_options_page' );

/**
 * Retorna as opções de rastreamento sanitizadas.
 *
 * @return array<string, mixed>
 */
function {{PHP_PREFIX}}_get_tracking_config(): array {
	$opts = get_option( {{CONST_PREFIX}}_TRACKING_OPT_KEY, array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}

	$gtm   = isset( $opts['gtm_id'] ) ? strtoupper( trim( (string) $opts['gtm_id'] ) ) : '';
	$ga4   = isset( $opts['ga4_id'] ) ? strtoupper( trim( (string) $opts['ga4_id'] ) ) : '';
	$pixel = isset( $opts['meta_pixel_id'] ) ? preg_replace( '/\D+/', '', (string) $opts['meta_pixel_id'] ) : '';

	return array(
		'gtm_id'        => preg_match( '/^GTM-[A-Z0-9]+$/', $gtm ) ? $gtm : '',
		'ga4_id'        => preg_match( '/^G-[A-Z0-9]+$/', $ga4 ) ? $ga4 : '',
		'meta_pixel_id' => preg_match( '/^\d{8,20}$/', (string) $pixel ) ? (string) $pixel : '',
		'skip_admins'   => ! empty( $opts['skip_logged_admins'] ),
	);
}

/**
 * Verifica se deve emitir scripts de rastreamento na requisição atual.
 *
 * @return bool
 */
function {{PHP_PREFIX}}_should_output_tracking(): bool {
	if ( is_admin() || is_preview() ) {
		return false;
	}

	$cfg = {{PHP_PREFIX}}_get_tracking_config();
	if ( $cfg['skip_admins'] && current_user_can( 'manage_options' ) ) {
		return false;
	}

	return true;
}

/**
 * Emite GTM / GA4 / Meta Pixel no <head>.
 */
function {{PHP_PREFIX}}_output_tracking_head(): void {
	if ( ! {{PHP_PREFIX}}_should_output_tracking() ) {
		return;
	}

	$cfg = {{PHP_PREFIX}}_get_tracking_config();

	if ( '' !== $cfg['gtm_id'] ) {
		$gtm = esc_js( $cfg['gtm_id'] );
		echo "<script>(function(w,d,s,l,i){w[l]=w[l]||[];w[l].push({'gtm.start':new Date().getTime(),event:'gtm.js'});var f=d.getElementsByTagName(s)[0],j=d.createElement(s),dl=l!='dataLayer'?'&l='+l:'';j.async=true;j.src='https://www.googletagmanager.com/gtm.js?id='+i+dl;f.parentNode.insertBefore(j,f);})(window,document,'script','dataLayer','{$gtm}');</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	if ( '' !== $cfg['ga4_id'] ) {
		$ga4 = esc_attr( $cfg['ga4_id'] );
		echo '<script async src="' . esc_url( 'https://www.googletagmanager.com/gtag/js?id=' . $ga4 ) . '"></script>' . "\n";
		echo "<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}gtag('js',new Date());gtag('config','" . esc_js( $cfg['ga4_id'] ) . "');</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}

	if ( '' !== $cfg['meta_pixel_id'] ) {
		$pid = esc_js( $cfg['meta_pixel_id'] );
		echo "<script>!function(f,b,e,v,n,t,s){if(f.fbq)return;n=f.fbq=function(){n.callMethod?n.callMethod.apply(n,arguments):n.queue.push(arguments)};if(!f._fbq)f._fbq=n;n.push=n;n.loaded=!0;n.version='2.0';n.queue=[];t=b.createElement(e);t.async=!0;t.src=v;s=b.getElementsByTagName(e)[0];s.parentNode.insertBefore(t,s)}(window,document,'script','https://connect.facebook.net/en_US/fbevents.js');fbq('init','{$pid}');fbq('track','PageView');</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'wp_head', '{{PHP_PREFIX}}_output_tracking_head', 5 );

/**
 * Emite o <noscript> do Google Tag Manager logo após <body> (wp_body_open).
 */
function {{PHP_PREFIX}}_output_tracking_body(): void {
	if ( ! {{PHP_PREFIX}}_should_output_tracking() ) {
		return;
	}

	$cfg = {{PHP_PREFIX}}_get_tracking_config();
	if ( '' !== $cfg['gtm_id'] ) {
		echo '<noscript><iframe src="' . esc_url( 'https://www.googletagmanager.com/ns.html?id=' . $cfg['gtm_id'] ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}
}
add_action( 'wp_body_open', '{{PHP_PREFIX}}_output_tracking_body', 1 );
