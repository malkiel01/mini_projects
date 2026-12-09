# לוח · מגדלור (guarded-browser)

## תוכנית עבודה (2026-12-10)

| # | שלב | מבצע | מצב |
|---|---|---|---|
| 1 | תקציר בעלים `docs/owner-brief.md` (חסר) | spec + הבעלים | ממתין לבעלים |
| 2 | חוסם: חיבור DevLoop (`devloop/apps.json`, `.devloop.json`, sync) | coder | ממתין לפרוסה |
| 3 | חוסם: בדיקות עוצרות פריסה (שלב ב-`deploy.yml`) | coder (פלטפורמה) | ממתין לפרוסה |
| 4 | `restricted: true`, שדה `sso` ב-`app.json` | coder | ממתין |
| 5 | החרגות ב-`deploy.yml`: `data/*`, `docs/`, `tests/` | coder (פלטפורמה) | ממתין |
| 6 | `dev/open-items.json`; סנכרון SPEC §18 (שלבים 13–14) | spec | ממתין |

מהבעלים: תקציר בעלים, ואישור שחוסמים 2–3 נפתחים ראשונים.
ביקורת: `guarded-browser/dev/audit.md` — לא למזג עד סגירת שני החוסמים.
