<?php
/**
 * Envio autenticado de e-mails via PHPMailer nativo do WordPress (SMTP + OAuth2).
 *
 * Toda credencial vive exclusivamente em constantes no wp-config.php (fora do Git e do banco).
 * Quando {{CONST_PREFIX}}_SMTP_HOST não estiver definida, o módulo não altera o comportamento padrão.
 *
 * Modos suportados ({{CONST_PREFIX}}_SMTP_AUTH_TYPE):
 * - 'password' (padrão): usuário + senha / Senha de App (Hostinger, Titan, Gmail, Brevo, SES).
 * - 'oauth2': XOAUTH2 via wp_remote_post() com cache de access_token em transient
 *   (Google Workspace e Microsoft 365, via refresh_token ou client_credentials).
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Armazena o último erro de envio capturado durante o teste manual no wp-admin.
 *
 * @param string|null $message Mensagem de erro para registrar, ou null para apenas ler.
 * @return string
 */
function {{PHP_PREFIX}}_smtp_last_error( ?string $message = null ): string {
	static $last_error = '';

	if ( null !== $message ) {
		$last_error = $message;
	}

	return $last_error;
}

/**
 * Captura falhas do wp_mail() para diagnóstico seguro na tela de teste.
 *
 * @param WP_Error $error Erro disparado pelo WordPress/PHPMailer.
 */
function {{PHP_PREFIX}}_smtp_capture_mail_error( WP_Error $error ): void {
	$msg = $error->get_error_message();
	if ( is_string( $msg ) && '' !== $msg ) {
		{{PHP_PREFIX}}_smtp_last_error( $msg );
	}
}
add_action( 'wp_mail_failed', '{{PHP_PREFIX}}_smtp_capture_mail_error' );

/**
 * Lê e normaliza a configuração SMTP a partir das constantes definidas no wp-config.php.
 *
 * @return array<string, mixed>
 */
function {{PHP_PREFIX}}_smtp_get_config(): array {
	$host = defined( '{{CONST_PREFIX}}_SMTP_HOST' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_HOST ) : '';

	if ( '' === $host ) {
		return array( 'enabled' => false );
	}

	$raw_secure = defined( '{{CONST_PREFIX}}_SMTP_SECURE' ) ? strtolower( trim( (string) {{CONST_PREFIX}}_SMTP_SECURE ) ) : '';
	$port       = defined( '{{CONST_PREFIX}}_SMTP_PORT' ) ? absint( {{CONST_PREFIX}}_SMTP_PORT ) : 0;

	if ( 0 === $port ) {
		$port = ( 'ssl' === $raw_secure ) ? 465 : 587;
	}

	if ( '' === $raw_secure ) {
		$secure = ( 465 === $port ) ? 'ssl' : 'tls';
	} elseif ( in_array( $raw_secure, array( 'ssl', 'tls', 'none' ), true ) ) {
		$secure = ( 'none' === $raw_secure ) ? '' : $raw_secure;
	} else {
		$secure = 'tls';
	}

	$auth      = defined( '{{CONST_PREFIX}}_SMTP_AUTH' ) ? (bool) {{CONST_PREFIX}}_SMTP_AUTH : true;
	$auth_type = defined( '{{CONST_PREFIX}}_SMTP_AUTH_TYPE' ) ? strtolower( trim( (string) {{CONST_PREFIX}}_SMTP_AUTH_TYPE ) ) : 'password';
	if ( ! in_array( $auth_type, array( 'password', 'oauth2' ), true ) ) {
		$auth_type = 'password';
	}

	$user       = defined( '{{CONST_PREFIX}}_SMTP_USER' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_USER ) : '';
	$pass       = defined( '{{CONST_PREFIX}}_SMTP_PASS' ) ? (string) {{CONST_PREFIX}}_SMTP_PASS : '';
	$from_raw   = defined( '{{CONST_PREFIX}}_SMTP_FROM' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_FROM ) : $user;
	$from       = is_email( $from_raw ) ? $from_raw : '';
	$from_name  = defined( '{{CONST_PREFIX}}_SMTP_FROM_NAME' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_FROM_NAME ) : '';
	$force_from = defined( '{{CONST_PREFIX}}_SMTP_FORCE_FROM' ) ? (bool) {{CONST_PREFIX}}_SMTP_FORCE_FROM : true;

	$oauth_provider = defined( '{{CONST_PREFIX}}_SMTP_OAUTH_PROVIDER' ) ? strtolower( trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_PROVIDER ) ) : 'google';
	$oauth_tenant   = defined( '{{CONST_PREFIX}}_SMTP_OAUTH_TENANT' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_TENANT ) : 'common';
	$oauth_grant    = defined( '{{CONST_PREFIX}}_SMTP_OAUTH_GRANT' ) ? strtolower( trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_GRANT ) ) : 'refresh_token';
	if ( ! in_array( $oauth_grant, array( 'refresh_token', 'client_credentials' ), true ) ) {
		$oauth_grant = 'refresh_token';
	}

	$oauth_token_url = defined( '{{CONST_PREFIX}}_SMTP_OAUTH_TOKEN_URL' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_TOKEN_URL ) : '';
	if ( '' === $oauth_token_url ) {
		if ( 'microsoft' === $oauth_provider ) {
			$oauth_token_url = 'https://login.microsoftonline.com/' . rawurlencode( $oauth_tenant ) . '/oauth2/v2.0/token';
		} elseif ( 'google' === $oauth_provider ) {
			$oauth_token_url = 'https://oauth2.googleapis.com/token';
		}
	}

	$oauth_scope = defined( '{{CONST_PREFIX}}_SMTP_OAUTH_SCOPE' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_SCOPE ) : '';
	if ( '' === $oauth_scope && 'microsoft' === $oauth_provider && 'client_credentials' === $oauth_grant ) {
		$oauth_scope = 'https://outlook.office365.com/.default';
	}

	return array(
		'enabled'             => true,
		'host'                => $host,
		'port'                => $port,
		'secure'              => $secure,
		'auth'                => $auth,
		'auth_type'           => $auth_type,
		'user'                => $user,
		'pass'                => $pass,
		'from'                => $from,
		'from_name'           => $from_name,
		'force_from'          => $force_from,
		'oauth_provider'      => $oauth_provider,
		'oauth_tenant'        => $oauth_tenant,
		'oauth_grant'         => $oauth_grant,
		'oauth_token_url'     => $oauth_token_url,
		'oauth_client_id'     => defined( '{{CONST_PREFIX}}_SMTP_OAUTH_CLIENT_ID' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_CLIENT_ID ) : '',
		'oauth_client_secret' => defined( '{{CONST_PREFIX}}_SMTP_OAUTH_CLIENT_SECRET' ) ? (string) {{CONST_PREFIX}}_SMTP_OAUTH_CLIENT_SECRET : '',
		'oauth_refresh_token' => defined( '{{CONST_PREFIX}}_SMTP_OAUTH_REFRESH_TOKEN' ) ? trim( (string) {{CONST_PREFIX}}_SMTP_OAUTH_REFRESH_TOKEN ) : '',
		'oauth_scope'         => $oauth_scope,
	);
}

/**
 * Gera a chave de transient usada para cachear o access_token OAuth2.
 *
 * @param array<string, mixed> $cfg Configuração SMTP normalizada.
 * @return string
 */
function {{PHP_PREFIX}}_smtp_oauth_cache_key( array $cfg ): string {
	$fingerprint = hash(
		'sha256',
		implode(
			'|',
			array(
				(string) $cfg['oauth_token_url'],
				(string) $cfg['oauth_client_id'],
				(string) $cfg['user'],
				(string) $cfg['oauth_grant'],
			)
		)
	);

	return '{{PHP_PREFIX}}_smtp_oauth_' . substr( $fingerprint, 0, 20 );
}

/**
 * Constrói a instância de OAuthTokenProvider compatível com o PHPMailer do WordPress Core.
 *
 * @param array<string, mixed> $cfg Configuração SMTP normalizada.
 * @return \PHPMailer\PHPMailer\OAuthTokenProvider|null
 */
function {{PHP_PREFIX}}_smtp_create_oauth_provider( array $cfg ) {
	if ( ! interface_exists( '\PHPMailer\PHPMailer\OAuthTokenProvider' ) ) {
		$interface_file = ABSPATH . WPINC . '/PHPMailer/OAuthTokenProvider.php';
		if ( file_exists( $interface_file ) ) {
			require_once $interface_file;
		}
	}

	if ( ! interface_exists( '\PHPMailer\PHPMailer\OAuthTokenProvider' ) ) {
		{{PHP_PREFIX}}_smtp_last_error( __( 'Interface OAuthTokenProvider não encontrada no PHPMailer.', '{{THEME_SLUG}}' ) );
		return null;
	}

	return new class( $cfg ) implements \PHPMailer\PHPMailer\OAuthTokenProvider {
		/**
		 * Configuração SMTP/OAuth2.
		 *
		 * @var array<string, mixed>
		 */
		private array $cfg;

		/**
		 * Inicializa o provedor de token OAuth2.
		 *
		 * @param array<string, mixed> $cfg Configuração SMTP normalizada.
		 */
		public function __construct( array $cfg ) {
			$this->cfg = $cfg;
		}

		/**
		 * Retorna a string XOAUTH2 em Base64 conforme RFC 7628.
		 *
		 * @return string
		 */
		public function getOauth64(): string {
			$access_token = $this->get_access_token();
			if ( '' === $access_token || '' === $this->cfg['user'] ) {
				return '';
			}

			return base64_encode(
				'user=' . $this->cfg['user'] . "\001auth=Bearer " . $access_token . "\001\001"
			);
		}

		/**
		 * Obtém o access_token do cache em transient ou solicita um novo ao endpoint OAuth2.
		 *
		 * @return string
		 */
		private function get_access_token(): string {
			$cache_key = {{PHP_PREFIX}}_smtp_oauth_cache_key( $this->cfg );
			$cached    = get_transient( $cache_key );

			if ( is_string( $cached ) && '' !== $cached ) {
				return $cached;
			}

			if ( '' === $this->cfg['oauth_token_url'] || '' === $this->cfg['oauth_client_id'] || '' === $this->cfg['oauth_client_secret'] ) {
				{{PHP_PREFIX}}_smtp_last_error( __( 'Constantes OAuth2 incompletas no wp-config.php (TOKEN_URL, CLIENT_ID ou CLIENT_SECRET).', '{{THEME_SLUG}}' ) );
				return '';
			}

			$body = array(
				'client_id'     => $this->cfg['oauth_client_id'],
				'client_secret' => $this->cfg['oauth_client_secret'],
				'grant_type'    => $this->cfg['oauth_grant'],
			);

			if ( 'refresh_token' === $this->cfg['oauth_grant'] ) {
				if ( '' === $this->cfg['oauth_refresh_token'] ) {
					{{PHP_PREFIX}}_smtp_last_error( __( '{{CONST_PREFIX}}_SMTP_OAUTH_REFRESH_TOKEN não definido no wp-config.php.', '{{THEME_SLUG}}' ) );
					return '';
				}
				$body['refresh_token'] = $this->cfg['oauth_refresh_token'];
			}

			if ( '' !== $this->cfg['oauth_scope'] ) {
				$body['scope'] = $this->cfg['oauth_scope'];
			}

			$response = wp_remote_post(
				$this->cfg['oauth_token_url'],
				array(
					'timeout'   => 15,
					'sslverify' => true,
					'headers'   => array( 'Accept' => 'application/json' ),
					'body'      => $body,
				)
			);

			if ( is_wp_error( $response ) ) {
				{{PHP_PREFIX}}_smtp_last_error( 'OAuth2 HTTP: ' . $response->get_error_message() );
				return '';
			}

			$code = (int) wp_remote_retrieve_response_code( $response );
			$data = json_decode( (string) wp_remote_retrieve_body( $response ), true );

			if ( $code < 200 || $code >= 300 || ! is_array( $data ) || empty( $data['access_token'] ) ) {
				$err = is_array( $data ) && ! empty( $data['error_description'] )
					? (string) $data['error_description']
					: ( is_array( $data ) && ! empty( $data['error'] ) ? (string) $data['error'] : 'HTTP ' . $code );
				{{PHP_PREFIX}}_smtp_last_error( 'OAuth2: ' . sanitize_text_field( $err ) );
				return '';
			}

			$token      = (string) $data['access_token'];
			$expires_in = isset( $data['expires_in'] ) ? absint( $data['expires_in'] ) : 3600;
			$ttl        = max( 60, $expires_in - 60 );

			set_transient( $cache_key, $token, $ttl );

			return $token;
		}
	};
}

/**
 * Converte corpo HTML de e-mail em texto puro legível para AltBody (multipart/alternative).
 *
 * Preserva URLs de links e quebras de linha estruturais, removendo blocos <head>,
 * <style>, <script> e elementos ocultos de preheader.
 *
 * @param string $html Conteúdo HTML do e-mail.
 * @return string
 */
function {{PHP_PREFIX}}_smtp_html_to_plain_text( string $html ): string {
	$text = preg_replace( '#<(head|style|script)\b[^>]*>.*?</\1>#is', '', $html );
	$text = is_string( $text ) ? $text : $html;

	// Remove comentários HTML e preheaders ocultos inline.
	$text = preg_replace( '/<!--.*?-->/s', '', $text );
	$text = is_string( $text ) ? $text : '';

	// Converte links <a href="...">texto</a> preservando a URL quando útil.
	$text = preg_replace_callback(
		'#<a\b[^>]*\bhref\s*=\s*["\']([^"\']+)["\'][^>]*>(.*?)</a>#is',
		static function ( array $matches ): string {
			$url   = html_entity_decode( trim( $matches[1] ), ENT_QUOTES | ENT_HTML5, 'UTF-8' );
			$label = trim( preg_replace( '/\s+/', ' ', wp_strip_all_tags( $matches[2] ) ) ?? '' );

			if ( '' === $url || str_starts_with( strtolower( $url ), 'javascript:' ) ) {
				return $label;
			}

			if ( '' === $label || 0 === strcasecmp( $label, $url ) ) {
				return $url;
			}

			$clean_url = preg_replace( '/^(?:mailto:|tel:)/i', '', $url );
			if ( is_string( $clean_url ) && 0 === strcasecmp( $label, $clean_url ) ) {
				return $label;
			}

			return $label . ' (' . $url . ')';
		},
		$text
	);
	$text = is_string( $text ) ? $text : '';

	// Preserva quebras de linha e estrutura de listas/tabelas.
	$text = preg_replace( '#<br\s*/?>#i', "\n", $text );
	$text = preg_replace( '#<li\b[^>]*>#i', "\n- ", (string) $text );
	$text = preg_replace( '#</(?:p|div|tr|li|h[1-6]|table|blockquote)>#i', "\n", (string) $text );
	$text = preg_replace( '#<hr\b[^>]*>#i', "\n---\n", (string) $text );
	$text = preg_replace( '#</(?:td|th)>#i', ' ', (string) $text );

	$text = wp_strip_all_tags( (string) $text );
	$text = html_entity_decode( $text, ENT_QUOTES | ENT_HTML5, 'UTF-8' );
	$text = str_replace( array( "\r\n", "\r" ), "\n", $text );
	$text = preg_replace( '/[ \t]+/', ' ', $text );
	$text = preg_replace( '/ *\n */', "\n", (string) $text );
	$text = preg_replace( '/\n{3,}/', "\n\n", (string) $text );

	return trim( (string) $text );
}

/**
 * Melhora a entregabilidade dos e-mails enviados via PHPMailer:
 * - Omite o cabeçalho X-Mailer: PHPMailer (reduz pontuação em filtros anti-spam);
 * - Gera automaticamente AltBody em texto puro para mensagens HTML (multipart/alternative).
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer Instância do PHPMailer.
 */
function {{PHP_PREFIX}}_smtp_improve_deliverability( $phpmailer ): void {
	$phpmailer->XMailer = ' ';

	if (
		'text/html' === strtolower( trim( (string) $phpmailer->ContentType ) ) &&
		'' === trim( (string) $phpmailer->AltBody ) &&
		'' !== trim( (string) $phpmailer->Body )
	) {
		$plain = {{PHP_PREFIX}}_smtp_html_to_plain_text( (string) $phpmailer->Body );
		if ( '' !== $plain ) {
			$phpmailer->AltBody = $plain;
		}
	}
}
add_action( 'phpmailer_init', '{{PHP_PREFIX}}_smtp_improve_deliverability', 99998 );

/**
 * Configura o PHPMailer do WordPress para envio via SMTP autenticado (senha ou OAuth2).
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer Instância do PHPMailer.
 */
function {{PHP_PREFIX}}_configure_phpmailer_smtp( $phpmailer ): void {
	$cfg = {{PHP_PREFIX}}_smtp_get_config();
	if ( empty( $cfg['enabled'] ) ) {
		return;
	}

	$phpmailer->isSMTP();
	$phpmailer->Host       = $cfg['host'];
	$phpmailer->Port       = $cfg['port'];
	$phpmailer->SMTPSecure = $cfg['secure'];
	$phpmailer->SMTPAuth   = $cfg['auth'];
	$phpmailer->CharSet    = 'UTF-8';
	$phpmailer->Timeout    = 15;

	if ( $cfg['auth'] ) {
		if ( 'oauth2' === $cfg['auth_type'] ) {
			$phpmailer->AuthType = 'XOAUTH2';
			$provider            = {{PHP_PREFIX}}_smtp_create_oauth_provider( $cfg );
			if ( null !== $provider ) {
				$phpmailer->setOAuth( $provider );
			}
		} else {
			$phpmailer->Username = $cfg['user'];
			$phpmailer->Password = $cfg['pass'];
		}
	}

	// Garante alinhamento SPF/DKIM do remetente sem sobrescrever Reply-To (ex.: Contact Form 7).
	if ( $cfg['force_from'] && '' !== $cfg['from'] ) {
		$from_name = '' !== $cfg['from_name'] ? $cfg['from_name'] : ( '' !== $phpmailer->FromName ? $phpmailer->FromName : wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES ) );
		try {
			$phpmailer->setFrom( $cfg['from'], $from_name, false );
			$phpmailer->Sender = $cfg['from'];
		} catch ( \Exception $e ) {
			{{PHP_PREFIX}}_smtp_last_error( $e->getMessage() );
		}
	}

	if ( function_exists( '{{PHP_PREFIX}}_smtp_attach_debug' ) ) {
		{{PHP_PREFIX}}_smtp_attach_debug( $phpmailer );
	}
}
add_action( 'phpmailer_init', '{{PHP_PREFIX}}_configure_phpmailer_smtp', 99999 );

/**
 * Alinha o filtro wp_mail_from com o remetente SMTP autenticado quando force_from estiver ativo.
 *
 * @param string $email Endereço original.
 * @return string
 */
function {{PHP_PREFIX}}_smtp_filter_mail_from( string $email ): string {
	$cfg = {{PHP_PREFIX}}_smtp_get_config();
	if ( ! empty( $cfg['enabled'] ) && ! empty( $cfg['force_from'] ) && '' !== $cfg['from'] ) {
		return $cfg['from'];
	}
	return $email;
}
add_filter( 'wp_mail_from', '{{PHP_PREFIX}}_smtp_filter_mail_from', 99 );

/**
 * Alinha o filtro wp_mail_from_name quando {{CONST_PREFIX}}_SMTP_FROM_NAME estiver definido.
 *
 * @param string $name Nome original.
 * @return string
 */
function {{PHP_PREFIX}}_smtp_filter_mail_from_name( string $name ): string {
	$cfg = {{PHP_PREFIX}}_smtp_get_config();
	if ( ! empty( $cfg['enabled'] ) && ! empty( $cfg['force_from'] ) && '' !== $cfg['from_name'] ) {
		return $cfg['from_name'];
	}
	return $name;
}
add_filter( 'wp_mail_from_name', '{{PHP_PREFIX}}_smtp_filter_mail_from_name', 99 );

if ( is_admin() ) {
	require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/smtp-admin.php';
}
