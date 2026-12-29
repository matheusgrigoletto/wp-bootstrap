#!/usr/bin/env node
/**
 * Orquestrador determinístico de Quality Gates ({{CLIENT_NAME}} · WordPress / {{AGENCY_NAME}}).
 *
 * Sem dependências externas além do stack padrão do kit (Node.js, PHP, Biome e Git).
 * Detecta automaticamente ferramentas opcionais quando disponíveis (phpcs/WPCS, lighthouse, pa11y).
 *
 * Uso:
 *   node scripts/gates/run-gates.mjs                 # Roda todos os gates
 *   node scripts/gates/run-gates.mjs security        # Apenas segurança & hardening
 *   node scripts/gates/run-gates.mjs wp              # PHP, arquitetura WP, CMB2, queries, escalabilidade
 *   node scripts/gates/run-gates.mjs frontend        # Biome, 100% rem / 0 px, Design System, JS/bundle
 *   node scripts/gates/run-gates.mjs a11y            # Acessibilidade estática (WCAG AA)
 *   node scripts/gates/run-gates.mjs perf            # Cache, .htaccess, assets, imagens, SEO/favicons
 *
 * Flags:
 *   --json          Imprime relatório estruturado em JSON
 *   --strict        Trata avisos (WARN) como bloqueios (BLOCK)
 *   --url=<URL>     Habilita checagens runtime opcionais (Lighthouse / pa11y) se instalados
 */

import { execFileSync, spawnSync } from "node:child_process";
import fs from "node:fs";
import path from "node:path";

const ROOT = process.cwd();
const THEME_SLUG = "{{THEME_SLUG}}";
const PHP_PREFIX = "{{PHP_PREFIX}}";
const THEME_DIR = path.join(ROOT, "wp-content", "themes", THEME_SLUG);
const VALID_DOMAINS = ["security", "wp", "frontend", "a11y", "perf"];

const rawArgs = process.argv.slice(2);
const JSON_MODE = rawArgs.includes("--json");
const STRICT_MODE = rawArgs.includes("--strict");
const URL_FLAG = rawArgs.find((arg) => arg.startsWith("--url="));
const TARGET_URL = URL_FLAG ? URL_FLAG.slice("--url=".length) : "";
const REQUESTED = rawArgs.filter((arg) => !arg.startsWith("--"));
const DOMAINS = REQUESTED.length > 0 ? REQUESTED : VALID_DOMAINS;

for (const domain of DOMAINS) {
  if (!VALID_DOMAINS.includes(domain)) {
    console.error(`Domínio inválido: "${domain}". Use: ${VALID_DOMAINS.join(", ")}`);
    process.exit(2);
  }
}

const findings = [];

function record(domain, status, id, message, details = []) {
  findings.push({ domain, status, id, message, details });
}

function commandExists(cmd) {
  const res = spawnSync("which", [cmd], { encoding: "utf8" });
  return res.status === 0 && Boolean(res.stdout.trim());
}

function runCmd(cmd, args, options = {}) {
  return spawnSync(cmd, args, {
    cwd: ROOT,
    encoding: "utf8",
    maxBuffer: 10 * 1024 * 1024,
    ...options,
  });
}

function walkFiles(dir, predicate, results = []) {
  if (!fs.existsSync(dir)) {
    return results;
  }
  const entries = fs.readdirSync(dir, { withFileTypes: true });
  for (const entry of entries) {
    if (entry.name === "node_modules" || entry.name === "vendor" || entry.name === ".git") {
      continue;
    }
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      walkFiles(full, predicate, results);
    } else if (predicate(full)) {
      results.push(full);
    }
  }
  return results;
}

function rel(filePath) {
  return path.relative(ROOT, filePath).split(path.sep).join("/");
}

function readText(filePath) {
  return fs.readFileSync(filePath, "utf8");
}

function findLineMatches(files, regex, filterFn = null) {
  const hits = [];
  for (const file of files) {
    const lines = readText(file).split(/\r?\n/);
    for (let idx = 0; idx < lines.length; idx += 1) {
      const line = lines[idx];
      if (regex.test(line)) {
        if (!filterFn || filterFn(line, file, idx + 1, lines)) {
          hits.push(`${rel(file)}:${idx + 1}: ${line.trim().slice(0, 120)}`);
        }
      }
      regex.lastIndex = 0;
    }
  }
  return hits;
}

function stripCssComments(content) {
  return content.replace(/\/\*[\s\S]*?\*\//g, (match) => match.replace(/[^\n]/g, " "));
}

function stripPhpComments(content) {
  return content
    .replace(/\/\*[\s\S]*?\*\//g, (match) => match.replace(/[^\n]/g, " "))
    .replace(/(^|\s)\/\/.*$/gm, "$1");
}

function isGitRepo() {
  const res = runCmd("git", ["rev-parse", "--is-inside-work-tree"]);
  return res.status === 0 && res.stdout.trim() === "true";
}

// =============================================================================
// GATE 1 — SEGURANÇA & HARDENING WORDPRESS
// =============================================================================
function runSecurityGate() {
  const domain = "security";
  const phpFiles = walkFiles(THEME_DIR, (f) => f.endsWith(".php"));
  const jsSrcFiles = walkFiles(path.join(THEME_DIR, "src", "js"), (f) => /\.(js|mjs|ts)$/i.test(f));

  // 1.1 ABSPATH guard em inc/ e template-parts/
  const guardedFiles = phpFiles.filter((f) => {
    const r = rel(f);
    return r.includes("/inc/") || r.includes("/template-parts/");
  });
  const missingAbspath = guardedFiles
    .filter((f) => !/defined\(\s*['"]ABSPATH['"]\s*\)/.test(readText(f)))
    .map(rel);

  if (missingAbspath.length > 0) {
    record(
      domain,
      "BLOCK",
      "sec-abspath",
      `Arquivos em inc/ ou template-parts/ sem proteção defined( 'ABSPATH' ) || exit; (${missingAbspath.length})`,
      missingAbspath,
    );
  } else {
    record(domain, "PASS", "sec-abspath", "Proteção ABSPATH presente em inc/ e template-parts/.");
  }

  // 1.2 Funções PHP perigosas
  const dangerousPhp = [];
  for (const file of phpFiles) {
    const clean = stripPhpComments(readText(file));
    const lines = clean.split(/\r?\n/);
    for (let i = 0; i < lines.length; i += 1) {
      const line = lines[i];
      if (
        /\b(eval|exec|shell_exec|passthru|system|proc_open|popen|unserialize|extract)\s*\(/.test(
          line,
        )
      ) {
        if (!/phpcs:ignore/.test(readText(file).split(/\r?\n/)[i] || "")) {
          dangerousPhp.push(`${rel(file)}:${i + 1}: ${line.trim().slice(0, 120)}`);
        }
      }
    }
  }
  if (dangerousPhp.length > 0) {
    record(
      domain,
      "BLOCK",
      "sec-dangerous-php",
      `Funções PHP inseguras detectadas (${dangerousPhp.length})`,
      dangerousPhp,
    );
  } else {
    record(
      domain,
      "PASS",
      "sec-dangerous-php",
      "Nenhuma função PHP perigosa (eval/exec/unserialize/extract) no tema.",
    );
  }

  // 1.3 Saída direta de superglobais sem escape (echo $_GET / $_POST / $_REQUEST / $_SERVER)
  const rawSuperglobals = findLineMatches(
    phpFiles,
    /\b(?:echo|print)\s+[^;]*\$_(?:GET|POST|REQUEST|COOKIE|SERVER)\b/,
    (line) => !/\b(esc_html|esc_attr|esc_url|wp_kses|absint|intval|wp_json_encode)\s*\(/.test(line),
  );
  if (rawSuperglobals.length > 0) {
    record(
      domain,
      "BLOCK",
      "sec-raw-superglobal",
      `Possível XSS: saída direta de superglobal sem escape (${rawSuperglobals.length})`,
      rawSuperglobals,
    );
  } else {
    record(
      domain,
      "PASS",
      "sec-raw-superglobal",
      "Nenhuma saída direta de superglobais sem escape.",
    );
  }

  // 1.4 $wpdb com interpolação direta sem prepare()
  const unsafeSql = findLineMatches(
    phpFiles,
    /\$wpdb->(?:query|get_results|get_row|get_var|get_col)\s*\(\s*"[^"]*\$|\$wpdb->(?:query|get_results|get_row|get_var|get_col)\s*\([^)]*\.\s*\$/,
    (line) => !/\$wpdb->prepare\s*\(/.test(line),
  );
  if (unsafeSql.length > 0) {
    record(
      domain,
      "BLOCK",
      "sec-sql-prepare",
      `Possível SQL Injection: chamada $wpdb sem $wpdb->prepare() (${unsafeSql.length})`,
      unsafeSql,
    );
  } else {
    record(
      domain,
      "PASS",
      "sec-sql-prepare",
      "Nenhuma query $wpdb com interpolação direta sem prepare().",
    );
  }

  // 1.5 Tags HTML literais não escapadas em 'name' ou 'desc' de CMB2
  const cmb2Files = phpFiles.filter((f) => /cmb2|tracking|defaults/i.test(path.basename(f)));
  const rawHtmlCmb2 = findLineMatches(
    cmb2Files,
    /['"](?:name|desc)['"]\s*=>\s*.*<(?:em|strong|br|title|script|style|div|p|span|h[1-6])\b/i,
    (line) => !/&lt;/.test(line) && !/<code>&lt;/.test(line),
  );
  if (rawHtmlCmb2.length > 0) {
    record(
      domain,
      "BLOCK",
      "sec-cmb2-raw-html",
      `Tag HTML literal em 'name'/'desc' de CMB2 (corrompe DOM do wp-admin) (${rawHtmlCmb2.length})`,
      rawHtmlCmb2,
    );
  } else {
    record(
      domain,
      "PASS",
      "sec-cmb2-raw-html",
      "Descrições/nomes CMB2 livres de tags HTML literais.",
    );
  }

  // 1.6 JS inseguro (innerHTML, outerHTML, document.write, eval, new Function)
  const unsafeJs = findLineMatches(
    jsSrcFiles,
    /\.(?:innerHTML|outerHTML)\s*=|\b(?:document\.write|eval|new\s+Function)\s*\(/,
  );
  if (unsafeJs.length > 0) {
    record(
      domain,
      "BLOCK",
      "sec-unsafe-js",
      `Padrão JS inseguro detectado em src/js/ (${unsafeJs.length})`,
      unsafeJs,
    );
  } else {
    record(
      domain,
      "PASS",
      "sec-unsafe-js",
      "Nenhum innerHTML/outerHTML/eval/document.write em src/js/.",
    );
  }

  // 1.7 Git: segredos rastreados e zero modificação em core/plugins
  if (isGitRepo()) {
    const tracked = runCmd("git", ["ls-files"]);
    const trackedList = tracked.status === 0 ? tracked.stdout.split(/\r?\n/).filter(Boolean) : [];
    const forbiddenTracked = trackedList.filter((f) =>
      /^(wp-config\.php|wp-config-local\.php|\.env(?!\.example)|wp-content\/uploads\/|wp-snapshots\/|wp-content\/backups-dup|wp-content\/duplicator-backups)|\.(sql|sql\.gz|zip)$/i.test(
        f,
      ),
    );
    if (forbiddenTracked.length > 0) {
      record(
        domain,
        "BLOCK",
        "sec-git-secrets",
        `Arquivos sensíveis/proibidos rastreados pelo Git (${forbiddenTracked.length})`,
        forbiddenTracked,
      );
    } else {
      record(
        domain,
        "PASS",
        "sec-git-secrets",
        "Nenhum segredo, dump, backup ou upload rastreado pelo Git.",
      );
    }

    const diffStatus = runCmd("git", ["status", "--porcelain"]);
    const modifiedCoreOrPlugins = (diffStatus.stdout || "")
      .split(/\r?\n/)
      .filter(Boolean)
      .map((line) => line.slice(3).trim())
      .filter((f) => /^(wp-admin|wp-includes|wp-content\/plugins)\//.test(f));

    if (modifiedCoreOrPlugins.length > 0) {
      record(
        domain,
        "WARN",
        "sec-core-plugin-diff",
        `Alterações pendentes em core/plugins detectadas no git status (${modifiedCoreOrPlugins.length}) — confirmar se foi instalação/atualização oficial via WP-CLI`,
        modifiedCoreOrPlugins.slice(0, 15),
      );
    } else {
      record(domain, "PASS", "sec-core-plugin-diff", "Nenhuma edição pendente em core ou plugins.");
    }
  } else {
    record(
      domain,
      "WARN",
      "sec-git-absent",
      "Repositório Git não inicializado; checagem de segredos rastreados ignorada.",
    );
  }

  // 1.8 Hardening no wp-config.sample.php e .htaccess
  const htaccessPath = path.join(ROOT, ".htaccess");
  if (fs.existsSync(htaccessPath)) {
    const ht = readText(htaccessPath);
    const missingHeaders = [
      "X-Content-Type-Options",
      "X-Frame-Options",
      "Referrer-Policy",
      "Permissions-Policy",
    ].filter((h) => !ht.includes(h));
    if (missingHeaders.length > 0) {
      record(
        domain,
        "WARN",
        "sec-htaccess-headers",
        `Headers de segurança ausentes no .htaccess: ${missingHeaders.join(", ")}`,
      );
    } else {
      record(
        domain,
        "PASS",
        "sec-htaccess-headers",
        "Headers de segurança configurados no .htaccess.",
      );
    }
  } else {
    record(domain, "WARN", "sec-htaccess-missing", ".htaccess não encontrado na raiz.");
  }

  // 1.9 Higiene: temas padrão do WordPress não removidos (ex.: ipsum, twenty*)
  const themesRoot = path.join(ROOT, "wp-content", "themes");
  if (fs.existsSync(themesRoot)) {
    const extraThemes = fs
      .readdirSync(themesRoot, { withFileTypes: true })
      .filter((entry) => entry.isDirectory() && entry.name !== THEME_SLUG)
      .map((entry) => `wp-content/themes/${entry.name}/`);
    if (extraThemes.length > 0) {
      record(
        domain,
        "WARN",
        "sec-extra-themes",
        `Temas extras em wp-content/themes/ além de "${THEME_SLUG}" (${extraThemes.length}) — remova temas padrão do WP (ex.: ipsum, twenty*) se não forem utilizados`,
        extraThemes,
      );
    } else {
      record(
        domain,
        "PASS",
        "sec-extra-themes",
        `Apenas o tema customizado "${THEME_SLUG}" presente em wp-content/themes/.`,
      );
    }
  }
}

// =============================================================================
// GATE 2 — BOAS PRÁTICAS WORDPRESS, LEGIBILIDADE & ESCALABILIDADE
// =============================================================================
function runWpGate() {
  const domain = "wp";
  const phpFiles = walkFiles(THEME_DIR, (f) => f.endsWith(".php"));

  if (phpFiles.length === 0) {
    record(domain, "WARN", "wp-no-php", `Nenhum arquivo .php encontrado em ${rel(THEME_DIR)}.`);
    return;
  }

  // 2.1 Sintaxe PHP (php -l)
  if (!commandExists("php")) {
    record(
      domain,
      "WARN",
      "wp-php-missing",
      "Binário 'php' não encontrado no PATH; php -l ignorado.",
    );
  } else {
    const syntaxErrors = [];
    for (const file of phpFiles) {
      const res = runCmd("php", ["-l", file]);
      if (res.status !== 0) {
        syntaxErrors.push(`${rel(file)}: ${(res.stderr || res.stdout).trim()}`);
      }
    }
    if (syntaxErrors.length > 0) {
      record(
        domain,
        "BLOCK",
        "wp-php-lint",
        `Erros de sintaxe PHP (${syntaxErrors.length})`,
        syntaxErrors,
      );
    } else {
      record(domain, "PASS", "wp-php-lint", `Sintaxe PHP válida em ${phpFiles.length} arquivo(s).`);
    }
  }

  // 2.2 Prefixo obrigatório nas funções declaradas no tema
  const unprefixedFns = [];
  const fnDeclRegex = /^\s*function\s+([a-zA-Z_][a-zA-Z0-9_]*)\s*\(/;
  for (const file of phpFiles) {
    const lines = readText(file).split(/\r?\n/);
    for (let i = 0; i < lines.length; i += 1) {
      const match = lines[i].match(fnDeclRegex);
      if (match) {
        const fnName = match[1];
        if (!fnName.startsWith(`${PHP_PREFIX}_`)) {
          unprefixedFns.push(`${rel(file)}:${i + 1}: function ${fnName}()`);
        }
      }
    }
  }
  if (unprefixedFns.length > 0) {
    record(
      domain,
      "BLOCK",
      "wp-prefix",
      `Funções sem o prefixo obrigatório "${PHP_PREFIX}_" (${unprefixedFns.length})`,
      unprefixedFns,
    );
  } else {
    record(
      domain,
      "PASS",
      "wp-prefix",
      `Todas as funções do tema usam o prefixo "${PHP_PREFIX}_".`,
    );
  }

  // 2.3 Anti-patterns de query e performance/escalabilidade WP
  const queryPostsHits = findLineMatches(phpFiles, /\bquery_posts\s*\(/);
  if (queryPostsHits.length > 0) {
    record(
      domain,
      "BLOCK",
      "wp-query-posts",
      `Uso proibido de query_posts() (use WP_Query ou pre_get_posts) (${queryPostsHits.length})`,
      queryPostsHits,
    );
  } else {
    record(domain, "PASS", "wp-query-posts", "Nenhum uso de query_posts().");
  }

  const unboundedQueries = findLineMatches(
    phpFiles,
    /['"](?:posts_per_page|numberposts)['"]\s*=>\s*-1\b/,
  );
  if (unboundedQueries.length > 0) {
    record(
      domain,
      "WARN",
      "wp-unbounded-query",
      `Query sem limite (posts_per_page => -1) detectada — defina um teto explícito para escalabilidade (${unboundedQueries.length})`,
      unboundedQueries,
    );
  } else {
    record(domain, "PASS", "wp-unbounded-query", "Nenhuma query sem limite (-1) no tema.");
  }

  // 2.4 Debug residual em PHP (var_dump, print_r sem true, error_log solto)
  const debugHits = findLineMatches(phpFiles, /\b(?:var_dump|var_export)\s*\(/);
  if (debugHits.length > 0) {
    record(
      domain,
      "BLOCK",
      "wp-debug-calls",
      `Chamadas de debug residuais em PHP (${debugHits.length})`,
      debugHits,
    );
  } else {
    record(domain, "PASS", "wp-debug-calls", "Nenhuma chamada var_dump/var_export residual.");
  }

  // 2.5 Legibilidade & modularidade: tamanho de arquivo PHP (> 450 linhas = WARN)
  const oversizedPhp = [];
  for (const file of phpFiles) {
    const lineCount = readText(file).split(/\r?\n/).length;
    if (lineCount > 450) {
      oversizedPhp.push(
        `${rel(file)} (${lineCount} linhas — considere modularizar em inc/ ou template-parts/)`,
      );
    }
  }
  if (oversizedPhp.length > 0) {
    record(
      domain,
      "WARN",
      "wp-file-size",
      `Arquivos PHP extensos (>450 linhas) (${oversizedPhp.length})`,
      oversizedPhp,
    );
  } else {
    record(
      domain,
      "PASS",
      "wp-file-size",
      "Tamanho dos arquivos PHP dentro do limite de legibilidade (<=450 linhas).",
    );
  }

  // 2.6 Hook opcional: PHPCS / WPCS se instalado no projeto ou globalmente
  const localPhpcs = path.join(ROOT, "vendor", "bin", "phpcs");
  const phpcsBin = fs.existsSync(localPhpcs) ? localPhpcs : commandExists("phpcs") ? "phpcs" : null;
  if (phpcsBin) {
    const res = runCmd(phpcsBin, ["--standard=WordPress", THEME_DIR]);
    if (res.status === 0) {
      record(domain, "PASS", "wp-phpcs", "PHPCS (WordPress Coding Standards) aprovado.");
    } else {
      const sample = (res.stdout || res.stderr || "").split(/\r?\n/).filter(Boolean).slice(0, 12);
      record(domain, "WARN", "wp-phpcs", "PHPCS/WPCS encontrou apontamentos (opcional).", sample);
    }
  } else {
    record(
      domain,
      "PASS",
      "wp-phpcs-optional",
      "PHPCS/WPCS não instalado (gancho opcional pronto para ativação automática).",
    );
  }
}

// =============================================================================
// GATE 3 — FRONT-END, DESIGN SYSTEM 100% REM & JS
// =============================================================================
function resolveCssSourceDir() {
  const srcCssDir = path.join(THEME_DIR, "src", "css");
  const srcCssFiles = walkFiles(srcCssDir, (f) => f.endsWith(".css"));
  if (srcCssFiles.length > 0) {
    return { dir: srcCssDir, files: srcCssFiles, label: "src/css/", isSrc: true };
  }
  const builtCssDir = path.join(THEME_DIR, "assets", "css");
  const builtCssFiles = walkFiles(builtCssDir, (f) => f.endsWith(".css"));
  return { dir: builtCssDir, files: builtCssFiles, label: "assets/css/", isSrc: false };
}

function runFrontendGate() {
  const domain = "frontend";
  const cssSource = resolveCssSourceDir();
  const cssDir = cssSource.dir;
  const cssFiles = cssSource.files;
  const jsSrcDir = path.join(THEME_DIR, "src", "js");
  const jsSrcFiles = walkFiles(jsSrcDir, (f) => /\.(js|mjs|ts)$/i.test(f));

  // 3.1 Biome check
  const localBiome = path.join(ROOT, "node_modules", ".bin", "biome");
  const biomeBin = fs.existsSync(localBiome) ? localBiome : commandExists("biome") ? "biome" : null;
  if (biomeBin && fs.existsSync(path.join(ROOT, "biome.json"))) {
    const res = runCmd(biomeBin, ["check", "."]);
    if (res.status !== 0) {
      const details = `${res.stdout || ""}\n${res.stderr || ""}`
        .split(/\r?\n/)
        .filter(Boolean)
        .slice(0, 20);
      record(
        domain,
        "BLOCK",
        "fe-biome",
        "Biome check falhou (esperado: 0 erros / 0 avisos).",
        details,
      );
    } else {
      record(domain, "PASS", "fe-biome", "Biome check aprovado (0 erros / 0 avisos).");
    }
  } else {
    record(
      domain,
      "WARN",
      "fe-biome-skipped",
      "Biome ou biome.json não disponível neste ambiente — rode npm install / biome check.",
    );
  }

  // 3.2 Zero 'px' em src/css/ (ou fallback assets/css/) ignorando comentários CSS
  const pxHits = [];
  for (const file of cssFiles) {
    const clean = stripCssComments(readText(file));
    const lines = clean.split(/\r?\n/);
    for (let i = 0; i < lines.length; i += 1) {
      if (/\b\d+(?:\.\d+)?px\b/i.test(lines[i])) {
        pxHits.push(`${rel(file)}:${i + 1}: ${lines[i].trim().slice(0, 120)}`);
      }
    }
  }
  if (pxHits.length > 0) {
    record(
      domain,
      "BLOCK",
      "fe-zero-px",
      `Unidades em px detectadas em ${cssSource.label} (${pxHits.length})`,
      pxHits,
    );
  } else {
    record(
      domain,
      "PASS",
      "fe-zero-px",
      `Zero ocorrências de px em ${cssFiles.length} arquivo(s) CSS (${cssSource.label}).`,
    );
  }

  // 3.3 tokens.css / CSS raiz em 100% (1rem = 16px consistente)
  const tokensPath = path.join(cssDir, "tokens.css");
  const allCssClean = cssFiles.map((f) => stripCssComments(readText(f))).join("\n");
  const badRootFontSize = [];
  for (const file of cssFiles) {
    const clean = stripCssComments(readText(file));
    const htmlBlocks = clean.matchAll(/(?:^|[\s,}])html\s*\{([^}]*)\}/g);
    for (const block of htmlBlocks) {
      const fsMatch = block[1].match(/font-size\s*:\s*([^;]+)/i);
      if (fsMatch) {
        const val = fsMatch[1].trim();
        if (!/^(?:100%|var\(\s*--text-root\s*\))$/i.test(val)) {
          badRootFontSize.push(`${rel(file)}: html { font-size: ${val}; }`);
        }
      }
    }
  }

  if (badRootFontSize.length > 0) {
    record(
      domain,
      "BLOCK",
      "fe-root-rem",
      "A raiz html deve permanecer em 100% (1rem = 16px); evite sobrescrever com valores como 62.5%.",
      badRootFontSize,
    );
  } else if (fs.existsSync(tokensPath)) {
    const tokensContent = stripCssComments(readText(tokensPath));
    const hasRootToken = /--text-root\s*:\s*100%/i.test(tokensContent);
    const hasHtmlRoot = /html\s*\{[^}]*font-size\s*:\s*(?:100%|var\(\s*--text-root\s*\))/is.test(
      allCssClean,
    );
    if (hasRootToken || hasHtmlRoot) {
      record(
        domain,
        "PASS",
        "fe-root-rem",
        "Base tipográfica raiz em 100% (--text-root: 100% / html { font-size: 100%; }) preservada.",
      );
    } else {
      record(
        domain,
        "BLOCK",
        "fe-root-rem",
        "Defina --text-root: 100% em tokens.css ou html { font-size: 100%; } para consistência de rem.",
      );
    }
  } else {
    record(domain, "WARN", "fe-tokens-missing", `${cssSource.label}tokens.css não encontrado.`);
  }

  // 3.4 prefers-reduced-motion presente quando há animações/transições
  const allCss = cssFiles.map(readText).join("\n");
  const hasMotion = /@keyframes|\banimation\s*:|\btransition\s*:/.test(allCss);
  const hasReducedMotion = /prefers-reduced-motion\s*:\s*reduce/.test(allCss);
  if (hasMotion && !hasReducedMotion) {
    record(
      domain,
      "WARN",
      "fe-reduced-motion",
      "Animações/transições detectadas no CSS sem regra @media (prefers-reduced-motion: reduce).",
    );
  } else {
    record(domain, "PASS", "fe-reduced-motion", "Suporte a prefers-reduced-motion verificado.");
  }

  // 3.5 Sem importmap ou CDNs JS externas em templates PHP/JS
  const phpFiles = walkFiles(THEME_DIR, (f) => f.endsWith(".php"));
  const cdnHits = findLineMatches(
    [...phpFiles, ...jsSrcFiles],
    /type=["']importmap["']|https?:\/\/(?:cdn\.jsdelivr\.net|unpkg\.com|cdnjs\.cloudflare\.com|esm\.sh|code\.jquery\.com)/i,
  );
  if (cdnHits.length > 0) {
    record(
      domain,
      "BLOCK",
      "fe-no-cdn-importmap",
      `Dependência externa de CDN ou importmap detectada (${cdnHits.length})`,
      cdnHits,
    );
  } else {
    record(
      domain,
      "PASS",
      "fe-no-cdn-importmap",
      "Sem dependências de CDN JS ou importmap em runtime.",
    );
  }

  // 3.6 Bundle JS sincronizado (mtime de src/js/ vs assets/js/)
  if (jsSrcFiles.length > 0) {
    const builtJsDir = path.join(THEME_DIR, "assets", "js");
    const builtJsFiles = walkFiles(builtJsDir, (f) => f.endsWith(".js"));
    if (builtJsFiles.length === 0) {
      record(
        domain,
        "BLOCK",
        "fe-js-bundle-missing",
        "Há fontes em src/js/, mas nenhum bundle compilado em assets/js/. Execute npm run build:js.",
      );
    } else {
      const newestSrc = Math.max(...jsSrcFiles.map((f) => fs.statSync(f).mtimeMs));
      const newestBuilt = Math.max(...builtJsFiles.map((f) => fs.statSync(f).mtimeMs));
      if (newestSrc > newestBuilt + 1000) {
        record(
          domain,
          "BLOCK",
          "fe-js-bundle-stale",
          "src/js/ é mais recente que assets/js/. Execute npm run build:js antes de finalizar.",
        );
      } else {
        record(
          domain,
          "PASS",
          "fe-js-bundle-sync",
          "Bundles em assets/js/ sincronizados com src/js/.",
        );
      }
    }
  } else {
    record(domain, "PASS", "fe-js-no-src", "Sem arquivos em src/js/ (nada a compilar).");
  }

  // 3.7 CSS compilado sincronizado (mtime e cobertura de src/css/ vs assets/css/)
  if (cssSource.isSrc) {
    const builtCssDir = path.join(THEME_DIR, "assets", "css");
    const missingBuiltCss = cssSource.files
      .map((f) => path.basename(f))
      .filter((name) => !fs.existsSync(path.join(builtCssDir, name)));
    if (missingBuiltCss.length > 0) {
      record(
        domain,
        "BLOCK",
        "fe-css-bundle-missing",
        `CSS fonte em src/css/ sem correspondente compilado em assets/css/ (${missingBuiltCss.length}). Execute npm run build:css.`,
        missingBuiltCss.map((name) => `assets/css/${name}`),
      );
    } else {
      const builtCssFiles = cssSource.files.map((f) => path.join(builtCssDir, path.basename(f)));
      const newestSrc = Math.max(...cssSource.files.map((f) => fs.statSync(f).mtimeMs));
      const newestBuilt = Math.max(...builtCssFiles.map((f) => fs.statSync(f).mtimeMs));
      if (newestSrc > newestBuilt + 1000) {
        record(
          domain,
          "BLOCK",
          "fe-css-bundle-stale",
          "src/css/ é mais recente que assets/css/. Execute npm run build:css antes de finalizar.",
        );
      } else {
        record(
          domain,
          "PASS",
          "fe-css-bundle-sync",
          `CSS compilado em assets/css/ sincronizado com src/css/ (${builtCssFiles.length} arquivo(s)).`,
        );
      }
    }
  } else {
    record(domain, "PASS", "fe-css-no-src", "Sem fontes em src/css/ (usando assets/css/ direto).");
  }
}

// =============================================================================
// GATE 4 — ACESSIBILIDADE ESTÁTICA (WCAG 2.1/2.2 AA)
// =============================================================================
function runA11yGate() {
  const domain = "a11y";
  const templateFiles = walkFiles(
    THEME_DIR,
    (f) => f.endsWith(".php") && !rel(f).includes("/inc/"),
  );

  if (templateFiles.length === 0) {
    record(domain, "WARN", "a11y-no-templates", "Nenhum template PHP encontrado no tema.");
    return;
  }

  // 4.1 Imagens sem atributo alt
  const missingAlt = [];
  for (const file of templateFiles) {
    const content = readText(file);
    const imgRegex = /<img\b(?:<\?(?:php)?[\s\S]*?\?>|[^>])*>/gi;
    let match = imgRegex.exec(content);
    while (match !== null) {
      const tag = match[0];
      if (!/\balt\s*=/i.test(tag)) {
        const lineNum = content.slice(0, match.index).split(/\r?\n/).length;
        missingAlt.push(`${rel(file)}:${lineNum}: ${tag.slice(0, 120)}`);
      }
      match = imgRegex.exec(content);
    }
  }
  if (missingAlt.length > 0) {
    record(
      domain,
      "BLOCK",
      "a11y-img-alt",
      `Tags <img> sem atributo alt (${missingAlt.length})`,
      missingAlt,
    );
  } else {
    record(
      domain,
      "PASS",
      "a11y-img-alt",
      "Todas as tags <img> nos templates possuem atributo alt.",
    );
  }

  // 4.2 Links com target="_blank" sem rel="noopener noreferrer"
  const unsafeBlank = [];
  for (const file of templateFiles) {
    const content = readText(file);
    const linkRegex = /<a\b(?:<\?(?:php)?[\s\S]*?\?>|[^>])*>/gi;
    let match = linkRegex.exec(content);
    while (match !== null) {
      const tag = match[0];
      if (!/\btarget\s*=\s*["']_blank["']/i.test(tag)) {
        match = linkRegex.exec(content);
        continue;
      }
      const hasNoopener = /rel\s*=\s*["'][^"']*\bnoopener\b[^"']*["']/i.test(tag);
      if (!hasNoopener) {
        const lineNum = content.slice(0, match.index).split(/\r?\n/).length;
        unsafeBlank.push(`${rel(file)}:${lineNum}: ${tag.slice(0, 120)}`);
      }
      match = linkRegex.exec(content);
    }
  }
  if (unsafeBlank.length > 0) {
    record(
      domain,
      "BLOCK",
      "a11y-target-blank",
      `Links target="_blank" sem rel="noopener noreferrer" (${unsafeBlank.length})`,
      unsafeBlank,
    );
  } else {
    record(
      domain,
      "PASS",
      "a11y-target-blank",
      'Links target="_blank" protegidos com rel="noopener".',
    );
  }

  // 4.3 Landmarks e skip-link (quando header.php existe)
  const headerPath = path.join(THEME_DIR, "header.php");
  if (fs.existsSync(headerPath)) {
    const header = readText(headerPath);
    const hasSkipLink = /skip[-_]?link|href=["']#(?:main|conteudo|content)/i.test(header);
    const hasLang = /language_attributes\s*\(/i.test(header);
    if (!hasSkipLink) {
      record(
        domain,
        "WARN",
        "a11y-skip-link",
        "header.php não apresenta skip-link visível no foco (#main/#conteudo).",
      );
    } else {
      record(domain, "PASS", "a11y-skip-link", "Skip-link detectado em header.php.");
    }
    if (!hasLang) {
      record(
        domain,
        "BLOCK",
        "a11y-lang-attr",
        "header.php deve declarar language_attributes() na tag <html>.",
      );
    } else {
      record(
        domain,
        "PASS",
        "a11y-lang-attr",
        "Atributo lang via language_attributes() presente em header.php.",
      );
    }
  }

  // 4.4 Outline removido sem alternativa de foco (:focus-visible)
  const cssFiles = resolveCssSourceDir().files;
  const allCss = cssFiles.map(readText).join("\n");
  const removesOutline = /outline\s*:\s*(?:none|0)\b/.test(allCss);
  const hasFocusVisible = /:focus-visible\b/.test(allCss);
  if (removesOutline && !hasFocusVisible) {
    record(
      domain,
      "WARN",
      "a11y-focus-visible",
      "CSS remove outline sem definir estilos explícitos de :focus-visible.",
    );
  } else {
    record(
      domain,
      "PASS",
      "a11y-focus-visible",
      "Indicadores de foco (:focus-visible) verificados.",
    );
  }

  // 4.5 Gancho opcional: pa11y se instalado e --url informado
  if (TARGET_URL && commandExists("pa11y")) {
    const res = runCmd("pa11y", ["--standard", "WCAG2AA", TARGET_URL]);
    if (res.status === 0) {
      record(domain, "PASS", "a11y-pa11y", `pa11y (WCAG2AA) aprovado em ${TARGET_URL}.`);
    } else {
      const sample = (res.stdout || res.stderr || "").split(/\r?\n/).filter(Boolean).slice(0, 15);
      record(
        domain,
        "WARN",
        "a11y-pa11y",
        `pa11y encontrou apontamentos em ${TARGET_URL}.`,
        sample,
      );
    }
  }
}

// =============================================================================
// GATE 5 — PERFORMANCE, CACHE, ASSETS & SEO
// =============================================================================
function runPerfGate() {
  const domain = "perf";

  // 5.1 Integridade do cache nativo (.htaccess + inc/cache.php)
  const cachePhp = path.join(THEME_DIR, "inc", "cache.php");
  if (fs.existsSync(cachePhp)) {
    record(domain, "PASS", "perf-cache-php", "inc/cache.php presente (transients + ETag/304).");
  } else {
    record(domain, "WARN", "perf-cache-php", "inc/cache.php não encontrado no tema.");
  }

  const htaccessPath = path.join(ROOT, ".htaccess");
  if (fs.existsSync(htaccessPath)) {
    const ht = readText(htaccessPath);
    const hasCompression = /mod_brotli|mod_deflate/i.test(ht);
    const hasExpires = /mod_expires|Cache-Control/i.test(ht);
    if (!hasCompression || !hasExpires) {
      record(
        domain,
        "WARN",
        "perf-htaccess-cache",
        ".htaccess sem regras completas de compressão (Brotli/Gzip) ou cache (mod_expires/Cache-Control).",
      );
    } else {
      record(
        domain,
        "PASS",
        "perf-htaccess-cache",
        ".htaccess configurado com compressão e cache de assets.",
      );
    }
  }

  // 5.2 Budget de tamanho dos bundles JS e folhas CSS
  const oversizedAssets = [];
  const builtCssFiles = walkFiles(path.join(THEME_DIR, "assets", "css"), (f) => f.endsWith(".css"));
  const cssFiles = builtCssFiles.length > 0 ? builtCssFiles : resolveCssSourceDir().files;
  const jsFiles = walkFiles(path.join(THEME_DIR, "assets", "js"), (f) => f.endsWith(".js"));
  for (const file of cssFiles) {
    const kb = fs.statSync(file).size / 1024;
    if (kb > 150) {
      oversizedAssets.push(`${rel(file)} (${kb.toFixed(1)} KB > budget 150 KB)`);
    }
  }
  for (const file of jsFiles) {
    const kb = fs.statSync(file).size / 1024;
    if (kb > 200) {
      oversizedAssets.push(`${rel(file)} (${kb.toFixed(1)} KB > budget 200 KB)`);
    }
  }
  if (oversizedAssets.length > 0) {
    record(
      domain,
      "WARN",
      "perf-asset-budget",
      `Assets acima do budget recomendado (${oversizedAssets.length})`,
      oversizedAssets,
    );
  } else {
    record(
      domain,
      "PASS",
      "perf-asset-budget",
      "Tamanho de CSS e JS dentro dos budgets recomendados.",
    );
  }

  // 5.3 Imagens grandes sem otimização dentro de assets/ (> 500 KB)
  const imageFiles = walkFiles(path.join(THEME_DIR, "assets"), (f) =>
    /\.(png|jpe?g|webp|avif)$/i.test(f),
  );
  const heavyImages = imageFiles
    .filter((f) => fs.statSync(f).size > 500 * 1024)
    .map((f) => `${rel(f)} (${(fs.statSync(f).size / 1024).toFixed(0)} KB > 500 KB)`);
  if (heavyImages.length > 0) {
    record(
      domain,
      "WARN",
      "perf-heavy-images",
      `Imagens pesadas (>500 KB) em assets/ (${heavyImages.length})`,
      heavyImages,
    );
  } else {
    record(domain, "PASS", "perf-heavy-images", "Nenhuma imagem acima de 500 KB em assets/.");
  }

  // 5.4 Enfileiramento com filemtime em inc/assets.php
  const assetsPhp = path.join(THEME_DIR, "inc", "assets.php");
  if (fs.existsSync(assetsPhp)) {
    const content = readText(assetsPhp);
    if (/filemtime\s*\(/.test(content)) {
      record(
        domain,
        "PASS",
        "perf-asset-versioning",
        "inc/assets.php utiliza filemtime() para cache-busting.",
      );
    } else {
      record(
        domain,
        "WARN",
        "perf-asset-versioning",
        "inc/assets.php não referencia filemtime() para cache-busting.",
      );
    }
  }

  // 5.5 Assets de marca/SEO essenciais (quando em projeto final)
  const expectedBrandAssets = [
    path.join(THEME_DIR, "assets", "icons", "favicon.svg"),
    path.join(THEME_DIR, "assets", "icons", "site.webmanifest"),
    path.join(THEME_DIR, "assets", "brand", "og-image.jpg"),
    path.join(THEME_DIR, "screenshot.png"),
  ];
  const missingBrand = expectedBrandAssets.filter((f) => !fs.existsSync(f)).map(rel);
  if (missingBrand.length > 0) {
    record(
      domain,
      "WARN",
      "perf-seo-assets",
      `Assets de marca/SEO pendentes (Passo 6 do INIT.md) (${missingBrand.length})`,
      missingBrand,
    );
  } else {
    record(
      domain,
      "PASS",
      "perf-seo-assets",
      "Favicons, manifest, og-image.jpg e screenshot.png presentes.",
    );
  }

  // 5.6 Gancho opcional: Lighthouse CLI se instalado e --url informado
  if (TARGET_URL && commandExists("lighthouse")) {
    try {
      const out = execFileSync(
        "lighthouse",
        [
          TARGET_URL,
          "--output=json",
          "--quiet",
          "--chrome-flags=--headless=new --no-sandbox",
          "--only-categories=performance,accessibility,best-practices,seo",
        ],
        { encoding: "utf8", maxBuffer: 20 * 1024 * 1024 },
      );
      const report = JSON.parse(out);
      const scores = Object.entries(report.categories || {}).map(
        ([k, v]) => `${k}: ${Math.round((v.score || 0) * 100)}`,
      );
      const below90 = Object.entries(report.categories || {}).filter(
        ([, v]) => (v.score || 0) < 0.9,
      );
      record(
        domain,
        below90.length > 0 ? "WARN" : "PASS",
        "perf-lighthouse",
        `Lighthouse (${TARGET_URL}) → ${scores.join(" · ")}`,
      );
    } catch (err) {
      record(
        domain,
        "WARN",
        "perf-lighthouse-err",
        `Lighthouse falhou em ${TARGET_URL}: ${err.message}`,
      );
    }
  }
}

// =============================================================================
// EXECUÇÃO E RELATÓRIO
// =============================================================================
if (!fs.existsSync(THEME_DIR)) {
  record("wp", "BLOCK", "theme-dir-missing", `Diretório do tema não encontrado: ${rel(THEME_DIR)}`);
} else {
  const runners = {
    security: runSecurityGate,
    wp: runWpGate,
    frontend: runFrontendGate,
    a11y: runA11yGate,
    perf: runPerfGate,
  };
  for (const domain of DOMAINS) {
    runners[domain]();
  }
}

const blocks = findings.filter((f) => f.status === "BLOCK");
const warns = findings.filter((f) => f.status === "WARN");
const passes = findings.filter((f) => f.status === "PASS");
const failed = blocks.length > 0 || (STRICT_MODE && warns.length > 0);
const overall =
  blocks.length > 0 ? "BLOCK" : warns.length > 0 ? (STRICT_MODE ? "BLOCK" : "WARN") : "PASS";

if (JSON_MODE) {
  console.log(
    JSON.stringify(
      {
        overall,
        strict: STRICT_MODE,
        domains: DOMAINS,
        summary: { pass: passes.length, warn: warns.length, block: blocks.length },
        findings,
      },
      null,
      2,
    ),
  );
} else {
  console.log(`\n=== Quality Gates · {{CLIENT_NAME}} (${DOMAINS.join(", ")}) ===\n`);
  for (const item of findings) {
    const badge = item.status === "PASS" ? "[PASS]" : item.status === "WARN" ? "[WARN]" : "[BLOCK]";
    console.log(`${badge} (${item.domain}/${item.id}) ${item.message}`);
    for (const detail of item.details || []) {
      console.log(`       - ${detail}`);
    }
  }
  console.log(
    `\nResumo: ${passes.length} PASS · ${warns.length} WARN · ${blocks.length} BLOCK → Veredito: ${overall}\n`,
  );
}

process.exit(failed ? 1 : 0);
