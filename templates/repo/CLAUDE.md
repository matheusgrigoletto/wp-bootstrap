# CLAUDE.md

Siga integralmente as diretrizes, convenções e gates de qualidade definidos em [`AGENTS.md`](./AGENTS.md).

## Resumo Rápido dos Gates Invioláveis

- **Nunca** executar `git commit` ou `git push` sem pedido explícito do usuário (Conventional Commits pt-BR quando solicitado).
- **Sempre** perguntar e validar dúvidas, acessos ou decisões arquiteturais antes de agir.
- **Nunca** editar core do WordPress (`wp-admin/`, `wp-includes/`) ou plugins de terceiros (`wp-content/plugins/`).
- **Tema customizado:** `wp-content/themes/{{THEME_SLUG}}/` (prefixo `{{PHP_PREFIX}}_`, text-domain `{{THEME_SLUG}}`, Gutenberg off, CMB2 com seed no banco, CF7 + Flamingo + Duplicator).
- **CSS:** 100% `rem` (zero `px`), `html { font-size: 100%; }`, fontes em `src/css/` (`tokens.css`, `main.css`, `login.css`, `admin.css`, `admin-color-scheme.css`) compilados via `npm run build:css` para `assets/css/`.
- **JS:** editar apenas em `src/js/` e compilar via `npm run build:js` (ou `npm run build`; `esbuild`, `target: es2019`, sem CDN/`importmap`).
- **Antes de concluir qualquer alteração:** rodar `npm run gates` (Biome + `php -l` + segurança + front-end + a11y + performance) e verificar `{{LOCAL_URL}}` sem erros.

## Comandos, Subagentes e Guardrails (`.claude/`)

- **Comandos slash:** `/wp-gate` (auditoria completa), `/wp-security`, `/wp-perf`, `/wp-arch`, `/wp-a11y`, `/wp-deploy` (Duplicator/Go-Live).
- **Agentes revisores (`.claude/agents/`):** `wp-security-reviewer`, `wp-performance-reviewer`, `wp-architecture-reviewer`, `frontend-a11y-reviewer`.
- **Guardrails (`.claude/settings.json`):** bloqueio automático em core/plugins, bundles `assets/js/` e `assets/css/` e segredos; confirmação obrigatória para `git commit` e `git push`.
- **Fonte única das regras:** `.agents/skills/` e `scripts/gates/run-gates.mjs` (sem duplicação com Antigravity).
