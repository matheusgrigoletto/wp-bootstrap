# AGENTS.md — Diretrizes de Desenvolvimento ({{CLIENT_NAME}} WordPress)

Este documento define a arquitetura, convenções, boas práticas de WordPress e **gates obrigatórios** para qualquer agente ou desenvolvedor atuando neste repositório.

---

## 1. Contexto do Projeto

- **Cliente:** {{CLIENT_NAME}} (`{{PROD_DOMAIN}}`)
- **Agência:** {{AGENCY_NAME}} (`{{AGENCY_URL}}`)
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
  - Logo da marca, gradiente flare suave e tokens em `src/css/login.css` (compilado para `assets/css/login.css`).
  - Fonte local (`{{ADMIN_FONT}}`), CMB2 estilizado em `src/css/admin.css` e esquema de cor personalizado selecionável em *Usuários → Perfil* (`src/css/admin-color-scheme.css`).
  - Rodapé do `wp-admin`: `Desenvolvido com &hearts; por <a href="{{AGENCY_URL}}" target="_blank" rel="noopener noreferrer">{{AGENCY_NAME}}</a>`.

---

## 4. CSS — Mini Design System (100% `rem`, Zero `px`)

- **Tokens obrigatórios:** Toda cor, tipografia, espaçamento, raio, borda, camada `z-index`, sombra e transição vive em `src/css/tokens.css` (compilado via `npm run build:css` para `assets/css/tokens.css`).
- **Build CSS via `esbuild`:** Editar apenas os fontes em `wp-content/themes/{{THEME_SLUG}}/src/css/` e compilar via `npm run build:css` (ou `npm run build`). Não editar arquivos minificados em `assets/css/`.
- **Unidades em `rem` (sem `px`, raiz em `100%`):** Não utilizar `px` em `tokens.css`, `main.css`, `login.css`, `admin.css` ou `admin-color-scheme.css`. Manter `html { font-size: 100%; }` (`1rem = 16px` consistente entre front-end, login, admin, plugins e `@media` queries).
- **Compatibilidade progressiva:** usar `@supports` para `100svh` e `overflow-x: clip`; espelhar `:has()` com classes JS; respeitar `@media (prefers-reduced-motion: reduce)`.

---

## 5. JavaScript — Moderno e Compatível

- Editar apenas `wp-content/themes/{{THEME_SLUG}}/src/js/` e compilar via `npm run build:js` (ou `npm run build`; `esbuild`, `format: iife`, `target: es2019`). Não editar bundles em `assets/js/`.
- Desacoplar UI crítica de efeitos visuais pesados; sem CDN/`importmap` em runtime; sem `innerHTML` inseguro.

---

## 6. HTML Semântico, Acessibilidade & SEO

- Skip-link visível no foco, landmarks corretos, hierarquia estrita de headings (`h1` → `h2` → `h3`), sem `<details>` travados, `:focus-visible`, `alt` descritivo e `aria-live="polite"`.
- Favicons emitidos em `wp_head`, `admin_head` e `login_head`; SEO/Open Graph/Twitter/JSON-LD via `inc/seo.php`.

---

## 7. Gates Obrigatórios de Qualidade, Skills & Guardrails

### Execução automatizada (`npm run gates`)
1. `npm run build` (quando houver edição em `src/js/` ou `src/css/`).
2. `npm run gates` — executa todos os gates determinísticos (`gate:security`, `gate:wp`, `gate:frontend`, `gate:a11y`, `gate:perf`), cobrindo:
   - **Segurança:** `ABSPATH`, escape/sanitize, SQL `prepare()`, zero HTML cru em CMB2, zero `innerHTML`/eval, segredos fora do Git e headers no `.htaccess`.
   - **WordPress & Escalabilidade:** `php -l` (PHP 8.3+), prefixo `{{PHP_PREFIX}}_`, anti-patterns de query, tamanho de módulos e hook opcional `phpcs` (WPCS).
   - **Front-end & Design System:** **Biome** (`0 erros / 0 avisos`), zero `px` em `src/css/`, `html { font-size: 100%; }`, `prefers-reduced-motion`, sem CDN/`importmap` e bundles `assets/js/` e `assets/css/` sincronizados.
   - **Acessibilidade & Performance:** `alt` em `<img>`, `target="_blank"` com `noopener`, `language_attributes()`, skip-link, `:focus-visible`, `inc/cache.php`, `.htaccess`, `filemtime()`, budgets de assets e ganchos opcionais para `lighthouse`/`pa11y` via `--url={{LOCAL_URL}}`.
3. Verificação no ambiente local (`{{LOCAL_URL}}`) em desktop/mobile, login, `wp-admin` e fluxos de formulário.
4. `git status` limpo de artefatos sensíveis — **sem commit ou push automático**.

### Skills Sob Demanda (`.agents/skills/`)
- `wp-security-gate` — Auditoria OWASP/WordPress e hardening.
- `wp-performance-gate` — Core Web Vitals (LCP/INP/CLS), queries, cache nativo e assets.
- `wp-architecture-gate` — Boas práticas WP, modularidade, legibilidade e escalabilidade.
- `frontend-a11y-gate` — WCAG 2.1/2.2 AA, Design System `100% rem` e JS compatível.
- `wp-release-gate` — Orquestrador pré-entrega / Go-Live com parecer consolidado `PASS / WARN / BLOCK`.
- `wp-deploy-duplicator` — Filtros de exclusão do Duplicator, revisão de `wp-config.php`/`.htaccess` e checklist de deploy/Go-Live.

### Guardrails Automáticos (`.agents/hooks.json` e `.claude/settings.json`)
- Bloqueio automático de edições em `wp-admin/`, `wp-includes/`, `wp-content/plugins/` e bundles gerados em `assets/js/` e `assets/css/`.
- Bloqueio de `git add` em arquivos sensíveis (`wp-config.php`, `.env`, `.sql`, `.zip`, `uploads`, backups).
- Confirmação obrigatória antes de qualquer `git commit` ou `git push`.
