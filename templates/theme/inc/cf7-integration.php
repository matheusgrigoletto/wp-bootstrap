<?php
/**
 * Integração do Contact Form 7 com grid customizado, seletor no CMB2,
 * special mail-tags reutilizáveis e template base de e-mail HTML.
 *
 * Notas operacionais (Flamingo + Painel próprio de confirmação):
 * 1. Flamingo sem campo de e-mail no formulário:
 *    Em "Configurações adicionais" do formulário CF7, defina um identificador
 *    alternativo para que o Flamingo grave o lead sem erro:
 *      flamingo_email: "[your-company]"
 *
 * 2. Reset completo quando o tema exibe painel próprio no evento `wpcf7mailsent`:
 *    - CSS: ocultar `.wpcf7 form.init .wpcf7-response-output`,
 *      `.wpcf7 form.sent .wpcf7-response-output` e
 *      `.wpcf7 form .wpcf7-response-output:empty`.
 *    - JS: ao clicar em "Enviar outro pedido", remover classes de status
 *      (`sent`, `invalid`, `failed`, `aborted`, `spam`), aplicar `init`,
 *      definir `formEl.dataset.status = "init"` e limpar
 *      `.wpcf7-response-output.textContent = ""`.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Impede o Contact Form 7 de inserir <p> e <br> automáticos dentro do layout customizado.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );

/**
 * Formata um número de telefone/WhatsApp em link https://wa.me/ com DDI +55.
 *
 * @param string $raw_phone Número bruto enviado pelo formulário.
 * @param string $message   Mensagem inicial opcional pré-preenchida.
 * @return string URL pronta ou string vazia se o número for inválido.
 */
function {{PHP_PREFIX}}_cf7_format_whatsapp_url( string $raw_phone, string $message = '' ): string {
	$digits = preg_replace( '/\D+/', '', $raw_phone );
	if ( ! is_string( $digits ) || strlen( $digits ) < 10 ) {
		return '';
	}

	if ( 10 === strlen( $digits ) || 11 === strlen( $digits ) ) {
		$digits = '55' . $digits;
	}

	$url = 'https://wa.me/' . $digits;
	if ( '' !== trim( $message ) ) {
		$url .= '?text=' . rawurlencode( trim( $message ) );
	}

	return $url;
}

/**
 * Registra special mail-tags reutilizáveis no Contact Form 7:
 * - [_{{PHP_PREFIX}}_whatsapp_url] : link wa.me sanitizado com DDI +55 e mensagem inicial.
 * - [_{{PHP_PREFIX}}_utm_summary]  : resumo utm_source / utm_medium / utm_campaign ou "Acesso direto / orgânico".
 * - [_{{PHP_PREFIX}}_site_url]     : URL inicial do site (home_url).
 *
 * @param string           $output   Saída atual da tag.
 * @param string           $name     Nome da mail-tag (sem colchetes).
 * @param bool             $html     Se o e-mail usa HTML.
 * @param WPCF7_MailTag|null $mail_tag Instância opcional da mail-tag.
 * @return string
 */
function {{PHP_PREFIX}}_cf7_special_mail_tags( $output, $name, $html, $mail_tag = null ) {
	unset( $html, $mail_tag );

	if ( '_{{PHP_PREFIX}}_site_url' === $name ) {
		return esc_url_raw( home_url( '/' ) );
	}

	if ( '_{{PHP_PREFIX}}_whatsapp_url' !== $name && '_{{PHP_PREFIX}}_utm_summary' !== $name ) {
		return $output;
	}

	if ( ! class_exists( 'WPCF7_Submission' ) ) {
		return $output;
	}

	$submission = WPCF7_Submission::get_instance();
	$posted     = $submission ? $submission->get_posted_data() : array();
	if ( ! is_array( $posted ) ) {
		$posted = array();
	}

	if ( '_{{PHP_PREFIX}}_whatsapp_url' === $name ) {
		$raw_phone = '';
		foreach ( array( 'your-whatsapp', 'whatsapp', 'your-phone', 'phone', 'telefone' ) as $field ) {
			if ( ! empty( $posted[ $field ] ) ) {
				$value     = is_array( $posted[ $field ] ) ? (string) reset( $posted[ $field ] ) : (string) $posted[ $field ];
				$raw_phone = trim( $value );
				if ( '' !== $raw_phone ) {
					break;
				}
			}
		}

		$lead_name = '';
		foreach ( array( 'your-name', 'nome', 'name' ) as $name_field ) {
			if ( ! empty( $posted[ $name_field ] ) && is_string( $posted[ $name_field ] ) ) {
				$lead_name = sanitize_text_field( $posted[ $name_field ] );
				break;
			}
		}

		$default_message = '' !== $lead_name
			? sprintf(
				/* translators: 1: nome do lead, 2: nome da empresa */
				__( 'Olá %1$s! Recebemos seu contato pelo site da %2$s. Como podemos ajudar?', '{{THEME_SLUG}}' ),
				$lead_name,
				'{{CLIENT_NAME}}'
			)
			: sprintf(
				/* translators: %s: nome da empresa */
				__( 'Olá! Recebemos seu contato pelo site da %s. Como podemos ajudar?', '{{THEME_SLUG}}' ),
				'{{CLIENT_NAME}}'
			);

		$message = (string) apply_filters( '{{PHP_PREFIX}}_cf7_whatsapp_message', $default_message, $posted );

		return {{PHP_PREFIX}}_cf7_format_whatsapp_url( $raw_phone, $message );
	}

	$utm_parts = array();
	foreach ( array( 'utm_source', 'utm_medium', 'utm_campaign' ) as $utm_key ) {
		if ( ! empty( $posted[ $utm_key ] ) ) {
			$raw_utm = is_array( $posted[ $utm_key ] ) ? (string) reset( $posted[ $utm_key ] ) : (string) $posted[ $utm_key ];
			$clean   = sanitize_text_field( $raw_utm );
			if ( '' !== $clean ) {
				$utm_parts[] = $clean;
			}
		}
	}

	if ( empty( $utm_parts ) ) {
		return __( 'Acesso direto / orgânico', '{{THEME_SLUG}}' );
	}

	return implode( ' / ', $utm_parts );
}
add_filter( 'wpcf7_special_mail_tags', '{{PHP_PREFIX}}_cf7_special_mail_tags', 10, 4 );

/**
 * Retorna um template base de e-mail HTML responsivo para Contact Form 7 (`use_html => true`).
 *
 * Boas práticas aplicadas para entregabilidade:
 * - Preheader oculto para pré-visualização limpa nos clientes de e-mail;
 * - Layout em tabela com estilos inline compatível com Gmail, Apple Mail e Outlook;
 * - Zero links `/wp-admin/` no corpo (evita acionamento de filtros anti-phishing);
 * - Compatível com geração automática de `AltBody` em `inc/smtp.php`.
 *
 * @param array<string, mixed> $args Sobrescritas opcionais (`preheader`, `title`, `rows`, `accent`, `brand_dark`).
 * @return string HTML pronto para uso na configuração `mail['body']` do CF7.
 */
function {{PHP_PREFIX}}_cf7_build_email_html( array $args = array() ): string {
	$defaults = array(
		'preheader'  => 'Novo contato recebido pelo site {{CLIENT_NAME}}.',
		'title'      => 'Novo contato recebido',
		'brand_dark' => '{{THEME_COLOR}}',
		'accent'     => '#bc9444',
		'rows'       => array(
			'Nome'     => '[your-name]',
			'E-mail'   => '[your-email]',
			'WhatsApp' => '[your-whatsapp]',
			'Mensagem' => '[your-message]',
			'Origem'   => '[_{{PHP_PREFIX}}_utm_summary]',
		),
	);

	$cfg  = wp_parse_args( $args, $defaults );
	$rows = is_array( $cfg['rows'] ) ? $cfg['rows'] : array();

	$rows_html = '';
	foreach ( $rows as $label => $tag ) {
		$rows_html .= '<tr>'
			. '<td style="padding:10px 0;border-bottom:1px solid #e6e2d8;width:140px;font-size:13px;font-weight:600;color:#4a473f;vertical-align:top;">'
			. esc_html( (string) $label )
			. '</td>'
			. '<td style="padding:10px 0;border-bottom:1px solid #e6e2d8;font-size:14px;line-height:1.5;color:#1f1f19;vertical-align:top;">'
			. esc_html( (string) $tag )
			. '</td>'
			. '</tr>';
	}

	return '<!doctype html><html lang="pt-BR"><head><meta charset="UTF-8"><meta name="viewport" content="width=device-width,initial-scale=1"></head>'
		. '<body style="margin:0;padding:0;background-color:#f4f2ec;font-family:-apple-system,BlinkMacSystemFont,Segoe UI,Roboto,Helvetica,Arial,sans-serif;color:#1f1f19;">'
		. '<div style="display:none;max-height:0;overflow:hidden;opacity:0;mso-hide:all;">' . esc_html( (string) $cfg['preheader'] ) . '</div>'
		. '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="background-color:#f4f2ec;padding:24px 12px;">'
		. '<tr><td align="center">'
		. '<table role="presentation" cellpadding="0" cellspacing="0" width="600" style="max-width:600px;width:100%;background-color:#ffffff;border-radius:10px;overflow:hidden;border:1px solid #e6e2d8;">'
		. '<tr><td style="background-color:' . esc_attr( (string) $cfg['brand_dark'] ) . ';padding:22px 28px;border-bottom:3px solid ' . esc_attr( (string) $cfg['accent'] ) . ';">'
		. '<p style="margin:0;font-size:12px;letter-spacing:0.12em;text-transform:uppercase;color:#d6d1c4;">{{CLIENT_NAME}}</p>'
		. '<h1 style="margin:6px 0 0;font-size:20px;font-weight:600;color:#ffffff;">' . esc_html( (string) $cfg['title'] ) . '</h1>'
		. '</td></tr>'
		. '<tr><td style="padding:24px 28px;">'
		. '<table role="presentation" cellpadding="0" cellspacing="0" width="100%" style="border-collapse:collapse;">'
		. $rows_html
		. '</table>'
		. '<p style="margin:22px 0 0;font-size:13px;line-height:1.5;color:#5c584c;">Responder via WhatsApp: <a href="[_{{PHP_PREFIX}}_whatsapp_url]" style="color:' . esc_attr( (string) $cfg['brand_dark'] ) . ';font-weight:600;">Abrir conversa</a></p>'
		. '</td></tr>'
		. '<tr><td style="padding:16px 28px;background-color:#faf8f4;border-top:1px solid #e6e2d8;font-size:12px;color:#6c685c;">'
		. 'Enviado automaticamente pelo formulário de <a href="[_{{PHP_PREFIX}}_site_url]" style="color:#4a473f;">{{CLIENT_NAME}}</a>.'
		. '</td></tr>'
		. '</table>'
		. '</td></tr></table>'
		. '</body></html>';
}

/**
 * Retorna os formulários Contact Form 7 publicados para uso em selects do CMB2.
 *
 * @return array<string, string>
 */
function {{PHP_PREFIX}}_get_cf7_options(): array {
	$options = array(
		'' => __( '— Selecionar automaticamente o formulário ativo —', '{{THEME_SLUG}}' ),
	);

	if ( ! post_type_exists( 'wpcf7_contact_form' ) ) {
		return $options;
	}

	$forms = get_posts(
		array(
			'post_type'      => 'wpcf7_contact_form',
			'post_status'    => 'publish',
			'posts_per_page' => 50,
			'orderby'        => 'title',
			'order'          => 'ASC',
		)
	);

	foreach ( $forms as $form ) {
		$options[ (string) $form->ID ] = sprintf( '%s (#%d)', $form->post_title, $form->ID );
	}

	return $options;
}

/**
 * Renderiza o formulário Contact Form 7 configurado na página.
 *
 * @param int    $post_id  ID do post/página.
 * @param string $meta_key Chave CMB2 do ID do formulário.
 */
function {{PHP_PREFIX}}_render_contact_form( int $post_id, string $meta_key = '_{{PHP_PREFIX}}_contato_cf7_id' ): void {
	if ( ! shortcode_exists( 'contact-form-7' ) ) {
		echo '<p class="lead__status">' . esc_html__( 'Ative o plugin Contact Form 7 no painel para exibir o formulário.', '{{THEME_SLUG}}' ) . '</p>';
		return;
	}

	$form_id = absint( {{PHP_PREFIX}}_get_meta( $post_id, $meta_key, 0 ) );

	if ( ! $form_id ) {
		$forms = get_posts(
			array(
				'post_type'      => 'wpcf7_contact_form',
				'post_status'    => 'publish',
				'posts_per_page' => 1,
				'fields'         => 'ids',
			)
		);

		if ( ! empty( $forms ) ) {
			$form_id = (int) $forms[0];
		}
	}

	if ( ! $form_id ) {
		echo '<p class="lead__status">' . esc_html__( 'Crie um formulário no menu Contato (Contact Form 7) para vinculá-lo aqui.', '{{THEME_SLUG}}' ) . '</p>';
		return;
	}

	echo do_shortcode( sprintf( '[contact-form-7 id="%d"]', $form_id ) ); // phpcs:ignore WordPress.Security.EscapeOutput.OutputNotEscaped
}
