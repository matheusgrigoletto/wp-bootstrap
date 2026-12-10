---
description: Executa o gate de Boas Práticas WordPress, Arquitetura, Legibilidade e Escalabilidade
argument-hint: "[escopo ou arquivos específicos]"
---

Siga integralmente `.agents/skills/wp-architecture-gate/SKILL.md` e seu checklist `.agents/skills/wp-architecture-gate/references/checklist.md`.

Escopo adicional (se informado): `$ARGUMENTS`

Execute `npm run gate:wp`, audite modularidade, prefixos (`{{PHP_PREFIX}}_`), text-domain (`{{THEME_SLUG}}`), CMB2, tipagem PHP 8.3+ e escalabilidade do tema e retorne o parecer `PASS / WARN / BLOCK`.
