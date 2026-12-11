# סקירה — PR #1938 (head dcb90410): חסימת קבצי העבודה של guarded-browser בשרת

## קריטריונים
1. ✅ סדר כללי ההעברה — `.github/workflows/deploy.yml:409-412`: ב-docs, tests ו-team ה-include של `.htaccess` בא לפני ה-exclude התואם (`/…/*`). כל הכללים מעוגנים לשורש ההעברה (`./`, שורה 459), כך ש-`/guarded-browser/…` תואם. אין כלל מוקדם (שורות 354-408) שתופס את הנתיבים האלה, ואין exclude כללי של `.htaccess`. בכלל "ההתאמה הראשונה קובעת", `.htaccess` עולה ושאר התוכן, כולל `team/log/` ו-`team/reviews/`, לא עולה. אין `--delete` (שורה 348).
   - ⚪ לא בדקתי בהרצת יבש מקומית: hook חוסם את הפקודה בצ'אט הזה. הניתוח נעשה על הקוד בלבד.
   - ⚪ קבצים שכבר נמצאים בשרת לא יימחקו (אין `--delete`). ה-`.htaccess` הוא שחוסם אותם, וזו הכוונה.
2. ✅ `guarded-browser/docs/.htaccess:2`, `tests/.htaccess:2`, `team/.htaccess:2`: `Require all denied` בלי RewriteEngine.
3. ✅ (בשינוי שאושר) `guarded-browser/dev/.htaccess:3-5`: `FilesMatch` שמכסה רק את `audit.md` ו-`open-items.json`. התיקייה עצמה לא נחסמת, ו-`appetize.json`, `api.php` והקונסולה לא תואמים לביטוי.
   - בדקתי ש-`open-items.json` לא נטען ב-HTTP: בענף `origin/claude/guarded-browser-slice-a-devloop` הוא נקרא רק מהדיסק (`guarded-browser/lib/devtasks.php:31` ‏`items_file`, ונקרא ב-`devloop/src/devloop.php:375-377`). כל קריאות ה-fetch שם הולכות ל-`api.php` או ל-`appetize.json` (`guarded-browser/dev/assets/app.js:51,181,649`, `devloop/src/devloop.js:31,238`).
4. ✅ ה-diff נוגע רק ב-4 קובצי `.htaccess` וב-4 שורות ב-`deploy.yml`. הרצתי ב-worktree זמני: `php platform/check-apps.php` עבר (39 אפליקציות), ו-`guarded-browser/tests/run.sh` עבר ("כל הבדיקות עברו"). הבדיקות רצות מה-checkout ב-CI, ולכן החרגתן מהשרת לא פוגעת בהן.

## Apache והשער
- ✅ ה-directives תקינים ב-`.htaccess`: `Require` ו-`<FilesMatch>` מותרים שם, ואותה צורה כבר בשימוש (למשל `trading-strategies/data/.htaccess`).
  - ⚪ בקבצים החדשים אין עטיפת `IfModule`, בשונה מהדוגמה. זה לא חוסם, כי `Require` כבר עובד בשרת.
- ✅ השער: `platform/build-gate.php:89-95` מזהיר רק על תת-תיקייה עם `RewriteEngine On`, ואין כזה כאן. כללי השער ברמת האפליקציה ממשיכים לחול. בקשה לקובץ חסום נעצרת ב-403 כבר בשלב בדיקת הגישה, לפני הכתיבה מחדש של השער.
  - ⚪ `json` נמצא ברשימת הסיומות של השער (שורה 35), אבל זה לא משנה דבר: החסימה קודמת.
- ✅ אין שלב אחר ב-`deploy.yml` שכותב לתיקיות האלה בצד השרת או מתנגש בכללים. השלבים שבדקתי (שורות 160-215, 285-305) נוגעים באפליקציות אחרות או בשער.

## לא נבדק
- הרצה יבשה מקומית של כללי ההעברה (חסום על ידי hook).
- כתובות ה-URL בשרת אחרי הפריסה: חמש הכתובות צריכות להחזיר 403, קובץ חדש תחת docs/ צריך להחזיר 403, וה-baseline צריך להישאר כמו שהוא. זה בתחום צ'אט הפריסה.

אפשר למזג
