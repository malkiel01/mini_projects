#!/bin/bash
# ספרייה משותפת ל-hooks של מבנה הסוכנים. נטענת ב-source.
# זיהוי התפקיד לפי התיקייה שהצ'אט עובד בה — לא לפי מה שהצ'אט מצהיר.
#   deploy   — התיקייה שב-~/.claude/mini_projects-agents/deploy-path (או ~/projects/mini_projects-deploy)
#   planning — ~/projects/mini_projects (לא בתוך .claude/worktrees)
#   instance — כל השאר (worktrees של מופעים ואבות)
set -o pipefail
AUDIT_LOG="${HOME}/.claude/mini_projects-audit.log"
INPUT="$(cat)"
CWD="$(printf '%s' "$INPUT" | jq -r '.cwd // empty')"
TOOL="$(printf '%s' "$INPUT" | jq -r '.tool_name // empty')"
CMD="$(printf '%s' "$INPUT" | jq -r '.tool_input.command // empty')"
FPATH="$(printf '%s' "$INPUT" | jq -r '.tool_input.file_path // .tool_input.path // .tool_input.notebook_path // empty')"
[ -n "$CWD" ] || CWD="$PWD"

# תיקיית הפריסה נקבעת בקובץ מחוץ לגיט, שרק צ'אט התכנון כותב (guard-config חוסם את השאר).
DEPLOY_PATH_FILE="${HOME}/.claude/mini_projects-agents/deploy-path"
DEPLOY_DIR=""
[ -f "$DEPLOY_PATH_FILE" ] && DEPLOY_DIR="$(head -1 "$DEPLOY_PATH_FILE")"

role_of() {
  local d="$1" root="${HOME}/projects/mini_projects"
  if [ -n "$DEPLOY_DIR" ]; then
    case "$d" in "$DEPLOY_DIR"|"$DEPLOY_DIR/"*) echo deploy; return ;; esac
  fi
  case "$d" in
    "${root}-deploy"|"${root}-deploy/"*) echo deploy ;;
    "${root}/.claude/worktrees/"*)       echo instance ;;
    "${root}"|"${root}/"*)               echo planning ;;
    *)                                   echo instance ;;
  esac
}
ROLE="$(role_of "$CWD")"

audit() { # $1 = נחסם/בוצע, $2 = פירוט
  printf '%s\t%s\t%s\t%s\t%s\t%s\n' "$(date '+%F %T')" "$ROLE" "$CWD" "$TOOL" "$1" "$2" >> "$AUDIT_LOG" 2>/dev/null || true
}

block() { # $1 = הודעה בעברית
  audit "נחסם" "${CMD:-$FPATH} — $1"
  echo "🛑 נחסם: $1" >&2
  exit 2
}

# נכשל סגור: כל שגיאה בסקריפט = חסימה
trap 'echo "🛑 נחסם: שגיאה ב-hook ($(basename "$0")) — נכשל סגור" >&2; exit 2' ERR
