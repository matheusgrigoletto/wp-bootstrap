# {{CLIENT_NAME}} — Site WordPress

Site institucional de **{{CLIENT_NAME}}** (`{{PROD_DOMAIN}}`), desenvolvido pela **apêbrands** sobre **WordPress (`pt_BR`)** com tema customizado, conteúdo editável via **CMB2**, SEO/Open Graph nativo, cache sem plugins e painel personalizado.

---

## Stack & Arquitetura

- **CMS:** WordPress (`pt_BR`) — core versionado no repositório para facilitar clone e onboarding.
- **Tema customizado:** `wp-content/themes/{{THEME_SLUG}}/`
  - **Mini Design System CSS (`100% rem`, raiz `100%`):** `assets/css/tokens.css`, `main.css`, `login.css` e `admin.css`.
  - **JavaScript compatível:** fontes em `src/js/` compilados com **esbuild** (`target: es2019`, `IIFE`) em `assets/js/`.
  - **Cache sem plugins:** compressão Brotli/Gzip e headers imutáveis em `.htaccess` + cache de fragmentos via *transients* e `ETag`/`304` em `inc/cache.php` (desligável via `define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );`).
  - **SEO, Favicons e Rastreamento:** `inc/seo.php` (favicons front/admin/login, Open Graph, Twitter Card, JSON-LD) e `inc/tracking.php` (GTM/GA4/Meta Pixel via CMB2 Options Page).
  - **Admin personalizado:** Gutenberg desabilitado, fonte local `{{ADMIN_FONT}}`, metaboxes CMB2 estilizados, tela de login personalizada (sem seletor de idiomas) e rodapé assinado pela apêbrands.
- **Plugins essenciais:** `cmb2`, `contact-form-7`, `flamingo`, `duplicator` (todos com tradução `pt_BR`).
- **Qualidade:** **Biome** (`biome.json`) para JS, CSS, JSON e HTML + `php -l` (PHP 8.3+).

---

## Setup Local

1. Clonar o repositório na pasta do ambiente local (`{{LOCAL_URL}}`).
2. **MAMP PRO:** criar o banco `{{LOCAL_DB}}` (`utf8mb4_unicode_ci`) e criar `wp-config.php` a partir de `wp-config-sample.php` usando `DB_HOST = 'localhost:/Applications/MAMP/tmp/mysql/mysql.sock'`.
   *(Se usar Docker: copiar `.env.example` para `.env` e subir `docker compose up -d`.)*
3. Instalar dependências de build (se for editar JS):
   ```bash
   npm install
   npm run build:js
   ```
4. Confirmar no `wp-admin`:
   - Tema **{{THEME_NAME}}** e plugins essenciais ativos;
   - Página inicial estática em **Início**, permalinks em **Nome do post**, fuso `America/Sao_Paulo` e uploads sem subpastas de ano/mês (aplicados automaticamente ao ativar o tema).

---

## Comandos Úteis

```bash
npm run build:js       # Compila src/js/ → assets/js/ (esbuild target es2019)
npm run watch:js       # Watch mode durante desenvolvimento
npm run check          # Lint e formatação Biome (JS, CSS, JSON, HTML)
npm run check:fix      # Corrige formatação/lint automaticamente com Biome
npm run lint:php       # Valida sintaxe de todos os arquivos PHP do tema
npm run gates          # Executa todos os Quality Gates (segurança, WP, front-end, a11y, perf)
npm run gate:security  # Apenas gate de segurança & hardening WordPress
npm run gate:wp        # Apenas gate de PHP, arquitetura WP, CMB2 e escalabilidade
npm run gate:frontend  # Apenas gate de Biome, 100% rem / 0 px e bundle JS
npm run gate:a11y      # Apenas gate de acessibilidade estática (WCAG AA)
npm run gate:perf      # Apenas gate de cache, .htaccess, assets e SEO
```

---

## Convenções de Git

- **Nunca versionar:** `wp-config.php`, `.env`, `wp-content/uploads/`, backups do Duplicator, dumps `.sql`, `.zip`, `node_modules/` ou `.DS_Store`.
- **Commits:** utilizar **Conventional Commits em pt-BR** (`feat(tema): ...`, `fix(formulario): ...`, `refactor(css): ...`, `docs(readme): ...`).

---

Desenvolvido com ♥ por [apêbrands](https://apebrands.com.br/).
