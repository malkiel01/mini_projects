#!/bin/bash
# אחרי ביצוע: רושם מיזוגים, SSH ו-push ביומן הפעולות (מחוץ לריפו).
source "$(dirname "$0")/lib.sh"
trap - ERR
if printf '%s' "$CMD" | grep -Eq '\bgh\s+pr\s+merge\b|(^|[;&|[:space:]])(ssh|scp)\b|\bgit\s+push\b' \
   || [ "$TOOL" = mcp__github__merge_pull_request ]; then
  audit "בוצע" "${CMD:-$TOOL}"
fi
exit 0
