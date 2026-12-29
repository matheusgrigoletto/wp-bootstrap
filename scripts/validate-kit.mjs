#!/usr/bin/env node
/**
 * Validador automatizado do próprio repositório wp-bootstrap.
 *
 * Verifica:
 * 1. Consistência de todos os {{PLACEHOLDERS}} em templates/ (somente os 13 oficiais).
 * 2. Sintaxe JSON de todos os arquivos .json e biome.json.tmpl (após substituição dummy).
 * 3. Sintaxe JS (node --check) de todos os .mjs em scripts/ e templates/repo/scripts/.
 * 4. Sintaxe PHP (php -l) de todos os .php em templates/ (após substituição dummy).
 * 5. Frontmatter YAML obrigatório em skills (SKILL.md), comandos (.claude/commands) e agentes (.claude/agents).
 * 6. Smoke test end-to-end em diretório temporário:
 *    - Renderiza templates/repo/ + templates/theme/ com valores dummy
 *    - Executa run-gates.mjs --json e confirma 0 BLOCKs (zero falsos positivos)
 *    - Testa guardrail-hook.mjs em modo antigravity e claude (deny / ask / allow)
 */

import { spawnSync } from "node:child_process";
import fs from "node:fs";
import os from "node:os";
import path from "node:path";

const ROOT = process.cwd();

const DUMMY_VALUES = {
  CLIENT_NAME: "Athena Quality Advisory",
  THEME_NAME: "Athena Quality",
  THEME_SLUG: "athena-quality",
  PHP_PREFIX: "athena_wp",
  CONST_PREFIX: "ATHENA",
  PROD_DOMAIN: "serathena.com.br",
  LOCAL_URL: "https://local.serathena.com.br",
  LOCAL_DB: "ape_serathena",
  CONTACT_EMAIL: "contato@serathena.com.br",
  THEME_COLOR: "#23231A",
  ADMIN_FONT: "Plus Jakarta Sans",
  AGENCY_NAME: "apêbrands",
  AGENCY_URL: "https://apebrands.com.br/",
};

const ALLOWED_PLACEHOLDERS = new Set(Object.keys(DUMMY_VALUES));

let failures = 0;
let checks = 0;

function pass(label, msg) {
  checks += 1;
  console.log(`[PASS] (${label}) ${msg}`);
}

function fail(label, msg, details = []) {
  checks += 1;
  failures += 1;
  console.error(`[FAIL] (${label}) ${msg}`);
  for (const d of details) {
    console.error(`       - ${d}`);
  }
}

function walk(dir, predicate, out = []) {
  if (!fs.existsSync(dir)) return out;
  for (const entry of fs.readdirSync(dir, { withFileTypes: true })) {
    if (entry.name === ".git" || entry.name === "node_modules") continue;
    const full = path.join(dir, entry.name);
    if (entry.isDirectory()) {
      walk(full, predicate, out);
    } else if (predicate(full)) {
      out.push(full);
    }
  }
  return out;
}

function rel(p) {
  return path.relative(ROOT, p).split(path.sep).join("/");
}

function renderPlaceholders(text) {
  return text.replace(/\{\{([A-Z0-9_]+)\}\}/g, (full, key) =>
    key in DUMMY_VALUES ? DUMMY_VALUES[key] : full,
  );
}

function copyRenderedTree(srcDir, dstDir) {
  fs.mkdirSync(dstDir, { recursive: true });
  for (const entry of fs.readdirSync(srcDir, { withFileTypes: true })) {
    const src = path.join(srcDir, entry.name);
    const targetName = entry.name === "biome.json.tmpl" ? "biome.json" : entry.name;
    const dst = path.join(dstDir, targetName);
    if (entry.isDirectory()) {
      copyRenderedTree(src, dst);
    } else if (/\.(woff2|png|jpe?g|ico|webp|avif)$/i.test(entry.name)) {
      fs.copyFileSync(src, dst);
    } else {
      fs.writeFileSync(dst, renderPlaceholders(fs.readFileSync(src, "utf8")), "utf8");
    }
  }
}

function parseFrontmatter(content) {
  const match = content.match(/^---\r?\n([\s\S]*?)\r?\n---/);
  if (!match) return null;
  const block = match[1];
  return {
    hasName: /^name:\s*\S+/m.test(block),
    hasDescription: /^description:\s*\S+/m.test(block),
  };
}

// 1. Placeholders oficiais
const textTemplates = walk(
  path.join(ROOT, "templates"),
  (f) => !/\.(woff2|png|jpe?g|ico|webp|avif)$/i.test(f),
);
const unknownPlaceholders = [];
for (const file of textTemplates) {
  const content = fs.readFileSync(file, "utf8");
  const matches = content.matchAll(/\{\{([A-Z0-9_]+)\}\}/g);
  for (const m of matches) {
    if (!ALLOWED_PLACEHOLDERS.has(m[1])) {
      unknownPlaceholders.push(`${rel(file)}: {{${m[1]}}}`);
    }
  }
}
if (unknownPlaceholders.length > 0) {
  fail(
    "placeholders",
    "Placeholders não documentados encontrados em templates/",
    unknownPlaceholders,
  );
} else {
  pass(
    "placeholders",
    `Todos os placeholders em ${textTemplates.length} arquivos pertencem aos ${ALLOWED_PLACEHOLDERS.size} oficiais.`,
  );
}

// 2. JSON válido (.json e .tmpl)
const jsonFiles = walk(ROOT, (f) => f.endsWith(".json") || f.endsWith("biome.json.tmpl"));
const badJson = [];
for (const file of jsonFiles) {
  try {
    JSON.parse(renderPlaceholders(fs.readFileSync(file, "utf8")));
  } catch (err) {
    badJson.push(`${rel(file)}: ${err.message}`);
  }
}
if (badJson.length > 0) {
  fail("json", "Arquivos JSON inválidos", badJson);
} else {
  pass("json", `${jsonFiles.length} arquivos JSON/tmpl validados com sucesso.`);
}

// 3. Sintaxe JS (node --check)
const mjsFiles = walk(ROOT, (f) => f.endsWith(".mjs"));
const badJs = [];
for (const file of mjsFiles) {
  const res = spawnSync(process.execPath, ["--check", file], { encoding: "utf8" });
  if (res.status !== 0) {
    badJs.push(`${rel(file)}: ${(res.stderr || res.stdout).trim()}`);
  }
}
if (badJs.length > 0) {
  fail("js-syntax", "Erros de sintaxe em scripts .mjs", badJs);
} else {
  pass("js-syntax", `${mjsFiles.length} scripts .mjs passaram em node --check.`);
}

// 4. Frontmatter de Skills, Comandos e Agentes
const skillFiles = walk(ROOT, (f) => path.basename(f) === "SKILL.md");
const agentFiles = walk(ROOT, (f) => rel(f).includes(".claude/agents/") && f.endsWith(".md"));
const commandFiles = walk(ROOT, (f) => rel(f).includes(".claude/commands/") && f.endsWith(".md"));

const badFrontmatter = [];
for (const file of [...skillFiles, ...agentFiles]) {
  const fm = parseFrontmatter(fs.readFileSync(file, "utf8"));
  if (!fm || !fm.hasName || !fm.hasDescription) {
    badFrontmatter.push(`${rel(file)}: exige frontmatter YAML com 'name' e 'description'`);
  }
}
for (const file of commandFiles) {
  const fm = parseFrontmatter(fs.readFileSync(file, "utf8"));
  if (!fm || !fm.hasDescription) {
    badFrontmatter.push(`${rel(file)}: exige frontmatter YAML com 'description'`);
  }
}
if (badFrontmatter.length > 0) {
  fail("frontmatter", "Frontmatter inválido em skills/agentes/comandos", badFrontmatter);
} else {
  pass(
    "frontmatter",
    `${skillFiles.length} skills, ${agentFiles.length} agentes e ${commandFiles.length} comandos com frontmatter válido.`,
  );
}

// 5 & 6. Renderização temporária + php -l + smoke test de run-gates.mjs e guardrail-hook.mjs
const tmpRoot = fs.mkdtempSync(path.join(os.tmpdir(), "wp-bootstrap-validate-"));
try {
  copyRenderedTree(path.join(ROOT, "templates", "repo"), tmpRoot);
  const renderedThemeDir = path.join(tmpRoot, "wp-content", "themes", DUMMY_VALUES.THEME_SLUG);
  copyRenderedTree(path.join(ROOT, "templates", "theme"), renderedThemeDir);
  const renderedScriptsDir = path.join(tmpRoot, "_wp_scripts");
  copyRenderedTree(path.join(ROOT, "templates", "scripts"), renderedScriptsDir);

  // 5. php -l em todos os PHP renderizados
  const hasPhp = spawnSync("which", ["php"], { encoding: "utf8" }).status === 0;
  if (hasPhp) {
    const phpFiles = walk(tmpRoot, (f) => f.endsWith(".php"));
    const badPhp = [];
    for (const file of phpFiles) {
      const res = spawnSync("php", ["-l", file], { encoding: "utf8" });
      if (res.status !== 0) {
        badPhp.push(`${path.relative(tmpRoot, file)}: ${(res.stderr || res.stdout).trim()}`);
      }
    }
    if (badPhp.length > 0) {
      fail("php-lint", "Erros de sintaxe PHP nos templates renderizados", badPhp);
    } else {
      pass("php-lint", `${phpFiles.length} templates PHP validados com php -l.`);
    }
  } else {
    pass("php-lint", "PHP indisponível neste ambiente — checagem ignorada.");
  }

  // 6a. Smoke test run-gates.mjs --json (detecta fe-css-bundle-missing sem build e aprova após build)
  const preBuildGateRes = spawnSync(process.execPath, ["scripts/gates/run-gates.mjs", "frontend", "--json"], {
    cwd: tmpRoot,
    encoding: "utf8",
  });
  let preBuildReport = null;
  try {
    preBuildReport = JSON.parse(preBuildGateRes.stdout || "{}");
  } catch {
    preBuildReport = null;
  }
  const detectedMissingCss = (preBuildReport?.findings || []).some(
    (f) => f.id === "fe-css-bundle-missing" && f.status === "BLOCK",
  );
  if (!detectedMissingCss) {
    fail(
      "smoke-gates-css-sync",
      "run-gates.mjs não bloqueou quando src/css/ não tinha assets/css/ compilado",
      [preBuildGateRes.stdout, preBuildGateRes.stderr],
    );
  } else {
    pass(
      "smoke-gates-css-sync",
      "Gate fe-css-bundle-missing bloqueou corretamente antes do build CSS.",
    );
  }

  // Simula build CSS (src/css/*.css → assets/css/) para validar o estado pronto de entrega
  const renderedSrcCssDir = path.join(renderedThemeDir, "src", "css");
  const renderedBuiltCssDir = path.join(renderedThemeDir, "assets", "css");
  fs.mkdirSync(renderedBuiltCssDir, { recursive: true });
  for (const cssFile of fs.readdirSync(renderedSrcCssDir)) {
    if (cssFile.endsWith(".css")) {
      fs.copyFileSync(
        path.join(renderedSrcCssDir, cssFile),
        path.join(renderedBuiltCssDir, cssFile),
      );
    }
  }

  const gateRes = spawnSync(process.execPath, ["scripts/gates/run-gates.mjs", "--json"], {
    cwd: tmpRoot,
    encoding: "utf8",
  });
  let gateReport = null;
  try {
    gateReport = JSON.parse(gateRes.stdout || "{}");
  } catch {
    gateReport = null;
  }
  if (!gateReport || !gateReport.summary) {
    fail("smoke-gates", "run-gates.mjs --json não retornou JSON válido", [
      gateRes.stdout,
      gateRes.stderr,
    ]);
  } else if (gateReport.summary.block > 0) {
    const blocks = (gateReport.findings || [])
      .filter((f) => f.status === "BLOCK")
      .map((f) => `${f.domain}/${f.id}: ${f.message}${f.details?.length ? ` (${f.details.slice(0, 5).join(" | ")})` : ""}`);
    fail(
      "smoke-gates",
      `Templates limpos geraram ${gateReport.summary.block} BLOCK(s) em run-gates.mjs`,
      blocks,
    );
  } else {
    pass(
      "smoke-gates",
      `run-gates.mjs aprovado no projeto renderizado (${gateReport.summary.pass} PASS · ${gateReport.summary.warn} WARN · 0 BLOCK).`,
    );
  }

  // 6b. Smoke test guardrail-hook.mjs (Antigravity + Claude Code)
  const hookScript = path.join(tmpRoot, "scripts", "gates", "guardrail-hook.mjs");
  const testCases = [
    {
      name: "antigravity deny wp-admin edit",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: {
          name: "edit_file",
          args: { Path: path.join(tmpRoot, "wp-admin", "index.php") },
        },
      },
      expect: (out) => out.decision === "deny",
    },
    {
      name: "antigravity deny bundle edit",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: {
          name: "write_file",
          args: { Path: path.join(renderedThemeDir, "assets", "js", "ui.js") },
        },
      },
      expect: (out) => out.decision === "deny",
    },
    {
      name: "antigravity allow src/js edit",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: {
          name: "edit_file",
          args: { Path: path.join(renderedThemeDir, "src", "js", "ui.js") },
        },
      },
      expect: (out) => out.decision === "allow",
    },
    {
      name: "antigravity deny css bundle edit",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: {
          name: "edit_file",
          args: { Path: path.join(renderedThemeDir, "assets", "css", "admin.css") },
        },
      },
      expect: (out) => out.decision === "deny",
    },
    {
      name: "antigravity allow src/css edit",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: {
          name: "edit_file",
          args: { Path: path.join(renderedThemeDir, "src", "css", "admin.css") },
        },
      },
      expect: (out) => out.decision === "allow",
    },
    {
      name: "antigravity force_ask git commit",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: { name: "run_command", args: { CommandLine: 'git commit -m "feat: teste"' } },
      },
      expect: (out) => out.decision === "force_ask",
    },
    {
      name: "antigravity deny git add wp-config.php",
      agent: "antigravity",
      input: {
        hookEventName: "PreToolUse",
        cwd: tmpRoot,
        toolCall: { name: "run_command", args: { CommandLine: "git add wp-config.php" } },
      },
      expect: (out) => out.decision === "deny",
    },
    {
      name: "claude deny plugin edit",
      agent: "claude",
      input: {
        hook_event_name: "PreToolUse",
        cwd: tmpRoot,
        tool_name: "Edit",
        tool_input: { file_path: path.join(tmpRoot, "wp-content", "plugins", "cmb2", "init.php") },
      },
      expect: (out) => out?.hookSpecificOutput?.permissionDecision === "deny",
    },
    {
      name: "claude deny css bundle edit",
      agent: "claude",
      input: {
        hook_event_name: "PreToolUse",
        cwd: tmpRoot,
        tool_name: "Edit",
        tool_input: { file_path: path.join(renderedThemeDir, "assets", "css", "tokens.css") },
      },
      expect: (out) => out?.hookSpecificOutput?.permissionDecision === "deny",
    },
    {
      name: "claude ask git push",
      agent: "claude",
      input: {
        hook_event_name: "PreToolUse",
        cwd: tmpRoot,
        tool_name: "Bash",
        tool_input: { command: "git push origin main" },
      },
      expect: (out) => out?.hookSpecificOutput?.permissionDecision === "ask",
    },
    {
      name: "claude allow npm run gates",
      agent: "claude",
      input: {
        hook_event_name: "PreToolUse",
        cwd: tmpRoot,
        tool_name: "Bash",
        tool_input: { command: "npm run gates" },
      },
      expect: (out) => Object.keys(out).length === 0,
    },
  ];

  const hookErrors = [];
  for (const tc of testCases) {
    const res = spawnSync(process.execPath, [hookScript, `--agent=${tc.agent}`], {
      cwd: tmpRoot,
      input: JSON.stringify(tc.input),
      encoding: "utf8",
    });
    try {
      const parsed = JSON.parse(res.stdout || "{}");
      if (!tc.expect(parsed)) {
        hookErrors.push(`${tc.name}: saída inesperada ${res.stdout.trim()}`);
      }
    } catch (err) {
      hookErrors.push(`${tc.name}: JSON inválido (${err.message})`);
    }
  }
  if (hookErrors.length > 0) {
    fail("smoke-hooks", "Falhas nos testes do guardrail-hook.mjs", hookErrors);
  } else {
    pass(
      "smoke-hooks",
      `${testCases.length}/${testCases.length} cenários do guardrail-hook (Antigravity + Claude Code) aprovados.`,
    );
  }

  // 6c. Smoke test do kit-guardrail-hook.mjs do próprio wp-bootstrap
  const kitHookScript = path.join(ROOT, "scripts", "kit-guardrail-hook.mjs");
  const kitResAgy = spawnSync(process.execPath, [kitHookScript, "--agent=antigravity"], {
    cwd: ROOT,
    input: JSON.stringify({
      hookEventName: "PreToolUse",
      toolCall: { name: "run_command", args: { CommandLine: 'git commit -m "chore: test"' } },
    }),
    encoding: "utf8",
  });
  const kitResClaude = spawnSync(process.execPath, [kitHookScript, "--agent=claude"], {
    cwd: ROOT,
    input: JSON.stringify({
      hook_event_name: "PreToolUse",
      tool_name: "Bash",
      tool_input: { command: "git push origin main" },
    }),
    encoding: "utf8",
  });
  const kitAgyOut = JSON.parse(kitResAgy.stdout || "{}");
  const kitClaudeOut = JSON.parse(kitResClaude.stdout || "{}");
  if (
    kitAgyOut.decision === "force_ask" &&
    kitClaudeOut?.hookSpecificOutput?.permissionDecision === "ask"
  ) {
    pass("smoke-kit-hook", "kit-guardrail-hook.mjs aprovado para Antigravity e Claude Code.");
  } else {
    fail("smoke-kit-hook", "Saída inesperada do kit-guardrail-hook.mjs", [
      kitResAgy.stdout.trim(),
      kitResClaude.stdout.trim(),
    ]);
  }
} finally {
  fs.rmSync(tmpRoot, { recursive: true, force: true });
}

console.log(
  `\nResumo da validação do wp-bootstrap: ${checks - failures}/${checks} checks aprovados (${failures} falha(s)).`,
);
process.exit(failures > 0 ? 1 : 0);
