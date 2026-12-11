<?php
/**
 * Página de Opções do Tema (CMB2 Options Page) para Rastreamento e Verificação:
 * - Google Tag Manager (GTM)
 * - Google Analytics 4 (GA4)
 * - Meta / Facebook Pixel
 * - LinkedIn Insight Tag
 * - Microsoft Clarity
 * - Verificação de domínio (Google Search Console & Meta)
 *
 * Todos os valores são estritamente validados por regex (zero HTML/JS arbitrário no banco).
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

define( '{{CONST_PREFIX}}_TRACKING_OPT_KEY', '{{PHP_PREFIX}}_tracking_options' );

/**
 * Registra a página de opções em Configurações → Rastreamento.
 */
function {{PHP_PREFIX}}_register_tracking_options_page(): void {
	if ( ! function_exists( 'new_cmb2_box' ) ) {
		return;
	}

	$cmb = new_cmb2_box(
		array(
			'id'           => '{{PHP_PREFIX}}_mb_tracking_options',
			'title'        => __( 'Rastreamento & Verificação', '{{THEME_SLUG}}' ),
			'object_types' => array( 'options-page' ),
			'option_key'   => {{CONST_PREFIX}}_TRACKING_OPT_KEY,
			'parent_slug'  => 'options-general.php',
			'capability'   => 'manage_options',
			'menu_title'   => __( 'Rastreamento', '{{THEME_SLUG}}' ),
			'save_button'  => __( 'Salvar configurações', '{{THEME_SLUG}}' ),
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Google Tag Manager (Container ID)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Formato: GTM-XXXXXXX. Recomendado para centralizar outras tags e pixels.', '{{THEME_SLUG}}' ),
			'id'   => 'gtm_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Google Analytics 4 (Measurement ID)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Formato: G-XXXXXXXXXX (preencha apenas se não estiver carregando o GA4 pelo GTM).', '{{THEME_SLUG}}' ),
			'id'   => 'ga4_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Meta / Facebook Pixel ID', '{{THEME_SLUG}}' ),
			'desc' => __( 'Somente números (preencha apenas se não estiver carregando pelo GTM).', '{{THEME_SLUG}}' ),
			'id'   => 'meta_pixel_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'LinkedIn Insight Tag (Partner ID)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Somente números (carregado no rodapé para preservar performance/LCP).', '{{THEME_SLUG}}' ),
			'id'   => 'linkedin_partner_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Microsoft Clarity (Project ID)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Código alfanumérico do projeto Clarity (deixe vazio para desativar).', '{{THEME_SLUG}}' ),
			'id'   => 'clarity_id',
			'type' => 'text_medium',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Google Search Console (verificação)', '{{THEME_SLUG}}' ),
			'desc' => __( 'Apenas o valor do atributo content da meta tag google-site-verification.', '{{THEME_SLUG}}' ),
			'id'   => 'google_site_verification',
			'type' => 'text',
		)
	);

	$cmb->add_field(
		array(
			'name' => __( 'Meta Domain Verification', '{{THEME_SLUG}}' ),
			'desc' => __( 'Apenas o valor do atributo content da meta tag facebook-domain-verification.', '{{THEME_SLUG}}' ),
			'id'   => 'facebook_domain_verification',
			'type' => 'text',
		)
	);

	$cmb->add_field(
		array(
			'name'    => __( 'Ignorar administradores logados', '{{THEME_SLUG}}' ),
			'desc'    => __( 'Não dispara tags de rastreamento quando um administrador estiver logado no WordPress.', '{{THEME_SLUG}}' ),
			'id'      => 'skip_logged_admins',
			'type'    => 'checkbox',
			'default' => 'on',
		)
	);
}
add_action( 'cmb2_admin_init', '{{PHP_PREFIX}}_register_tracking_options_page' );

/**
 * Retorna os IDs e tokens de rastreamento validados estritamente por regex.
 *
 * @return array<string, mixed>
 */
function {{PHP_PREFIX}}_get_tracking_config(): array {
	static $cached = null;

	if ( null !== $cached ) {
		return $cached;
	}

	$opts = get_option( {{CONST_PREFIX}}_TRACKING_OPT_KEY, array() );
	if ( ! is_array( $opts ) ) {
		$opts = array();
	}

	$gtm      = isset( $opts['gtm_id'] ) ? strtoupper( trim( (string) $opts['gtm_id'] ) ) : '';
	$ga4      = isset( $opts['ga4_id'] ) ? strtoupper( trim( (string) $opts['ga4_id'] ) ) : '';
	$pixel    = isset( $opts['meta_pixel_id'] ) ? (string) preg_replace( '/\D+/', '', (string) $opts['meta_pixel_id'] ) : '';
	$linkedin = isset( $opts['linkedin_partner_id'] ) ? (string) preg_replace( '/\D+/', '', (string) $opts['linkedin_partner_id'] ) : '';
	$clarity  = isset( $opts['clarity_id'] ) ? strtolower( trim( (string) $opts['clarity_id'] ) ) : '';
	$gsc      = isset( $opts['google_site_verification'] ) ? trim( (string) $opts['google_site_verification'] ) : '';
	$fb_dom   = isset( $opts['facebook_domain_verification'] ) ? strtolower( trim( (string) $opts['facebook_domain_verification'] ) ) : '';

	$cached = array(
		'gtm_id'                       => preg_match( '/^GTM-[A-Z0-9]{4,16}$/', $gtm ) ? $gtm : '',
		'ga4_id'                       => preg_match( '/^G-[A-Z0-9]{6,16}$/', $ga4 ) ? $ga4 : '',
		'meta_pixel_id'                => preg_match( '/^\d{8,20}$/', $pixel ) ? $pixel : '',
		'linkedin_partner_id'          => preg_match( '/^\d{4,12}$/', $linkedin ) ? $linkedin : '',
		'clarity_id'                   => preg_match( '/^[a-z0-9]{6,16}$/', $clarity ) ? $clarity : '',
		'google_site_verification'     => preg_match( '/^[A-Za-z0-9_-]{16,128}$/', $gsc ) ? $gsc : '',
		'facebook_domain_verification' => preg_match( '/^[a-z0-9]{16,64}$/', $fb_dom ) ? $fb_dom : '',
		'skip_admins'                  => ! empty( $opts['skip_logged_admins'] ),
	);

	return $cached;
}

/**
 * Verifica se a requisição atual deve emitir scripts de rastreamento.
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
 * Emite meta tags de verificação de domínio (Google Search Console e Meta).
 */
function {{PHP_PREFIX}}_output_verification_meta(): void {
	if ( is_admin() ) {
		return;
	}

	$cfg = {{PHP_PREFIX}}_get_tracking_config();

	if ( '' !== $cfg['google_site_verification'] ) {
		echo '<meta name="google-site-verification" content="' . esc_attr( $cfg['google_site_verification'] ) . '">' . "\n";
	}

	if ( '' !== $cfg['facebook_domain_verification'] ) {
		echo '<meta name="facebook-domain-verification" content="' . esc_attr( $cfg['facebook_domain_verification'] ) . '">' . "\n";
	}
}
add_action( 'wp_head', '{{PHP_PREFIX}}_output_verification_meta', 2 );

/**
 * Emite Google Tag Manager, GA4, Meta Pixel e Microsoft Clarity no <head>.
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

	if ( '' !== $cfg['clarity_id'] ) {
		$cid = esc_js( $cfg['clarity_id'] );
		echo "<script>(function(c,l,a,r,i,t,y){c[a]=c[a]||function(){(c[a].q=c[a].q||[]).push(arguments)};t=l.createElement(r);t.async=1;t.src='https://www.clarity.ms/tag/'+i;y=l.getElementsByTagName(r)[0];y.parentNode.insertBefore(t,y);})(window,document,'clarity','script','{$cid}');</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
	}
}
add_action( 'wp_head', '{{PHP_PREFIX}}_output_tracking_head', 5 );

/**
 * Emite os fallbacks <noscript> de GTM e Meta Pixel logo após <body> (wp_body_open).
 */
function {{PHP_PREFIX}}_output_tracking_body(): void {
	if ( ! {{PHP_PREFIX}}_should_output_tracking() ) {
		return;
	}

	$cfg = {{PHP_PREFIX}}_get_tracking_config();

	if ( '' !== $cfg['gtm_id'] ) {
		echo '<noscript><iframe src="' . esc_url( 'https://www.googletagmanager.com/ns.html?id=' . $cfg['gtm_id'] ) . '" height="0" width="0" style="display:none;visibility:hidden"></iframe></noscript>' . "\n";
	}

	if ( '' !== $cfg['meta_pixel_id'] ) {
		echo '<noscript><img height="1" width="1" style="display:none" src="' . esc_url( 'https://www.facebook.com/tr?id=' . $cfg['meta_pixel_id'] . '&ev=PageView&noscript=1' ) . '" alt=""></noscript>' . "\n";
	}
}
add_action( 'wp_body_open', '{{PHP_PREFIX}}_output_tracking_body', 1 );

/**
 * Emite LinkedIn Insight Tag no rodapé para evitar impacto no LCP.
 */
function {{PHP_PREFIX}}_output_tracking_footer(): void {
	if ( ! {{PHP_PREFIX}}_should_output_tracking() ) {
		return;
	}

	$cfg = {{PHP_PREFIX}}_get_tracking_config();

	if ( '' !== $cfg['linkedin_partner_id'] ) {
		$lid = esc_js( $cfg['linkedin_partner_id'] );
		echo "<script>_linkedin_partner_id='{$lid}';window._linkedin_data_partner_ids=window._linkedin_data_partner_ids||[];window._linkedin_data_partner_ids.push(_linkedin_partner_id);(function(l){if(!l){window.lintrk=function(a,b){window.lintrk.q.push([a,b])};window.lintrk.q=[]}var s=document.getElementsByTagName('script')[0];var b=document.createElement('script');b.type='text/javascript';b.async=true;b.src='https://snap.licdn.com/li.lms-analytics/insight.min.js';s.parentNode.insertBefore(b,s);})(window.lintrk);</script>\n"; // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
		echo '<noscript><img height="1" width="1" style="display:none" alt="" src="' . esc_url( 'https://px.ads.linkedin.com/collect/?pid=' . $cfg['linkedin_partner_id'] . '&fmt=gif' ) . '"></noscript>' . "\n";
	}
}
add_action( 'wp_footer', '{{PHP_PREFIX}}_output_tracking_footer', 20 );
