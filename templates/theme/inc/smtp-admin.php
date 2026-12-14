<?php
/**
 * Tela administrativa de status e teste de envio SMTP (Configurações → E-mail (SMTP)).
 *
 * Carregada apenas no wp-admin por inc/smtp.php. Nenhuma credencial é salva no banco
 * nem exibida na interface.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Controla se a captura de diagnóstico técnico SMTP está ativa durante o teste manual.
 *
 * @param bool|null $enable true/false para alterar, null para apenas consultar.
 * @return bool
 */
function {{PHP_PREFIX}}_smtp_debug_mode( ?bool $enable = null ): bool {
	static $enabled = false;

	if ( null !== $enable ) {
		$enabled = $enable;
	}

	return $enabled;
}

/**
 * Mascara credenciais/segredos antes de registrar qualquer linha no log técnico SMTP.
 *
 * @param string $line Linha crua do PHPMailer::SMTPDebug.
 * @return string
 */
function {{PHP_PREFIX}}_smtp_mask_debug_line( string $line ): string {
	$clean = trim( $line );

	if ( '' === $clean ) {
		return '';
	}

	if ( preg_match( '/^CLIENT -> SERVER:\s*(AUTH\s+(?:PLAIN|XOAUTH2)\s+\S+|[A-Za-z0-9+\/=]{12,})$/i', $clean ) ) {
		return 'CLIENT -> SERVER: [CREDENCIAIS OCULTADAS]';
	}

	$cfg     = {{PHP_PREFIX}}_smtp_get_config();
	$secrets = array();
	foreach ( array( 'pass', 'oauth_client_secret', 'oauth_refresh_token' ) as $key ) {
		if ( ! empty( $cfg[ $key ] ) && is_string( $cfg[ $key ] ) ) {
			$secrets[] = $cfg[ $key ];
			$secrets[] = base64_encode( $cfg[ $key ] );
		}
	}

	if ( ! empty( $secrets ) ) {
		$clean = str_replace( $secrets, '[OCULTO]', $clean );
	}

	return $clean;
}

/**
 * Armazena e retorna linhas do log técnico SMTP durante o teste manual.
 *
 * @param string|null $line  Linha para anexar, ou null para apenas ler.
 * @param bool        $reset Quando true, limpa o buffer antes.
 * @return array<int, string>
 */
function {{PHP_PREFIX}}_smtp_debug_lines( ?string $line = null, bool $reset = false ): array {
	static $lines = array();

	if ( $reset ) {
		$lines = array();
	}

	if ( null !== $line ) {
		$masked = {{PHP_PREFIX}}_smtp_mask_debug_line( $line );
		if ( '' !== $masked ) {
			$lines[] = $masked;
		}
	}

	return $lines;
}

/**
 * Ativa SMTPDebug no PHPMailer exclusivamente durante o envio de teste com log marcado.
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer Instância do PHPMailer.
 */
function {{PHP_PREFIX}}_smtp_attach_debug( $phpmailer ): void {
	if ( ! {{PHP_PREFIX}}_smtp_debug_mode() ) {
		return;
	}

	$phpmailer->SMTPDebug   = 2;
	$phpmailer->Debugoutput = static function ( string $str ): void {
		{{PHP_PREFIX}}_smtp_debug_lines( $str );
	};
}

/**
 * Registra o estado final do PHPMailer (Mailer/Host/Port) logo antes do envio no teste.
 *
 * @param \PHPMailer\PHPMailer\PHPMailer $phpmailer Instância do PHPMailer.
 */
function {{PHP_PREFIX}}_smtp_debug_snapshot( $phpmailer ): void {
	if ( ! {{PHP_PREFIX}}_smtp_debug_mode() ) {
		return;
	}

	{{PHP_PREFIX}}_smtp_debug_lines(
		sprintf(
			'PHPMailer final: Mailer=%s | Host=%s | Port=%d | SMTPSecure=%s | SMTPAuth=%s | AuthType=%s | From=%s | Sender=%s',
			(string) $phpmailer->Mailer,
			(string) $phpmailer->Host,
			(int) $phpmailer->Port,
			(string) $phpmailer->SMTPSecure,
			$phpmailer->SMTPAuth ? 'true' : 'false',
			'' !== (string) $phpmailer->AuthType ? (string) $phpmailer->AuthType : 'default',
			(string) $phpmailer->From,
			(string) $phpmailer->Sender
		)
	);
}
add_action( 'phpmailer_init', '{{PHP_PREFIX}}_smtp_debug_snapshot', PHP_INT_MAX );

/**
 * Registra a página de diagnóstico e teste de envio em Configurações → E-mail (SMTP).
 */
function {{PHP_PREFIX}}_register_smtp_admin_page(): void {
	add_options_page(
		__( 'E-mail (SMTP)', '{{THEME_SLUG}}' ),
		__( 'E-mail (SMTP)', '{{THEME_SLUG}}' ),
		'manage_options',
		'{{PHP_PREFIX}}-smtp-status',
		'{{PHP_PREFIX}}_render_smtp_admin_page'
	);
}
add_action( 'admin_menu', '{{PHP_PREFIX}}_register_smtp_admin_page' );

/**
 * Processa o formulário da página de teste SMTP (envio de teste ou limpeza do cache OAuth2).
 *
 * @param array<string, mixed> $cfg Configuração SMTP atual.
 * @return array{notice: array{type: string, message: string}|null, test_to: string, show_debug: bool, debug_log: array<int, string>}
 */
function {{PHP_PREFIX}}_handle_smtp_admin_post( array $cfg ): array {
	$default_to = wp_get_current_user()->user_email;

	if ( ! isset( $_POST['{{PHP_PREFIX}}_smtp_action'] ) ) {
		return array(
			'notice'     => null,
			'test_to'    => $default_to,
			'show_debug' => false,
			'debug_log'  => array(),
		);
	}

	check_admin_referer( '{{PHP_PREFIX}}_smtp_admin_action', '{{PHP_PREFIX}}_smtp_nonce' );
	$action     = sanitize_key( wp_unslash( $_POST['{{PHP_PREFIX}}_smtp_action'] ) );
	$show_debug = ! empty( $_POST['{{PHP_PREFIX}}_smtp_debug'] );

	if ( 'clear_oauth_cache' === $action && ! empty( $cfg['enabled'] ) && 'oauth2' === $cfg['auth_type'] ) {
		delete_transient( {{PHP_PREFIX}}_smtp_oauth_cache_key( $cfg ) );
		return array(
			'notice'     => array(
				'type'    => 'success',
				'message' => __( 'Cache do access_token OAuth2 limpo. Um novo token será solicitado no próximo envio.', '{{THEME_SLUG}}' ),
			),
			'test_to'    => $default_to,
			'show_debug' => false,
			'debug_log'  => array(),
		);
	}

	if ( 'send_test' !== $action ) {
		return array(
			'notice'     => null,
			'test_to'    => $default_to,
			'show_debug' => false,
			'debug_log'  => array(),
		);
	}

	$raw_to  = isset( $_POST['{{PHP_PREFIX}}_smtp_test_to'] ) ? sanitize_email( wp_unslash( $_POST['{{PHP_PREFIX}}_smtp_test_to'] ) ) : '';
	$test_to = is_email( $raw_to ) ? $raw_to : '';

	if ( '' === $test_to ) {
		return array(
			'notice'     => array(
				'type'    => 'error',
				'message' => __( 'Informe um endereço de e-mail válido para o teste.', '{{THEME_SLUG}}' ),
			),
			'test_to'    => $default_to,
			'show_debug' => $show_debug,
			'debug_log'  => array(),
		);
	}

	{{PHP_PREFIX}}_smtp_last_error( '' );
	{{PHP_PREFIX}}_smtp_debug_lines( null, true );

	if ( $show_debug ) {
		{{PHP_PREFIX}}_smtp_debug_mode( true );
		try {
			$ref  = new \ReflectionFunction( 'wp_mail' );
			$file = str_replace( ABSPATH, '', (string) $ref->getFileName() );
			{{PHP_PREFIX}}_smtp_debug_lines( 'wp_mail() definido em: ' . $file . ':' . $ref->getStartLine() );
		} catch ( \ReflectionException $e ) {
			{{PHP_PREFIX}}_smtp_debug_lines( 'wp_mail() não inspecionável.' );
		}
	}

	$subject = sprintf(
		/* translators: %s: nome do site */
		__( '[Teste SMTP] %s', '{{THEME_SLUG}}' ),
		wp_specialchars_decode( get_bloginfo( 'name' ), ENT_QUOTES )
	);
	$body = sprintf(
		/* translators: 1: URL do site, 2: data/hora atual */
		__( "Este é um e-mail de teste enviado pelo site %1\$s em %2\$s.\n\nSe você recebeu esta mensagem na caixa de entrada sem aviso de remetente não autenticado, o SMTP está operando corretamente.", '{{THEME_SLUG}}' ),
		home_url( '/' ),
		wp_date( 'd/m/Y H:i:s' )
	);

	$sent      = wp_mail( $test_to, $subject, $body );
	$debug_log = $show_debug ? {{PHP_PREFIX}}_smtp_debug_lines() : array();
	{{PHP_PREFIX}}_smtp_debug_mode( false );

	if ( $sent ) {
		$notice = array(
			'type'    => 'success',
			'message' => sprintf(
				/* translators: %s: destinatário */
				__( 'E-mail de teste entregue ao servidor SMTP para %s. Verifique a caixa de entrada (e os cabeçalhos SPF/DKIM).', '{{THEME_SLUG}}' ),
				$test_to
			),
		);
	} else {
		$detail = {{PHP_PREFIX}}_smtp_last_error();
		$notice = array(
			'type'    => 'error',
			'message' => '' !== $detail
				? sprintf(
					/* translators: %s: erro retornado pelo PHPMailer */
					__( 'Falha ao enviar o e-mail de teste: %s', '{{THEME_SLUG}}' ),
					$detail
				)
				: __( 'Falha ao enviar o e-mail de teste. Verifique as constantes no wp-config.php e o debug.log.', '{{THEME_SLUG}}' ),
		);
	}

	return array(
		'notice'     => $notice,
		'test_to'    => $test_to,
		'show_debug' => $show_debug,
		'debug_log'  => $debug_log,
	);
}

/**
 * Renderiza a tela somente leitura de status SMTP + formulário de e-mail de teste.
 */
function {{PHP_PREFIX}}_render_smtp_admin_page(): void {
	if ( ! current_user_can( 'manage_options' ) ) {
		wp_die( esc_html__( 'Você não tem permissão para acessar esta página.', '{{THEME_SLUG}}' ) );
	}

	$cfg        = {{PHP_PREFIX}}_smtp_get_config();
	$result     = {{PHP_PREFIX}}_handle_smtp_admin_post( $cfg );
	$notice     = $result['notice'];
	$test_to    = $result['test_to'];
	$show_debug = $result['show_debug'];
	$debug_log  = $result['debug_log'];
	$is_enabled = ! empty( $cfg['enabled'] );
	?>
	<div class="wrap {{PHP_PREFIX}}-smtp-page">
		<h1><?php esc_html_e( 'E-mail (SMTP & OAuth2)', '{{THEME_SLUG}}' ); ?></h1>

		<?php if ( is_array( $notice ) ) : ?>
			<div class="notice notice-<?php echo esc_attr( $notice['type'] ); ?> is-dismissible">
				<p><?php echo esc_html( $notice['message'] ); ?></p>
			</div>
		<?php endif; ?>

		<div class="{{PHP_PREFIX}}-smtp-card">
			<h2><?php esc_html_e( 'Status da configuração (wp-config.php)', '{{THEME_SLUG}}' ); ?></h2>
			<p class="{{PHP_PREFIX}}-smtp-desc">
				<?php esc_html_e( 'Por segurança, senhas e tokens OAuth2 são lidos exclusivamente de constantes no wp-config.php e nunca são salvos no banco de dados.', '{{THEME_SLUG}}' ); ?>
			</p>

			<dl class="{{PHP_PREFIX}}-smtp-grid">
				<dt><?php esc_html_e( 'Estado', '{{THEME_SLUG}}' ); ?></dt>
				<dd>
					<span class="{{PHP_PREFIX}}-smtp-badge <?php echo $is_enabled ? 'is-active' : 'is-inactive'; ?>">
						<?php echo $is_enabled ? esc_html__( 'SMTP Ativo', '{{THEME_SLUG}}' ) : esc_html__( 'Inativo (usando mail() padrão do PHP)', '{{THEME_SLUG}}' ); ?>
					</span>
				</dd>

				<?php if ( $is_enabled ) : ?>
					<dt><?php esc_html_e( 'Autenticação', '{{THEME_SLUG}}' ); ?></dt>
					<dd>
						<?php
						if ( 'oauth2' === $cfg['auth_type'] ) {
							printf(
								/* translators: 1: provedor OAuth2, 2: grant type */
								esc_html__( 'OAuth2 (XOAUTH2) · provedor: %1$s · grant: %2$s', '{{THEME_SLUG}}' ),
								esc_html( $cfg['oauth_provider'] ),
								esc_html( $cfg['oauth_grant'] )
							);
						} else {
							esc_html_e( 'Usuário e senha / Senha de App', '{{THEME_SLUG}}' );
						}
						?>
					</dd>

					<dt><?php esc_html_e( 'Servidor', '{{THEME_SLUG}}' ); ?></dt>
					<dd><?php echo esc_html( $cfg['host'] . ':' . $cfg['port'] . ( '' !== $cfg['secure'] ? ' (' . strtoupper( $cfg['secure'] ) . ')' : '' ) ); ?></dd>

					<dt><?php esc_html_e( 'Usuário autenticado', '{{THEME_SLUG}}' ); ?></dt>
					<dd><?php echo esc_html( '' !== $cfg['user'] ? $cfg['user'] : '—' ); ?></dd>

					<dt><?php esc_html_e( 'Remetente (From)', '{{THEME_SLUG}}' ); ?></dt>
					<dd>
						<?php
						echo esc_html( '' !== $cfg['from'] ? $cfg['from'] : '—' );
						if ( ! empty( $cfg['force_from'] ) ) {
							echo ' · ' . esc_html__( 'alinhamento forçado (preserva Reply-To)', '{{THEME_SLUG}}' );
						}
						?>
					</dd>
				<?php else : ?>
					<dt><?php esc_html_e( 'Como ativar', '{{THEME_SLUG}}' ); ?></dt>
					<dd><?php esc_html_e( 'Defina {{CONST_PREFIX}}_SMTP_HOST e as credenciais no wp-config.php (consulte o bloco comentado em wp-config-sample.php).', '{{THEME_SLUG}}' ); ?></dd>
				<?php endif; ?>
			</dl>
		</div>

		<div class="{{PHP_PREFIX}}-smtp-card">
			<h2><?php esc_html_e( 'Enviar e-mail de teste', '{{THEME_SLUG}}' ); ?></h2>
			<form method="post" class="{{PHP_PREFIX}}-smtp-form">
				<?php wp_nonce_field( '{{PHP_PREFIX}}_smtp_admin_action', '{{PHP_PREFIX}}_smtp_nonce' ); ?>
				<input type="hidden" name="{{PHP_PREFIX}}_smtp_action" value="send_test">
				<div class="{{PHP_PREFIX}}-smtp-field">
					<label for="{{PHP_PREFIX}}_smtp_test_to"><?php esc_html_e( 'Destinatário do teste', '{{THEME_SLUG}}' ); ?></label>
					<input
						id="{{PHP_PREFIX}}_smtp_test_to"
						name="{{PHP_PREFIX}}_smtp_test_to"
						type="email"
						required
						value="<?php echo esc_attr( $test_to ); ?>"
					>
				</div>
				<div class="{{PHP_PREFIX}}-smtp-checkbox">
					<label for="{{PHP_PREFIX}}_smtp_debug">
						<input
							id="{{PHP_PREFIX}}_smtp_debug"
							name="{{PHP_PREFIX}}_smtp_debug"
							type="checkbox"
							value="1"
							<?php checked( $show_debug ); ?>
						>
						<?php esc_html_e( 'Exibir log técnico da conexão SMTP (credenciais ocultadas automaticamente)', '{{THEME_SLUG}}' ); ?>
					</label>
				</div>
				<p class="submit">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Enviar e-mail de teste', '{{THEME_SLUG}}' ); ?>
					</button>
				</p>
			</form>

			<?php if ( ! empty( $debug_log ) ) : ?>
				<div class="{{PHP_PREFIX}}-smtp-log" role="region" aria-label="<?php esc_attr_e( 'Log técnico da conexão SMTP', '{{THEME_SLUG}}' ); ?>">
					<h3><?php esc_html_e( 'Log técnico da conexão SMTP', '{{THEME_SLUG}}' ); ?></h3>
					<pre><code><?php echo esc_html( implode( "\n", $debug_log ) ); ?></code></pre>
				</div>
			<?php endif; ?>

			<?php if ( $is_enabled && 'oauth2' === $cfg['auth_type'] ) : ?>
				<form method="post" class="{{PHP_PREFIX}}-smtp-secondary-action">
					<?php wp_nonce_field( '{{PHP_PREFIX}}_smtp_admin_action', '{{PHP_PREFIX}}_smtp_nonce' ); ?>
					<input type="hidden" name="{{PHP_PREFIX}}_smtp_action" value="clear_oauth_cache">
					<button type="submit" class="button">
						<?php esc_html_e( 'Limpar cache do token OAuth2', '{{THEME_SLUG}}' ); ?>
					</button>
				</form>
			<?php endif; ?>
		</div>
	</div>
	<?php
}
