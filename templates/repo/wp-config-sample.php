<?php
/**
 * Modelo base de configuração do WordPress — {{CLIENT_NAME}}.
 * Copie para `wp-config.php` (ignorado no Git) e preencha os dados do ambiente.
 *
 * @package {{THEME_NAME}}
 */

// ** Configurações do banco de dados ** //
define( 'DB_NAME', '{{LOCAL_DB}}' );
define( 'DB_USER', 'usuario_do_banco' );
define( 'DB_PASSWORD', 'senha_do_banco' );

// MAMP PRO: 'localhost:/Applications/MAMP/tmp/mysql/mysql.sock' | Docker: 'db' | Produção: 'localhost'
define( 'DB_HOST', 'localhost' );
define( 'DB_CHARSET', 'utf8mb4' );
define( 'DB_COLLATE', '' );

// ** Chaves e salts únicos — gere em https://api.wordpress.org/secret-key/1.1/salt/ ** //
define( 'AUTH_KEY',         'coloque-sua-chave-unica-aqui' );
define( 'SECURE_AUTH_KEY',  'coloque-sua-chave-unica-aqui' );
define( 'LOGGED_IN_KEY',    'coloque-sua-chave-unica-aqui' );
define( 'NONCE_KEY',        'coloque-sua-chave-unica-aqui' );
define( 'AUTH_SALT',        'coloque-sua-chave-unica-aqui' );
define( 'SECURE_AUTH_SALT', 'coloque-sua-chave-unica-aqui' );
define( 'LOGGED_IN_SALT',   'coloque-sua-chave-unica-aqui' );
define( 'NONCE_SALT',       'coloque-sua-chave-unica-aqui' );

// Prefixo customizado das tabelas.
$table_prefix = '{{PHP_PREFIX}}_';

// ** Depuração (em produção, mantenha WP_DEBUG e WP_DEBUG_LOG como false) ** //
define( 'WP_DEBUG', true );
define( 'WP_DEBUG_LOG', true );
define( 'WP_DEBUG_DISPLAY', false );
@ini_set( 'display_errors', '0' );

// ** Segurança e higiene ** //
define( 'DISALLOW_FILE_EDIT', true );
// Defina como false apenas se o ambiente local rodar em http:// sem SSL.
define( 'FORCE_SSL_ADMIN', true );
define( 'WP_POST_REVISIONS', 10 );

// Opcional: defina em par no ambiente local (atualize ou remova ao migrar para produção).
// define( 'WP_HOME', '{{LOCAL_URL}}' );
// define( 'WP_SITEURL', '{{LOCAL_URL}}' );

// Opcional: desative o cache PHP nativo do tema caso o servidor já tenha cache de página (LiteSpeed/Cloudflare).
// define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
