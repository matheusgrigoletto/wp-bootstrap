<?php
/**
 * Script idempotente (executar via `wp eval-file`) para aplicar configurações
 * padrão {{AGENCY_NAME}} em novas instalações WordPress:
 * - Fuso America/Sao_Paulo, formato d/m/Y H:i
 * - Uploads sem organização por ano/mês
 * - Permalinks /%postname%/
 * - Página inicial estática "Início"
 * - Página "Política de Privacidade" usando template-privacidade.php
 * - Remoção de conteúdo de demonstração padrão do WordPress
 */

update_option( 'timezone_string', 'America/Sao_Paulo' );
update_option( 'date_format', 'd/m/Y' );
update_option( 'time_format', 'H:i' );
update_option( 'uploads_use_yearmonth_folders', 0 );

// Remove conteúdo de demonstração padrão (Olá, mundo! / Página de exemplo).
foreach ( array( 1, 2 ) as $sample_id ) {
	$sample = get_post( $sample_id );
	if ( $sample && in_array( $sample->post_name, array( 'ola-mundo', 'hello-world', 'pagina-exemplo', 'sample-page' ), true ) ) {
		wp_delete_post( $sample_id, true );
	}
}

// Cria ou reaproveita a página inicial estática "Início".
$front_id = (int) get_option( 'page_on_front' );
if ( ! $front_id || ! get_post( $front_id ) ) {
	$existing = get_page_by_path( 'inicio' );
	$front_id = $existing ? (int) $existing->ID : (int) wp_insert_post(
		array(
			'post_title'  => 'Início',
			'post_name'   => 'inicio',
			'post_status' => 'publish',
			'post_type'   => 'page',
		)
	);
	update_option( 'show_on_front', 'page' );
	update_option( 'page_on_front', $front_id );
}

// Configura a página de Política de Privacidade (LGPD) com o template dedicado.
$privacy_id = (int) get_option( 'wp_page_for_privacy_policy' );
if ( $privacy_id && get_post( $privacy_id ) ) {
	update_post_meta( $privacy_id, '_wp_page_template', 'page-templates/template-privacidade.php' );
}

update_option( 'permalink_structure', '/%postname%/' );
flush_rewrite_rules();

echo "Setup base concluído | Front page ID: {$front_id} | Privacy page ID: {$privacy_id}\n";
