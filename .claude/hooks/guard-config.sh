#!/bin/bash
# רק צ'אט התכנון עורך את ההגדרות, ה-hooks וקובצי הסוכנים.
source "$(dirname "$0")/lib.sh"
[ "$ROLE" = planning ] && exit 0
PROT_RE='\.claude/(settings[^/]*\.json|hooks/|agents/)|mini_projects-agents/deploy-path'
case "$TOOL" in
  Write|Edit|MultiEdit|NotebookEdit)
    printf '%s' "$FPATH" | grep -Eq "$PROT_RE" \
      && block "עריכת ההגדרות, ה-hooks או קובצי הסוכנים — רק צ'אט התכנון." ;;
  Bash)
    if printf '%s' "$CMD" | grep -Eq "$PROT_RE" \
       && printf '%s' "$CMD" | grep -Eq '(>|\btee\b|\bsed\s+-i|\bmv\b|\bcp\b|\brm\b|\bchmod\b|\bln\b|\bperl\s+-[a-z]*i|\bpython3?\b|\bnode\b)'; then
      block "שינוי של ההגדרות, ה-hooks או קובצי הסוכנים — רק צ'אט התכנון."
    fi ;;
esac
exit 0
