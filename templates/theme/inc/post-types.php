<?php
/**
 * Esqueleto para registro de Custom Post Types (CPTs) e Taxonomias.
 * Ative este módulo no functions.php apenas quando o projeto exigir CPTs.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

/**
 * Registra Custom Post Types e taxonomias do projeto.
 */
function {{PHP_PREFIX}}_register_post_types(): void {
	// Exemplo de CPT (duplique/adapte conforme o escopo do cliente):
	register_post_type(
		'{{PHP_PREFIX}}_case',
		array(
			'labels'        => array(
				'name'          => __( 'Cases', '{{THEME_SLUG}}' ),
				'singular_name' => __( 'Case', '{{THEME_SLUG}}' ),
				'add_new_item'  => __( 'Adicionar novo case', '{{THEME_SLUG}}' ),
				'edit_item'     => __( 'Editar case', '{{THEME_SLUG}}' ),
			),
			'public'        => true,
			'has_archive'   => true,
			'rewrite'       => array( 'slug' => 'cases' ),
			'menu_icon'     => 'dashicons-portfolio',
			'supports'      => array( 'title', 'editor', 'thumbnail', 'excerpt', 'page-attributes' ),
			'show_in_rest'  => false, // Mantém Gutenberg desabilitado.
		)
	);

	// Exemplo de Taxonomia vinculada ao CPT:
	register_taxonomy(
		'{{PHP_PREFIX}}_categoria_case',
		array( '{{PHP_PREFIX}}_case' ),
		array(
			'labels'       => array(
				'name'          => __( 'Categorias de Cases', '{{THEME_SLUG}}' ),
				'singular_name' => __( 'Categoria', '{{THEME_SLUG}}' ),
			),
			'hierarchical' => true,
			'public'       => true,
			'rewrite'      => array( 'slug' => 'categoria-case' ),
			'show_in_rest' => false,
		)
	);
}
add_action( 'init', '{{PHP_PREFIX}}_register_post_types' );

/**
 * Atualiza regras de rewrite ao ativar o tema.
 */
function {{PHP_PREFIX}}_flush_cpt_rewrites(): void {
	{{PHP_PREFIX}}_register_post_types();
	flush_rewrite_rules();
}
add_action( 'after_switch_theme', '{{PHP_PREFIX}}_flush_cpt_rewrites' );
