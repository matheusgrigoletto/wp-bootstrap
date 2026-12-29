#!/usr/bin/env node
/**
 * Guardrail Hook compartilhado entre Antigravity (.agents/hooks.json)
 * e Claude Code (.claude/settings.json).
 *
 * Política (bloqueio duro em violações invioláveis):
 * 1. BLOQUEIA edição direta em wp-admin/, wp-includes/, wp-content/plugins/
 *    e bundles compilados em wp-content/themes/{{THEME_SLUG}}/assets/js/ e assets/css/.
 * 2. EXIGE confirmação explícita (force_ask / ask) para git commit e git push.
 * 3. BLOQUEIA git add de arquivos sensíveis/ignorados (wp-config.php, .env, .sql, .zip, uploads, backups).
 * 4. BLOQUEIA comandos de escrita/remoção direta em core ou plugins de terceiros.
 *
 * Uso:
 *   node scripts/gates/guardrail-hook.mjs --agent=antigravity
 *   node scripts/gates/guardrail-hook.mjs --agent=claude
 */

import path from "node:path";

const THEME_JS_BUNDLE_PREFIX = "wp-content/themes/{{THEME_SLUG}}/assets/js/";
const THEME_CSS_BUNDLE_PREFIX = "wp-content/themes/{{THEME_SLUG}}/assets/css/";
const PROTECTED_DIRS = ["wp-admin/", "wp-includes/", "wp-content/plugins/"];

const AGENT_ARG = process.argv.find((arg) => arg.startsWith("--agent="));
const AGENT = AGENT_ARG ? AGENT_ARG.split("=")[1] : "auto";

function readStdin() {
  return new Promise((resolve) => {
    let data = "";
    process.stdin.setEncoding("utf8");
    process.stdin.on("data", (chunk) => {
      data += chunk;
    });
    process.stdin.on("end", () => resolve(data));
    process.stdin.on("error", () => resolve(""));
  });
}

function detectAgent(payload) {
  if (AGENT === "antigravity" || AGENT === "claude") {
    return AGENT;
  }
  if (payload && ("toolCall" in payload || "hookEventName" in payload)) {
    return "antigravity";
  }
  return "claude";
}

function emitResponse(agent, decision, reason = "") {
  if (agent === "antigravity") {
    if (decision === "allow") {
      process.stdout.write(`${JSON.stringify({ decision: "allow" })}\n`);
      return;
    }
    const agyDecision = decision === "ask" ? "force_ask" : "deny";
    process.stdout.write(`${JSON.stringify({ decision: agyDecision, reason })}\n`);
    return;
  }

  // Claude Code PreToolUse contract
  if (decision === "allow") {
    process.stdout.write("{}\n");
    return;
  }
  const claudeDecision = decision === "ask" ? "ask" : "deny";
  process.stdout.write(
    `${JSON.stringify({
      hookSpecificOutput: {
        hookEventName: "PreToolUse",
        permissionDecision: claudeDecision,
        permissionDecisionReason: reason,
      },
    })}\n`,
  );
}

function normalizeRelPath(filePath, cwd) {
  if (!filePath || typeof filePath !== "string") {
    return "";
  }
  const resolved = path.isAbsolute(filePath)
    ? path.normalize(filePath)
    : path.resolve(cwd || process.cwd(), filePath);
  const base = path.normalize(cwd || process.cwd());
  const rel = path.relative(base, resolved).split(path.sep).join("/");
  return rel.replace(/^\.\//, "");
}

function checkFileEdit(filePath, cwd) {
  const rel = normalizeRelPath(filePath, cwd);
  if (!rel) {
    return { decision: "allow" };
  }

  for (const dir of PROTECTED_DIRS) {
    if (rel === dir.slice(0, -1) || rel.startsWith(dir)) {
      return {
        decision: "deny",
        reason: `Regra inviolável: nunca editar core do WordPress ou plugins de terceiros (${rel}). Toda personalização deve viver em wp-content/themes/{{THEME_SLUG}}/ via hooks.`,
      };
    }
  }

  if (rel.startsWith(THEME_JS_BUNDLE_PREFIX) && /\.(js|mjs|cjs|map)$/i.test(rel)) {
    return {
      decision: "deny",
      reason: `Não editar bundles gerados diretamente (${rel}). Edite os fontes em wp-content/themes/{{THEME_SLUG}}/src/js/ e execute npm run build:js.`,
    };
  }

  if (rel.startsWith(THEME_CSS_BUNDLE_PREFIX) && /\.(css|map)$/i.test(rel)) {
    return {
      decision: "deny",
      reason: `Não editar CSS minificado gerado diretamente (${rel}). Edite os fontes em wp-content/themes/{{THEME_SLUG}}/src/css/ e execute npm run build:css.`,
    };
  }

  return { decision: "allow" };
}

function checkShellCommand(command) {
  if (!command || typeof command !== "string") {
    return { decision: "allow" };
  }

  const trimmed = command.trim();

  // 1. Exigir confirmação explícita para git commit / git push
  if (/(?:^|[;&|]\s*|&&\s*)git\s+(?:-[A-Za-z0-9=_-]+\s+)*(commit|push)\b/.test(trimmed)) {
    return {
      decision: "ask",
      reason:
        "Regra inviolável: git commit e git push só podem ser executados com solicitação/aprovação explícita do usuário (Conventional Commits em pt-BR).",
    };
  }

  // 2. Bloquear git add explícito de segredos, uploads ou backups
  if (/(?:^|[;&|]\s*|&&\s*)git\s+add\b/.test(trimmed)) {
    const forbiddenAdd =
      /\b(wp-config\.php|wp-config-local\.php|\.env(?!\.example)\b|wp-content\/uploads|wp-snapshots|backups-dup|duplicator-backups|[^\s]+\.(?:sql|zip|tar\.gz))\b/i;
    if (forbiddenAdd.test(trimmed)) {
      return {
        decision: "deny",
        reason:
          "Segurança: tentativa de adicionar arquivo sensível/ignorado ao Git (wp-config.php, .env, .sql, .zip, uploads ou backup). Remova esse arquivo do comando git add.",
      };
    }
  }

  // 3. Bloquear mutações diretas em core/plugins (permitindo wp-cli e leitura)
  const isWpCli = /(?:^|[;&|]\s*|&&\s*)(?:\S*\/)?(?:php\s+\S*\/)?wp\s+/.test(trimmed);
  const mutatesFiles =
    /\b(rm|mv|cp|sed\s+-i|perl\s+-[a-z]*i|tee|truncate)\b|[^2]>\s*["']?(?:\.\/)?(wp-admin|wp-includes|wp-content\/plugins)\b/.test(
      trimmed,
    );
  const targetsProtected = /(?:^|[\s"'/=])(wp-admin|wp-includes|wp-content\/plugins)(?:\/|\b)/.test(
    trimmed,
  );

  if (!isWpCli && mutatesFiles && targetsProtected) {
    return {
      decision: "deny",
      reason:
        "Regra inviolável: bloqueada alteração direta via shell em wp-admin/, wp-includes/ ou wp-content/plugins/. Use WP-CLI oficial quando aplicável ou personalize via hooks no tema.",
    };
  }

  return { decision: "allow" };
}

async function main() {
  const raw = await readStdin();
  let payload = {};
  try {
    payload = raw.trim() ? JSON.parse(raw) : {};
  } catch {
    emitResponse(AGENT === "antigravity" ? "antigravity" : "claude", "allow");
    return;
  }

  const agent = detectAgent(payload);
  const cwd = payload.cwd || process.cwd();

  const toolName =
    agent === "antigravity" ? payload?.toolCall?.name || "" : payload?.tool_name || "";
  const toolArgs =
    agent === "antigravity" ? payload?.toolCall?.args || {} : payload?.tool_input || {};

  let verdict = { decision: "allow" };

  if (toolName === "run_command" || toolName === "Bash") {
    const cmd = toolArgs.CommandLine || toolArgs.command || "";
    verdict = checkShellCommand(cmd);
  } else if (
    toolName === "edit_file" ||
    toolName === "write_file" ||
    toolName === "Edit" ||
    toolName === "Write" ||
    toolName === "MultiEdit"
  ) {
    const targetPath = toolArgs.Path || toolArgs.file_path || "";
    verdict = checkFileEdit(targetPath, cwd);
  }

  emitResponse(agent, verdict.decision, verdict.reason || "");
}

main().catch(() => {
  emitResponse(AGENT === "antigravity" ? "antigravity" : "claude", "allow");
});
