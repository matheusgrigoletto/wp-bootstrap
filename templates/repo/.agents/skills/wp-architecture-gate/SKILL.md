---
name: wp-architecture-gate
description: >-
  Auditoria de boas práticas WordPress, arquitetura modular, legibilidade e escalabilidade
  (PHP 8.3+, prefixos, text-domain, CMB2 com seed/fallbacks, CPTs/taxonomias, separação
  dados vs templates e WPCS) para o tema {{THEME_SLUG}}. Use ao criar novos módulos,
  CPTs, metaboxes ou antes de entregas.
---

# Gate de Arquitetura, Boas Práticas WP, Legibilidade & Escalabilidade (`{{THEME_SLUG}}`)

Valida que o código PHP e a estrutura do tema sigam o padrão WordPress/{{AGENCY_NAME}} com alta legibilidade e facilidade de manutenção.

## Procedimento

1. **Executar o gate determinístico:**
   ```bash
   npm run gate:wp
   ```
2. **Consultar o checklist completo em [references/checklist.md](./references/checklist.md)** e auditar:
   - **Convenções WordPress:** prefixo `{{PHP_PREFIX}}_` em funções/hooks/metaboxes, `{{CONST_PREFIX}}_` em constantes, text-domain `'{{THEME_SLUG}}'` em toda string traduzível (`__()`, `_e()`, `esc_html__()`).
   - **Separação de responsabilidades:** `functions.php` atua apenas como bootstrap de `inc/*`; lógica de dados e queries vive em `inc/`; marcação vive em `template-parts/` e templates da hierarquia WP.
   - **CMB2 & Conteúdo Editorial:** defaults centralizados em `inc/defaults.php` com seed idempotente e fallbacks seguros nos templates (`{{PHP_PREFIX}}_get_meta` / `{{PHP_PREFIX}}_get_group_meta`).
   - **Legibilidade & Escalabilidade:** PHP 8.3+ com tipagem de parâmetros/retornos, PHPDoc em funções públicas, funções curtas e coesas (evitar *god functions* > 60 linhas ou arquivos > 450 linhas), early returns, CPTs/taxonomias desacoplados em `inc/post-types.php` sem quebrar páginas existentes.
3. **Emitir veredito (`PASS` / `WARN` / `BLOCK`)** com `arquivo:linha` e sugestões objetivas de refatoração.
