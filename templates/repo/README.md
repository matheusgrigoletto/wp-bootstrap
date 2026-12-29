# {{CLIENT_NAME}} — Site WordPress

Site institucional de **{{CLIENT_NAME}}** (`{{PROD_DOMAIN}}`), desenvolvido pela **{{AGENCY_NAME}}** sobre **WordPress (`pt_BR`)** com tema customizado, conteúdo editável via **CMB2**, SEO/Open Graph nativo, cache sem plugins e painel personalizado.

---

## Stack & Arquitetura

- **CMS:** WordPress (`pt_BR`) — core versionado no repositório para facilitar clone e onboarding.
- **Tema customizado:** `wp-content/themes/{{THEME_SLUG}}/`
  - **Mini Design System CSS (`100% rem`, raiz `100%`):** fontes em `src/css/` (`tokens.css`, `main.css`, `login.css`, `admin.css` e `admin-color-scheme.css`) minificados via **esbuild** em `assets/css/`.
  - **JavaScript compatível:** fontes em `src/js/` compilados com **esbuild** (`target: es2019`, `IIFE`) em `assets/js/`.
  - **Cache sem plugins:** compressão Brotli/Gzip e headers imutáveis em `.htaccess` + cache de fragmentos via *transients* e `ETag`/`304` em `inc/cache.php` (desligável via `define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );`).
  - **SEO, Favicons e Rastreamento:** `inc/seo.php` (favicons front/admin/login, Open Graph, Twitter Card, JSON-LD) e `inc/tracking.php` (*Configurações → Rastreamento* para GTM, GA4, Meta Pixel, LinkedIn, Clarity e verificação Google/Meta).
  - **E-mail transacional (SMTP & OAuth2):** `inc/smtp.php` + `inc/smtp-admin.php` (PHPMailer nativo via constantes `{{CONST_PREFIX}}_SMTP_*` no `wp-config.php`, suportando senha/App Password e OAuth2 `XOAUTH2`, com `AltBody` automático e tela de diagnóstico/teste em *Configurações → E-mail (SMTP)*).
  - **Admin personalizado:** Gutenberg desabilitado, esquema de cor da marca selecionável em *Usuários → Perfil*, fonte local `{{ADMIN_FONT}}`, metaboxes CMB2 estilizados, tela de login personalizada (sem seletor de idiomas) e rodapé assinado pela {{AGENCY_NAME}}.
- **Plugins essenciais:** `cmb2`, `contact-form-7`, `flamingo`, `duplicator` (todos com tradução `pt_BR`).
- **Qualidade:** **Biome** (`biome.json`) para JS, CSS, JSON e HTML + `php -l` (PHP 8.3+).

---

## Setup Local

1. Clonar o repositório na pasta do ambiente local (`{{LOCAL_URL}}`).
2. **MAMP PRO:** criar o banco `{{LOCAL_DB}}` (`utf8mb4_unicode_ci`) e criar `wp-config.php` a partir de `wp-config.sample.php` usando `DB_HOST = 'localhost:/Applications/MAMP/tmp/mysql/mysql.sock'`.
   *(Se usar Docker: copiar `.env.example` para `.env` e subir `docker compose up -d`.)*
3. Instalar dependências de build (JS e CSS):
   ```bash
   npm install
   npm run build
   ```
4. Confirmar no `wp-admin`:
   - Tema **{{THEME_NAME}}** e plugins essenciais ativos;
   - Página inicial estática em **Início**, permalinks em **Nome do post**, fuso `America/Sao_Paulo` e uploads sem subpastas de ano/mês (aplicados automaticamente ao ativar o tema).

---

## Comandos Úteis

```bash
npm run build          # Compila JS (src/js/ → assets/js/) e CSS (src/css/ → assets/css/)
npm run build:js       # Compila src/js/ → assets/js/ (esbuild target es2019)
npm run watch:js       # Watch mode de JS durante desenvolvimento
npm run build:css      # Minifica src/css/*.css → assets/css/ (esbuild, preserva ../fonts/ e ../brand/)
npm run watch:css      # Watch mode de CSS durante desenvolvimento
npm run check          # Lint e formatação Biome (JS, CSS, JSON, HTML)
npm run check:fix      # Corrige formatação/lint automaticamente com Biome
npm run lint:php       # Valida sintaxe de todos os arquivos PHP do tema
npm run gates          # Executa todos os Quality Gates (segurança, WP, front-end, a11y, perf)
npm run gate:security  # Apenas gate de segurança & hardening WordPress
npm run gate:wp        # Apenas gate de PHP, arquitetura WP, CMB2 e escalabilidade
npm run gate:frontend  # Apenas gate de Biome, 100% rem / 0 px e bundles JS/CSS
npm run gate:a11y      # Apenas gate de acessibilidade estática (WCAG AA)
npm run gate:perf      # Apenas gate de cache, .htaccess, assets e SEO
```

---

## Deploy em Produção (Duplicator)

Antes de gerar o pacote no **Duplicator** para subir via FTP, execute `npm run gates` e habilite **Archive → Files → Enable File Filters** excluindo os arquivos de desenvolvimento:

- **Pastas (`Directories` — usar caminho absoluto local):**
  - `.git`, `.agents`, `.claude`, `node_modules`, `scripts`, `docs` *(se existir)*, `historico` *(se existir)*
  - `wp-content/themes/{{THEME_SLUG}}/src`, `wp-content/upgrade`
  *(O Duplicator já exclui `wp-content/duplicator-backups` automaticamente.)*
- **Arquivos (`Files` — usar caminho absoluto local):**
  - `.DS_Store`, `.gitignore`, `AGENTS.md`, `CLAUDE.md`, `README.md`, `biome.json`, `package.json`, `package-lock.json`, `wp-config.sample.php`, `wp-readme.html`, `wp-license.txt`, `wp-content/debug.log` *(além de `docker-compose.yml` / `.env*` se usar Docker)*
- **Extensões (`File Extensions`):**
  - `map;DS_Store;log;sql;zip` *(remove `assets/js/*.map`, `assets/css/*.map` e arquivos temporários)*

### Checklist de Go-Live (`installer.php` e pós-instalação)
- [ ] Definir `WP_DEBUG = false` e `WP_DEBUG_LOG = false` no `wp-config.php` de produção.
- [ ] Atualizar (ou remover) `WP_HOME` e `WP_SITEURL` locais para `https://{{PROD_DOMAIN}}`.
- [ ] Conferir se as regras de **Brotli/Gzip, Expires, Cache-Control e headers de segurança** do `.htaccess` permaneceram ativas após o instalador do Duplicator.
- [ ] Executar a limpeza automática do Duplicator (remover `installer.php` e o `.zip` do servidor).
- [ ] Configurar constantes `{{CONST_PREFIX}}_SMTP_*` no `wp-config.php` de produção (modo `password` ou `oauth2`, conforme `wp-config.sample.php`), validar em **Configurações → E-mail (SMTP)** e testar disparo real do **Contact Form 7 → Flamingo**, além de validar `og:image` no WhatsApp / LinkedIn.

---

## Convenções de Git

- **Nunca versionar:** `wp-config.php`, `.env`, `wp-content/uploads/`, backups do Duplicator, dumps `.sql`, `.zip`, `node_modules/` ou `.DS_Store`.
- **Commits:** utilizar **Conventional Commits em pt-BR** (`feat(tema): ...`, `fix(formulario): ...`, `refactor(css): ...`, `docs(readme): ...`).

---

Desenvolvido com ♥ por [{{AGENCY_NAME}}]({{AGENCY_URL}}).
