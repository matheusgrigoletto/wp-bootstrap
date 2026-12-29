# Plano de Evolução do `wp-bootstrap` (Lições do projeto `vinga.co`)

**Status:** Concluído — todas as melhorias incorporadas e validadas com `node scripts/validate-kit.mjs`  
**Origem:** Entrega real em produção (`vingaai.com.br` · WordPress 7.2 · PHP 8.5 · MAMP PRO → Hostinger)  
**Data:** 29/12/2026

---

## 1. Prioridade Alta — Entregabilidade, Segurança & SEO

### 1.1. Entregabilidade de E-mail (`templates/theme/inc/smtp.php`)
- [x] Adicionar helper `{{PHP_PREFIX}}_smtp_html_to_plain_text( string $html ): string` para converter corpo HTML em texto puro legível (preservando URLs de links e quebras de linha).
- [x] Adicionar hook `{{PHP_PREFIX}}_smtp_improve_deliverability( $phpmailer )` em `phpmailer_init` (prioridade `99998`):
  - Definir `$phpmailer->XMailer = ' ';` (omite o header `X-Mailer: PHPMailer`).
  - Quando `ContentType === 'text/html'` e `AltBody` estiver vazio, preencher `$phpmailer->AltBody` automaticamente (envio `multipart/alternative` autêntico).

### 1.2. Hardening do `.htaccess` (`templates/repo/.htaccess`)
- [x] Adicionar `Options -Indexes` no topo.
- [x] Adicionar `Header always set Permissions-Policy "camera=(), microphone=(), geolocation=()"` em `mod_headers`.
- [x] Adicionar bloco de hardening em `mod_rewrite` bloqueando acesso HTTP direto a:
  - `xmlrpc.php`
  - Dotfiles exceto `.well-known/`: `RewriteRule "(^|/)\.(?!well-known/)" - [F,L]`
  - Pastas/arquivos de tooling e governança na raiz: `scripts/`, `docs/`, `wp-config(?:\.sample)?\.php`, `wp-license.txt`, `wp-readme.html`, `package(?:-lock)?\.json`, `biome.json`, `AGENTS.md`, `CLAUDE.md`, `README.md`.
- [x] Incluir bloco comentado pronto para redirect `www.{{PROD_DOMAIN}}` → `{{PROD_DOMAIN}}`.

### 1.3. Contact Form 7 + Flamingo + Feedback Editorial (`templates/theme/inc/cf7-integration.php`)
- [x] Adicionar `wpcf7_special_mail_tags` reutilizáveis:
  - `[_prefix_whatsapp_url]` (sanitiza dígitos, aplica DDI `+55` e monta `wa.me` com mensagem inicial).
  - `[_prefix_utm_summary]` (formata `utm_source / utm_medium / utm_campaign` ou retorna `"Acesso direto / orgânico"`).
  - `[_prefix_site_url]`.
- [x] Disponibilizar template base de e-mail HTML responsivo (`use_html => true`, preheader oculto, tabela com estilos inline, **sem links `/wp-admin/` no corpo** para evitar filtros anti-phishing).
- [x] Documentar o padrão de `additional_settings` do Flamingo quando o formulário não possui campo de e-mail (`flamingo_email: "[your-company]"`).
- [x] Documentar/padronizar o reset completo do CF7 quando o tema usa painel próprio de confirmação (`wpcf7mailsent`):
  - CSS: ocultar `.wpcf7 form.init .wpcf7-response-output`, `.wpcf7 form.sent .wpcf7-response-output` e `.wpcf7 form .wpcf7-response-output:empty`.
  - JS: ao clicar em "Enviar outro pedido", remover classes de status (`sent`, `invalid`, `failed`, `aborted`, `spam`), aplicar `init`, definir `formEl.dataset.status = "init"` e limpar `.wpcf7-response-output.textContent = ""`.

### 1.4. Resiliência em `inc/seo.php` e Seeds HTTPS (`templates/theme/inc/seo.php` + `INIT.md`)
- [x] Validar `is_string( $term_link )` ao chamar `get_term_link( get_queried_object() )` (proteção contra `WP_Error`).
- [x] Suportar `is_home()` (Blog), `is_archive()` e Schema.org `Article` em `is_singular( 'post' )`.
- [x] Sempre invocar seeds WP-CLI com `--url={{LOCAL_URL}}` (e normalizar URLs de assets com `set_url_scheme()`) para evitar gravar `http://` em ambientes locais HTTPS.

---

## 2. Prioridade Média — DX, Painel `wp-admin` & Helpers

### 2.1. Páginas de Opções CMB2 (`templates/theme/src/css/admin.css`)
- [x] Generalizar `.cmb2-options-page.option-{{PHP_PREFIX}}_tracking_options` → `.cmb2-options-page[class*="option-{{PHP_PREFIX}}_"]`.
- [x] Incluir seletores para `input[type="email"]`, `input[type="url"]`, `input.cmb2-text-small` e `select`.
- [x] Garantir `display: block;` em `.cmb2-metabox-description` (metaboxes e páginas de opções) para que textos de ajuda nunca fiquem inline ao lado de inputs `text_medium`/`text_small`.
- [x] Corrigir os avisos de `noDescendingSpecificity` do `admin.css` no Biome v2 (reordenar seletores `.{{PHP_PREFIX}}-smtp-*` / `.cmb2-options-page`).

### 2.2. Placeholders de Agência (`{{AGENCY_NAME}}` e `{{AGENCY_URL}}`)
- [x] Parametrizar `{{AGENCY_NAME}}` (padrão `apêbrands`) e `{{AGENCY_URL}}` (padrão `https://apebrands.com.br/`) nos templates (`style.css`, `admin-customization.php`, `AGENTS.md`, `README.md`, `package.json`, `run-gates.mjs`, skills) e na Ficha Rápida do `INIT.md` + `scripts/validate-kit.mjs`.

### 2.3. Helpers Utilitários (`templates/theme/inc/setup.php`)
- [x] Adicionar `{{PHP_PREFIX}}_format_copyright( string $text )` substituindo `{ano}` por `wp_date( 'Y' )`.
- [x] Aplicar `wp_unslash()` antes de `absint()` em `{{PHP_PREFIX}}_hide_editor_on_front_page()`.
- [x] Adicionar helper opcional para SVG inline de logotipo removendo atributos fixos `width`/`height`/`id` e `<title>` (evita estouro de altura em SVGs exportados de Figma/Illustrator).

### 2.4. Padrões Opcionais Documentados (`INIT.md` ou templates opcionais)
- [x] **Blog condicional:** `home.php`, `archive.php`, `single.php` + link no menu exibido automaticamente apenas quando houver posts publicados (ou modo `auto | always | never` em opções).
- [x] **CPT + Carousel progressivo CSS `scroll-snap`:** grid limpo até 3 itens, trilho horizontal com setas/contador a partir de 4, zero libs externas + link condicional no menu.
- [x] **Menu mobile editorial:** divisórias finas, indicador circular + seta `→`, destaque da seção ativa sincronizado com scroll e atalhos de contato no rodapé do drawer.

---

## 3. Documentação, Ambiente & Skills (`INIT.md`, `wp-deploy-duplicator`)

- [x] **MAMP PRO + Homebrew PHP 8.x (`INIT.md`):**
  - Apontar symlinks de `/Applications/MAMP/bin/php/phpX.Y.Z/bin/*` para `/opt/homebrew/opt/php@8.x/bin/*` (evita quebra a cada `brew upgrade` de patch).
  - Documentar que MAMP PRO 6.9 (`x86_64`) valida a arquitetura de `modules/libphp.so` (`x86_64`) mesmo no modo CGI (onde apenas `bin/php-cgi` é executado).
- [x] **PHP 8.5 + GD (`INIT.md`):** remover chamadas a `imagedestroy()` (depreciada no PHP 8.5) nas receitas de geração de favicons e `og-image.jpg`.
- [x] **Skill `wp-deploy-duplicator`:**
  - Checar pastas extras comuns na raiz (`docs/`, `historico/`) ao gerar filtros de exclusão.
  - Adicionar check de conteúdos fictícios de teste (CPTs/depoimentos/formulário padrão CF7) antes de empacotar.
  - Adicionar seção de troubleshooting de Spam pós-Go-Live via *"Mostrar original"* (`Return-Path` do servidor compartilhado, `dkim=none`, `dmarc=fail` → ativar `{{CONST_PREFIX}}_SMTP_*` no `wp-config.php` e validar em *Configurações → E-mail (SMTP)*).

---

## 4. Melhorias Adicionais a Incorporar

### 4.1. Minificação de CSS via `esbuild` (`src/css/` → `assets/css/`, zero dependências novas)
- [x] Mover fontes CSS do tema no kit para `templates/theme/src/css/` (`tokens.css`, `login.css`, `admin.css`, `admin-color-scheme.css`).
- [x] Adicionar scripts no `templates/repo/package.json`:
  - `"build": "npm run build:js && npm run build:css"`
  - `"build:css": "esbuild wp-content/themes/{{THEME_SLUG}}/src/css/*.css --minify --sourcemap --outdir=wp-content/themes/{{THEME_SLUG}}/assets/css"` *(sem `--bundle`, preservando caminhos relativos `../fonts/` e `../brand/` e mantendo `tokens.css` compartilhado)*.
  - `"watch:css": "esbuild wp-content/themes/{{THEME_SLUG}}/src/css/*.css --sourcemap --watch --outdir=wp-content/themes/{{THEME_SLUG}}/assets/css"`
- [x] Atualizar `templates/repo/biome.json.tmpl` para incluir `src/**` e ignorar `!wp-content/themes/{{THEME_SLUG}}/assets/css`.
- [x] Atualizar `templates/repo/.gitignore` para ignorar `wp-content/themes/{{THEME_SLUG}}/assets/css/*.map`.
- [x] Atualizar `templates/repo/scripts/gates/run-gates.mjs` para auditar `src/css/` (fallback `assets/css/`) + adicionar gate `fe-css-bundle-sync`.
- [x] Atualizar `templates/repo/scripts/gates/guardrail-hook.mjs` para bloquear edição direta em `assets/css/` (espelhando `assets/js/`).
- [x] Atualizar `INIT.md`, `AGENTS.md`, `README.md` e `scripts/validate-kit.mjs`.

---

## Validação Final (Quando Executar)
- [x] Atualizar `scripts/validate-kit.mjs` (incluindo `{{AGENCY_NAME}}` / `{{AGENCY_URL}}`, `fe-css-bundle-sync` e guardrails CSS).
- [x] Rodar `node scripts/validate-kit.mjs` com 0 erros antes de versionar em `wp-bootstrap`.
