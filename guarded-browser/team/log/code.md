
## 2026-12-10 · פרוסה ג' (FT-A01), שלב 1
- נמחקו: הענף `do=register` ב-`api/index.php`, `register` מ-`"public"` ב-`app.json`, `fun register` ב-`Api.kt`.
- נוסף: `lib/registerleftovers.php` (קריאה בלבד), `dev/api.php?action=register_leftovers`, כרטיס "נרשמו דרך ההרשמה הפתוחה" בלשונית "מערכת" (בלי מחיקה).
- בדיקות: `api_contract.php`, `gatepublic.php`, `tests/registerleftovers.php` חדש. `tests/run.sh` עובר; `check-apps.php` עובר.
- לא נבנה: שלב 2 (המחיקה) — ממתין לרשימה שהבעלים אישר.

## פרוסה ד' שלב 1 — הניקוי היומי (FT-D22), 10.12.2026
- נוסף: `cron/daily.php` (נקודת הכניסה, דוחה בקשת רשת, נעילה `data/daily.lock`), `cron/.htaccess`, `lib/daily.php` (11 צעדים, גבולות, רישום ב-`app_meta`, הצצה, מצב הכרטיס).
- שונה: `lib/db.php` (`traces.device_id`, אינדקס `audit(at)`); `api/index.php` `do=trace` (5 האחרונות לכל מכשיר); `lib/apptime.php` (בלי מחיקה אחרי 30 יום); `dev/api.php` (`daily_status`, `daily_preview`); כרטיס "ניקוי יומי" ונקודה אדומה על "מערכת".
- `DAILY_TRACES_PER_DEVICE = 5` כפרמטר (ש-47 פתוחה). שעת הריצה המוצגת: 03:30 Asia/Jerusalem, קבוע ולא משעון השרת.
- בלי `ON CONFLICT` ובלי פונקציות חלון (SQLite ישן בשרת).
- בדיקות: `tests/daily.php` חדש (51), `api_contract.php` (+11). `tests/run.sh` ו-`check-apps.php` עוברים.
- לא נבנה: שורת ה-cron (פלטפורמה), קריטריונים 8–10 (אחרי ההתקנה), שלב 2 (אחרי ריצה מתוזמנת אחת שנרשמה כהצלחה).
