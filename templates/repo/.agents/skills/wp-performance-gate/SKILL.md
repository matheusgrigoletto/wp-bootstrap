---
name: wp-performance-gate
description: >-
  Auditoria de performance, Core Web Vitals (LCP, INP, CLS), cache nativo sem plugins,
  otimização de WP_Query, enfileiramento de assets e SEO técnico para o tema {{THEME_SLUG}}.
  Use antes de entregas, ao adicionar imagens/fontes/scripts/queries ou ao investigar lentidão.
---

# Gate de Performance & Core Web Vitals (`{{THEME_SLUG}}`)

Garante carregamento rápido, Core Web Vitals saudáveis e uso eficiente de cache nativo sem plugins pesados.

## Procedimento

1. **Executar o gate determinístico:**
   ```bash
   npm run gate:perf
   ```
   *(Se o site local estiver no ar e `lighthouse` estiver instalado, rode também `node scripts/gates/run-gates.mjs perf --url={{LOCAL_URL}}`.)*
2. **Revisar o checklist técnico completo:**
   Consulte [references/checklist.md](./references/checklist.md) cobrindo:
   - **LCP:** imagem/hero principal sem `loading="lazy"`, com `fetchpriority="high"`, dimensões explícitas e formatos otimizados (`webp`/`avif`/JPEG comprimido); fontes críticas `.woff2` locais com `font-display: swap`.
   - **CLS:** todas as imagens, vídeos e iframes com `width`/`height` ou `aspect-ratio`; zero saltos de layout no header/hero.
   - **INP & JS:** UI crítica desacoplada de efeitos pesados (WebGL/animações em módulo separado), bundles `esbuild` enxutos, listeners `passive: true` quando aplicável, zero layout thrashing.
   - **Cache & Queries:** `inc/cache.php` (transients de seções estáticas deixando CF7 dinâmico + `ETag`/`304` + invalidação em `save_post`/CMB2/CF7), `.htaccess` (Brotli/Gzip + `Cache-Control` imutável), `WP_Query` com `posts_per_page` explícito e `no_found_rows => true` quando não há paginação, zero N+1.
3. **Emitir veredito objetivo (`PASS` / `WARN` / `BLOCK`)** com `arquivo:linha`, impacto estimado (LCP/CLS/INP/TTFB) e correção recomendada.
