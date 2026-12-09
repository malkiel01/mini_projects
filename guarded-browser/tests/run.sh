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

C=0
bash tests/run-level.sh "חוזה (PHP)" $CONTRACT || C=1
for t in tests/sw.mjs tests/setup.mjs; do
  node "$t" || { echo "::error file=guarded-browser/$t::נכשל"; C=1; }
done
echo "חוזה (node): tests/sw.mjs tests/setup.mjs — $([ $C = 0 ] && echo עבר || echo נכשל)"
[ $C = 0 ] || FAIL=1

echo "מגדלור — $([ $FAIL = 0 ] && echo כל הבדיקות עברו || echo יש בדיקה שנכשלה)"
exit $FAIL
