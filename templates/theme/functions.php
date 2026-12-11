<?php
/**
 * Bootstrap do tema {{THEME_NAME}}.
 *
 * @package {{THEME_NAME}}
 */

defined( 'ABSPATH' ) || exit;

define( '{{CONST_PREFIX}}_THEME_VERSION', '1.0.0' );
define( '{{CONST_PREFIX}}_THEME_DIR', get_template_directory() );
define( '{{CONST_PREFIX}}_THEME_URI', get_template_directory_uri() );

require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/setup.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/defaults.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/cache.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/seo.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/tracking.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/smtp.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/assets.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/admin-customization.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/cf7-integration.php';
require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/cmb2-fields.php';
// Descomente abaixo apenas quando o projeto possuir Custom Post Types / taxonomias próprias:
// require_once {{CONST_PREFIX}}_THEME_DIR . '/inc/post-types.php';
