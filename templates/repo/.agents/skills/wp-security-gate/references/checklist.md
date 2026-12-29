# Checklist de Segurança & Hardening — WordPress (`{{THEME_SLUG}}`)

## 1. Integridade do Repositório & Core
- [ ] Zero alterações em `wp-admin/`, `wp-includes/` ou `wp-content/plugins/*`.
- [ ] Nenhum segredo versionado (`wp-config.php`, `.env`, dumps `.sql`, `.zip`, `wp-content/uploads/`, backups do Duplicator).
- [ ] Todos os arquivos em `inc/` e `template-parts/` iniciam com `defined( 'ABSPATH' ) || exit;`.
- [ ] Temas e plugins padrão do WordPress não utilizados removidos (`ipsum`, `twenty*`, `hello.php`, `akismet`).

## 2. XSS & Escape Late (PHP + JS)
- [ ] Todo texto em HTML escapado com `esc_html()` ou `esc_html_e()`.
- [ ] Todo atributo HTML escapado com `esc_attr()` ou `esc_attr_e()`.
- [ ] Toda URL escapada com `esc_url()`.
- [ ] HTML editorial limitado a `{{PHP_PREFIX}}_kses_inline()` ou `wp_kses_post()`.
- [ ] Saída JSON em `<script>` usa `wp_json_encode()` (nunca concatenação manual).
- [ ] Nenhum `innerHTML`, `outerHTML`, `document.write`, `eval` ou `new Function` com dados dinâmicos em `src/js/`.
- [ ] Links `target="_blank"` sempre incluem `rel="noopener noreferrer"`.

## 3. Input, SQL, Nonces & Capabilities
- [ ] Superglobais (`$_GET`, `$_POST`, `$_SERVER`) sempre passam por `wp_unslash()` + sanitização específica.
- [ ] Toda query `$wpdb` usa `$wpdb->prepare()` com placeholders tipados (`%d`, `%s`, `%f`).
- [ ] Endpoints AJAX, REST ou handlers de formulário verificam nonce + `current_user_can()`.
- [ ] Zero uso de `eval()`, `exec()`, `shell_exec()`, `unserialize()`, `extract()`.

## 4. CMB2, Uploads, Tracking & LGPD
- [ ] Nenhuma tag HTML literal sem escape (`<em>`, `<br>`, `<title>`) em `'name'` ou `'desc'` de campos CMB2.
- [ ] Upload de `.svg` restrito a administradores (`current_user_can( 'manage_options' )`).
- [ ] IDs de rastreamento (GTM, GA4, Meta Pixel) validados por padrão estrito (sem permitir injeção arbitrária de scripts).
- [ ] Política de Privacidade / LGPD acessível quando há coleta de dados via formulário ou tracking.

## 5. Servidor & `wp-config.php`
- [ ] `.htaccess` aplica `Options -Indexes`, bloqueia `xmlrpc.php`, dotfiles (exceto `.well-known/`) e arquivos/pastas de tooling (`scripts/`, `docs/`, `AGENTS.md`, `package.json`, `biome.json`, etc.), e emite `X-Content-Type-Options: nosniff`, `X-Frame-Options: SAMEORIGIN`, `Referrer-Policy` e `Permissions-Policy`.
- [ ] `wp-config.sample.php` mantém `DISALLOW_FILE_EDIT = true`, `FORCE_SSL_ADMIN = true`, `CORE_UPGRADE_SKIP_NEW_BUNDLED = true` e `WP_DEBUG_DISPLAY = false`.
- [ ] `readme.html`, `license.txt` e `wp-config-sample.php` (do core) tratados em produção (`{{PHP_PREFIX}}_handle_wp_files`).
