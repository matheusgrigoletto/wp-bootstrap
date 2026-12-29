# INIT.md — wp-bootstrap (Kit Padrão WordPress · apêbrands)

> **Como usar este kit em qualquer projeto novo:**  
> 1. Mantenha a pasta `wp-bootstrap/` em um local central (ex.: `~/Sites/personal/wp-bootstrap/`) **ou** copie-a temporariamente para a pasta do projeto.  
> 2. No 1º prompt ao agente de IA, diga:  
>    *"Leia `~/Sites/personal/wp-bootstrap/INIT.md`, analise esta pasta e siga a Fase 0 antes de criar ou alterar qualquer arquivo."*  
> 3. Se tiver copiado `wp-bootstrap/` para dentro do projeto, **remova a pasta `wp-bootstrap/` antes do commit inicial** do cliente.

---

## Ficha Rápida do Projeto *(preencher antes ou durante a Fase 0)*

| Placeholder | Descrição | Exemplo | Valor neste projeto |
| --- | --- | --- | --- |
| `{{CLIENT_NAME}}` | Nome completo da empresa/cliente | `Athena Quality Advisory` | |
| `{{THEME_NAME}}` | Nome do tema no WordPress | `Athena Quality` | |
| `{{THEME_SLUG}}` | Slug da pasta, text-domain e npm | `athena-quality` | |
| `{{PHP_PREFIX}}` | Prefixo de funções, hooks e metaboxes | `athena` | |
| `{{CONST_PREFIX}}` | Prefixo de constantes PHP | `ATHENA` | |
| `{{PROD_DOMAIN}}` | Domínio de produção (sem protocolo) | `serathena.com.br` | |
| `{{LOCAL_URL}}` | URL local completa com protocolo | `https://local.serathena.com.br` | |
| `{{LOCAL_DB}}` | Nome do banco de dados local | `ape_serathena` | |
| `{{CONTACT_EMAIL}}` | E-mail principal de contato/leads | `contato@dominio.com.br` | |
| `{{THEME_COLOR}}` | Cor base do `theme-color` e manifest | `#23231A` | |
| `{{ADMIN_FONT}}` | Fonte local do `wp-admin` (editável) | `Plus Jakarta Sans` | `Plus Jakarta Sans` |
| `{{AGENCY_NAME}}` | Nome da agência/estúdio responsável | `apêbrands` | `apêbrands` |
| `{{AGENCY_URL}}` | URL da agência/estúdio responsável | `https://apebrands.com.br/` | `https://apebrands.com.br/` |

- **Tipo de projeto:** `[ ] Landing Page única` · `[ ] Institucional multipáginas` · `[ ] Blog / CPTs`
- **Ambiente local:** `[ ] MAMP PRO` · `[ ] Docker` · `[ ] Outro`
- **Versão do PHP:** `{{8.3+}}`
- **Credenciais locais (não versionar):** DB user / pass · WP Admin user / email / pass

---

## 1. Regras Invioláveis de Conduta

1. **Git:** **NUNCA** executar `git commit` ou `git push` sem solicitação explícita do usuário. Quando solicitado a redigir mensagens de commit, usar **Conventional Commits em pt-BR** (`feat(tema): ...`, `fix(formulario): ...`, `refactor(css): ...`, `docs(readme): ...`).
2. **Validação prévia:** Perguntar e validar toda dúvida de escopo, arquitetura, credencial, ambiente ou remoção de arquivo antes de agir.
3. **Zero edição em core ou plugins:** Nunca modificar `wp-admin/`, `wp-includes/` ou `wp-content/plugins/*`. Toda personalização vive em `wp-content/themes/{{THEME_SLUG}}/` via hooks.
4. **Segredos fora do Git:** Nunca versionar `wp-config.php`, `.env`, senhas, dumps `.sql`, `wp-content/uploads/`, `.zip` ou backups do Duplicator.
5. **Reaproveitar os templates do kit:** Sempre copiar a infraestrutura padrão de `wp-bootstrap/templates/` substituindo os `{{PLACEHOLDERS}}` em vez de recriar do zero — garante consistência absoluta entre projetos.

---

## 2. Fase 0 — Descoberta & Perguntas Obrigatórias (Antes de Alterar Arquivos)

### 2.1. Diagnóstico inicial da pasta
1. Identificar o **cenário inicial**:
   - **Cenário A — Front-end puro (`HTML`, `CSS`, `JS`, `assets/`):** converter para tema WordPress modular.
   - **Cenário B — Esboço inicial de tema WordPress (`index.php`, `functions.php`, `style.css`, `assets/`):** mover para `wp-content/themes/{{THEME_SLUG}}/` *antes* de extrair o WP core na raiz, refatorar e completar.
2. Verificar se há um `.zip` do WordPress na pasta (ou se o core deve ser baixado em `pt_BR` via WP-CLI).
3. Verificar `git status` (se o Git já foi iniciado) e ferramentas locais disponíveis (`php -v`, `wp`, `node`, `npm`, `biome`, `docker` ou MAMP).
4. Mapear seções, páginas, formulários, integrações, fontes, imagens e dependências externas (`importmap`, CDNs, libs JS).

### 2.2. Checklist de perguntas ao usuário *(perguntar só o que não estiver preenchido na Ficha)*
1. **Ambiente local:** Está usando **MAMP PRO**, **Docker** ou outro? Qual versão do PHP (ex.: 8.3)?
2. **URL e host local:** Qual a URL (`http://` ou `https://`)? O host já está criado ou precisa ser configurado (ex.: usar `templates/repo/docker-compose.yml`)?
3. **Banco e admin WP:** O banco local já existe? Quais os dados de conexão e as credenciais do admin local (usuário, e-mail e senha)?
4. **Git e limpeza:** O Git já está iniciado? Podemos apagar eventual `.zip` do WP, `hello.php`, `akismet` e todos os temas padrão empacotados (`ipsum`, `twenty*` e eventuais novos temas padrão em `wp-content/themes/`) após a instalação?
5. **Escopo funcional:** Landing Page única, multipáginas, blog ou CPTs? Haverá formulário de contato (CF7 + Flamingo)? Precisa da página de Política de Privacidade/LGPD e da página de Opções para GTM/GA4/Pixel?
6. **Personalização do painel:** Mantemos **Plus Jakarta Sans** local no `wp-admin` ou prefere outra fonte?

### 2.3. Plano de Ação
Apresentar um plano objetivo por fases e **aguardar aprovação** antes de executar o Runbook abaixo.

---

## 3. Runbook de Execução (Ordem Exata)

### Passo 1 — Organização Base & Core do WordPress
1. **Mover arquivos do tema ANTES de extrair o WP core** (evita sobrescrever `index.php`):
   - Estagiar arquivos iniciais em `_theme_tmp/`, extrair/baixar WordPress na raiz, limpar `.zip`, `hello.php`, `akismet`, todos os temas padrão em `wp-content/themes/` (`ipsum`, `twenty*` e futuros temas padrão, mantendo `index.php`) e `.DS_Store`, e mover o tema para `wp-content/themes/{{THEME_SLUG}}/`.
2. Copiar de `wp-bootstrap/templates/repo/` substituindo os placeholders:
   - Raiz: `.gitignore`, `.htaccess`, `wp-config.sample.php`, `biome.json.tmpl` (salvar como `biome.json`), `package.json`, `AGENTS.md`, `CLAUDE.md`, `README.md`.
   - Quality Gates & Agentes: `scripts/gates/` (`run-gates.mjs`, `guardrail-hook.mjs`), `.agents/` (`hooks.json` e `skills/*`) e `.claude/` (`settings.json`, `commands/*` e `agents/*`).
   - *(Somente se Docker)*: copiar também `docker-compose.yml` e `.env.example` (criar `.env` local ignorado pelo Git).

### Passo 2 — Banco, `wp-config.php`, Instalação & Plugins
1. Gerar `wp-config.php` (ignorado no Git) baseado em `templates/repo/wp-config.sample.php`, com 8 chaves/salts aleatórios (`random_bytes`), prefixo de tabela customizado (ex.: `{{PHP_PREFIX}}_`), `DISALLOW_FILE_EDIT = true`, `FORCE_SSL_ADMIN = true` *(se HTTPS)*, `WP_POST_REVISIONS = 10`, `CORE_UPGRADE_SKIP_NEW_BUNDLED = true`, `WP_DEBUG = true`, `WP_DEBUG_LOG = true`, `WP_DEBUG_DISPLAY = false` (sem `ob_gzhandler` no PHP, pois a compressão Brotli/Gzip já vive no `.htaccess`):
   - **MAMP PRO:** checar o socket do MySQL (`php -i | grep mysqli.default_socket`) e definir `DB_HOST` como `localhost:/Applications/MAMP/tmp/mysql/mysql.sock` para funcionar tanto no Apache/PHP-FPM quanto no WP-CLI.
   - **MAMP PRO + Homebrew PHP 8.x:** ao integrar PHP do Homebrew no MAMP PRO, aponte os symlinks de `/Applications/MAMP/bin/php/phpX.Y.Z/bin/*` para `/opt/homebrew/opt/php@8.x/bin/*` (caminho estável que evita quebra a cada `brew upgrade` de patch). Observe também que o MAMP PRO 6.9 (`x86_64`) valida a arquitetura de `modules/libphp.so` (`x86_64`) mesmo no modo CGI (onde apenas `bin/php-cgi` é executado).
   - **Importante no MAMP:** invocar WP-CLI com o binário PHP exato do projeto (ex.: `/Applications/MAMP/bin/php/php8.3.37/bin/php /opt/homebrew/bin/wp ...`) para evitar conflito de versão mínima PHP em plugins (como Contact Form 7).
2. Instalar WordPress, ativar idioma `pt_BR` e o tema customizado.
3. Instalar e ativar os plugins padrão e **todas as traduções `pt_BR`**:
   - Obrigatórios: `cmb2`, `duplicator`
   - Quando houver formulários: `contact-form-7`, `flamingo`
   - Rodar `wp language plugin install --all pt_BR` e `wp language plugin update --all`.
4. Rodar os scripts de `wp-bootstrap/templates/scripts/` via `wp eval-file` **sempre com `--url={{LOCAL_URL}}`** (evita gravar URLs `http://` em ambientes locais HTTPS; nos seeds PHP, normalizar URLs de assets com `set_url_scheme()`):
   - `setup-wp-base.php` (`timezone_string = America/Sao_Paulo`, `uploads_use_yearmonth_folders = 0`, `permalink_structure = /%postname%/`, página inicial estática **Início**, página rascunho/publicada **Política de Privacidade**, remoção de posts/páginas padrão).
   - `translate-cf7-ptbr.php` (traduz todas as 21 mensagens do Contact Form 7 para `pt-BR`).

### Passo 3 — Arquitetura Modular do Tema & Templates Base
1. Copiar de `wp-bootstrap/templates/theme/` substituindo todos os placeholders:
   - Raiz do tema: `style.css`, `functions.php`, `page.php`, `404.php`, `index.php`
   - `page-templates/template-privacidade.php` *(quando houver Política de Privacidade / LGPD)*
   - `inc/`: `setup.php`, `defaults.php`, `cache.php`, `seo.php`, `tracking.php`, `smtp.php`, `smtp-admin.php`, `assets.php`, `cf7-integration.php`, `admin-customization.php`, `post-types.php` *(ativar no `functions.php` apenas se houver CPTs)*
   - `src/css/`: `tokens.css`, `login.css`, `admin.css`, `admin-color-scheme.css` *(compilados para `assets/css/` via `npm run build:css`)*
   - `assets/fonts/`: `PlusJakartaSans-Latin.woff2`, `PlusJakartaSans-LatinExt.woff2` *(se mantiver Plus Jakarta Sans)*
2. Criar `header.php`, `footer.php`, `front-page.php`, `template-parts/sections/*.php` (e `home.php`/`single.php`/`archive.php` quando houver blog/CPTs) convertendo o front-end do cliente com:
   - HTML semântico e acessível (WCAG AA: skip-link, landmarks, `h1` único → `h2` → `h3`, `aria-labelledby`, `aria-live`, sem `<details>` travados).
   - Metaboxes CMB2 em `inc/cmb2-fields.php` + conteúdo inicial centralizado em `inc/defaults.php` e gravado no banco via `{{PHP_PREFIX}}_seed_front_page_defaults()` (sempre invocando WP-CLI com `--url={{LOCAL_URL}}`).
   - **Contact Form 7 + Flamingo:** aproveitar as special mail-tags de `inc/cf7-integration.php` (`[_{{PHP_PREFIX}}_whatsapp_url]`, `[_{{PHP_PREFIX}}_utm_summary]`, `[_{{PHP_PREFIX}}_site_url]`) e o template base HTML responsivo `{{PHP_PREFIX}}_cf7_build_email_html()` (`use_html => true`, preheader oculto, **sem links `/wp-admin/`** no corpo). Quando o formulário não tiver campo de e-mail, definir `flamingo_email: "[your-company]"` nas *Configurações adicionais* do CF7. Se o tema exibir painel próprio em `wpcf7mailsent`, ocultar `.wpcf7 form.init .wpcf7-response-output`, `.wpcf7 form.sent .wpcf7-response-output` e `.wpcf7 form .wpcf7-response-output:empty`, e no botão "Enviar outro pedido" resetar classes (`sent`, `invalid`, `failed`, `aborted`, `spam` → `init`), `formEl.dataset.status = "init"` e limpar `.wpcf7-response-output.textContent = ""`.
   - **Atenção crítica CMB2:** nunca colocar tags HTML literais sem escape (`<em>`, `<br>`, `<title>`) em `'name'` ou `'desc'` de campos CMB2 — usar sempre `<code>&lt;em&gt;</code>` para não corromper o DOM dos metaboxes seguintes!

### Passo 4 — Mini Design System CSS (`100% rem`, Zero `px`) & Build CSS (`esbuild`)
- Editar exclusivamente os fontes em `wp-content/themes/{{THEME_SLUG}}/src/css/` (nunca editar arquivos minificados em `assets/css/`).
- Adaptar a paleta, tipografia e escalas do cliente em `src/css/tokens.css` mantendo `html { font-size: 100%; }` (`1rem = 16px` consistente entre front-end, `login.css`, `admin.css`, plugins e `@media` queries).
- Construir `src/css/main.css` consumindo exclusivamente `var(--...)` e **zero `px`**.
- Usar `@supports` para `100svh` e `overflow-x: clip` (compatível com Biome, sem propriedades duplicadas).
- Confirmar que `src/css/login.css` (gradiente flare suave na paleta do cliente, sem seletor de idiomas), `src/css/admin.css` (metaboxes CMB2 + páginas de opções `.cmb2-options-page[class*="option-{{PHP_PREFIX}}_"]` + `.cmb-shift-rows` + animação segura em `.inside` sem alterar altura do `.postbox-header`) e `src/css/admin-color-scheme.css` (esquema de cor selecionável em *Usuários → Perfil*, com os 4 hexadecimais de prévia sincronizados em `inc/admin-customization.php`) refletem os tokens da marca.
- Instalar dependências (`npm install`) e compilar os CSS para `assets/css/` via `npm run build:css` (`esbuild --minify --sourcemap --outdir=...`, sem `--bundle`, preservando caminhos relativos `../fonts/` e `../brand/` e mantendo `tokens.css` compartilhado).

### Passo 5 — JavaScript Moderno & Compatível (`esbuild`)
- Colocar código-fonte em `wp-content/themes/{{THEME_SLUG}}/src/js/` (`ui.js`, e efeitos pesados/WebGL em módulo separado como `coin.js` ou `fx.js`).
- Compilar JS + CSS via `npm run build` (ou isoladamente `npm run build:js` com `--bundle --format=iife --target=es2019 --minify --sourcemap`, e `npm run watch:js` / `npm run watch:css` durante o desenvolvimento).
- Nunca depender de CDN ou `importmap` em runtime; nunca usar `innerHTML` com dados não sanitizados; manter UI crítica 100% desacoplada de efeitos visuais.

### Passo 6 — Favicons, `og-image.jpg` e `screenshot.png`
1. Gerar em `assets/icons/`: `favicon.svg`, `favicon.ico` (multi-resolução `16/32/48`), `favicon-16x16.png`, `favicon-32x32.png`, `favicon-48x48.png`, `icon-192.png`, `icon-512.png`, `apple-touch-icon.png` (`180×180`, fundo cheio) e `site.webmanifest`.
   - *Lição técnica macOS:* ao rasterizar SVG via `qlmanage`, aplicar máscara alfa nos cantos arredondados via PHP GD para evitar pixels brancos nos PNG/ICO.
2. Gerar `assets/brand/og-image.jpg` (`1200×630` JPEG otimizado) e `screenshot.png` (`1200×900` PNG 4:3) usando PHP GD + FreeType com as fontes reais da marca — **e inspecionar visualmente os arquivos gerados** antes de finalizar.
   - *PHP 8.5+ + GD:* **não chamar `imagedestroy()`** nas receitas de geração de favicons/`og-image.jpg` (a função foi depreciada no PHP 8.5+; o coletor de lixo libera objetos `GdImage` automaticamente).
3. Rodar o seed dos campos SEO/OG no banco **com `--url={{LOCAL_URL}}`** para que `og:title`, `og:description` e `og:image` (já em HTTPS quando local HTTPS) apareçam preenchidos no `wp-admin`.

### Passo 7 — Cache sem Plugins, Gates & Verificação
1. Validar `.htaccess` (`Options -Indexes`, hardening de `xmlrpc.php`/dotfiles/tooling, Brotli/Gzip, `mod_expires`, `Cache-Control` imutável em assets versionados, `Vary`, `FileETag None`, headers de segurança incluindo `Permissions-Policy`) + `inc/cache.php` (transients de fragmentos para seções estáticas deixando formulários CF7 sempre dinâmicos + `ETag`/`Last-Modified`/`304`).
   - *Nota de produção:* se a hospedagem usar cache de página em servidor (LiteSpeed/Cloudflare APO), basta definir `define( '{{CONST_PREFIX}}_ENABLE_CACHE', false );` no `wp-config.php` de produção.
2. Executar **todos os gates obrigatórios** (determinísticos + revisão qualitativa):
   - `npm run build` (compila `src/js/` → `assets/js/` e `src/css/` → `assets/css/`)
   - `npm run gates` — roda todos os gates automatizados (`gate:security`, `gate:wp`, `gate:frontend`, `gate:a11y`, `gate:perf`), incluindo **Biome** (`0 erros / 0 avisos`), `php -l` na versão PHP do servidor, `0 px` em `src/css/`, sincronia de bundles `assets/js/` e `assets/css/`, checagens de segurança/CMB2/segredos, acessibilidade estática e performance/cache.
   - *(Opcional com site local ativo e Lighthouse/pa11y instalados)*: `node scripts/gates/run-gates.mjs --url={{LOCAL_URL}}`
   - Executar o Release Gate qualitativo via skill `.agents/skills/wp-release-gate/SKILL.md` (no Claude Code: `/wp-gate`) garantindo parecer sem bloqueios (`BLOCK = 0`).
   - Conferir `git status` (nenhum segredo/backup/upload rastreado) — **sem commitar automaticamente**.
3. Verificar no navegador (`{{LOCAL_URL}}`): front-end desktop e mobile, formulários CF7 → Flamingo, CMB2 pré-populado e editável, tela de login, `wp-admin` (sem Gutenberg, fonte local, metaboxes estilizados, rodapé {{AGENCY_NAME}}), favicons (site + admin + login), SEO/OG tags e página 404.

---

## 4. Padrões Opcionais Documentados *(aplicar conforme escopo)*

- **Blog condicional:** implementar `home.php`, `archive.php` e `single.php` (aproveitando o suporte a `is_home()`, `is_archive()` e Schema.org `Article` já pronto em `inc/seo.php`). Exibir o link de Blog no menu/rodapé automaticamente apenas quando houver posts publicados — ou controlar via opção CMB2 `auto | always | never`.
- **CPT + Carousel progressivo CSS `scroll-snap`:** para depoimentos, cases ou portfólio em `inc/post-types.php`, renderizar grid limpo até 3 itens e evoluir para trilho horizontal com `scroll-snap-type: x mandatory`, setas e contador a partir de 4 itens (zero bibliotecas externas) + link condicional no menu quando houver registros publicados.
- **Menu mobile editorial:** drawer em tela cheia com divisórias finas (`var(--border-thin)`), itens com indicador circular + seta `→`, destaque da seção ativa sincronizado com scroll (`IntersectionObserver`) e atalhos rápidos de contato (WhatsApp/e-mail) no rodapé do drawer, mantendo trap/retorno de foco e fechamento por `Escape`.

---

## 5. Checklist de Go-Live (Migração para Produção)

- [ ] Preparar o pacote no **Duplicator** usando a skill `.agents/skills/wp-deploy-duplicator/SKILL.md` (ou `/wp-deploy` no Claude Code) para aplicar os filtros de exclusão de pastas, arquivos e extensões antes de gerar o `.zip`.
- [ ] Em produção, definir `WP_DEBUG = false`, `WP_DEBUG_LOG = false`, `WP_DEBUG_DISPLAY = false`, manter `DISALLOW_FILE_EDIT = true` / `FORCE_SSL_ADMIN = true` e atualizar/remover `WP_HOME` e `WP_SITEURL` locais no `wp-config.php`.
- [ ] Conferir se as regras de Brotli/Gzip, `Expires`, `Cache-Control` e headers de segurança do `.htaccess` permaneceram intactas após o `installer.php` do Duplicator e rodar a limpeza automática (`installer.php` + `.zip`).
- [ ] Configurar **SMTP autenticado ou OAuth2** via constantes `{{CONST_PREFIX}}_SMTP_*` no `wp-config.php` de produção (conforme `wp-config.sample.php`), validar em **Configurações → E-mail (SMTP)** e confirmar SPF/DKIM/DMARC no domínio para garantir entregabilidade do Contact Form 7.
- [ ] Validar disparo real do formulário → recebimento por e-mail + registro no **Flamingo**.
- [ ] Configurar IDs de **GTM / GA4 / Meta Pixel / LinkedIn / Clarity** e verificação de domínio em *Configurações → Rastreamento* (se aplicável).
- [ ] Validar prévia de compartilhamento (`og:image`, título, descrição) no **WhatsApp**, **LinkedIn Post Inspector** e **Meta Sharing Debugger**.
- [ ] Confirmar SSL/HTTPS ativo, `robots.txt` liberado para indexação (*Configurações → Leitura* desmarcado) e headers de cache/compressão ativos.
