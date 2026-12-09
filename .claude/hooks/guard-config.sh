#!/bin/bash
# Only the chief manager (main copy) edits rules, agents, skills, hooks and settings.
source "$(dirname "$0")/lib.sh"
[ "$ROLE" = planning ] && exit 0
PROT_RE='\.claude/(settings[^/]*\.json|hooks/|agents/|docs/|skills/[^/]+/SKILL\.md)|CLAUDE\.md|mini_projects-agents/deploy-path'
case "$TOOL" in
  Write|Edit|MultiEdit|NotebookEdit)
    printf '%s' "$FPATH" | grep -Eq "$PROT_RE" \
      && block "עריכת ההגדרות, ה-hooks או קובצי הסוכנים — רק צ'אט התכנון." ;;
  Bash)
    # חוסמים רק כשהנתיב המוגן הוא יעד של כתיבה — קריאה (cat, grep, git show) מותרת.
    seg_re="[^;&|]*($PROT_RE)"
    if printf '%s' "$CMD" | grep -Eq "(>>?|\btee\b)[[:space:]]*(-a[[:space:]]+)?[^[:space:];&|]*($PROT_RE)" \
       || printf '%s' "$CMD" | grep -Eq "\b(sed[[:space:]]+-i|perl[[:space:]]+-[a-z]*i|rm|chmod|ln|mv|cp|truncate|install|python3?|node|ruby)\b$seg_re"; then
      block "שינוי של ההגדרות, ה-hooks או קובצי הסוכנים — רק צ'אט התכנון. לקריאה: Read או cat בלי הפניה."
    fi ;;
esac
exit 0
