#!/usr/bin/env bash
# כל בדיקות מגדלור בפקודה אחת: יחידה, אינטגרציה, חוזה — כמו guarded-browser-tests.yml.
# ‏שלב הפריסה קורא רק לקובץ הזה, כך שרשימת הבדיקות נשארת כאן. יוצא בכישלון אם בדיקה אחת נכשלה.
# ‏הרצה: ‏bash guarded-browser/tests/run.sh  (מכל תיקייה)
cd "$(dirname "$0")/.." || exit 1
UNIT="tests/policy.php tests/signing.php tests/safefetch.php"
CONTRACT="tests/api_contract.php"
FAIL=0

bash tests/run-level.sh יחידה $UNIT || FAIL=1

FILES=""
for t in tests/*.php; do case " $UNIT $CONTRACT " in *" $t "*) ;; *) FILES="$FILES $t" ;; esac; done
bash tests/run-level.sh "אינטגרציה (SQLite זמני)" $FILES || FAIL=1

C=0; N=0
bash tests/run-level.sh "חוזה (PHP)" $CONTRACT || C=1
for t in tests/sw.mjs tests/setup.mjs; do
  out=$(node "$t" 2>&1) || { echo "::error file=guarded-browser/$t::נכשל"; C=1; }
  echo "$out"
  n=$(grep -oE "[0-9]+ עברו" <<<"$out" | grep -oE "[0-9]+" | tail -1)
  N=$((N + ${n:-0}))
done
echo "חוזה (node): $N בדיקות ב-2 קבצים — $([ $C = 0 ] && echo עבר || echo נכשל)"
[ $C = 0 ] || FAIL=1

echo "מגדלור — $([ $FAIL = 0 ] && echo כל הבדיקות עברו || echo יש בדיקה שנכשלה)"
exit $FAIL
