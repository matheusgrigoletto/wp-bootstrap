# Checklist de Arquitetura WP, Legibilidade & Escalabilidade (`{{THEME_SLUG}}`)

## 1. Estrutura Modular do Tema
- [ ] `functions.php` contém apenas definição de constantes e `require_once` dos módulos em `inc/`.
- [ ] Seções da página inicial e blocos reutilizáveis isolados em `template-parts/sections/*.php` (recebendo `$args` tipados/seguros).
- [ ] Gutenberg permanece desabilitado (`use_block_editor_for_post`, `use_block_editor_for_post_type`, `use_widgets_block_editor`).
- [ ] CPTs e taxonomias, quando existirem, ficam isolados em `inc/post-types.php` (com `rewrite`, `show_in_rest` coerente e flush seguro na ativação).

## 2. Convenções WordPress & Internacionalização
- [ ] 100% das funções, hooks customizados e IDs de metabox usam prefixo `{{PHP_PREFIX}}_`.
- [ ] 100% das constantes usam prefixo `{{CONST_PREFIX}}_`.
- [ ] Todas as strings voltadas ao usuário ou `wp-admin` usam text-domain `'{{THEME_SLUG}}'`.
- [ ] Nenhuma edição em `wp-admin/`, `wp-includes/` ou `wp-content/plugins/*`.

## 3. CMB2, Defaults & Resiliência de Dados
- [ ] Todo conteúdo inicial centralizado em `inc/defaults.php` com função de seed idempotente.
- [ ] Templates sempre leem metas via `{{PHP_PREFIX}}_get_meta()` / `{{PHP_PREFIX}}_get_group_meta()` com fallback seguro (o site nunca quebra com banco parcial ou campo vazio).
- [ ] Grupos repetíveis validam `is_array()` e campos obrigatórios antes de renderizar itens.

## 4. Legibilidade, Tipagem & Escalabilidade (PHP 8.3+)
- [ ] Declaração explícita de tipos em parâmetros e retornos (`string`, `int`, `array`, `bool`, `void`).
- [ ] PHPDoc conciso em funções de módulo em `inc/`.
- [ ] Uso de *early returns* para evitar aninhamento profundo (> 3 níveis).
- [ ] Funções coesas (responsabilidade única; sinalizar funções > 60 linhas ou arquivos > 450 linhas para modularização).
- [ ] Sem variáveis globais ad-hoc, sem `extract()`, sem `var_dump()`/`var_export()`/`error_log()` esquecidos.
- [ ] Sem duplicação de markup ou lógica entre templates (extrair para `template-parts/` ou helper em `inc/`).
