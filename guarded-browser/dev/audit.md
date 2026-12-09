# ביקורת guarded-browser (מגדלור) — 2026-12-10

`guarded-browser/docs/owner-brief.md` עוד לא קיים, ולכן לא נבדקה התאמה לתקציר הבעלים. זה לא חוסם את הביקורת.

## כללי app-rules.md

| # | כלל | מצב | ממצא |
|---|---|---|---|
| 1 | `app.json`, `gate`, `restricted` | חלקי | `gate: true` קיים (`guarded-browser/app.json:21`), ו-`check-apps.php` עובר. 🟡 אין `"restricted": true` אף שכל הפרויקטים בפיתוח מושהים (`app.json:1-33`). |
| 2 | כניסה דרך הפלטפורמה עם אפשרות ניתוק | חלקי | ההתחברות דרך הפלטפורמה ממומשת (`lib/platform.php:5,26,172`) וכוללת מצב מנותק עם כניסה בסיסמה (`lib/platform.php:172`). 🟡 אין שדה `"sso"` ב-`app.json`. |
| 3 | עצמאות | ✅ | יש עוגייה משלה (`lib/auth.php:148`) ומסד משלה (`lib/db.php:37`). חיפוש `require.*../..` ו-`../index.html` לא מצא כלום. |
| 4 | DevLoop | ❌ | 🔴 האפליקציה לא מופיעה ב-`devloop/apps.json` וגם לא ב-`.devloop.json` (חיפוש `grep` החזיר אפס תוצאות). ההתאמה ל-`sync.php --check` לא נבדקה. |
| 5 | יומנים ובדיקות תקינות | חלקי | יש יומן שגיאות (`lib/errors.php:19-28`) ומסך בדיקת תקינות (`admin/health.php`). לא נבדק אם קיימים יומן בקשות ויומן פעולות במסך המפתח. |
| 6 | משתמשים והרשאות | חלקי | יש ניהול משתמשים ב-`admin/user.php` ופעולת `dev_invite` ב-`dev/api.php:102`. הפאנל עצמו מסומן "זמני" (`app.json:16`). |
| 7 | מפת דרכים ב-`dev/open-items.json` | ❌ | 🟡 הקובץ לא קיים. |
| 8 | ענן MBE | לא נבדק | לא נמצא שימוש ב-mbe-cloud. ה-SPEC לא מגדיר מה נשמר שם. |
| 9 | נתונים רק תחת `data/` | חלקי | כל הכתיבות הן תחת `dataDir()`: `lib/db.php:25`, `lib/errors.php:20`, `lib/signing.php:21`, `download.php:19`. הקובץ `data/.htaccess` חוסם גישה. ב-`deploy.yml:407-408` מוחרגים רק `data/*.sqlite*` ו-`data/apk/`. 🟡 הקבצים `data/signing.key` ו-`data/error.log` לא מוחרגים. כרגע אין להם עותק בריפו ולכן הם לא נדרסים, אבל לפי הכלל צריך `--include='/guarded-browser/data/.htaccess' --exclude='/guarded-browser/data/*'`. |
| 10 | בדיקות שעוצרות את הפריסה | ❌ | 🔴 הבדיקות רצות ב-workflow נפרד, `.github/workflows/guarded-browser-tests.yml:6-16`, ואין להן שלב ב-`deploy.yml`. בדיקה שנכשלת לא עוצרת את הפריסה מ-main. |
| 11 | כל כתובת שנפתחת בלי כניסה מופיעה ב-`public` | ✅ | נקודות ה-API, ה-PWA, `download.php`, `privacy.html` ו-`setup/**` רשומות ב-`app.json:22-31`. ההתאמה לרשימת ה-`do` המלאה ב-`api/index.php` לא נבדקה. |
| 12 | עברית, RTL, מובייל תחילה | חלקי | יש `dir="rtl"` ב-`parent/index.html:2` וב-`dev/index.html:2`. מסכי `admin/*.php` ובדיקת phone-first לא נבדקו. |

## SPEC.md סעיף 18: בדיקה מדגמית

- שלבים 1–8, 10 ו-11: נמצא קוד תואם, כלומר חתימה (`lib/signing.php`), חשבונות (`lib/accounts.php`), PWA (`parent/`), בקשות (`lib/requests.php`), פעילות (`lib/activity.php`), חיפוש עם Brave (`lib/search.php:314`), צימוד ADB (`setup/`) ו-`DeviceAdmin.kt`. הבדיקה הייתה ברמת קיום הקבצים בלבד, לא ברמת התנהגות.
- ⚪ שלב 13 (הזדהות מאוחדת) לא מסומן, אבל הוא כבר ממומש: `lib/platform.php:5-26`, ו-README בכותרת "כניסה דרך הפלטפורמה".
- ⚪ שלב 14 (`apps`/`device`) לא מסומן, אבל חלק ממנו בנוי: `lib/appcontrol.php`, `lib/apptime.php`, `lib/enforce.php`, `AppGuardService.kt` וחנות (`lib/market.php`).
- ⚪ `SPEC.md:290` כותב שמפתחות Brave/YouTube נכתבים בפריסה מסודות GitHub לקובץ ב-`data/`. בפועל מפתח Brave נשמר במסד (`lib/search.php:314-320`), ואין ב-`deploy.yml` שלב שכותב סודות של מגדלור.
- ⚪ ה-SPEC לא מתאר תוספות מאוחרות: סרגל דפדפן ושידורים, ושיקוף Appetize (`README.md:189,210`).

## מה עולה לשרת

- `team/`: לא קיימת.
- `docs/`, `tests/` ו-`dev/*.md` לא מוחרגים ב-`deploy.yml:353-408`, ולכן עולים לשרת (ההחרגה היחידה היא `android/`).
- החשיפה מוגבלת: האפליקציה מוגדרת עם `gate: true`, ו-`docs/`, `tests/` ו-`dev/` לא מופיעים ב-`public`, ולכן נדרשת כניסה. כל `tests/*.php` מוגנים בבדיקת `PHP_SAPI` (`grep -L` לא מצא קובץ בלעדיה), כך שהרצה דרך הדפדפן לא כותבת נתונים.
- ⚪ `docs/enforcement-audit.md` מתאר חולשות אכיפה, ומשתמש מחובר יכול לקרוא אותו. מומלץ להחריג `/guarded-browser/docs/` ו-`/guarded-browser/tests/`, כמו שנעשה באפליקציות אחרות (`deploy.yml:361,365,381`).
- ⚪ `dev/appetize.json` עולה לשרת. התוכן שלו לא נבדק.

לא למזג — 2 חוסמים (DevLoop, בדיקות שלא עוצרות את הפריסה)
