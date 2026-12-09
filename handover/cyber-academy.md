# cyber-academy — מסירה

**סטטוס:** פרוסות 01–03 ופיצ'רי דיווח/התקדמות/אינטגרציות מוזגו (#1808–#1819); מקור GitHub כבוי; נשארו PR טיוטה למחזור למידה ולביקורת אבטחה ללא מיזוג.

## החלטות ודרישות הבעלים
מחייב ונמצא ב-main: `cyber-academy/docs/owner-brief.md` (כולל הציטוט "אני מאשר להתחיל בפיתוח אפליקציית Web חדשה בשם Offensive Cyber Academy Dashboard…", קריאה בלבד, אסור לכתוב למאגר האקדמיה, אין נתונים אישיים לפני שהמאגר פרטי ואומת). החלטות: `team/decisions.md`.
דבר שלא נמצא ב-main: ההחלטה "מיזוג רק אחרי 'למזג' מפורש" (תקפה לאותה תקופה, כנראה הוחלפה במיזוגים בפועל).

## שאלות פתוחות
- איפה נשמרים דיווחי מורים ואישורים (אפשרות א': אחסון משלנו ב-`cyber-academy/data/`, מאגר האקדמיה נשאר קריאה-בלבד; ב': כתיבה למאגר — דורש שינוי כלל). המלצה: א'. מפורט ב-`docs/spec/learning-cycle.md` §3.2 (בענף `claude/aca-learning-automation` בלבד, לא ב-main).
- מי מוגדר "מורה" (`lib/access.php` מזכיר `instructor` רק בהערה); האם המנהל הוא הבעלים; האם דיווח יכול להציע `mastered` או רק `practice_demonstrated`.
- הנתיב של snapshot אמיתי במאגר האקדמיה (`docs/schema-gaps.md` §10).
- סתירה במסמכים: האם מקור GitHub דלוק בשרת (`decisions.md` אומר כבוי; `spec/00-overview.md` שורה 19 אחרת). לאמת בשרת לפני שימוש בנתוני המקור.
- שאלות מפורטות נוספות: `docs/open-questions.md`.

## מטלות לבעלים
- לאמת שמאגר האקדמיה פרטי ושהגישה אליו אומתה (תנאי לכל חיבור נתונים אישיים; ב-API היה 403).
- להעביר את `docs/schema-gaps.md` (הצעת v2) למנהל האקדמיה; שינוי סכמה עובר דרכך.
- לבדוק את הדף החי בדפדפן (אושר רק בבדיקות אוטומטיות).
- להחליט על הפעלת GitHub: `docs/spec/github-activation.md` (אסימון fine-grained, `Contents: Read`, מאגר אחד, קובץ מחוץ ל-public_html).
- `learning-decisions.json` — מסמך הכרעות שהמנהל אמור ליצור; טרם נוצר.

## עבודה לא גמורה
- PR #1813 (טיוטה, `claude/aca-learning-automation`): אפיון מחזור הלמידה, מסמכים בלבד (`docs/spec/learning-cycle.md`, שלב 3 כתיבה/POST/יומן לא נבנה). הענף מבוסס על main ישן — למזג/לבסס מחדש לפני שימוש. ההכרעות לפני בנייה: אחסון, פורמט דיווח, יומן.
- PR #1814 (טיוטה, `claude/aca-security-audit`): ביקורת #1811; F5 סומן "נסגר/המתנה" בהכרעת מנהל 00. F5 CSRF token נשאר שינוי נפרד אם יידרש.
- צוות 3 חסום על הנחיית הבקרה: לדחוף לענפי ה-PR הקיימים או לפתוח PR חדש. מומלץ PR חדש מ-main עדכני.
- מוזגו: #1808–#1812, #1815, #1817–#1819 (ענפי `claude/aca-*` נשארו בשרת).

## באגים ומלכודות ידועים
- `php -S` מקומי דורש זהות: `php -S 127.0.0.1:8765 -t . -d auto_prepend_file=$PWD/cyber-academy/tests/browser/dev-identity.php`, נתיב מוחלט, אחרת `snapshot.php` מחזיר 500 (`team/handoff/code.md`).
- הדגל `ACADEMY_GITHUB_PHASE_ALLOWED` בקוד; הדלקה רק בקונפיג שרת עם `contract: "v2"`. `data/config.json` מוחרג מהפריסה בכוונה.
- אין לחבר נתונים אישיים לפני בדיקת היסטוריה ו-issues במאגר האקדמיה.

## איפה כל דבר
`cyber-academy/README.md`, `docs/spec/`, `docs/schema-gaps.md`, `team/handoff/code.md` (מבנה, בדיקות), `team/decisions.md`. `team/STATE.md` ב-main מיושן.
