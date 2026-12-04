#!/bin/bash
# חוסם קריאת סודות — לכל התפקידים, כולל פריסה.
source "$(dirname "$0")/lib.sh"
SECRET_RE='(\.ssh/(id_|.*_key|.*\.pem|authorized_keys)|deploy_key|mbe_deploy_key|(^|[/[:space:]"'"'"'])\.env($|[.[:space:]/"'"'"'])|\.pem([[:space:]"'"'"']|$)|\.p12|id_(rsa|ed25519|ecdsa)|gh auth token|\.git-credentials|\.netrc)'
TARGET="${FPATH} ${CMD}"
if printf '%s' "$TARGET" | grep -Eq "$SECRET_RE"; then
  block "קריאת סודות (מפתחות, .env, אסימונים) אסורה לכל הצ'אטים. צריך סוד? מטלה לבעלים."
fi
if [ -n "$FPATH" ] && basename -- "$FPATH" | grep -Eiq '(secret|token|credential)s?(\.(json|txt|key|env|ini|ya?ml))?$'; then
  block "הקובץ נראה כקובץ סודות ($FPATH). אסור לקרוא אותו."
fi
exit 0
