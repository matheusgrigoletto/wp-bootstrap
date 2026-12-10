# Checklist de Performance & Core Web Vitals (`{{THEME_SLUG}}`)

## 1. Cache & Servidor (TTFB)
- [ ] `.htaccess` mantém compressão Brotli/Gzip, `mod_expires`, `Cache-Control` imutável em assets versionados, `Vary: Accept-Encoding` e `FileETag None`.
- [ ] `inc/cache.php` faz cache de fragmentos via *transients* apenas em seções estáticas (formulários Contact Form 7 sempre dinâmicos).
- [ ] `ETag`, `Last-Modified` e `304 Not Modified` funcionando para visitantes anônimos e desligados para usuários logados/preview.
- [ ] Toggle `{{CONST_PREFIX}}_ENABLE_CACHE` preservado para ambientes com LiteSpeed/Cloudflare APO.
- [ ] Sem `ob_gzhandler` no PHP (compressão centralizada no servidor/.htaccess).

## 2. Banco de Dados & `WP_Query`
- [ ] Nenhuma chamada a `query_posts()`.
- [ ] Toda `WP_Query` define `posts_per_page` explícito (nunca `-1` em listas potencialmente crescentes).
- [ ] Queries sem paginação usam `'no_found_rows' => true`.
- [ ] Queries que não leem meta/termos usam `'update_post_meta_cache' => false` / `'update_post_term_cache' => false` quando aplicável.
- [ ] Ausência de consultas N+1 dentro de loops (`get_post_meta` / `WP_Query` aninhadas desnecessárias).
- [ ] Sempre chamar `wp_reset_postdata()` após loops secundários com `WP_Query`.

## 3. LCP, CLS & Mídia
- [ ] Imagem principal do hero (LCP) **não** usa `loading="lazy"`; usa `fetchpriority="high"` e `decoding="async"` (ou síncrono se preferido para LCP).
- [ ] Imagens abaixo da dobra usam `loading="lazy"` e `decoding="async"`.
- [ ] Todas as `<img>` declaram `width` e `height` (ou container com `aspect-ratio`) para zerar CLS.
- [ ] Nenhuma imagem estática em `assets/` acima de 500 KB sem justificativa; preferir `.webp`/`.avif`/SVG otimizado.
- [ ] Fontes locais `.woff2` com `font-display: swap` e preload apenas dos pesos críticos above-the-fold.

## 4. CSS, JS & Enfileiramento (INP)
- [ ] Todo CSS/JS enfileirado via `wp_enqueue_style()` / `wp_enqueue_script()` com `filemtime()` (em `inc/assets.php`).
- [ ] Estilos de blocos do Gutenberg (`wp-block-library`, `global-styles`, `classic-theme-styles`) desenfileirados no front-end.
- [ ] Scripts carregados no footer (`true`) ou com estratégia `defer` quando aplicável.
- [ ] Efeitos visuais pesados isolados em módulo separado e carregados sob demanda / respeitando `prefers-reduced-motion`.
- [ ] Budget de assets respeitado (`CSS <= 150 KB`, `JS <= 200 KB` por bundle).
- [ ] Favicons, `site.webmanifest`, `og-image.jpg` (`1200×630`) e `screenshot.png` (`1200×900`) gerados e otimizados.
