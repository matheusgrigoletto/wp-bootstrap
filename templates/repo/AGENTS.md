# AGENTS.md — Diretrizes de Desenvolvimento ({{CLIENT_NAME}} WordPress)

Este documento define a arquitetura, convenções, boas práticas de WordPress e **gates obrigatórios** para qualquer agente ou desenvolvedor atuando neste repositório.

---

## 1. Contexto do Projeto

- **Cliente:** {{CLIENT_NAME}} (`{{PROD_DOMAIN}}`)
- **Agência:** apêbrands (`https://apebrands.com.br/`)
- **Ambiente local:** `{{LOCAL_URL}}` (banco local `{{LOCAL_DB}}`, não versionado)
- **CMS:** WordPress (`pt_BR`) — core versionado neste repositório.
- **Tema customizado:** `wp-content/themes/{{THEME_SLUG}}/`
- **Plugins essenciais:**
  - `cmb2` (campos editáveis no `wp-admin` + página de opções)
  - `contact-form-7` (formulários de contato, quando aplicável)
  - `flamingo` (histórico e consulta de leads recebidos no `wp-admin`, quando aplicável)
  - `duplicator` (migração e pacotes de backup)

---

## 2. Regras de Ouro (Invioláveis)

1. **Git:** **NUNCA** executar `git commit` ou `git push` sem solicitação explícita do usuário. Quando solicitado a redigir mensagens de commit, usar **Conventional Commits em pt-BR**.
2. **Dúvidas e acessos:** Validar toda dúvida de requisito, decisão arquitetural ou credencial com o usuário antes de agir.
3. **Sem edição no core ou plugins de terceiros:** Nunca modificar `wp-admin/`, `wp-includes/` ou `wp-content/plugins/*`. Toda personalização vive em `wp-content/themes/{{THEME_SLUG}}/` via hooks.
4. **Sem Gutenberg:** O editor de blocos permanece desabilitado por padrão (`use_block_editor_for_post`, `use_block_editor_for_post_type`, `use_widgets_block_editor`).
5. **Segredos fora do Git:** Nunca commitar `wp-config.php`, `.env`, senhas, dumps `.sql`, `wp-content/uploads/` ou backups do Duplicator.

---

## 3. Boas Práticas WordPress (PHP)

- **Prefixo único:** Todas as funções, constantes, hooks e IDs usam `{{PHP_PREFIX}}_` (ou `{{CONST_PREFIX}}_`).
- **Text domain:** Usar `'{{THEME_SLUG}}'` em todas as strings traduzíveis.
- **Segurança (Escape Late, Sanitize Early):**
  - Sempre escapar na saída: `esc_html()`, `esc_attr()`, `esc_url()`, `wp_kses_post()` ou `{{PHP_PREFIX}}_kses_inline()`.
  - Sempre validar `defined( 'ABSPATH' ) || exit;` no topo de arquivos em `inc/` e `template-parts/`.
  - Upload de `.svg` restrito a administradores (`current_user_can( 'manage_options' )`).
- **CMB2 com seed no banco e fallbacks:**
  - Centralizar conteúdo padrão em `inc/defaults.php` (seed idempotente) e manter fallbacks nos templates.
  - **Nunca** colocar tags HTML literais sem escape (`<em>`, `<br>`, `<title>`) em `'name'` ou `'desc'` de campos CMB2 — usar sempre `<code>&lt;em&gt;</code>`.
- **Enfileiramento e Cache:**
  - Enfileirar CSS/JS exclusivamente via `wp_enqueue_style()`/`wp_enqueue_script()` com `filemtime()`.
  - Manter estratégia de cache nativa em `inc/cache.php` + `.htaccess` (desligável via `define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );` se o servidor já tiver cache de página).
- **Admin e Login:**
  - Seletor de idiomas desabilitado no login (`login_display_language_dropdown`).
  - Logo da marca, gradiente flare suave e tokens em `assets/css/login.css`.
  - Fonte local (`{{ADMIN_FONT}}`) e CMB2 estilizado em `assets/css/admin.css`.
  - Rodapé do `wp-admin`: `Desenvolvido com &hearts; por <a href="https://apebrands.com.br/" target="_blank" rel="noopener noreferrer">apêbrands</a>`.

---

## 4. CSS — Mini Design System (100% `rem`, Zero `px`)

- **Tokens obrigatórios:** Toda cor, tipografia, espaçamento, raio, borda, camada `z-index`, sombra e transição vive em `assets/css/tokens.css`.
- **Unidades em `rem` (sem `px`, raiz em `100%`):** Não utilizar `px` em `tokens.css`, `main.css`, `login.css` ou `admin.css`. Manter `html { font-size: 100%; }` (`1rem = 16px` consistente entre front-end, login, admin, plugins e `@media` queries).
- **Compatibilidade progressiva:** usar `@supports` para `100svh` e `overflow-x: clip`; espelhar `:has()` com classes JS; respeitar `@media (prefers-reduced-motion: reduce)`.

---

## 5. JavaScript — Moderno e Compatível

- Editar apenas `wp-content/themes/{{THEME_SLUG}}/src/js/` e compilar via `npm run build:js` (`esbuild`, `format: iife`, `target: es2019`). Não editar bundles em `assets/js/`.
- Desacoplar UI crítica de efeitos visuais pesados; sem CDN/`importmap` em runtime; sem `innerHTML` inseguro.

---

## 6. HTML Semântico, Acessibilidade & SEO

- Skip-link visível no foco, landmarks corretos, hierarquia estrita de headings (`h1` → `h2` → `h3`), sem `<details>` travados, `:focus-visible`, `alt` descritivo e `aria-live="polite"`.
- Favicons emitidos em `wp_head`, `admin_head` e `login_head`; SEO/Open Graph/Twitter/JSON-LD via `inc/seo.php`.

---

## 7. Gates Obrigatórios de Qualidade

1. `npm run build:js` (quando houver edição em `src/js/`).
2. `npm run check` (**Biome:** 0 erros / 0 avisos).
3. `npm run lint:php` (**PHP 8.3+:** 0 erros de sintaxe em todo o tema).
4. Zero ocorrências de `px` em `assets/css/` e zero tags HTML cruas em descrições CMB2.
5. Verificação no ambiente local (`{{LOCAL_URL}}`) em desktop/mobile, login, `wp-admin` e fluxos de formulário.
6. `git status` limpo de artefatos sensíveis — **sem commit ou push automático**.
