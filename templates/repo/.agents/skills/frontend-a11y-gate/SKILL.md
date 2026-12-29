---
name: frontend-a11y-gate
description: >-
  Auditoria de acessibilidade WCAG 2.1/2.2 AA, HTML semântico, Mini Design System CSS
  (100% rem / zero px, tokens em tokens.css, compatibilidade progressiva) e JavaScript
  moderno/compatível (esbuild target es2019, Biome 0 erros) para o tema {{THEME_SLUG}}.
  Use ao criar/alterar páginas, CSS, JS, formulários ou antes de entregas.
---

# Gate de Front-end, Design System & Acessibilidade (`{{THEME_SLUG}}`)

Garante conformidade WCAG 2.1/2.2 AA, consistência do Mini Design System `100% rem` e qualidade de código CSS/JS.

## Procedimento

1. **Executar os gates determinísticos:**
   ```bash
   npm run gate:frontend
   npm run gate:a11y
   ```
   *(Se o site local estiver no ar e `pa11y` estiver instalado, rode também `node scripts/gates/run-gates.mjs a11y --url={{LOCAL_URL}}`.)*
2. **Consultar o checklist completo em [references/checklist.md](./references/checklist.md)** e auditar:
   - **Acessibilidade WCAG AA:** `language_attributes()`, skip-link visível no foco, landmarks (`header`, `nav`, `main`, `footer`), hierarquia estrita de headings (`h1` único → `h2` → `h3`), contraste mínimo (`4.5:1` texto normal / `3:1` texto grande e UI), navegação 100% por teclado, `:focus-visible` nítido, ARIA mínimo e correto, `aria-live="polite"` para feedbacks, `prefers-reduced-motion`, formulários CF7 com `<label>` associado e mensagens acessíveis.
   - **Mini Design System CSS (`src/css/` → `assets/css/`):** `html { font-size: 100%; }`, zero `px` em `src/css/` (`tokens.css`, `main.css`, `login.css`, `admin.css`, `admin-color-scheme.css`), zero edição direta em `assets/css/`, minificação sincronizada via `npm run build:css`, consumo consistente de `var(--...)`, `@supports` para `100svh` e `overflow-x: clip`, espelhamento de `:has()` com classes JS quando necessário.
   - **JavaScript (`src/js/` → `assets/js/`):** zero edição direta em `assets/js/`, `esbuild` (`iife`, `es2019`), UI crítica desacoplada de efeitos visuais, zero CDN/`importmap`, zero `innerHTML` inseguro, Biome com `0 erros / 0 avisos`.
3. **Emitir veredito (`PASS` / `WARN` / `BLOCK`)** com `arquivo:linha`, critério WCAG/Design System violado e correção objetiva.
