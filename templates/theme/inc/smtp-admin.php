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
 * @return array{notice: array{type: string, message: string}|null, test_to: string}
 */
function {{PHP_PREFIX}}_handle_smtp_admin_post( array $cfg ): array {
	$default_to = wp_get_current_user()->user_email;

	if ( ! isset( $_POST['{{PHP_PREFIX}}_smtp_action'] ) ) {
		return array(
			'notice'  => null,
			'test_to' => $default_to,
		);
	}

	check_admin_referer( '{{PHP_PREFIX}}_smtp_admin_action', '{{PHP_PREFIX}}_smtp_nonce' );
	$action = sanitize_key( wp_unslash( $_POST['{{PHP_PREFIX}}_smtp_action'] ) );

	if ( 'clear_oauth_cache' === $action && ! empty( $cfg['enabled'] ) && 'oauth2' === $cfg['auth_type'] ) {
		delete_transient( {{PHP_PREFIX}}_smtp_oauth_cache_key( $cfg ) );
		return array(
			'notice'  => array(
				'type'    => 'success',
				'message' => __( 'Cache do access_token OAuth2 limpo. Um novo token será solicitado no próximo envio.', '{{THEME_SLUG}}' ),
			),
			'test_to' => $default_to,
		);
	}

	if ( 'send_test' !== $action ) {
		return array(
			'notice'  => null,
			'test_to' => $default_to,
		);
	}

	$raw_to  = isset( $_POST['{{PHP_PREFIX}}_smtp_test_to'] ) ? sanitize_email( wp_unslash( $_POST['{{PHP_PREFIX}}_smtp_test_to'] ) ) : '';
	$test_to = is_email( $raw_to ) ? $raw_to : '';

	if ( '' === $test_to ) {
		return array(
			'notice'  => array(
				'type'    => 'error',
				'message' => __( 'Informe um endereço de e-mail válido para o teste.', '{{THEME_SLUG}}' ),
			),
			'test_to' => $default_to,
		);
	}

	{{PHP_PREFIX}}_smtp_last_error( '' );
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

	$sent = wp_mail( $test_to, $subject, $body );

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
		'notice'  => $notice,
		'test_to' => $test_to,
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
				<p class="submit">
					<button type="submit" class="button button-primary">
						<?php esc_html_e( 'Enviar e-mail de teste', '{{THEME_SLUG}}' ); ?>
					</button>
				</p>
			</form>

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
