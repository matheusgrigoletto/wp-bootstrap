---
description: Executa o gate de Performance e Core Web Vitals (LCP/INP/CLS, cache nativo, queries, assets, SEO)
argument-hint: "[--url={{LOCAL_URL}}]"
---

Siga integralmente `.agents/skills/wp-performance-gate/SKILL.md` e seu checklist `.agents/skills/wp-performance-gate/references/checklist.md`.

Parâmetros adicionais (se informados): `$ARGUMENTS`

Execute `npm run gate:perf` (ou `node scripts/gates/run-gates.mjs perf $ARGUMENTS`), revise Core Web Vitals, `inc/cache.php`, `.htaccess`, queries e assets do tema `wp-content/themes/{{THEME_SLUG}}/` e retorne o parecer `PASS / WARN / BLOCK`.
