---
name: wp-deploy-duplicator
description: >-
  Prepara pacotes de produção no Duplicator (filtros de exclusão de pastas,
  arquivos e extensões, revisão de wp-config.php/.htaccess e checklist de
  Go-Live via FTP) para o projeto {{CLIENT_NAME}} ({{THEME_SLUG}}).
  Use antes de gerar pacotes Duplicator ou subir o site para produção.
---

# Deploy em Produção via Duplicator (`{{CLIENT_NAME}}` · `{{THEME_SLUG}}`)

Prepara o checklist e os filtros de exclusão exatos do **Duplicator** antes de gerar o pacote para upload via FTP em produção.

## Procedimento

1. **Validar os Quality Gates antes de empacotar:**
   ```bash
   npm run build:js
   npm run gates
   ```
   *(Resolva qualquer `BLOCK` antes de gerar o pacote.)*

2. **Inspecionar o diretório atual em tempo real:**
   - Liste a raiz do projeto, `wp-content/`, `wp-content/themes/{{THEME_SLUG}}/` e `assets/js/` para garantir que nenhum arquivo/pasta de desenvolvimento passe despercebido.
   - Gere as listas prontas para copiar/colar no Duplicator (*Archive → Files → Enable File Filters*) usando os caminhos absolutos reais da máquina atual:
     - **Pastas (`Directories`):** `.git`, `.agents`, `.claude`, `node_modules`, `scripts`, `wp-content/themes/{{THEME_SLUG}}/src`, `wp-content/upgrade` *(o Duplicator já exclui `wp-content/duplicator-backups` automaticamente)*.
     - **Arquivos (`Files`):** `.DS_Store`, `.gitignore`, `AGENTS.md`, `CLAUDE.md`, `README.md`, `biome.json`, `package.json`, `package-lock.json`, `docker-compose.yml` *(se existir)*, `.env`, `.env.example`, `wp-config.sample.php`, `wp-config-sample.php` *(se existir)*, `wp-readme.html`, `wp-license.txt`, `wp-content/debug.log`.
     - **Extensões (`File Extensions`):** `map;DS_Store;log;sql;zip` *(remove sourcemaps `assets/js/*.map`, `.DS_Store` aninhados, logs e dumps)*.

3. **Auditar `wp-config.php` local para alertas do `installer.php`:**
   - Verificar `WP_DEBUG` / `WP_DEBUG_LOG` (devem ficar `false` em produção).
   - Verificar constantes fixas de URL local (`WP_HOME` e `WP_SITEURL`) para atualizar para `https://{{PROD_DOMAIN}}` ou removê-las no passo de configuração do `installer.php`.
   - Confirmar que `DISALLOW_FILE_EDIT` e `FORCE_SSL_ADMIN` permanecem `true` em produção.
   - Alertar sobre `DB_HOST` (socket local do MAMP ou host Docker será substituído pelo host MySQL da hospedagem).

4. **Checklist Pós-Instalação (Go-Live):**
   - **`.htaccess`:** conferir se o Duplicator não sobrescreveu as regras de compressão (Brotli/Gzip), `mod_expires`, `Cache-Control` imutável e headers de segurança — reaplicar a partir do `.htaccess` versionado se necessário.
   - **Limpeza do instalador:** remover `installer.php` e o `.zip` do pacote na raiz do servidor (limpeza automática do Duplicator).
   - **Formulário e SMTP:** testar envio real no Contact Form 7 → recebimento por e-mail (SMTP/SPF/DKIM) + registro salvo no **Flamingo**.
   - **SEO e compartilhamento:** validar SSL/HTTPS, *Configurações → Leitura* (indexação liberada), favicons (front/admin/login) e prévia da `og-image.jpg` no WhatsApp e LinkedIn Post Inspector.
   - **Cache em produção:** se o servidor usar LiteSpeed Cache ou Cloudflare APO, avaliar `define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );` no `wp-config.php`.
