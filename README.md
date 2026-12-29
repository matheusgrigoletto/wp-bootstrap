# wp-bootstrap

Kit reutilizável de inicialização de projetos **WordPress** (padrão **apêbrands**), combinando um playbook executável para agentes de IA ([`INIT.md`](./INIT.md)) com templates prontos de infraestrutura, tema modular, Design System `100% rem`, SEO, cache nativo sem plugins e scripts WP-CLI.

---

## Como usar em um novo projeto

### Opção 1 — Referenciando direto da pasta central *(recomendada)*
Mantenha este repositório clonado em `~/Sites/personal/wp-bootstrap/` e, no 1º prompt dentro da pasta do novo projeto (seja front-end puro HTML/CSS/JS ou um esboço de tema WordPress), instrua o agente:

> *"Leia `~/Sites/personal/wp-bootstrap/INIT.md`, analise esta pasta e siga a Fase 0 antes de criar ou alterar qualquer arquivo."*

### Opção 2 — Copiando temporariamente para o projeto
Copie a pasta `wp-bootstrap/` para dentro do projeto novo, execute o fluxo guiado pelo `INIT.md` e **remova a pasta `wp-bootstrap/` antes do commit inicial** do cliente.

---

## O que vem incluído

- **Playbook de Kickoff ([`INIT.md`](./INIT.md)):**
  - Ficha rápida do projeto e tabela de 13 `{{PLACEHOLDERS}}` (incluindo `{{AGENCY_NAME}}` e `{{AGENCY_URL}}`);
  - Fase 0 obrigatória de descoberta e perguntas (MAMP PRO vs. Docker, URL/protocolo, banco, PHP, escopo);
  - Runbook passo a passo na ordem segura, padrões opcionais (blog condicional, CPT + carousel `scroll-snap`, menu mobile editorial) + checklist de Go-Live/Produção.
- **Infraestrutura e Governança (`templates/repo/`):**
  - `.gitignore` (core do WP e `.htaccess` versionados; segredos, uploads, sourcemaps `.map` e backups do Duplicator ignorados);
  - `.htaccess` (`Options -Indexes`, hardening de `xmlrpc.php`/dotfiles/tooling, redirect `www` opcional, Brotli/Gzip, `mod_expires`, `Cache-Control` imutável, `Vary`, headers de segurança com `Permissions-Policy` e WordPress rewrite);
  - `wp-config.sample.php` (`DISALLOW_FILE_EDIT`, `FORCE_SSL_ADMIN`, `WP_POST_REVISIONS`, `CORE_UPGRADE_SKIP_NEW_BUNDLED`, guia MAMP/Docker);
  - `biome.json.tmpl` (Biome v2 para `src/**` JS/CSS, JSON e HTML) e `package.json` (`esbuild` para JS `target: es2019` e minificação CSS `src/css/` → `assets/css/` + Biome + `php -l`);
  - `docker-compose.yml` + `.env.example` (PHP 8.3 Apache + MariaDB + phpMyAdmin);
  - `AGENTS.md`, `CLAUDE.md` e `README.md` parametrizados;
  - **Quality Gates determinísticos (`scripts/gates/`):** `run-gates.mjs` (`npm run gates` + `gate:security`, `gate:wp`, `gate:frontend`, `gate:a11y`, `gate:perf`, com `fe-css-bundle-sync` e ganchos opcionais para PHPCS/WPCS, Lighthouse e pa11y) e `guardrail-hook.mjs` (bloqueio duro em core/plugins, bundles `assets/js/` e `assets/css/` e segredos + confirmação obrigatória para `git commit`/`git push`);
  - **Skills & Hooks Antigravity (`.agents/`):** 6 skills sob demanda (`wp-security-gate`, `wp-performance-gate`, `wp-architecture-gate`, `frontend-a11y-gate`, `wp-release-gate`, `wp-deploy-duplicator`) + `hooks.json` de guardrails;
  - **Comandos, Subagentes & Hooks Claude Code (`.claude/`):** `settings.json`, comandos `/wp-gate`, `/wp-security`, `/wp-perf`, `/wp-arch`, `/wp-a11y`, `/wp-deploy` e 4 agentes revisores especializados apontando para a mesma fonte única em `.agents/skills/` e `scripts/gates/`.
- **Tema Modular (`templates/theme/`):**
  - Templates base (`style.css`, `functions.php`, `page.php`, `404.php`, `index.php`) + `page-templates/template-privacidade.php` (LGPD);
  - `inc/setup.php` (sem Gutenberg, limpeza de `<head>`, upload seguro de `.mp4`/`.svg` para admins, `handle_wp_files` no `upgrader_process_complete`, fuso `America/Sao_Paulo`, uploads sem ano/mês, `format_copyright` `{ano}` e helper de SVG inline de logotipo);
  - `inc/defaults.php` (seed idempotente dos campos CMB2 no banco com normalização HTTPS via `set_url_scheme()`);
  - `inc/cache.php` (cache nativo em PHP via *transients* + `ETag`/`Last-Modified`/`304` + invalidação automática + toggle `ENABLE_CACHE`);
  - `inc/seo.php` (favicons front/admin/login, Open Graph, Twitter Card, suporte a `is_home()`/`is_archive()` com proteção contra `WP_Error` em `get_term_link()` e Schema.org `Organization`/`Article` JSON-LD);
  - `inc/tracking.php` (CMB2 Options Page em *Configurações → Rastreamento* para GTM, GA4, Meta Pixel, LinkedIn Insight Tag, Microsoft Clarity e verificação Google/Meta com sanitização estrita por regex);
  - `inc/smtp.php` e `inc/smtp-admin.php` (envio autenticado via PHPMailer nativo com suporte a SMTP tradicional e OAuth2/XOAUTH2 para Google Workspace e Microsoft 365 via constantes no `wp-config.php`, geração automática de `AltBody` texto puro e remoção do header `X-Mailer`, + tela de status e envio de teste em *Configurações → E-mail (SMTP)*);
  - `inc/cf7-integration.php` (`wpcf7_autop_or_not` = `false`, seletor CMB2, special mail-tags WhatsApp/UTM/URL, template base de e-mail HTML responsivo sem `/wp-admin/` e padrões Flamingo/reset);
  - `inc/post-types.php` (esqueleto opcional para CPTs e taxonomias);
  - `inc/admin-customization.php` (tela de login com gradiente flare sem seletor de idiomas, esquema de cor personalizado selecionável em *Usuários → Perfil*, rodapé parametrizado `{{AGENCY_NAME}}` e `admin.css`);
  - Mini Design System CSS `100% rem` / raiz `100%` em `src/css/` (`tokens.css`, `login.css`, `admin.css`, `admin-color-scheme.css`, minificados via `esbuild` para `assets/css/`) + fontes locais `PlusJakartaSans-*.woff2`.
- **Scripts WP-CLI (`templates/scripts/`):**
  - `setup-wp-base.php` — aplica opções regionais, uploads sem ano/mês, permalinks `/%postname%/`, página inicial **Início** e template da **Política de Privacidade**;
  - `translate-cf7-ptbr.php` — traduz automaticamente todas as 21 mensagens dos formulários Contact Form 7 para `pt-BR`.

---

## Estrutura do Repositório

```text
wp-bootstrap/
├── .gitignore
├── README.md
├── INIT.md
├── .agents/
│   ├── hooks.json                  # Guardrail de git commit/push no próprio kit
│   └── skills/wp-bootstrap-init/   # Skill de kickoff e manutenção do wp-bootstrap
├── .claude/
│   └── settings.json               # Guardrail equivalente para Claude Code
├── scripts/
│   ├── kit-guardrail-hook.mjs      # Hook compartilhado do próprio kit
│   └── validate-kit.mjs            # Validador automatizado (placeholders, JSON, PHP, JS, smoke tests)
└── templates/
    ├── repo/                       # Infra, docs, scripts/gates/, .agents/ (skills + hooks) e .claude/ (commands + agents + hooks)
    ├── theme/                      # Templates PHP, módulos inc/, CSS Design System 100% rem e fontes .woff2 locais
    └── scripts/                    # Scripts idempotentes para wp eval-file
```

---

## Evolução do Kit

Sempre que um novo projeto revelar uma melhoria recorrente ou lição aprendida:
1. Atualize o template correspondente em `templates/` mantendo os `{{PLACEHOLDERS}}` padronizados.
2. Atualize o [`INIT.md`](./INIT.md) se houver mudança no Runbook ou nos gates de qualidade.
3. Rode o validador automatizado do kit antes de encerrar:
   ```bash
   node scripts/validate-kit.mjs
   ```
4. Versione usando **Conventional Commits em pt-BR** (ex.: `feat(templates): ...`, `fix(cache): ...`, `docs(init): ...`).

---

Mantido por [Matheus Grigoletto](https://matheusgrigoletto.com/).
