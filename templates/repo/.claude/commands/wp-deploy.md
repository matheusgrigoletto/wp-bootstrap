---
description: Gera os filtros de exclusão do Duplicator e o checklist completo de deploy/Go-Live
---

Execute o procedimento definido em `.agents/skills/wp-deploy-duplicator/SKILL.md`.

Diretrizes:
1. Rode `npm run gates` para garantir que não há bloqueios antes do empacotamento.
2. Inspecione a raiz do projeto, `wp-content/` e o tema `wp-content/themes/{{THEME_SLUG}}/` para listar os caminhos absolutos exatos de pastas, arquivos e extensões a excluir no Duplicator.
3. Revise `wp-config.php` e `.htaccess`, destacando os ajustes necessários durante o `installer.php` e no pós-deploy.
4. Nunca exponha senhas reais na saída nem execute `git commit` ou `git push`.
