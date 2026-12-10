---
description: Executa o gate de Front-end, Mini Design System (100% rem / 0 px) e Acessibilidade WCAG AA
argument-hint: "[--url={{LOCAL_URL}}]"
---

Siga integralmente `.agents/skills/frontend-a11y-gate/SKILL.md` e seu checklist `.agents/skills/frontend-a11y-gate/references/checklist.md`.

Parâmetros adicionais (se informados): `$ARGUMENTS`

Execute `npm run gate:frontend` e `npm run gate:a11y` (repassando `$ARGUMENTS` quando houver `--url=`), audite acessibilidade WCAG 2.1/2.2 AA, tokens CSS (`100% rem`) e JS (`src/js/` + Biome) e retorne o parecer `PASS / WARN / BLOCK`.
