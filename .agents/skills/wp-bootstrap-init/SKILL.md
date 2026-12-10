---
name: wp-bootstrap-init
description: >-
  Guia de inicialização de novos projetos WordPress (padrão apêbrands) usando o
  playbook INIT.md e os templates de wp-bootstrap, além do fluxo de manutenção e
  validação do próprio kit (scripts/validate-kit.mjs). Use ao iniciar um novo site
  WordPress ou ao evoluir templates, skills, hooks ou gates do wp-bootstrap.
---

# wp-bootstrap — Kickoff & Manutenção do Kit

## 1. Inicializar um novo projeto WordPress
1. Leia integralmente [`INIT.md`](../../../INIT.md).
2. Execute a **Fase 0** (diagnóstico da pasta destino + perguntas obrigatórias sobre ambiente, URL, banco, escopo e fonte do admin) e aguarde aprovação do plano antes de alterar arquivos.
3. Siga o Runbook na ordem exata (Passos 1 a 7), copiando `templates/repo/` (incluindo `.agents/`, `.claude/` e `scripts/gates/`) e `templates/theme/` com todos os 11 `{{PLACEHOLDERS}}` substituídos.
4. No Passo 7, execute `npm run gates` e a skill `wp-release-gate` do projeto gerado antes de encerrar.

## 2. Evoluir o próprio `wp-bootstrap`
1. Preserve rigorosamente os **11 placeholders oficiais** definidos na Ficha Rápida de `INIT.md` (não introduzir placeholders sem documentá-los).
2. Mantenha a **fonte única da verdade**: regras determinísticas vivem em `templates/repo/scripts/gates/` e checklists em `templates/repo/.agents/skills/`; comandos/subagentes `.claude/` apenas os referenciam.
3. Antes de finalizar qualquer evolução no kit, execute o validador automatizado:
   ```bash
   node scripts/validate-kit.mjs
   ```
4. Confirme `0 falhas` (placeholders, JSON, `php -l`, `node --check`, frontmatter de skills/comandos/agentes e smoke test end-to-end dos gates e hooks).
5. Nunca execute `git commit` ou `git push` sem pedido explícito do usuário.
