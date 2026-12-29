# Checklist de Front-end, Design System & Acessibilidade (`{{THEME_SLUG}}`)

## 1. HTML Semântico & Landmarks (WCAG 2.1/2.2 AA)
- [ ] `<html>` declara `<?php language_attributes(); ?>`.
- [ ] Skip-link presente como primeiro elemento focável e visível ao receber `:focus-visible`, apontando para `#main` (ou equivalente).
- [ ] Landmarks corretos: `<header>`, `<nav aria-label="...">`, `<main id="...">`, `<footer>`, `<section aria-labelledby="...">`.
- [ ] Apenas **um `<h1>`** por página, seguido de hierarquia sem saltos (`h2` → `h3`).
- [ ] Elementos interativos usam `<button type="button|submit">` para ações e `<a href="...">` para navegação (nunca `<div onclick>`).
- [ ] Sem `<details>` travados ou componentes que bloqueiem abertura/fechamento via teclado (`Enter` / `Space` / `Escape`).

## 2. Teclado, Foco, ARIA, Contraste & Mídia
- [ ] Navegação completa por `Tab` / `Shift+Tab` / `Escape` (menus mobile, modais, accordions, tabs).
- [ ] `:focus-visible` claramente visível em todos os elementos interativos (nunca remover `outline` sem substituto).
- [ ] Contraste mínimo WCAG AA: `4.5:1` para texto normal e `3:1` para texto grande (`>= 1.5rem` ou `>= 1.17rem` bold) e controles de UI.
- [ ] Imagens informativas possuem `alt` descritivo; decorativas usam `alt=""` e SVGs decorativos usam `aria-hidden="true" focusable="false"`.
- [ ] Botões somente-ícone possuem `aria-label` claro e descritivo em pt-BR.
- [ ] Formulários (incluindo Contact Form 7) possuem `<label for="...">` associado, mensagens de erro claras e `aria-live="polite"`.
- [ ] `@media (prefers-reduced-motion: reduce)` reduz/desativa animações e transições longas.

## 3. Mini Design System CSS (`100% rem`, Zero `px`)
- [ ] `html { font-size: 100%; }` preservado em `src/css/tokens.css`.
- [ ] **Zero ocorrências de `px`** em `src/css/` (`tokens.css`, `main.css`, `login.css`, `admin.css`, `admin-color-scheme.css`).
- [ ] Fontes editados apenas em `wp-content/themes/{{THEME_SLUG}}/src/css/` e minificados para `assets/css/` via `npm run build:css`.
- [ ] Cores, tipografia, espaçamentos, raios, bordas, `z-index`, sombras e transições centralizados em `tokens.css` (`var(--...)`).
- [ ] Compatibilidade progressiva com `@supports` para `100svh` e `overflow-x: clip` (sem propriedades duplicadas que quebrem Biome).
- [ ] Layout responsivo testado sem overflow horizontal em mobile (`320px–430px`), tablet e desktop.

## 4. JavaScript & Tooling
- [ ] Código-fonte editado apenas em `wp-content/themes/{{THEME_SLUG}}/src/js/` e compilado via `npm run build:js` (ou `npm run build`, `target: es2019`).
- [ ] UI crítica 100% desacoplada de efeitos visuais pesados (falha em FX não quebra navegação/formulários).
- [ ] Zero dependência de CDN externa ou `importmap` em runtime.
- [ ] `npm run check` (**Biome**) retorna `0 erros / 0 avisos`.
