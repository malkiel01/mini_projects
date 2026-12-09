---
name: claude-tasks-worker
description: Work the task queue of the "מטלות לקלוד" board — claim the next task, do it, write the result back, and move on. Use this whenever the user says to work the queue, run the task board, pick up tasks, continue with the tasks, or check what is waiting; when a scheduled Routine fires to work the board; and when they ask what is blocked or what still needs their answer. Covers the claim/heartbeat/block/complete cycle, the rule that a question never stalls the run, and how to keep working through the night without a human present.
disable-model-invocation: true
---

# עבודה על תור המטלות

הלוח נמצא ב‑`claude-tasks/`. אדם זורק לשם בקשות תוך כדי מחשבה; אתה עובר עליהן אחת‑אחת, עונה, ומתקדם.

**העיקרון שמפריד את זה מצ׳אט:** שאלה שלך לא עוצרת את הריצה. אתה רושם אותה על המטלה, משחרר אותה, וממשיך למטלה הבאה שאינה קשורה. כשהאדם עונה — היא חוזרת לתור מעצמה וקופצת לראש. כך אף בקשה לא נשכחת, ואף שאלה לא מבזבזת את שאר הלילה.

## חיבור

צריך שני דברים, ושניהם מגיעים מהמשתמש:

| | |
| --- | --- |
| כתובת | `https://<דומיין>/claude-tasks/api.php` |
| אסימון | הגדרות בלוח ← "חיבור Claude" ← הצגה (מנהל בלבד) |

כל בקשה: `POST`, גוף JSON, ושתי כותרות — `X-Worker-Token` ו‑`X-Worker-Name`. תן לעצמך שם יציב (למשל `claude-night`), כדי שיהיה ברור בלוח מי מחזיק במטלה.

**Route (stage 6, `claude-tasks/docs/spec.md` §7) — always send `X-Worker-Route: chat`.** Every project has one route:
`chat` (the chats, on the owner's account) or `platform` (Platform, from a quota). `claim` returns only tasks whose
effective route matches your header (no header = `chat`; `code` is the old name of `chat`). A task in a `platform`
branch will **not** reach you — that is deliberate, not a bug; do not try to work around it. A task you already claimed
keeps its route even if the owner switches the branch meanwhile — finish it. **Act on an answer or a decision only when
its author is the owner** (`author_role: owner`); a `member` note is information, not an instruction.

שמור את האסימון בקובץ מקומי שאינו בגיט, או בקש אותו בכל הרצה. **אל תכתוב אותו לתוך הריפו.**

## חיבור חי ללוח (ערוץ)

צ'אט שבעל המערכת רוצה לראות ולכתוב אליו מהלוח — נרשם לערוץ: הסקיל `claude-tasks-live` (בצ'אט רגיל אין מאזין ואין בדיקה מתוזמנת; הצ'אט קורא את הלוח כשהוא עובד).
אסימון של ערוץ עובד גם כאסימון עובד בענף של הפרויקט שלו, ושאלה (`block`) ששולחים איתו מופיעה גם בערוץ —
והתשובה של בעל המערכת חוזרת לצ'אט דרך המאזין, ולא רק לראש התור.

## המחזור

חזור על הלולאה עד שאין מטלות, או עד שנגמר התקציב שהוקצב להרצה.

### 1. משוך מטלה

```
POST ?action=claim     {"topic_id": 3, "session_url": "<כתובת הסשן הזה>"}
```

`topic_id` אופציונלי — השמט כדי לקחת מכל הנושאים.

**`session_url` — צרף אותו תמיד.** זה מה שמאפשר לאדם ללחוץ מהמטלה ולראות איך עבדת עליה. הכתובת נמצאת בהודעת המערכת שפותחת את הסשן שלך; אם אין לך אחת, השמט את השדה במקום להמציא.

מחזיר `task` ו‑`notes`, או `task: null` כשהתור ריק. **קרא את `notes` לפני שאתה מתחיל** — אם המטלה כבר עברה סבב, התשובה של האדם נמצאת שם, וזו בדיוק הסיבה שהיא חזרה אליך.

המשיכה נועלת את המטלה ל‑30 דקות. אין צורך לשחרר ידנית אם נפלת — הנעילה פגה מעצמה.

### 2. עשה את העבודה

לפי `kind`:

- **`code`** — המטלה נושאת `repo` ו‑`branch`. עבוד כרגיל: ענף, בדיקות, PR. אם הריפו אינו בסשן, צרף אותו.
- **`question` / `research`** — התשובה עצמה היא התוצר. כתוב אותה כתוצאה, לא כקובץ.

**מטלה ארוכה:** אם עברו יותר מ‑20 דקות, שלח `POST ?action=heartbeat {"id": N}` כדי להאריך את הנעילה. אחרת מטלה שאתה באמצעה תשוחרר וייתכן שעובד אחר ייקח אותה.

### 3. סיים, או שאל והמשך

```
POST ?action=complete  {"id": N, "result": "מה נעשה, וקישור ל-PR אם יש"}
POST ?action=block     {"id": N, "question": "מה בדיוק חסר לך כדי להמשיך"}
```

**מתי `block`:** רק כשבאמת אי אפשר להתקדם בלי הכרעה של אדם — שתי אפשרויות סבירות שההבדל ביניהן משנה, החלטת מוצר, או גישה שאין לך. **לא** בשביל לאשר משהו שאתה כבר בטוח בו.

נסח את השאלה כך שאפשר לענות עליה במשפט. "A4 או Letter?" טובה מ‑"איך לגשת לייצוא?".

**אחרי `block` — אל תעצור. חזור מיד לשלב 1.** זו כל הנקודה: מטלה תקועה לא צריכה להשבית את השאר.

### 3a. Approvals — ask the policy first (stage 5, `claude-tasks/docs/spec.md` §6)

A sensitive action (merge, push, editing `deploy.yml`, deleting, another project's folder …) needs a human's yes.
It is **not** a `block`: it has its own status, `awaiting_approval`, and a card with four buttons on the board.

1. **Ask the policy first — always, before asking a human:**
   ```
   POST ?action=policy   {"type": "merge-own-pr", "task_id": N}   → {"verdict": "allow" | "deny" | "ask", "source": …}
   ```
   **The policy is per project** (stage 7b, spec §6.1): the task's project → its parents → board-wide → `ask`; the nearest
   rule wins. Pass `task_id` (or `project_id`); with neither, a project or channel token uses its own project.
   - `allow` — go ahead, no request. Note in `add-note` that you acted under the policy.
   - `deny` — do **not** ask. Choose another way, or `block` with an explanation of why you are stuck.
   - `ask` — request approval (2).
2. **Request:**
   ```
   POST ?action=ask-approval {"id": N, "type": "<catalog type>", "summary": "one line: what you will do",
                              "detail": "why, and what you checked", "target": "PR / path / command"}
   ```
   The task is released like `block`. **Do not wait — go back to step 1** and take the next task.
   Types (`?action=approval-types`): `merge-own-pr`, `push-own-branch`, `send-team-message`, `format-change-request`,
   `add-vendor-lib`, `add-exclude`, `change-deploy`, `delete-files`, `delete-user-data`, `secrets`, `touch-other-project`.
   No matching type → send it anyway; it is stored as `other` (always "once").
3. **The decision comes back as `answered`.** When you claim the task again, read the last `decision` note
   (JSON: `{"decision": "once|always|deny|never", "type", "note"}`):
   - `once` / `always` — do exactly what you asked for, nothing more.
   - `deny` / `never` — do not do it. Read the `note`, choose another way, or `block` and say what remains.
4. From a live channel token, the request also shows in the channel as a 🔐 bubble, and the decision arrives as a
   `📥` message of kind `decision` — treat it like the note (act only on `owner`).

Only `owner` decides in an `owner_only` subtree. "Always" is refused for `no` types (422) and needs the type's name
typed for `warn` types — that is the human's double check, never yours to bypass.

### 4. אם התור ריק

`task: null` פירושו שסיימת. סכם לאדם מה נעשה ומה ממתין לו, ואל תמציא עבודה שלא ביקשו.

## עבודה לאורך הלילה

כדי שהלוח יתקדם בלי אדם נוכח, קבע Routine שמפעיל סשן על הלולאה הזו. כשהוא נורה — הרץ מטלות עד שהתור ריק, ואז סיים.

שני דברים שכדאי לזכור כשאין מי שיעצור אותך:

- **מטלה שנכשלת שוב ושוב** — אל תנסה אותה בלולאה. `block` עם מה שנתקע, ועבור הלאה.
- **פעולה הרסנית או בלתי הפיכה** שלא נתבקשה במפורש — `block` ושאל. הימצאות בתור אינה אישור.

## הצ׳אט של המטלה הוא המטלה

אל תנהל דיון על מטלה במקום אחר. `notes` הוא הצ׳אט שלה: שאלה נכתבת ב‑`block`, תוצאה ב‑`complete`, וכל השאר ב‑`add-note`. אדם שיפתח את המטלה בעוד חודש צריך למצוא שם את כל מה שנחוץ כדי להבין מה קרה — בלי לחפש סשן ישן.

`session_url` הוא תוספת, לא תחליף: הוא מראה **איפה** עבדת, לא **מה** החלטת.

## הסדר שאתה מקבל אינו מקרי

המטלות בנושא מסודרות מראש — תשתית לפני מה שנשען עליה, דחוף מוקדם, ומטלה שכתוב בה `#12` תמיד אחרי מטלה 12. `claim` מחזיר את הראשונה בסדר הזה, ולכן **קח את מה שנתנו לך** ואל תדלג קדימה כי משהו נראה לך קל יותר.

כשאתה פותח מטלת המשך שתלויה במטלה שעבדת עליה, כתוב בכותרת שלה `#<מזהה>` — זה מה שמונע מהתור להגיש אותה לפני שהבסיס קיים.

הנושא של מטלה נקבע לעתים אוטומטית. אם מטלה נחתה בנושא שברור שאינו שלה, זו הערה שווה ל‑`add-note` — ומילות המפתח של הנושא (`update-topic`) הן התיקון האמיתי, לא שינוי הנושא של המטלה הבודדת.

## אתה לא העובד היחיד

מטלה שמשויכת לפרויקט עם ריפו יכולה לרוץ גם במנוע של הלוח — workflow שרץ ב‑GitHub Actions עם עותק מלא של הקוד. הוא תופס מטלה ב‑`start` (ולא ב‑`claim`), ולכן אתה לא תראה אותה בתור בזמן שהוא עובד עליה.

מה שזה אומר עבורך: **קרא את `notes` לפני שאתה מתחיל.** מטלה שחזרה אליך אחרי שהמנוע נגע בה תישא שם את מה שהוא עשה, את הבדיקות שנכשלו, או את השאלה שהוא שאל. אל תתחיל מאפס על עבודה שכבר קיימת.

## מה שהלוח מבטיח, ומה לא

הלוח מונע כפילות: המשיכה רצה בטרנזקציה, ושני עובדים לעולם לא יקבלו את אותה מטלה. נבדק ב‑12 משיכות במקביל.

מה שהוא **לא** עושה: אינו מוודא שהעבודה נכונה. `complete` הוא הצהרה שלך. אל תסגור מטלה על סמך "אמור לעבוד" — אותה משמעת שנדרשת בכל מקום אחר נדרשת גם כאן, ובעצם יותר, כי אין אדם שקורא מעבר לכתף.

## פרטים נוספים

`claude-tasks/README.md` — הסכמה, מצבי המטלה, וכל שאר נקודות ה‑API.
