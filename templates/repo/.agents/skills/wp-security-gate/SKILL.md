---
name: wp-security-gate
description: >-
  Auditoria de segurança e hardening WordPress (OWASP, Escape Late/Sanitize Early,
  nonces, capabilities, SQL, SVG/uploads, .htaccess, segredos e LGPD) para o tema
  {{THEME_SLUG}}. Use antes de entregas, ao criar formulários/endpoints/metaboxes
  ou quando o usuário pedir revisão de segurança.
---

# Gate de Segurança WordPress (`{{THEME_SLUG}}`)

Audita o tema `wp-content/themes/{{THEME_SLUG}}/` e a configuração do repositório contra vulnerabilidades WordPress/OWASP e regras invioláveis da agência.

## Procedimento

1. **Executar o gate determinístico:**
   ```bash
   npm run gate:security
   ```
2. **Ler o checklist completo de revisão manual:**
   Consulte [references/checklist.md](./references/checklist.md) e inspecione os arquivos alterados (ou todo o tema em auditorias completas).
3. **Analisar pontos que regex não cobre sozinha:**
   - **Escape Late:** toda saída dinâmica usa `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()` ou `{{PHP_PREFIX}}_kses_inline()` no ponto exato do `echo`.
   - **Sanitize Early:** toda entrada (`$_GET`, `$_POST`, CMB2, opções) é sanitizada com `sanitize_text_field()`, `absint()`, `sanitize_email()`, `esc_url_raw()` etc.
   - **Nonces & Capabilities:** toda ação de escrita/AJAX/REST valida `wp_verify_nonce()`/`check_admin_referer()` e `current_user_can()`.
   - **CMB2:** zero tags HTML literais em `'name'`/`'desc'` (sempre `<code>&lt;em&gt;</code>`).
   - **Uploads & Tracking:** `.svg` restrito a `manage_options`; IDs de GTM/GA4/Pixel validados por regex estrita em `inc/tracking.php`.
   - **Hardening & Segredos:** `DISALLOW_FILE_EDIT`, `FORCE_SSL_ADMIN`, `.htaccess` com headers de segurança, zero segredos/dumps/uploads rastreados no Git.
4. **Emitir veredito objetivo:**
   Classifique cada achado como `BLOCK` (corrigir antes de seguir), `WARN` (melhoria recomendada) ou `PASS`, citando `arquivo:linha` e a correção exata.
