# CLAUDE.md

Siga integralmente as diretrizes, convenções e gates de qualidade definidos em [`AGENTS.md`](./AGENTS.md).

## Resumo Rápido dos Gates Invioláveis

- **Nunca** executar `git commit` ou `git push` sem pedido explícito do usuário (Conventional Commits pt-BR quando solicitado).
- **Sempre** perguntar e validar dúvidas, acessos ou decisões arquiteturais antes de agir.
- **Nunca** editar core do WordPress (`wp-admin/`, `wp-includes/`) ou plugins de terceiros (`wp-content/plugins/`).
- **Tema customizado:** `wp-content/themes/{{THEME_SLUG}}/` (prefixo `{{PHP_PREFIX}}_`, text-domain `{{THEME_SLUG}}`, Gutenberg off, CMB2 com seed no banco, CF7 + Flamingo + Duplicator).
- **CSS:** 100% `rem` (zero `px`), `html { font-size: 100%; }` e tokens centralizados em `assets/css/tokens.css`.
- **JS:** editar apenas em `src/js/` e compilar via `npm run build:js` (`esbuild`, `target: es2019`, sem CDN/`importmap`).
- **Antes de concluir qualquer alteração:** rodar `npm run check` (Biome) e `npm run lint:php` (PHP 8.3+), e verificar `{{LOCAL_URL}}` sem erros.
