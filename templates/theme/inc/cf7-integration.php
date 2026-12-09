<?php
/**
 * Integração do Contact Form 7 com grid customizado e seletor no CMB2.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Impede o Contact Form 7 de inserir <p> e <br> automáticos dentro do layout customizado.
 */
add_filter( 'wpcf7_autop_or_not', '__return_false' );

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
