---
description: Executa o gate de Segurança e Hardening WordPress (OWASP, escape/sanitize, SQL, CMB2, segredos)
argument-hint: "[escopo ou arquivos específicos]"
---

Siga integralmente `.agents/skills/wp-security-gate/SKILL.md` e seu checklist `.agents/skills/wp-security-gate/references/checklist.md`.

Escopo adicional (se informado): `$ARGUMENTS`

Execute `npm run gate:security`, inspecione os pontos manuais de segurança no tema `wp-content/themes/{{THEME_SLUG}}/` e retorne o parecer `PASS / WARN / BLOCK` com `arquivo:linha`.
