<?php
/**
 * Script idempotente (executar via `wp eval-file`) que traduz todas as 21 mensagens
 * de todos os formulários Contact Form 7 publicados para português (pt-BR).
 */

$forms = get_posts(
	array(
		'post_type'      => 'wpcf7_contact_form',
		'post_status'    => 'publish',
		'posts_per_page' => 50,
	)
);

$messages_pt_br = array(
	'mail_sent_ok'             => 'Mensagem recebida com sucesso. Em breve retornaremos o contato.',
	'mail_sent_ng'             => 'Ocorreu um erro ao tentar enviar sua mensagem. Tente novamente mais tarde.',
	'validation_error'         => 'Um ou mais campos contêm um erro. Verifique e tente novamente.',
	'spam'                     => 'Ocorreu um erro ao tentar enviar sua mensagem. Tente novamente mais tarde.',
	'accept_terms'             => 'Você precisa aceitar os termos e condições antes de enviar sua mensagem.',
	'invalid_required'         => 'Por favor, preencha este campo obrigatório.',
	'invalid_too_long'         => 'Este campo possui um texto longo demais.',
	'invalid_too_short'        => 'Este campo possui um texto curto demais.',
	'upload_failed'            => 'Ocorreu um erro desconhecido ao enviar o arquivo.',
	'upload_file_type_invalid' => 'Este tipo de arquivo não é permitido.',
	'upload_file_too_large'    => 'O arquivo enviado é grande demais.',
	'upload_failed_php_error'  => 'Ocorreu um erro ao enviar o arquivo.',
	'invalid_date'             => 'Por favor, informe uma data válida.',
	'date_too_early'           => 'Esta data é anterior à data mínima permitida.',
	'date_too_late'            => 'Esta data é posterior à data máxima permitida.',
	'invalid_number'           => 'Por favor, informe um número válido.',
	'number_too_small'         => 'Este número é menor do que o mínimo permitido.',
	'number_too_large'         => 'Este número é maior do que o máximo permitido.',
	'quiz_answer_not_correct'  => 'A resposta informada não está correta.',
	'invalid_email'            => 'Por favor, informe um endereço de e-mail válido.',
	'invalid_url'              => 'Por favor, informe uma URL válida.',
	'invalid_tel'              => 'Por favor, informe um número de telefone válido.',
);

foreach ( $forms as $form ) {
	update_post_meta( $form->ID, '_messages', $messages_pt_br );
	update_post_meta( $form->ID, '_locale', 'pt_BR' );
	echo "Translated CF7 form #{$form->ID} ({$form->post_title}) to pt-BR.\n";
}
