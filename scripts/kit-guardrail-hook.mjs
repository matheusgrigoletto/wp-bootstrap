#!/usr/bin/env node
/**
 * Guardrail Hook do próprio repositório wp-bootstrap (Antigravity e Claude Code).
 * Garante que git commit / git push nunca ocorram sem aprovação explícita.
 */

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
  return payload && ("toolCall" in payload || "hookEventName" in payload)
    ? "antigravity"
    : "claude";
}

function emit(agent, decision, reason = "") {
  if (agent === "antigravity") {
    const out = decision === "allow" ? { decision: "allow" } : { decision: "force_ask", reason };
    process.stdout.write(`${JSON.stringify(out)}\n`);
    return;
  }
  if (decision === "allow") {
    process.stdout.write("{}\n");
    return;
  }
  process.stdout.write(
    `${JSON.stringify({
      hookSpecificOutput: {
        hookEventName: "PreToolUse",
        permissionDecision: "ask",
        permissionDecisionReason: reason,
      },
    })}\n`,
  );
}

async function main() {
  const raw = await readStdin();
  let payload = {};
  try {
    payload = raw.trim() ? JSON.parse(raw) : {};
  } catch {
    emit(AGENT === "antigravity" ? "antigravity" : "claude", "allow");
    return;
  }

  const agent = detectAgent(payload);
  const toolName =
    agent === "antigravity" ? payload?.toolCall?.name || "" : payload?.tool_name || "";
  const toolArgs =
    agent === "antigravity" ? payload?.toolCall?.args || {} : payload?.tool_input || {};

  if (toolName === "run_command" || toolName === "Bash") {
    const cmd = (toolArgs.CommandLine || toolArgs.command || "").trim();
    if (/(?:^|[;&|]\s*|&&\s*)git\s+(?:-[A-Za-z0-9=_-]+\s+)*(commit|push)\b/.test(cmd)) {
      emit(
        agent,
        "ask",
        "Regra inviolável do wp-bootstrap: git commit e git push exigem aprovação explícita do usuário (Conventional Commits em pt-BR).",
      );
      return;
    }
  }

  emit(agent, "allow");
}

main().catch(() => emit(AGENT === "antigravity" ? "antigravity" : "claude", "allow"));
