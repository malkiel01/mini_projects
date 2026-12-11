# Migdalor (`guarded-browser/`) — documentation vs code audit

Date of audit: 2026-12-10. Read-only. Paths are relative to `guarded-browser/` unless they start with `.github/` or `platform/`.
Kotlin paths are shortened: `A/` = `android/app/src/main/java/com/mbeplus/guardedbrowser/`.
Every row below was checked by reading or grepping the code. Where I did not verify something I say so.

Not verified at all (no device, no server access): any on-device behaviour, what is actually in the production SQLite, whether `data/signing.key` or `data/config.json` exist on the server, GitHub secrets, and the contents of the two GitHub Releases.

---

## 1. The documents: purpose, date, target vs built

| Document | Purpose | Date / state | Target or built? |
| --- | --- | --- | --- |
| `README.md` (707 lines) | Declares itself "what is built today" (README:3). In practice three layers stacked: (a) lines 1–188, the original "דפדפן מנוהל" product (single admin, self-registration, `admin/` panel); (b) lines 281–460, per-spec-stage sections "שלב 1…11"; (c) dated changelog-style sections 2026-10-20 … 2026-10-24. | No single date. Newest dated section 2026-10-24 (README:392, 403). Title is still "דפדפן מנוהל" (README:1). | Built reality, but layer (a) was never rewritten after layers (b)/(c) changed it. Layer (a) is the main source of false statements. |
| `SPEC.md` (406 lines) | Target spec for "מגדלור", three tiers (developer / family account / child device), 14 build steps. | Header: "אפיון לאישור (2026-10-16). שום דבר כאן עוד לא נבנה, חוץ ממה שמסומן 'קיים'" (SPEC:3). But section 18 has ✅ on steps 1–8, 10, 11 and section 13 has "מיושם" inline (SPEC:286). | Target. Partially back-annotated with build status, so it is neither a clean target nor a status page. Section 17 ("gap vs existing") describes a "קיים" that no longer exists. |
| `docs/device-matrix.md` | Manual device test plan, 5 configurations × ~17 topics. | "עודכן: 22 באוקטובר 2026" (device-matrix:3). Every cell is ⚪ "not tested". | A plan, explicitly "לא תוצאות". Never filled in. |
| `docs/enforcement-audit.md` | Per-setting map: who enforces, how it is verified, limits. The only document that describes tasks, self-test, YouTube learn mode, planned offline mode, app screen time, app requests. | "עודכן: 22 באוקטובר 2026" (audit:3). "שום שורה כאן לא נבדקה עדיין במכשיר אמיתי". | Built reality (from code + automated tests). The most accurate document, with one internal contradiction (see 5.9). |
| `docs/sso-request.md` | Requirements handed to the platform chat for an OAuth-style SSO (`code` + `client_secret`). | Undated; written before the platform integration existed. | Target that was superseded. The integration that got built (`lib/platform.php`) is a different mechanism (gate identity in `$_SERVER['PLATFORM_USER']` + signed provisioning). |
| `android/RELEASES.md` | Log of builds requested only to test the update path. | Three rows, all 2026-10-20. | Built, but not maintained after 2026-10-20. Not a release log. |
| `android/STORE.md` | How the Google Play "store folder" Release is produced, signing, and what blocks a first Play upload. | Undated; refers to the keystore migration of 2026-10-19 as future. | Mixed: release pipeline is built; Play upload is target with 4 open blockers. |
| `privacy.html` | Public privacy policy (linked from Play listing, public in `app.json`). | "עודכן: 22 באוקטובר 2026" (privacy.html:24). | A promise to users. Partly inaccurate, see section 8. |
| `app.json` `description` | Card text in the tools page. | — | Says "אפליקציה נעולה במכשיר הילד" (app.json:5). "Locked" is only true with Device Owner; the common path (config B in device-matrix:14) is not locked. Does not mention app control, market, device settings. |

Related files outside the requested scope, noted because they are the newest: `docs/owner-brief.md` (draft, 2026-12-10, "לא מאושרת"), `docs/open-questions.md`, `docs/slices.md`, `team/log/spec.md`, `android/store/listing.md` (Play Data-safety table, more complete than `privacy.html`).

---

## 2. Concrete claims that are FALSE or STALE

Severity: **F** = false today, **S** = stale wording / historical, **P** = partly true.

### 2.1 README.md

| # | Sev | Doc location | What the doc says | What the code does |
| --- | --- | --- | --- | --- |
| R1 | S | README:1, 5 | Title "דפדפן מנוהל"; "native Android app that is a browser, entry requires registration, an admin sets per user". | Product is a three-tier parental control system with app control, market, device settings (`lib/appcontrol.php`, `lib/market.php`, `lib/devicesettings.php`, `A/Enforcer.kt`). |
| R2 | S | README:17–33 | File tree lists 9 `lib/` files, `api/`, `admin/`, `data/`, `tests/`, `android/`. | 41 files in `lib/`; also `parent/`, `dev/`, `setup/`, `download.php`, `privacy.html`, `assets/`, `docs/`, `team/`. |
| R3 | F | README:72–78 | YouTube has three modes: `off` / `restricted` / `full`. | Four modes: `off`, `learn`, `restricted`, `full` (`lib/children.php:249, 253`; `lib/policy.php:283`). |
| R4 | F | README:153–156 (and :150 "stop at first failure") | Decision order: account → expiry → day → window → quota → session → deny rule → allow rule → platform → content type → category deny → category allow → default. | `lib/policy.php:526–605`: account/released → window/quota/session → **ad block** → deny rule → **content type** → **Google-search exception** → allow rule → YouTube → categories → posture. Content type moved before the allow rule (comment at `lib/policy.php:566–570`; enforcement-audit:62 confirms #535). The doc-comment inside `policy.php:507–518` is stale in the same way. |
| R5 | F | README:153 "תוקף" as a blocking step | Expiry blocks. | Expired account past grace returns `allow` with code `released` and skips every other check (`lib/policy.php:445–449, 529–530`). Expiry *unlocks*. |
| R6 | F | README:227–228 | Install: open `admin/setup.php`, create first admin; "users register from the app and appear as pending". | App has no registration UI (`A/LoginActivity.kt:13` "אין כאן הרשמה"); first screen is pairing (`A/PairActivity.kt`). Parents are created by the developer (`dev/api.php:120, 139`). But the server endpoint `?do=register` still exists, is public, and creates a pending child in the lowest-id account (`api/index.php:261–287`; `app.json:23`). `Api.register` still exists in the client (`A/Api.kt:164`) with no caller found. |
| R7 | F | README:257 (also device-matrix:53–54 and the UI hint in `admin/health.php:138`) | Send a diagnostic trace with a long press on "חלון צף". | Long press on the ⋮ menu button (`A/BrowserActivity.kt:211`). README:194 says this correctly; README contradicts itself. |
| R8 | F | README:249 | The user screen in `admin/` has sections access · categories · content · time · device · YouTube · URL rules · devices · activity. | For any child in a family account the whole settings block is hidden and writes are refused (`admin/user.php:37–42, 183–187, 510–511`; `lib/privacy.php:15–17`). Since `migrateToAccounts` puts every user in an account and `register` assigns `MIN(accounts.id)` (`api/index.php:275`), this is effectively every child. |
| R9 | F | README:263–267 | On enforcement gap an alert "appears on every page of the panel". | Alerts are only in `admin/` and their URL is blanked for family children (`admin/alerts.php:37, 41`). Parents never see alerts: no alert action in `parent/api.php`, and push only covers access requests (`lib/push.php:114–116`). |
| R10 | S | README:306–307 | `admin/` remains "for now (temporary) until the parent app in stage 3"; "shows all children in all accounts". | Stage 3 is done. `admin/` still ships (9 files) and `app.json:17` still links it as "(זמני)". It lists children but shows numbers only (R8). |
| R11 | F | README:349–352 | Child sheet tabs: summary · access · times · YouTube · sites · devices. | `parent/app.js:240–245`: סיכום · פעילות · גישה · זמנים · דפדפנים · יוטיוב · [חנות · אפליקציות] · מכשירים · שינויים. "אתרים" was renamed "דפדפנים"; README:405 still says "לשונית '🌐 אתרים'". |
| R12 | S | README:353–354 | New child "gets a username and password for the device — until QR pairing (stage 4)". | Stage 4 is done but the code still issues child credentials (`parent/api.php:263` `child_password`; `parent/app.js:1356–1358`) and `?do=login` still works (`api/index.php:293`). So the "until" never happened. |
| R13 | F | README:357 | "`lib/children.php` is the only place that changes a child and policy." | `admin/index.php:28–52` updates and deletes `users` directly; `admin/user.php:94` deletes `category_rules` directly; `parent/api.php:276` deletes devices directly. |
| R14 | P | README:331–332 | "If there are no unlinked accounts, a new account is opened immediately, active." | Only when there is **no account of that kind at all**, and never for parents (`lib/platform.php:69–76`). enforcement-audit:77 states it correctly. |
| R15 | F | README:470, `lib/enforce.php:9` | Device Owner gives "קיוסק הרמטי". | No lock-task code exists (`startLockTask` / `setLockTaskPackages` not found in `A/`). "Kiosk" in code only means "no address bar" (`lib/policy.php:26`). |
| R16 | S | README:589 | Hermetic enforcement "comes with Device Owner — the next PR". | Built: `A/Enforcer.kt` (suspend, hide, uninstall block, restrictions). |
| R17 | F | README:585–586 | `AppPolicy.ALWAYS` = Migdalor, launcher, system bar, dialer **and Settings**. | `A/AppPolicy.kt:14–20`: systemui, dialer/phone/contacts/emergency, package installers. Settings is a separate set that the parent *can* block (`A/AppPolicy.kt:23`), as README:619 itself says. Launchers and keyboards are handled dynamically (`A/AppPolicy.kt:45–55`). |
| R18 | F | README:612–613 | Always locked under Device Owner: factory reset, safe boot, add user, developer options **and install from unknown source** (`Enforcer.ALWAYS`). | `A/Enforcer.kt:34–37` has four items; unknown sources is a parent setting, default blocked (`A/Enforcer.kt:61`; `lib/devicesettings.php:32`). enforcement-audit:34 documents the change (#537). |
| R19 | F | README:614–615 | Parent-controlled device settings include Wi‑Fi. | Wi‑Fi is never blockable and not shown to the parent (`lib/devicesettings.php:41, 59, 66`). enforcement-audit:38 is correct. |
| R20 | P | README:615 | Defaults blocked: time, accounts, VPN, location. | Also `install_unknown` (`lib/devicesettings.php:32`). |
| R21 | F | README:653 | Latest version cached "half an hour". | 120 seconds (`lib/appversion.php:26`, comment says changed 2026-10-20). |
| R22 | S | README:373 | "My settings": time, days/hours, counts, parent entry. | Also version, blocked apps + request, full protection via computer, Migdalor as home launcher, offline parent code (`A/HomeActivity.kt:538–567`). |
| R23 | P | README:456 | Retention: log 90 days, summaries one year (`activityCleanup`). | Constants match (`lib/activity.php:21–22`), but cleanup is probabilistic and only on two paths: 1/500 heartbeats (`api/index.php:544`) and 1/20 parent "activity" views (`parent/api.php:426`). No cron. With low traffic it may not run for a long time. |
| R24 | F | README:691 vs SPEC:369 | (SPEC) tests "149 + 67 + Kotlin". | `php tests/policy.php` → 184 passed; `php tests/integration.php` → 81 passed (run today). |
| R25 | F | README:705 | "The app runs on real devices (owner tested updates, blocking, code transfer)". | enforcement-audit:3 "no row here was tested on a real device"; device-matrix: all cells ⚪. The three items match `android/RELEASES.md` rows, which list what *to* test, not results. Contradiction, cannot be resolved from the repo. |
| R26 | S | README:285 | "First version in this signature requires one uninstall of the debug-signed app." | Historical (1.37+). |
| R27 | P | README:303 | "`lib/accounts.php` does not query `audit`, `usage` or `traces`." | True for that file. But `systemOverview` returns child display names, usernames and device names for silent devices (`lib/accounts.php:414–417`), and `admin/health.php:140` reads `traces`. |
| R28 | S | README:461 and README:551 | Two different sections both titled "שלב 11 באפיון" (device owner; app management). | SPEC step 11 is device owner `browser` level only; app management is SPEC step 14+. |
| R29 | P | README:604 | All five setup permissions are mandatory. | True (`A/Setup.kt:46–91`, all `required = true`). But the header comment in `A/Setup.kt:16` still describes "recommended" steps. |

### 2.2 SPEC.md

| # | Sev | Doc location | What the doc says | What the code does |
| --- | --- | --- | --- | --- |
| S1 | F | SPEC:3 | "Nothing here is built yet, except what is marked 'קיים'." | Steps 1–8, 10, 11 are marked ✅ in SPEC:381–391 and are in code. |
| S2 | F | SPEC:38–41 | Card has three entries: child APK, parent PWA, developer console. | `app.json:7–20`: parent, dev, and `admin/` "(זמני)"; APK via `install.release`. |
| S3 | F | SPEC:52–53, 60–61 | No platform gate; API and PWA are public, only the console is gated. | `app.json:21` `"gate": true`; only `parent/manifest.webmanifest` and `parent/sw.js` are public (`app.json:24–25`). Parent PWA is behind the gate (README:341). |
| S4 | F | SPEC:55–57, 286 | `server_url` returned signed. | Returned unsigned in policy and heartbeat (`api/index.php:168`; `lib/heartbeat.php:76`); the device verifies with `ping` (`A/Api.kt:61–74`). `serverUrlToken` exists but has no caller (`lib/signing.php:98–100`). SPEC:286 admits "מוכן… מחובר בשלב התת-דומיין". |
| S5 | F | SPEC:69–70 | Developer: own password; parent: email + password; SSO "later". | Under the gate identity comes from the platform; own-password login is blocked while connected (`lib/auth.php:222–224`; `lib/platform.php:176`). |
| S6 | F | SPEC:71, 192, 357 | Child has no password; no login screen. | Child credentials still issued and `?do=login` + `A/LoginActivity.kt` remain as fallback (see R12). |
| S7 | F | SPEC:73 | First parent invites the second by link. | No such action in `parent/api.php`; only the developer adds parents (`dev/api.php:139`). |
| S8 | F | SPEC:76 | Parent password reset by email link. | Not in Migdalor. Developer sets a temp password (`dev/api.php:163`); email is the platform's job. |
| S9 | F | SPEC:85 | Account status: pending · active · suspended · **deleted**. | `ACCOUNT_STATUSES = pending, active, suspended` (`lib/schema.php:19`). No account-delete function exists anywhere. |
| S10 | P | SPEC:87 | Three enforcement levels `browser` / `apps` / `device` with different content. | `apps` and `device` are treated identically (`lib/appcontrol.php:69–70`). Device settings depend on the device being Device Owner, not on `level_max`. |
| S11 | F | SPEC:88, `dev/assets/app.js:17` | Module "יוטיוב סגור". | Flag `yt_closed` exists in `ACCOUNT_MODULES` (`lib/schema.php:22`) and as a console checkbox, but nothing reads it. Dead option. |
| S12 | F | SPEC:93 | Self-signup from the parent app, pending approval. | Not built. README:319 says the opposite ("הזמנה, לא פתיחה עצמית"). |
| S13 | F | SPEC:116–117 | A device with no connection keeps the last policy "as long as needed". | Browser closes after the offline window, 1–72 h, default 24 (`A/BrowserActivity.kt:121`; `lib/policy.php:69`; enforcement-audit:125). |
| S14 | F | SPEC:132–133 | Ready-made templates per age. | Not built (no `template` column or code). |
| S15 | P | SPEC:140 | Approval arrives "at the next heartbeat (up to 30 s)". | Device polls `?do=requests` every 8 s while a request is pending (`A/AccessRequest.kt:105`). |
| S16 | F | SPEC:153 | Server crawls once a day (cron). | No cron; crawl runs in small steps after responses (`parent/api.php:148`; README:638). |
| S17 | F | SPEC:172 | Two Shorts switches. | One column `allow_shorts` (`lib/schema.php:185`), reinterpreted (README:387). |
| S18 | F | SPEC:174–182 | Closed YouTube: native screen, YouTube Data API v3, `youtube-nocookie` embed. | Not built. No Data API call, no embed player. |
| S19 | F | SPEC:196 | "My settings" has dark mode, text size, home page, tile arrangement. | Not in `A/HomeActivity.kt:526–580`. Text size is in the browser menu (README:193); dark mode follows the system. |
| S20 | P | SPEC:211 | Factory-reset QR is scanned "from the parent app". | Offered in both parent app and dev console (`parent/api.php:343`; `dev/api.php:177`). |
| S21 | S | SPEC:225–226, 360 | "Today every build signs with a new debug key." | Fixed key since 1.37 (`.github/workflows/android.yml:17–18`). |
| S22 | F | SPEC:245 | Push for: access request, enforcement failure, device silent for a day, expiry stages. | Push only for pending access/app/market requests (`lib/push.php:114–116, 156–171`). |
| S23 | P | SPEC:255 | Console "system": app versions on devices, traces, health (YouTube, Brave, crawl). | Console has counts, silent devices, search status, Brave key, provisioning QR (`lib/accounts.php:405–419`; `dev/api.php:175–184`). Traces and YouTube health are only in `admin/health.php`. |
| S24 | F | SPEC:262–266, 274 | Endpoints `api/device.php`, `api/parent.php`, `api/dev.php`; `cron/run.php`. | `api/index.php`, `parent/api.php`, `dev/api.php`. No `cron/` directory. |
| S25 | F | SPEC:269–270 | Every row carries `account_id`; no SELECT without account filter. | Only `users`, `parents`, `market_apps`, `access_requests` have `account_id` (`lib/schema.php`). Isolation is by `childOf(account, child)` (README:355). |
| S26 | F | SPEC:271 | Per-child `policy_version`; heartbeat 30 s screen on, 5 min background. | Fingerprint `rev` (`policyRev`, `lib/heartbeat.php:76`). 30 s beat only while the browser activity is open (`A/BrowserActivity.kt:136`). Otherwise: accessibility service sync every 5 min, or 30 s with a pending app request (`A/AppGuardService.kt:143`), and `UpdateJob` at least every 15 min (`A/UpdateJob.kt:51`). |
| S27 | F | SPEC:290 | Server signing key, YouTube key, Brave key are written at deploy from GitHub secrets into a file in `data/`. | Signing key: optional `data/signing.key`, otherwise auto-generated into SQLite `app_meta.sign_sk` (`lib/signing.php:9–12, 24–35`). Brave key: typed into the console, stored in `app_meta.brave_key` (`lib/search.php:313–320`). Provisioning key and VAPID key also in SQLite (`lib/platform.php:202–206`; `push_vapid`). `deploy.yml` writes none of them. No YouTube key exists. |
| S28 | F | SPEC:289 | Lost device: locks on a "device disconnected" screen. | Returns to the pairing screen and clears the store (`A/HomeActivity.kt:608–617`). Stays Device Owner unless already released. |
| S29 | F | SPEC:296–301, 393 | SSO is "later"; "until then password only"; step 13 not done. | Built through the gate (`lib/platform.php`), by a different design than `docs/sso-request.md`. |
| S30 | F | SPEC:307–330 | Target tables `children`, `history`, `blocks`, `search_index`, `yt_cache`, `identity_links`, `devices.model/android/owner_mode`, `children.avatar/template`. | Children are rows in `users`; history and blocks are both `audit` (`kind='nav'`, `allowed` 1/0); search is `search_sources` + `search_pages` + `search_fts`; no `yt_cache`; link is a `platform_sub` column on `parents`/`developers`; no model/android columns on `devices` (`lib/schema.php:104–112`). 14 tables exist that SPEC does not list (see section 3). |
| S31 | F | SPEC:344 | "Not Google Play". | `android/STORE.md` is a Play plan; CI builds an AAB and a `guarded-browser-store` Release (`.github/workflows/android.yml:172–177, 222–234`). |
| S32 | F | SPEC:345 | Signing secret `MIGDALOR_KEYSTORE` + passwords. | Keystore is encrypted in the repo; one secret `ANDROID_KEYSTORE_PASSWORD` (`.github/workflows/android.yml:58–59`). |
| S33 | S | SPEC:352–367 | "Gap vs existing" table. | The left column no longer describes the code (accounts, pairing, PWA, device owner, fixed key, search, requests, expiry all exist). |
| S34 | F | SPEC:369 | 149 + 67 tests. | 184 + 81 (R24). |
| S35 | S | SPEC:403–404 | Secrets the owner must create: APK key (step 1), YouTube Data API key (step 9), Brave key (step 8). | First and third done by other means; second not needed by anything built. |

### 2.3 Other documents

| # | Sev | Doc location | What the doc says | What the code does |
| --- | --- | --- | --- | --- |
| O1 | F | enforcement-audit:64 | Hours and quota apply to Migdalor browsing only; "אין מנגנון 'זמן מסך' לאפליקציות" / "לא נתמך לאפליקציות". | Same document, lines 138–148, describes the built per-app screen time (`lib/apptime.php`; `app_limits`, `app_usage`). True nuance: the *global* window/quota does not apply to other apps; per-app daily limits do. |
| O2 | S | enforcement-audit:75–78 | Section "הרשאות הניהול (האפיון הקודם)", `tests/platform.php` 56/0 "today". | Count not re-run by me; "today" is 2026-10-22. |
| O3 | S | enforcement-audit:80, 92, 107, 117 | "שלב 12 ג / ד / ה / ו" (and `lib/db.php:128` "שלב 12 א+ז"). | SPEC step 12 is the subdomain. This "stage 12" numbering exists in no spec document. |
| O4 | F | device-matrix:53–54 | Long press on "חלון צף" sends the trace. | See R7. |
| O5 | S | device-matrix:17 "12–14", STORE:45 | Android 14 as "modern"; `targetSdk` 34. | `targetSdk = 34` (`android/app/build.gradle.kts:18`). STORE:45 itself says Play requires 36 for updates from 2026-08-31; that date has passed. |
| O6 | S | STORE:33–35 | Keystore migration "once, on the first build from main" from `keystore/release.jks.enc`. | Done: only `android/keystore/signing.jks.enc` exists. The legacy branch is still in the workflow (`android.yml:60, 98, 120–125`). |
| O7 | P | STORE:46–47 | `onBackPressed` still used in `BlockedActivity`. | True (`A/BlockedActivity.kt:165`), and also in `A/HomeActivity.kt:96`, which STORE does not mention. |
| O8 | F | sso-request:14–23, 28–33 | OAuth-style redirect + `code` + `client_secret`. | Not what was built. Identity arrives from the gate; provisioning is an Ed25519-signed server call (`lib/platform.php:197–256`). |
| O9 | F | sso-request:12 | First consumer: developer console, parents later. | All three web UIs (`PLATFORM_KINDS`, `lib/platform.php:29–34`). |
| O10 | F | sso-request:42 | Unlinked identity → "no linked account, contact the admin". | One-time screen to link an old username/password (`platformLinkOld`, `lib/platform.php:121`; `parent/api.php:57–60`), and bootstrap for first dev/admin. |
| O11 | F | sso-request:43 | Own-password login "stays, always". | Blocked while connected to the platform (README:334–336; `lib/platform.php:176`). |
| O12 | S | RELEASES.md:8–10 | Release log. | Three rows from one day; no entries after 2026-10-20 although README documents features through 2026-10-24. |
| O13 | P | app.json:5 | "אפליקציה נעולה במכשיר הילד". | Locked only as Device Owner; otherwise soft enforcement through accessibility (README:469–477). |
| O14 | P | app.json:23 | Public `do=` list. | Matches `api/index.php:249–539` exactly (22 actions). `register` is still public (R6). |

---

## 3. Features in code that no document describes (or only a dated section / enforcement-audit)

**In no document at all**

| Feature | Evidence |
| --- | --- |
| Policy history: versions per child (100 kept), compare, restore, per-device receipts; parent tab "🕓 שינויים" | `lib/history.php:21, 107, 195–219`; `lib/db.php:126–138`; `parent/api.php:225–233`; `parent/app.js:241`. Only a one-line hint at enforcement-audit:136. |
| Policy simulator ("what does the child get now and why") | `lib/simulator.php`; `parent/api.php:185`. README:407 mentions `simulateSite` in passing. |
| Admin privacy filter (developer sees numbers only for family children; URL redaction in traces) | `lib/privacy.php`; used in `admin/audit.php:19`, `admin/alerts.php:37`, `admin/health.php:156`, `admin/user.php:37`. |
| Usage batches with idempotent ids, trusted clock | `lib/heartbeat.php:18, 40`; `usage_batches` table (`lib/schema.php:126`). Referenced only as "#516" in enforcement-audit:64. |
| SSRF-safe fetch | `lib/safefetch.php`; `tests/safefetch.php`. Named once in enforcement-audit:87. |
| `usage_reset` (reset today's time), `device_update_cancel`, `dev_invite` | `parent/api.php:463, 326`; `dev/api.php:102`. |
| Update state reported by device and shown to parent | `?do=update_state` (`api/index.php:533`); `devices.update_state` (`lib/db.php:183–184`). |
| Enforcement report from device | `?do=enforce_report` (`api/index.php:505`); `devices.enforce_report`; `A/EnforceReport.kt`. Mentioned indirectly in enforcement-audit:129–134. |
| `admin/market.php`, `admin/alerts.php`, `admin/audit.php` screens | Only "ממשק המנהל ← מרקט" in README:515–516. |
| Central error handling | `lib/errors.php`. |
| `data/apk/` server-side APK cache | `.github/workflows/deploy.yml:408`; `download.php`. |
| Failed-pairing rate limit stores the client IP | `api/index.php:339–343`. |

**Only in `docs/enforcement-audit.md` (not in README or SPEC)**

| Feature | Evidence |
| --- | --- |
| Task-based approval (page/site for 5–240 min, `resource` scope) | `lib/tasks.php:23–27`; `parent/api.php:194–211`; audit:80–91. README:504 names the home section only. |
| Proactive protection self-test | `lib/selftest.php`; `A/SelfTest.kt`; audit:92–105. |
| YouTube learn mode | `lib/ytlearn.php`; `A/YouTubeLearn.kt`; `lib/policy.php:283`; audit:107–116. |
| Planned offline mode (1–72 h, all/approved/none) and signed offline parent code (QR) | `lib/policy.php:68–69`; `A/OfflineMath.kt`; `A/OfflinePolicy.kt`; `lib/signing.php:84` (`OFFLINE_TTL = 900`); `parent/api.php:382–390`; audit:117–127; RELEASES:9. |
| Per-app daily screen time | `lib/apptime.php`; audit:138–148. |
| App open requests (permanent / temporary / deny, device confirmation) | `lib/apprequests.php`; `A/AppGrants.kt`; audit:55–56. |
| Parent-facing setting states (saved / waiting / received / applied / verified / failed / unsupported) | `lib/enforce.php`; `A/SettingsMath.kt`; audit:6–23. |

**Only in dated README changelog sections** (described, but as patches rather than as part of a model): browser toolbar, tools, DRM/mixed content (README:189–209, 2026-10-23); Appetize mirror (README:210–220); home sections (README:493–504, 2026-10-22); market, market install window, market request, install robot (README:506–549); managed Chrome, hidden apps, Migdalor as launcher (README:562–578); new-app default (README:558–561); Google search engine option (README:643–646); WebUSB full setup (README:481–487); site finder (README:403–409); browsers tab (README:392–401).

**Tables that exist and are not in SPEC section 15:** `usage_batches`, `domain_categories`, `video_owner`, `alerts`, `traces`, `app_meta`, `device_apps`, `market_apps`, `market_releases`, `app_rules`, `app_limits`, `app_usage`, `tasks`, `policy_versions`, `policy_receipts`, `site_usage`, `push_vapid`, `push_state`, `admin_sessions`, `search_sources`, `search_pages`.

---

## 4. Built vs not built

### 4.1 SPEC section 18, step by step

| Step | SPEC mark | Actual | Evidence and gaps |
| --- | --- | --- | --- |
| 1 Infrastructure | ✅ | **Built, one deviation** | Fixed key + rising `versionCode`: `android/app/build.gradle.kts:9, 20–21`; `android.yml:169`. Server URL from server: `lib/db.php:314–329`, `A/Api.kt:61–74`, but unsigned (S4). Own cookie: `mg_admin` / `mg_dev` / `mg_parent`, HttpOnly, SameSite Lax, 30 days (`lib/auth.php:135–154`). Name: `app.json:3`. |
| 2 Multi-tenancy + console | ✅ | **Built** | `accounts`, `parents`, `developers` (`lib/schema.php:254–293`); migration `lib/db.php:257–266`; console `dev/api.php:112–184`. Children remain `users` rows; `is_admin` rows share that table. No account deletion (S9). |
| 3 Parent PWA | ✅ | **Built, differently** | `parent/` with manifest + service worker. Behind the platform gate, not public email/password (S3, S5). No self-signup, no parent-invites-parent (S7, S12). |
| 4 Child app: pairing, home, settings, favourites, parent entry | ✅ | **Mostly built** | Pairing: `lib/children.php:81–99` (8 chars, 10 min, hash only), `A/PairActivity.kt`. Home + sections: `A/HomeActivity.kt`. Parent entry: `A/ParentActivity.kt`. Gaps: "no password" is false (S6); "My settings" lacks dark mode / text size / tile arrangement (S19); templates missing (S14). |
| 5 Filtered YouTube fixes | ✅ | **Built** | `A/YouTubeFilter.kt`; `?do=yt_allowed` (`api/index.php:426`). Shorts solved with one switch, not two (S17). |
| 6 Access requests + parent notifications | ✅ | **Built for requests only** | `lib/requests.php:18–22`; `lib/push.php`. Other notification types in SPEC:245 not built (S22). |
| 7 Activity and reports | ✅ | **Built** | `lib/activity.php`; levels full/summary/off; `reports_full` module (`lib/activity.php:39–42`). Retention constants exist; cleanup is opportunistic (R23). |
| 8 Search: index + Brave | ✅ | **Built** | `lib/search.php:23–27, 404–430`. FTS5 with LIKE fallback. No cron. Plus an unspecified third engine: Google with forced safe search (README:643). |
| 9 Closed YouTube | (none) | **Not built** | No native YouTube screen, no Data API. Only the dead `yt_closed` flag (S11). The built "learn" mode covers part of the intent (approved queue, no recommendations, no autoplay) by filtering the real site; it is not in SPEC. |
| 10 Expiry and signed release | ✅ | **Built end to end** | Stages `soon` / `grace` / `released`, 7 and 3 days (`lib/policy.php:406–427`); signed release token bound to account and child, 7-day TTL (`lib/signing.php:69`; `api/index.php:100`; `A/Release.kt:35–37`); parent lock screen with renew / delete children (`parent/app.js:116, 138–159`; `parent/api.php:141–146`); child banner (`A/HomeActivity.kt:146`); relinquish Device Owner when released and then unpaired (`A/HomeActivity.kt:612`; `A/Enforcer.kt:270–273`). Gaps: no daily parent notification (S22); SPEC's "offline never releases and keeps policy indefinitely" is replaced by the offline window (S13). |
| 11 Device Owner (`browser`) | ✅ | **Built, and beyond `browser`** | QR provisioning (`lib/appversion.php:59–68`), WebUSB ADB (`setup/`), uninstall block, restrictions, silent update (`A/Enforcer.kt`, `A/Updater.kt`). Also includes suspend/hide of other apps and device settings, which SPEC assigns to `apps` / `device`. No lock-task kiosk (R15). Nothing verified on a device (audit:3). |
| 12 Subdomain | (none) | **Not built** | URLs hard-coded to `mbe-plus.com/mini_projects/guarded-browser/` (`lib/appversion.php:21`; `build.gradle.kts:25`; `app.json:35`). The move mechanism exists (step 1). |
| 13 Federated identity | (none) | **Built, by another design** | `lib/platform.php`, `tests/platform.php`, `app.json:34–36`. Not the OAuth flow of `docs/sso-request.md` (O8–O11). SPEC still says "later". |
| 14+ `apps`, `device`, payments | (none) | **`apps`: largely built. `device`: partly. Payments: nothing.** | `apps`: app allow/deny/hide, default posture, new-app rule, per-app time, app requests, market, managed Chrome (`lib/appcontrol.php`, `lib/apptime.php`, `lib/apprequests.php`, `lib/market.php`, `lib/chrome.php`). `device`: 13 device settings + always-on restrictions (`lib/devicesettings.php`; `A/Enforcer.kt:34–66`). Not built: local VPN filtering the whole device (no `VpnService` anywhere), lock-task kiosk. SPEC:406 says these levels are "specified in principle only; detailed spec before building" — they were built without one. |

### 4.2 Described as built in README, not found in code

- "קיוסק הרמטי" under Device Owner (R15).
- Alerts visible on every panel page to whoever manages the child (R9): the page exists, but nobody who manages a family child can see the content.
- Self-registration flow from the app (R6): server side only.

### 4.3 Marked not built / "later" in SPEC, actually built

- Step 13 SSO (other design). Step 14 `apps` level. Most of `device` level. Google Play packaging (SPEC:344 says "not Play").

### 4.4 Marked ✅ in SPEC, partly missing

- Step 1: signed `server_url`. Step 3: parent self-signup, second-parent invite, email reset. Step 4: no-password child, templates, "My settings" items. Step 6: three of four notification types. Section 13: secrets-from-deploy.

---

## 5. Contradictions between documents

| # | Topic | Document A | Document B | Code says |
| --- | --- | --- | --- | --- |
| 5.1 | Is anything built | SPEC:3 "nothing built" | SPEC:381–391 ✅; README:3 "documents what is built" | Mostly built. |
| 5.2 | Parent app behind gate? | SPEC:52, 60–61 public, no gate | README:341 "behind the platform gate"; app.json:21 | Gated. |
| 5.3 | How parents log in | SPEC:70 email + password; sso-request:43 password always stays | README:315, 334–336 platform login, own password blocked while connected | Platform. |
| 5.4 | How a parent account is created | SPEC:93 self-signup pending approval | README:319 "invitation, not self-opening" | Developer creates; platform invites. |
| 5.5 | Child credentials | SPEC:71 no password | README:353 gets username and password "until stage 4"; README:369 login "kept as fallback" | Credentials still issued. |
| 5.6 | Where secrets live | SPEC:290 file in `data/` written at deploy from GitHub secrets | README:647 Brave key "in the database"; README:322 provisioning key in `app_meta` | SQLite, with optional `data/signing.key` override. |
| 5.7 | Wi‑Fi blockable | README:614 lists Wi‑Fi among parent settings | enforcement-audit:38 "never blocked, not shown" | Never blocked. |
| 5.8 | Unknown-source install | README:612–613 always locked | enforcement-audit:34 parent's choice since #537 | Parent's choice. |
| 5.9 | Screen time for apps | enforcement-audit:64 "no mechanism / not supported" | enforcement-audit:138–148 built | Built (per-app limits). |
| 5.10 | Tested on a device? | README:705 owner tested updates, blocking, code transfer | enforcement-audit:3 nothing tested; device-matrix all ⚪ | Unknown. |
| 5.11 | Trace trigger | README:194 long press ⋮ | README:257, device-matrix:53–54 long press "חלון צף" | ⋮. |
| 5.12 | Offline behaviour | SPEC:116–117 keeps policy indefinitely | enforcement-audit:123–125 window 1–72 h then browser closes | Window. |
| 5.13 | Cron | SPEC:266, 274, 332 cron for crawl, expiry, 90-day cleanup | README:638 "בלי קרון" | No cron. |
| 5.14 | Google Play | SPEC:344 "not Google Play — device-owner apps are restricted there" | STORE.md whole file; app.json:31–33 store release | Play packaging is produced; upload blocked by 4 open items. |
| 5.15 | Signing secret name | SPEC:345 `MIGDALOR_KEYSTORE` | README:237, STORE:29 `ANDROID_KEYSTORE_PASSWORD` | The latter. |
| 5.16 | What needs Device Owner | SPEC:216–220: `browser` level = uninstall protection + hide other browsers; app list and install blocking belong to `apps`; factory reset/settings to `device` | README:466–477, 612–618: all of these depend on the *device* being Device Owner, and `level_max` only gates app management | `level_max` gates app features (`accountAppsAllowed`); Device Owner gates hermetic enforcement. Two independent axes that SPEC presents as one. |
| 5.17 | Who sees what (developer) | SPEC:29, README:303, privacy.html:31–32: numbers only, not settings or rules | README:306–307 `admin/` "shows all children in all accounts, so only the developer uses it"; README:249 full settings screen | Since `lib/privacy.php`, numbers only for family children — but the console does return child names and device names (R27). |
| 5.18 | Access-request retention | privacy.html:44 "until the parent answers" | README:433–434 handled requests shown a week back | Kept 90 days (`lib/requests.php:22, 170–171`). |
| 5.19 | Data collected | privacy.html:34–46 (8 bullets) | `android/store/listing.md:91–98` adds diagnostics/traces | See section 8 for what privacy.html omits. |
| 5.20 | YouTube modes | SPEC:161–182 filtered / closed | README:72–76 off / restricted / full | off / learn / restricted / full. |
| 5.21 | Stage numbers | SPEC step 11 = Device Owner, 12 = subdomain | README:551 "stage 11" = app management; enforcement-audit "stage 12 א–ז" = tasks, self-test, learn, offline | No shared numbering. Code comments also use "שלב 10" for a 2026-10-20 review (`lib/privacy.php:3`, `lib/policy.php:567`). |
| 5.22 | Lost device | SPEC:289 locked "device disconnected" screen | README:377 "back to the pairing screen" | Pairing screen. |
| 5.23 | Latest-version cache | README:653 half an hour | `lib/appversion.php:23–26` comment: two minutes since 2026-10-20 | 120 s. |
| 5.24 | Policy owner | SPEC:130 policy belongs to a "child profile, not a user" | README:295 children are the rows in `users`; policy unchanged | `policies.user_id` (`lib/schema.php:59`). |

---

## 6. Terminology drift

| Concept | Names in use | Where |
| --- | --- | --- |
| The child | "משתמש" (README:5, 249, 146), "ילד" (README:292+, parent UI), "פרופיל ילד" (SPEC:31, 130), "חשבון" in block messages ("החשבון ממתין לאישור המנהל", `lib/policy.php:439`), `users` table, `user_id` in older tables vs `child_id` in newer ones (`lib/schema.php:89` vs `:319`), `$uid` / `$cid`, `children` in SPEC:312 and in API action names (`parent/api.php:240`) | Mixed even inside one table set. |
| The family | "חשבון" (SPEC:20), "משפחה", "חשבון משפחה" (`lib/privacy.php:8`), "החשבון הראשי" (README:297), "מנוי" (`lib/policy.php:430`, child banner `A/HomeActivity.kt:146`), `accounts` | "חשבון" also means a child row (above) and a platform login (README:315 "חשבון הכלים הדיגיטליים"). |
| Top-level operator | "המפתח" (SPEC:17, README:294), "מנהל מערכת" (app.json:13 → `dev/`; privacy.html:31), "בעל המערכת" (README:315, 604 — the owner as decision maker), "מנהל" (README:5, 64; `is_admin` users; "ממשק המנהל" README:515), `developer`, `admin`, `dev` | Two tables (`developers`, `users.is_admin`) and two UIs (`dev/`, `admin/`) for what the docs treat as one person. "מנהל חשבון" in SPEC:30 means the **parent**. |
| Parent UI | "אפליקציית ההורה" (SPEC:20), "אפליקציית הורים" (app.json:9), "פאנל ההורה" (SPEC:74, 110), "PWA", `parent/` | |
| Old admin UI | "הפאנל" (README:245), "פאנל הניהול" (README:29), "פאנל ההרשאות (זמני)" (README:306, app.json:17), "ממשק המנהל" (README:515), `admin/` | |
| Developer UI | "קונסולת המפתח", "כניסת מנהל מערכת" (app.json:13), `dev/` | |
| "Platform" | (a) the mini_projects shell: "הפלטפורמה", `lib/platform.php`, `PLATFORM_USER`; (b) a content platform such as YouTube: "פלטפורמות" (README:60), `lib/platforms.php`, `platform_rules`, `platform_items`, SPEC:193 "פלטפורמות שאושרו" | Two files one letter apart with unrelated meanings. |
| "Category" | (a) site category: 20 "קטגוריות" (README:64) / "20 סוגי אתרים" (README:350), `category_rules`, `domain_categories`; (b) market app categories (README:529–530); (c) `app.json` `category` of the tool | |
| App store | "מרקט" (README:506, `lib/market.php`, `admin/market.php`, group title `parent/app.js:1391`), "חנות" (parent tab `parent/app.js:245`; README:398), "החנות של גוגל" / "תיקיית החנות" (STORE.md — a GitHub Release), "Google Play", `store/`, `guarded-browser-store` | "Store" means the in-app market in one place and the Play listing folder in another. |
| "Release" / "שחרור" | (a) account released after expiry (`released`, SPEC:110); (b) market app released to a child (`market_releases`, "משוחררת" `parent/app.js:1407`); (c) GitHub Release; (d) `A/Release.kt` = signed release token | Same word in Hebrew and English for four things. |
| "Suspend" | account "מושעה" (`suspended`); child "השהיה" (README:349); Android package suspension "השעיה" (`setPackagesSuspended`, audit:53) | |
| Device Owner | "בעל מכשיר" (README), "בקר מכשיר" (SPEC:23, 202), "Device Owner", "הגנה מלאה" (child UI `A/HomeActivity.kt:559`), "הקמה מלאה" (parent UI, README:483, 610), "הרמטי" (README:469), `owner`, `no_owner` | Not to be confused with "ניהול מכשיר" = Device Admin (README:600; privacy.html:57), a different and weaker permission. |
| Enforcement level | "רמת אכיפה" / `level_max` (`browser`/`apps`/`device`) vs device capability (`perms` bitmask, owner yes/no) vs "מצב אכיפה" card (README:472) | Often conflated (5.16). |
| Browsing mode | `mode` = `kiosk`/`browser`: "מצב" (README:43), "קיוסק", "מצב רשימה" (`A/BrowserActivity.kt:213`), "מצב הגלישה" (README:39); "קיוסק הרמטי" (README:470) means something else | |
| Default stance | `posture` = `deny_all`/`allow_all`: "ברירת מחדל", "הכול חסום" / "הכול פתוח" (README:632–633), "רק מה שאישרתי" (README:509, used for the **apps** posture `policies.apps_posture`) | Two separate postures (sites, apps) share values and wording. |
| YouTube modes | `off`/`restricted`/`full`/`learn`: "כבוי/מוגבל/פתוח/למידה" (parent UI `parent/app.js:19`), "מסונן"/"סגור" (SPEC:161–174; modules `yt_filtered`/`yt_closed`) | SPEC's "מסונן" covers both `restricted` and `full`. |
| Heartbeat | "פעימה", `heartbeat`, `beat`, `BEAT_SEC`; `ping` is a different call (server identity check) | |
| Pairing | "צימוד" (SPEC, README:363), "חיבור מכשיר" (parent UI, README:363, 610), `pair` | Distinct from "העברה בקוד" / "קוד מההורה" (offline settings QR) and from the provisioning QR; three QR codes, loosely named. |
| Access request | "בקש גישה" (sites), "בקשת פתיחה" / "בקש פתיחה" (apps), "בקשה מהמרקט"; one table `access_requests` with `kind` | |
| Activity data | `audit` table = "יומן" (README:25) = "היסטוריה" + "ניסיונות חסימה" (README:444–452) = SPEC `history` + `blocks`; `usage` (daily browsing seconds), `site_usage` (per site), `app_usage` (per app) | `lib/history.php` is **policy** history ("שינויים"), not browsing history. |
| Home content | "אריחים" / `tiles` (README:96), "רובריקות" / `home_sections` (README:493), "מועדפים" | |
| Browser add-ons | "כלים", "תוספים" (README:196), `BrowserTools` | |
| Product | "דפדפן מנוהל" (README:1; old app), "מגדלור", `guarded-browser` (folder, package, Release tags), `migdalor` (APK name, ping reply), `mg` (cookie prefix, key alias) | |
| Sessions | table `admin_sessions` holds admin, dev and parent sessions (`kind`) | Name no longer fits. |

---

## 7. "Not decided", "temporary", "later", "not tested" statements

**SPEC.md**
- :3 "אפיון לאישור" (never marked approved).
- :52 subdomain name is "הצעה"; :59 "עד שהתת-דומיין יוקם".
- :69, :70 "ובהמשך" SSO for developer and parent.
- :93–94 "בהמשך, עם התשלומים — אפשר שתקופת ניסיון תחליף את האישור הידני".
- :222 "`apps` ו-`device` — שלבים מאוחרים".
- :286 "לקראת צריבה בבנייה" (pinned public key); "`server_url` חתום מוכן… ומחובר בשלב התת-דומיין".
- :294, :300–301 SSO "בהמשך"; "עד אז — כניסה בסיסמה בלבד".
- :345 "הוראות יינתנו בשלב 1".
- :398–406 section 19 "טרם הוכרע": payments; file downloads default; subdomain name; secrets to create; iOS and desktop "לא בשלב הזה"; `apps`/`device` "אפיון מפורט לפני שבונים".

**README.md**
- :306 `admin/` "נשאר בינתיים… (זמני)"; app.json:17 "(זמני)".
- :353 child password "עד הצימוד ב-QR (שלב 4)".
- :548–549 "מה עדיין לא נבדק: ההתנהגות על טלפון אמיתי (Play, חשבון Google, בעל מכשיר, … הלחיצה הרובוטית)".
- :589 "ה-PR הבא".
- :646 Google Custom Search API "נסגר ב-1.1.2027" (external deadline, three weeks from today).
- :694 device level: "אין אוטומציה".
- :703–707 "מה לא נבדק": everything added since 2026-10-20.

**docs/enforcement-audit.md**
- :3–4 "שום שורה כאן לא נבדקה עדיין במכשיר אמיתי".
- :39 a decision recorded: mobile data setting left to the parent (owner, 2026-10-22).
- :91 old app versions treat `resource` rules as whole-site until the task ends.
- :116 recommendations hiding "תלוי בדף של יוטיוב".
- :150–152 "מה עוד לא מכוסה: כל מה שבעמודת 'אימות במכשיר' — לא נבדק".

**docs/device-matrix.md**
- :3 "זו תכנית, לא תוצאות"; every cell ⚪.

**docs/sso-request.md**
- :3–4 "ההחלטה והבנייה שם"; :12 "ובהמשך הורים".

**android/STORE.md**
- :40–51 "לפני ההעלאה הראשונה — מה עוד חסר": `targetSdk` 34 → 36; self-update permission forbidden on Play, "כנראה flavor נפרד"; Accessibility declaration and video; screenshots from a real device. "החלטות שלא נעשו כאן… אי אפשר לבדוק אותן בלי מכשיר".

**android/RELEASES.md**
- Rows are "מה בודקים" with no result column.

**Code comments that carry the same kind of statement:** `api/index.php:274` "עד הצימוד (שלב 4)"; `lib/db.php:257` same; `A/Setup.kt:16` "מומלצים".

---

## 8. `privacy.html` promises vs what the code stores

| Promise (privacy.html line) | Code | Verdict |
| --- | --- | --- |
| :31–32 System admin sees "numbers only (how many accounts, devices, last connection) — not URLs, not history, not the settings and rules". | URLs/history/settings hidden for family children (`lib/privacy.php`; `admin/user.php:37, 183`). But the console returns child display name, username, device name and account name for silent devices (`lib/accounts.php:414–417`), README:302 "ילדים — שמות ומכשירים". `admin/health.php:140–156` shows traces with username, device model and body (URLs redacted by regex). `admin/market.php` shows install counts across children (README:516). For a user with `account_id = 0` the admin sees everything (`lib/privacy.php:15–17`). | **Partly false.** Names are not numbers. |
| :32 "not handed to anyone". | Child search text is sent to Brave (`lib/search.php:380–383`). Video ids are sent to YouTube oEmbed from the server (README:86). Page content goes to Google Translate when the child uses the tool (`A/BrowserTools.kt:33`). Parent email and name are sent to the platform for provisioning (`lib/platform.php:220`). Push endpoints (Google/Apple) receive empty pings only (README:435–437). The developer console can embed the real APK in Appetize (`dev/assets/app.js:622`). | **Not mentioned.** Processors exist. |
| :36 Parent: name, email or login, hashed password. | `parents` table (`lib/schema.php:269–280`), Argon2id when available (`lib/auth.php:24–27`). Also `platform_sub`, `last_login_at`, push subscription endpoints (`push_subs`), sessions (`admin_sessions`). | True, incomplete. |
| :37–38 Device: name, ANDROID_ID, app version, permissions, last seen. | `devices` (`lib/schema.php:104–112`) + added columns: `policy_rev`, `enforce_report`, `selftest_result`, `yt_learn`, `update_state` (`lib/db.php:138–198`). ANDROID_ID: `A/PairActivity.kt:94`. | True, incomplete (enforcement/self-test reports not listed). |
| :39 Rules the parent set. | Yes; plus up to 100 policy snapshots per child with who changed them (`lib/history.php:21`; `policy_versions`). | True; snapshots not mentioned. |
| :40 Blocked attempts: URL and reason. | `audit` with `kind='nav'`, `allowed=0` (`lib/activity.php:70`). Always on, regardless of report level. | True. |
| :41–42 Activity by level; lowering the level deletes what was stored beyond it. | `lib/activity.php:54–55`. | True. |
| :43 Installed apps: "name and package only". | `device_apps`: package, label, `is_system`, `last_seen` (`lib/schema.php:318–325`). Separately, per-app daily usage seconds are stored (`app_usage`, `lib/db.php:177–180`) and kept 30 days (`lib/apptime.php:64`). | **Incomplete.** App usage time is not disclosed. |
| :44 Access requests (URL and note) "until the parent answers". | Kept 90 days (`lib/requests.php:22, 170–171`); cleanup runs only when a parent opens the requests list (`parent/api.php:436`). | **False.** |
| :45 Searches not stored, only a count. | `audit($uid, 'search', true)` with empty URL (`lib/search.php:417`). | True on our server. The query does leave to Brave (above). |
| :49 Blocked attempts and history 90 days; daily summaries one year; "then deleted automatically". | Constants 90 / 365 (`lib/activity.php:21–22`). Deletion is probabilistic (1/500 heartbeats, 1/20 parent activity views), no scheduler. | **True in intent, not guaranteed.** |
| (not stated) | `alerts` (title, detail, URL) — **no cleanup code at all**. `traces` — last 30 globally, with device model and Android version (`api/index.php:418`). `usage_batches` — 7 days (`lib/heartbeat.php:40`). Failed-pairing rows store the client IP in `audit.detail` (`api/index.php:339–343`), 90 days. `video_owner`, `search_pages` — shared caches, no expiry. | **Undisclosed.** |
| :53–56 Accessibility: no screen content read, except the "מגדלור" name check on uninstall screens. | Matches README:581–584. But the market install robot also searches Play's screen for the Install/sign-in/price buttons (`A/MarketRobot.kt`; README:545–546 "המסך נקרא רק בזמן התקנה"). | **Incomplete.** A second screen-reading case exists. |
| :51–59 Permissions listed: accessibility, device admin, notifications, background. | Manifest also requests `REQUEST_INSTALL_PACKAGES`, `RECEIVE_BOOT_COMPLETED`, `USE_FULL_SCREEN_INTENT`, `FOREGROUND_SERVICE_MEDIA_PLAYBACK`, camera through the QR scanner, launcher queries, HOME category (`android/app/src/main/AndroidManifest.xml:5–24, 38, 82`). Device Owner powers (suspend/hide apps, restrictions, silent install) are not described. | **Incomplete.** |
| :62 All traffic HTTPS; only a hash of the device token stored. | `lib/auth.php:69`; README:676. Cookie `secure` flag is conditional on HTTPS (`lib/auth.php:153`). | True. |
| :65 Deleting a child in the parent sheet deletes all its data and its devices. | `childDelete` (`lib/children.php:69–77`): explicit deletes for `audit`, `alerts`, `traces`, `access_requests`, `site_usage`, `device_apps`, `app_rules`, `market_releases`; everything else by `ON DELETE CASCADE` with `PRAGMA foreign_keys = ON` (`lib/db.php:46`). | True for the parent path. The `admin/` delete (`admin/index.php:50–52`) is a bare `DELETE FROM users` and leaves `audit`, `alerts`, `traces` rows (no FK on those tables, `lib/schema.php:138–147, 223–250`). |
| :65–66 Whole account deleted within 30 days on email request. | No account-deletion code exists (no `DELETE FROM accounts`, no "deleted" status). Manual database work would be needed, and `parents` rows, sessions, push subscriptions and the platform grant must be handled by hand. | **Promise with no implementation.** |

---

## Counts

- False or stale claims tabled: README 29, SPEC 35, other documents 14 → **78**.
- Cross-document contradictions: **24**.
- Features with no documentation at all: **12**; documented only in enforcement-audit: **7**.
- SPEC steps: 10 marked ✅ (all substantially built, 6 with gaps); step 9 not built; step 12 not built; step 13 built by another design; step 14 `apps` largely built, `device` partly, payments none.
- privacy.html: 2 false statements (request retention; "numbers only"), 1 promise with no code (account deletion), 6 omissions.
- Terminology: 22 concepts with more than one name.
