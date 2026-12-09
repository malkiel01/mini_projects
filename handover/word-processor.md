# word-processor (עורך התמלילים) — שני PR-ים פתוחים (טיוטה) שלא מוזגו: #1064 ו-#1073

על main: שורות 13 ו-16 ב-`creative-suite/docs/integration.md` עדיין ⬜ לעורך התמלילים, וה-`saver.js` ו-`ui.js` עדיין בלי המודולים המשותפים.

## עבודה לא גמורה
- **PR #1064**, ענף `wp-color` (קומיט אחד, 10 קבצים; 1239 קומיטים מאחורי main): כפתורי צבע טקסט/הדגשה/מילוי תא ב-סרגל, וצבע סגנון/גבולות טבלה/צבע עמוד — עוברים ל-`colorPicker` ו-`colorField` של `ui-core/color.js` במקום `<input type=color>`. כולל `setColorContext` (`prefix: 'wp-colors'`; "בעיצוב" = צבעי המסמך; "מוכנים" = פלטת Word). בדיקות: קבוצה חדשה `99c-colors` (9 ✓), עדכון `64-table-format` ו-`66-background`; סמוכות (`30-phone`, `50-commands`, `58-styles`, `68-table-styles`, `62-view`) עברו. מסמן שורה 13 ✅ לעורך התמלילים.
- **PR #1073**, ענף `wp-store` (2 קומיטים, 3 קבצים; 1225 קומיטים מאחורי main): `saver.js` שומר טיוטות דרך `kv('word-processor','drafts')` של `ui-core/store.js` — אותו מסד ואותו מאגר (טיוטות קיימות נשמרות), חוזה F01 נשמר (`put`/`del` מחזירים `true` רק בהשלמת עסקה). **לא הועברו בכוונה:** העדפות (סרגל/תצוגה) — נשארות ב-localStorage כדי לא למחוק בחירות קיימות; שמירה אוטומטית לשרת. הבדיקה "אחסון חסום" ב-`16-hardening-save` שונתה: `store.js` משאיר חיבור פתוח, לכן חוסמים גם את העסקה. בדיקות: `10-save`, `16-hardening-save`, `20-embed`, `30-phone` עברו. שורה 16 → 🟡.
- מה נשאר: rebase על main (קונפליקט צפוי ב-`integration.md`), הרצת הסוויטה המלאה, מיזוג ופריסה (`conclusion: success`). שני ה-PR נוגעים בשורות `integration.md` שמשותפות לצ'אטים אחרים — לעדכן רק את תא עורך התמלילים.

## מטלות לבעלים
- בדיקה ב-Word אמיתי (החלטה 5 ב-`word-processor/docs/roadmap.md`) — על main, "פתוח אצל בעל המערכת".
- R12/F18: פריסה לא מחכה לבדיקות של אותו SHA (`deploy.yml` משותף) — הוחזר לבעלים להחלטה (on main, roadmap).

## באגים ומלכודות ידועים
- `16-hardening-save` תלוי בהתנהגות `store.js` (חיבור פתוח) — חסימת `indexedDB.open` לבדה לא מדמה כשל.

## איפה כל דבר
- PR #1064, #1073 ב-GitHub; יעד קו הגמר: `creative-suite/docs/finish-line.md` (העבודה כולה מושהית שם).
