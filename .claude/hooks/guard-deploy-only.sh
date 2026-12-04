#!/bin/bash
# פעולות שמותרות רק לצ'אט הפריסה: מיזוג, SSH לשרת, push בכוח, מחיקת ענפים, rm -r מחוץ לתיקייה.
source "$(dirname "$0")/lib.sh"
[ "$ROLE" = deploy ] && exit 0
case "$TOOL" in
  mcp__github__merge_pull_request|mcp__ccd_pr__set_auto_merge)
    block "מיזוג ל-main — רק צ'אט הפריסה. מכניסים את ה-PR לתור הפריסה." ;;
esac
[ -n "$CMD" ] || exit 0
c="$CMD"
printf '%s' "$c" | grep -Eq '\bgh\s+pr\s+merge\b|\bgh\s+api\b.*(/merge\b|/merges\b)' \
  && block "מיזוג ל-main — רק צ'אט הפריסה. מכניסים את ה-PR לתור הפריסה."
printf '%s' "$c" | grep -Eq '(^|[;&|(`[:space:]])(ssh|scp|sftp)\b|\brsync\b[^;&|]*[[:alnum:]_.-]+:' \
  && block "חיבור לשרת (ssh/scp/rsync) — רק צ'אט הפריסה, לקריאה בלבד."
if printf '%s' "$c" | grep -Eq '\bgit\s+push\b'; then
  printf '%s' "$c" | grep -Eq '\bgit\s+push\b[^;&|]*(\s--force(-with-lease)?\b|\s-[a-zA-Z]*f\b|\s\+[^[:space:]]+)' \
    && block "push בכוח — רק צ'אט הפריסה, ורק באישור הבעלים."
  printf '%s' "$c" | grep -Eq '\bgit\s+push\b[^;&|]*(\s--delete\b|\s-d\b|\s:[^[:space:]]+)' \
    && block "מחיקת ענף בגיטהב — רק צ'אט הפריסה, ורק באישור הבעלים."
  printf '%s' "$c" | grep -Eq '\bgit\s+push\b[^;&|]*\s([^[:space:]]+:)?(refs/heads/)?main(\s|$)' \
    && block "push ישיר ל-main — אסור. דוחפים לענף ופותחים PR."
fi
# rm -r מחוץ לתיקיית הצ'אט
if printf '%s' "$c" | grep -Eq '(^|[;&|[:space:]])rm\s+(-[a-zA-Z]*[rR][a-zA-Z]*|--recursive)\b'; then
  for a in $(printf '%s' "$c" | grep -Eo 'rm\s+[^;&|]*' | sed -E 's/^rm\s+//'); do
    case "$a" in -*) continue ;; esac
    case "$a" in
      *..*|"~"*|'$'*) block "rm -r עם נתיב יחסי למעלה או ממשתנה ($a) — רק צ'אט הפריסה, באישור הבעלים." ;;
      /*) case "$a" in "$CWD"/*) ;; *) block "rm -r מחוץ לתיקיית הצ'אט ($a) — רק צ'אט הפריסה, באישור הבעלים." ;; esac ;;
    esac
  done
fi
exit 0
