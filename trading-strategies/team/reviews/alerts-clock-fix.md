# ביקורת — alerts-clock-fix (PR #1928)

ענף: `claude/trading-strategies-alerts-clock`. תיקון דחוף בלי פרוסת מפרט.

## קבצים ששונו
- `trading-strategies/lib/alerts.php` (3 שורות)
- `trading-strategies/team/log/code.md` (רשומת יומן)

כל השינויים בתוך `trading-strategies/` (תנאי 4 ✅).

## תנאי הקבלה
1. ✅ `tests/builder-removed-api.php`: הרצתי אותה בעצמי ב-worktree זמני של הענף, והתוצאה "כל 44 הבדיקות עברו". ב-`lib/alerts.php:78` וב-`:118` (`ts_alerts_expire`) וב-`:125` (`$now` שממנו מחושב `expires_at`) הקוד עבר מ-`time()` ל-`ts_now()`.
2. ✅ קובץ הבדיקה לא מופיע ב-diff, ולכן הציפיות והתאריכים שלה לא שונו.
3. ✅ `ts_now()` (`lib/analysis.php:47-51`) מחזירה את `X-Dev-Now` רק כש-`TS_DEV` מוגדר. הוא מוגדר רק בקבצים תחת `tests/` (למשל `tests/dev-prepend.php:5`). בכל מקרה אחר היא מחזירה `time()`. `api.php:99` טוען את `analysis.php`, ולכן הפונקציה זמינה בנתיבי הבקשה.
4. ✅ ראו "קבצים ששונו".

## ממצאים
- ⚪ `lib/alerts.php:193` ו-`:198` (סימון "נקרא") עדיין משתמשים ב-`time()`. זה במכוון לפי היומן ולא משפיע על הבדיקה. לעקביות כדאי לשקול מעבר ל-`ts_now()` בהמשך.
- ⚪ `bin/alerts-cron.php` טוען את `alerts.php`. לא בדקתי אם הוא טוען גם את `analysis.php`. ב-diff הזה ה-cron לא קורא ל-`ts_alerts_list` או ל-`ts_alert_save`. אם יקרא להן בעתיד, תתקבל שגיאת פונקציה לא מוגדרת.
- ⚪ את `fibonacci-f2.php`, שנכשלת מקומית לפי היומן, לא בדקתי.

## אבטחה ונתונים
אין נתיבי כתיבה חדשים, קלט חדש או סודות. את `app.json` לא בדקתי, כי הוא לא השתנה.

אפשר למזג
