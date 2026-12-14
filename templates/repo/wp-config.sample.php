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
// Evita reinstalação de temas/plugins padrão (ex.: ipsum, twenty*, akismet, hello.php) em updates do core.
define( 'CORE_UPGRADE_SKIP_NEW_BUNDLED', true );

// Opcional: defina em par no ambiente local (atualize ou remova ao migrar para produção).
// define( 'WP_HOME', '{{LOCAL_URL}}' );
// define( 'WP_SITEURL', '{{LOCAL_URL}}' );

// Opcional: desative o cache PHP nativo do tema caso o servidor já tenha cache de página (LiteSpeed/Cloudflare).
// define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );

// ============================================================================
// SMTP & OAuth2 (produção) — descomente o bloco do seu provedor de e-mail.
// Credenciais vivem somente no wp-config.php (nunca no Git nem no banco).
// Status e teste de envio: wp-admin → Configurações → E-mail (SMTP).
// ============================================================================
//
// --- Opção 1: SMTP tradicional / Senha de App (Hostinger, Titan, Gmail App Password, Brevo, SES) ---
// define( '{{CONST_PREFIX}}_SMTP_HOST', 'smtp.hostinger.com' ); // Hostinger: smtp.hostinger.com (465/ssl) | Gmail: smtp.gmail.com (587/tls)
// define( '{{CONST_PREFIX}}_SMTP_PORT', 465 );
// define( '{{CONST_PREFIX}}_SMTP_SECURE', 'ssl' );              // 'ssl' (465) ou 'tls' (587)
// define( '{{CONST_PREFIX}}_SMTP_AUTH', true );
// define( '{{CONST_PREFIX}}_SMTP_AUTH_TYPE', 'password' );
// define( '{{CONST_PREFIX}}_SMTP_USER', '{{CONTACT_EMAIL}}' );
// define( '{{CONST_PREFIX}}_SMTP_PASS', 'SENHA_OU_APP_PASSWORD_AQUI' );
// define( '{{CONST_PREFIX}}_SMTP_FROM', '{{CONTACT_EMAIL}}' );
// define( '{{CONST_PREFIX}}_SMTP_FROM_NAME', '{{CLIENT_NAME}}' );
// define( '{{CONST_PREFIX}}_SMTP_FORCE_FROM', true );           // Alinha From/Sender sem alterar Reply-To do CF7
//
// --- Opção 2: OAuth2 (XOAUTH2) — Google Workspace ou Microsoft 365 ---
// define( '{{CONST_PREFIX}}_SMTP_HOST', 'smtp.gmail.com' );     // Google: smtp.gmail.com | Microsoft 365: smtp.office365.com
// define( '{{CONST_PREFIX}}_SMTP_PORT', 587 );
// define( '{{CONST_PREFIX}}_SMTP_SECURE', 'tls' );
// define( '{{CONST_PREFIX}}_SMTP_AUTH', true );
// define( '{{CONST_PREFIX}}_SMTP_AUTH_TYPE', 'oauth2' );
// define( '{{CONST_PREFIX}}_SMTP_USER', '{{CONTACT_EMAIL}}' );
// define( '{{CONST_PREFIX}}_SMTP_FROM', '{{CONTACT_EMAIL}}' );
// define( '{{CONST_PREFIX}}_SMTP_FROM_NAME', '{{CLIENT_NAME}}' );
// define( '{{CONST_PREFIX}}_SMTP_FORCE_FROM', true );
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_PROVIDER', 'google' );   // 'google' | 'microsoft' | 'custom'
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_GRANT', 'refresh_token' ); // 'refresh_token' ou 'client_credentials' (M365 SMTP.SendAsApp)
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_TENANT', 'TENANT_ID_AZURE' ); // Apenas quando provider = 'microsoft'
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_CLIENT_ID', 'CLIENT_ID_AQUI' );
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_CLIENT_SECRET', 'CLIENT_SECRET_AQUI' );
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_REFRESH_TOKEN', 'REFRESH_TOKEN_AQUI' ); // Necessário no grant 'refresh_token'
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_TOKEN_URL', '' );        // Opcional: sobrescreve endpoint quando provider = 'custom'
// define( '{{CONST_PREFIX}}_SMTP_OAUTH_SCOPE', '' );            // Opcional: padrão M365 client_credentials = https://outlook.office365.com/.default

if ( ! defined( 'ABSPATH' ) ) {
	define( 'ABSPATH', __DIR__ . '/' );
}

require_once ABSPATH . 'wp-settings.php';
