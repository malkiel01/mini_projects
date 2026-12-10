
## 2026-12-10 · פרוסה ג' (FT-A01), שלב 1
- נמחקו: הענף `do=register` ב-`api/index.php`, `register` מ-`"public"` ב-`app.json`, `fun register` ב-`Api.kt`.
- נוסף: `lib/registerleftovers.php` (קריאה בלבד), `dev/api.php?action=register_leftovers`, כרטיס "נרשמו דרך ההרשמה הפתוחה" בלשונית "מערכת" (בלי מחיקה).
- בדיקות: `api_contract.php`, `gatepublic.php`, `tests/registerleftovers.php` חדש. `tests/run.sh` עובר; `check-apps.php` עובר.
- לא נבנה: שלב 2 (המחיקה) — ממתין לרשימה שהבעלים אישר.
