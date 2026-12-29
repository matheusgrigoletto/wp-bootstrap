---
name: wp-release-gate
description: >-
  Orquestrador completo de Quality Gates (Segurança, Performance, Arquitetura WP,
  Front-end/Design System e Acessibilidade WCAG AA) para pré-entrega, revisão geral
  ou Go-Live do projeto {{CLIENT_NAME}} ({{THEME_SLUG}}). Use antes de entregar
  features, fechar marcos ou preparar produção.
---

# Release Gate Completo (`{{CLIENT_NAME}}` · `{{THEME_SLUG}}`)

Executa uma auditoria completa em todas as dimensões de qualidade do projeto antes de entrega ou Go-Live.

## Procedimento

1. **Garantir build atualizado (`src/js/` e `src/css/`):**
   ```bash
   npm run build
   ```
2. **Executar todos os gates determinísticos:**
   ```bash
   npm run gates
   ```
   *(Para inspeção programática, use `node scripts/gates/run-gates.mjs --json`; para checagens runtime opcionais com Lighthouse/pa11y, adicione `--url={{LOCAL_URL}}`.)*
3. **Executar a revisão profunda nas 4 dimensões:**
   - **Segurança & Hardening:** siga `.agents/skills/wp-security-gate/SKILL.md`
   - **Performance & CWV:** siga `.agents/skills/wp-performance-gate/SKILL.md`
   - **Arquitetura WP, Legibilidade & Escalabilidade:** siga `.agents/skills/wp-architecture-gate/SKILL.md`
   - **Front-end, Design System & Acessibilidade:** siga `.agents/skills/frontend-a11y-gate/SKILL.md`
   *(Quando subagentes estiverem disponíveis, delegue as 4 auditorias em paralelo em modo somente-leitura e consolide os resultados.)*
4. **Verificação funcional no ambiente local (`{{LOCAL_URL}}`):**
   Quando o ambiente local estiver acessível, validar:
   - Front-end desktop + mobile (sem erros de console, sem overflow horizontal, imagens e fontes carregadas)
   - Formulários CF7 → registro no Flamingo (se aplicável)
   - Tela de login (`wp-login.php`), `wp-admin` (sem Gutenberg, fonte local, metaboxes CMB2 estilizados, rodapé {{AGENCY_NAME}})
   - Favicons (front/admin/login), SEO/Open Graph/JSON-LD e página 404
5. **Emitir Relatório Consolidado de Release Gate:**

```markdown
## Relatório de Quality Gate — {{CLIENT_NAME}}

| Dimensão | Status | Principais Achados |
| --- | --- | --- |
| Segurança & Hardening | PASS / WARN / BLOCK | ... |
| Performance & CWV | PASS / WARN / BLOCK | ... |
| Arquitetura WP & Escalabilidade | PASS / WARN / BLOCK | ... |
| Front-end & Acessibilidade | PASS / WARN / BLOCK | ... |

### Veredito Final: PASS | WARN | BLOCK
- **Bloqueios (`BLOCK`):** listar com `arquivo:linha` e correção obrigatória.
- **Recomendações (`WARN`):** listar melhorias priorizadas.
```

> **Regra inviolável:** nunca executar `git commit` ou `git push` automaticamente ao concluir o gate.
