---
description: Executa o Release Gate completo (Segurança, Performance, Arquitetura WP, Front-end e Acessibilidade)
argument-hint: "[--strict] [--url={{LOCAL_URL}}]"
---

Execute integralmente o fluxo definido em `.agents/skills/wp-release-gate/SKILL.md`.

Parâmetros adicionais informados pelo usuário: `$ARGUMENTS`

Diretrizes:
1. Rode `npm run gates` (repassando `$ARGUMENTS` via `node scripts/gates/run-gates.mjs $ARGUMENTS` se houver argumentos).
2. Acione em paralelo os 4 agentes revisores em `.claude/agents/` (`wp-security-reviewer`, `wp-performance-reviewer`, `wp-architecture-reviewer`, `frontend-a11y-reviewer`) para a revisão qualitativa profunda.
3. Consolide o parecer final no formato `PASS / WARN / BLOCK` com `arquivo:linha` e ações corretivas priorizadas.
4. Nunca execute `git commit` ou `git push`.
