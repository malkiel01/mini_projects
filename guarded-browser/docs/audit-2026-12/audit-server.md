# Migdalor (`guarded-browser/`) — server-side audit

Scope: `lib/`, `api/`, `admin/`, `dev/`, `parent/`, `setup/`, `download.php`, `app.json`, `tests/`. `android/` not audited (only grepped for callers of API actions). No repo file was edited.

Method: read every PHP file in scope; automated grep for unreferenced functions/constants; ran the 36 PHP test files (all pass, 1106 assertions); ran a throw-away script against a temporary SQLite DB to demonstrate the bugs marked **verified by running** (`/private/tmp/claude-502/s/383612949472/scratchpad/demo/demo.php`; its temp DB folder `demo/db-*` is still there — the repo hook blocked `rm -r` outside the chat folder).

Labels: **[run]** = reproduced by running code; **[read]** = verified by reading the code path; **[suspected]** = plausible, not proven.

Counts: 37 tables (31 in `schema.php`, 5 created in `migrate()`, 1 FTS virtual table) · 22 device-API actions · 57 parent-API actions · 22 dev-API actions · 10 old-admin pages with 22 POST actions · 36 PHP test files + 2 `.mjs`.

---

## 1. Capability inventory by actor

### 1.1 Developer ("מנהל מערכת") — `dev/index.html` + `dev/assets/app.js` → `dev/api.php?action=…`

| Capability | Action | Lib | Tables |
|---|---|---|---|
| First-developer setup (password mode only) | `setup` | `accounts.php:365 developerSetup` | developers, admin_sessions |
| Password login / logout / change password | `login`, `logout`, `password` | `accounts.php:349,394` | developers, admin_sessions, audit (login_fail) |
| Platform SSO: link old account / bootstrap first dev | `link`, `link_new` | `platform.php:121 platformLinkOld`, `:93 platformCreate`, `:69 platformMayBootstrap` | developers, audit |
| Invite another developer by e-mail | `dev_invite` | `accounts.php:381` | developers, audit |
| List accounts / account detail (names + counters only) | `accounts`, `account` | `accounts.php:91,98` | accounts, parents, users, devices |
| Create account + first parent (temp password) + platform invite | `account_create` | `accounts.php:156`, `platform.php:256 parentInvite` | accounts, parents, audit |
| Edit entitlements (name, level_max, modules, max_children, max_devices, expires_at, note) | `account_update` | `accounts.php:182` | accounts |
| Set account status pending/active/suspended (suspend deletes all device tokens + parent sessions) | `account_status` | `accounts.php:196` | accounts, devices, admin_sessions |
| Extend subscription by N months | `account_extend` | `accounts.php:216` | accounts |
| Add parent / reset parent password / remove parent (revokes platform grant) | `parent_add`, `parent_reset`, `parent_remove` | `accounts.php:257,269,277`, `platform.php:220` | parents, admin_sessions, audit |
| Invite one parent / all un-linked parents to the platform | `parent_invite`, `invite_all` | `platform.php:256` | parents, audit, app_meta(provision_sk) |
| System overview (counts, silent devices, search status, provisioning config, signing pubkey) | `system` | `accounts.php:405`, `search.php:298`, `appversion.php:59`, `signing.php:40` | read-only (+ app_meta apk_latest refresh) |
| Save Brave API key / run crawler now | `brave_key`, `search_tick` | `search.php:317,252` | app_meta, search_sources, search_pages, search_fts, video_owner |
| Embedded Appetize phone preview | client only (`dev/appetize.json`, `publicKey` is empty) | — | — |

Not implemented for the developer: delete an account, list/remove developers, see alerts, edit the domain catalog or the market stock (those two exist only in the old admin panel).

### 1.2 Parent — `parent/index.html` + `parent/app.js` (PWA, `sw.js`) → `parent/api.php?action=…`

| Capability | Action(s) | Lib | Tables |
|---|---|---|---|
| Session state | `me` (GET) | `accounts.php:289 currentParent` | parents, accounts, admin_sessions |
| Password login/logout/change (only when detached from platform) | `login`, `logout`, `password` | `accounts.php:299,320` | parents, admin_sessions, audit |
| Link old Migdalor parent login to platform identity | `link` | `platform.php:121` | parents, audit |
| Children list (cards) / one child (full sheet) | `children`, `child` | `children.php:353,378`; `enforce.php:122,284`; `appversion.php` | users, policies, rules, devices, usage, audit, access_requests, platform_* |
| Add child (returns generated username + password) / new password / delete / suspend-activate | `child_add`, `child_password`, `child_delete`, `child_status` | `children.php:35,61,69`; inline SQL `parent/api.php:271-277` | users, policies, devices, + purge tables |
| Policy save (mode, posture, days, window, quota, session cap, offline, home sections, search engine, max_devices, timezone, content types, ad block, 5 flags, name, categories) | `child_save` | `children.php:155` | policies, users, category_rules |
| YouTube mode + items | `youtube`, `yt_add`, `yt_del` | `children.php:252,269,292` | platform_rules, platform_items, video_owner |
| URL rules | `rule_add`, `rule_del`, `rule_toggle` | `children.php:305,325,329` | rules (or platform_items when the URL is YouTube) |
| Devices: disconnect, request/cancel app update, pairing code + QR + device-owner provisioning extras | `device_del`, `device_update`, `device_update_cancel`, `pair_create` | `children.php:335,92`; `appversion.php:138,146,59` | devices, pair_codes, app_meta |
| Reset today's quota | `usage_reset` | `children.php:339` | usage |
| App control: list, default posture, new-app default, per-app rule, daily limit, managed Chrome | `apps`, `apps_posture`, `apps_new`, `app_rule`, `app_limit`, `chrome_managed` | `appcontrol.php`, `apptime.php`, `chrome.php` | device_apps, app_rules, app_limits, app_usage, policies, access_requests |
| App market: view, release to child, add private app from Play link, remove private app | `market`, `market_release`, `market_add`, `market_remove` | `market.php` | market_apps, market_releases |
| Device settings (14 keys, 13 shown) with per-device apply status | `device_setting` (+ in `child`) | `devicesettings.php`, `enforce.php:284` | policies.device_settings, devices.enforce_report |
| Offline transfer QR (signed, 15 min) | `offline_code` | `signing.php:92` | read-only (+ app_meta sign_sk) |
| Activity report 7/30 days, report level | `activity`, `report_level` | `activity.php:115,49` | usage, site_usage, audit, policies |
| Access requests: list, decide site request, decide app/market request | `requests`, `request_decide`, `app_request_decide` | `requests.php:71,105`; `apprequests.php:110` | access_requests, rules, platform_items, app_rules, market_releases, audit |
| Web Push: VAPID key, subscribe, unsubscribe, pending items for SW | `push_key`, `push_sub`, `push_unsub`, `push_pending` (GET) | `push.php` | push_vapid, push_subs, push_state |
| Permission simulator (site at day/time/used minutes; app) | `simulate` | `simulator.php` | read-only |
| "Open a specific site" finder (URL or Brave search → cards) | `site_find` | `sitefind.php` | read-only; outbound Brave call |
| Browsers screen (what each installed browser gets) | `browsers` | `browsers.php` | devices.enforce_report |
| Task-based temporary approval: list, scan page resources, create, end early | `tasks`, `task_scan`, `task_add`, `task_end` | `tasks.php` | tasks, rules(task_id) |
| Protection self-test: request, read verdict | `selftest_request`, `selftest` | `selftest.php` | devices.selftest_* |
| Policy history, compare, restore | `history`, `history_compare`, `history_restore` | `history.php` | policy_versions, policy_receipts + all policy tables |
| After subscription release: delete all children | `release_cleanup` | `parent/api.php:141-147` | users + purge |

### 1.3 Child device — `api/index.php?do=…` (Bearer device token)

| Capability | Action | Lib | Tables |
|---|---|---|---|
| Liveness probe | `ping` | inline | — |
| Platform provisioning public key | `platform_key` | `platform.php:211` | app_meta |
| Self-registration (creates `pending` user in the **first** account) | `register` | inline `:261-287` | users, policies, audit |
| Username/password login → token + full policy | `login` | `auth.php:66 registerDevice` | users, devices, audit |
| Pair by one-time code → token + full policy | `pair` | `children.php:109 pairRedeem` | pair_codes, devices, audit |
| Pull policy (rules, tiles, ad lists, categories, YouTube, apps, device settings, update offer, self-test request, signed release token) | `policy` | `policyPayload` `:86-208`; `history.php:113` | devices.policy_rev/_at/_version, policy_receipts |
| Authoritative URL check + nav logging + enforcement-gap / probing alerts | `check` | `policy.php:526 evaluate`; `activity.php:69`; `alerts.php:60,79` | audit, site_usage, alerts, platform_rules |
| Heartbeat: usage accounting (legacy `seconds` or idempotent `batches`), state, current page verdict, update offer, rev | `heartbeat` | `heartbeat.php` | usage, usage_batches, site_usage, audit |
| YouTube suggestion filtering (≤30 video ids) | `yt_allowed` | `policy.php:367` | video_owner |
| Access request for blocked URL / blocked app / market app; poll answers; confirm app grant applied | `request`, `app_request`, `market_request`, `requests`, `app_request_applied` | `requests.php`, `apprequests.php`, `push.php:174` | access_requests, audit, push_* |
| Report installed apps / per-app usage | `apps`, `app_usage` | `appcontrol.php:85`, `apptime.php:47` | device_apps, app_rules, devices.apps_reported, app_usage |
| Search (own index or Brave), filtered per child | `search` | `search.php:407` | audit(search), search_*; outbound Brave |
| Enforcement report, self-test result, YouTube-learn report, update state | `enforce_report`, `selftest`, `yt_learn_report`, `update_state` | `enforce.php:62`, `history.php:125`, `selftest.php:98`, `ytlearn.php:24`, `appversion.php:114` | devices.*, policy_receipts |
| Diagnostic trace upload (keeps last 30 globally) | `trace` | inline `:409-420` | traces |

### 1.4 Old admin panel — `admin/*.php` (server-rendered forms, cookie `mg_admin`, admins are `users.is_admin=1`)

| Page | Actions | What it really does today |
|---|---|---|
| `setup.php` | create first admin | only when no `is_admin` user exists and app is detached from the platform |
| `login.php` | password login; platform: link old / bootstrap new | `users` table |
| `logout.php` | — | no-op when on platform |
| `index.php` | `approve`, `suspend`, `activate`, `delete` on **any** `users` row | lists every user of every account (no account filter, `:61-66`) |
| `user.php` | `policy`, `youtube`, `yt_add`, `yt_del`, `add_rule`, `del_rule`, `toggle_rule` (blocked for family children, `:37`) · `del_device`, `reset_usage` (not blocked) | see §5.1: the first seven are unreachable in practice |
| `alerts.php` | `ack`, `ack_all`, `reopen` (sets YouTube `restricted`) | the only place alerts are shown |
| `audit.php` | GET filter | shows only rows whose user has `account_id <= 0` |
| `categories.php` | `add`, `del` in the **global** domain catalog | affects all families |
| `market.php` | `add`, `del` in the **global** market stock; "what children install" counts | affects all families |
| `health.php` | `clear_log`, `probe_youtube`; shows env checks, last 10 device traces (URLs redacted for family users), `data/error.log` | — |

---

## 2. API actions, auth, and the `"public"` list

### 2.1 `api/index.php` (all 22 are in `app.json` → `public`; the list matches exactly, no missing and no stale entry — also asserted by `tests/gatepublic.php`)

| Action | Auth |
|---|---|
| `ping`, `platform_key` | none |
| `register` | none, **no rate limit** |
| `login` | username+password; 8 failures / 15 min per username (`auth.php:267`) |
| `pair` | one-time code; 8 failures / 15 min per IP |
| `policy`, `check`, `trace`, `yt_allowed`, `request`, `app_request`, `market_request`, `app_request_applied`, `requests`, `apps`, `search`, `enforce_report`, `selftest`, `yt_learn_report`, `app_usage`, `update_state`, `heartbeat` | Bearer device token via `requireUser()` (`:73`): token → user; 403 if the **account** is suspended/pending. The child's own `status` is not checked here (tokens are deleted on suspension instead). |

The header comment of the file (`api/index.php:5`) still lists 10 actions.

Other `public` entries: `parent/manifest.webmanifest`, `parent/sw.js`, `assets/**`, `download.php`, `privacy.html`, `setup/**` — all exist. `setup/**` also exposes `setup/package.json` and `setup/webadb-src/` (harmless). `parent/api.php?action=push_pending` is **not** public: the service worker calls it with the gate cookie.

### 2.2 `parent/api.php` (behind the gate; identity = platform `PLATFORM_USER` when attached, else cookie `mg_parent`)

- No auth: `me` (GET).
- Cookie only, GET, no CSRF: `push_pending`.
- POST + `X-Migdalor: 1`, no session: `login`, `link`.
- POST + `X-Migdalor` + session + `X-CSRF`: `logout`, `password`, `release_cleanup` (these three run **before** the `must_change_pw` gate at `:151`), then the 50 `switch` cases: `browsers`, `site_find`, `simulate`, `tasks`, `task_scan`, `task_add`, `task_end`, `selftest_request`, `selftest`, `history`, `history_compare`, `history_restore`, `children`, `child`, `child_add`, `child_password`, `child_delete`, `child_status`, `child_save`, `youtube`, `yt_add`, `yt_del`, `rule_add`, `rule_del`, `rule_toggle`, `device_update`, `device_update_cancel`, `device_del`, `pair_create`, `apps`, `market`, `market_release`, `market_add`, `market_remove`, `device_setting`, `offline_code`, `apps_posture`, `app_limit`, `apps_new`, `chrome_managed`, `app_rule`, `activity`, `report_level`, `requests`, `app_request_decide`, `request_decide`, `push_key`, `push_sub`, `push_unsub`, `usage_reset`.
- Tenant isolation: every child action goes through `childOf(account_id, id)` (`children.php:22`); request decisions filter by `account_id`.
- Every action is referenced by `parent/app.js` (or `sw.js` for `push_pending`). No client call to a non-existent action.

### 2.3 `dev/api.php` (behind the gate; platform identity or cookie `mg_dev`)

- No auth: `me` (GET). POST + `X-Migdalor`, no session: `login`, `setup`, `link`, `link_new`.
- Session + CSRF (17): `logout`, `dev_invite`, `password`, `accounts`, `account`, `account_create`, `account_update`, `account_status`, `account_extend`, `parent_add`, `parent_invite`, `invite_all`, `parent_reset`, `parent_remove`, `system`, `brave_key`, `search_tick`.
- All are referenced by `dev/assets/app.js`.

### 2.4 `admin/*.php` — behind the gate; `requireAdmin()` on every page except `login.php`, `setup.php`, `logout.php`; POST forms carry a `csrf` field checked by `checkCsrf()` (`auth.php:252`). Actions listed in §1.4.

### 2.5 `download.php` — public, no auth; serves the APK from `data/apk/` (downloads it from the GitHub release on first hit), else 302 to GitHub.

---

## 3. Database as built (`lib/schema.php`, `lib/db.php migrate()`, `lib/search.php:36`)

SQLite file `data/app.sqlite`, WAL, `foreign_keys=ON`. Schema + migration run on **every** request (`db.php:49-51`).

### 3.1 Old single-user model (still the core)

| Table | Key columns | Status |
|---|---|---|
| `users` | id, username, password_hash, status, **is_admin**, **expires_at**, **email**, **note**, display_name, approved_at, last_seen_at, platform_sub, account_id (added) | The child **is** a `users` row. Also holds old-panel admins. `expires_at`: written only by `admin/user.php:87`; read by `accountState` on the login/pair path only (§6.6). `note`: written/read only by `admin/user.php`. `email`: written by `register` and platform admin linking. |
| `policies` | user_id PK, mode, posture, blocked_types, ad_block, timezone, days_mask, window_*, daily_quota_min, session_max_min, **max_devices**, allow_downloads, block_screenshots, keep_history, allow_pip, allow_background, chrome_managed + added: apps_posture, new_apps, home_sections, search_engine, report_level, device_settings (JSON), offline_grace_h, offline_content, **migrated_posture** | All live. `migrated_posture` is only a "migration ran" marker (never read as data). |
| `rules` | user_id, pattern, scope (exact/domain/domain_plus/**resource**), action, show_tile, sort_order, enabled, expires_at, task_id | Live. `sort_order` has no editor (only 0, or -1 for task pages). |
| `devices` | user_id, token_hash, device_name, device_id, last_seen_at + app_version, update_requested_at, perms, policy_version, policy_rev(_at), selftest_req/_done/_result/_at, yt_learn(_at), update_state/_at, enforce_report/_at, apps_reported | Live; 4 JSON blobs. |
| `usage` | (user_id, day) seconds | Live. |
| `audit` | user_id, at, kind, url, allowed, code, detail, seconds | Live, mixed purpose: nav history, blocks, login failures (rate limiter reads it), search counter, admin/platform events. |
| `category_rules`, `domain_categories`, `platform_rules` (+`shorts_v2` marker), `platform_items`, `video_owner` | — | Live. |
| `alerts` | user_id, kind, severity, title, detail, url, acked_at | Written by device API; read only by the old admin panel. |
| `traces` | user_id, label, device, sdk, body | Written by device API; read only by `admin/health.php`. |

### 3.2 Multi-tenant layer

`accounts` (status, expires_at, level_max, modules, max_children, max_devices, note) · `parents` (account_id, login, password_hash, must_change_pw, status, platform_sub) · `developers` (username, email, password_hash, platform_sub) · `admin_sessions` (token_hash, **kind** admin/dev/parent, user_id, csrf, expires_at) · `pair_codes` · `app_meta` (key/value: `apk_latest`, `brave_key`, `sign_sk`, `provision_sk`, `platform_login`).

### 3.3 Feature tables

`usage_batches` · `site_usage` · `access_requests` (site + app + market requests in one table: kind, package, device_id, minutes, apply_state, apply_error, applied_at, ends_at) · `device_apps` · `app_rules` · `app_limits` · `app_usage` · `market_apps` · `market_releases` · `tasks` · `policy_versions` · `policy_receipts` · `search_sources` · `search_pages` · `search_fts` (FTS5, optional) · `push_vapid` · `push_subs` · `push_state`.

### 3.4 Legacy / inert schema items

- `users.is_admin`, `users.email`, `users.note`, `users.expires_at`, `users.approved_at` — belong to the old "registered user approved by admin" model.
- `accounts.status = 'pending'` and `accountBlock()`'s "pending" branch (`accounts.php:239`): nothing creates a pending account (`accountCreate` always inserts `active`); reachable only if the developer sets it by hand.
- `parents.status`: never set to anything but the default `active` (no action changes it), yet checked in three places.
- `ACCOUNT_MODULES` contains `yt_closed` (`schema.php:22`): toggleable in the dev console (`dev/assets/app.js:17`), **never read** by the server.
- `ACCOUNT_LEVELS` has `device`: the server treats it exactly like `apps` (`appcontrol.php:70`); device settings are not gated by any level (§5.6).
- Write-only columns: `access_requests.decided_by`, `push_subs.last_ok_at`, `tasks.created_by`, `devices.update_at` is read, `accounts.approved_at` (written, never read).
- Schema comment `schema.php:396` describes a `rule_id` column on `access_requests` that does not exist.
- Stale comment block `schema.php:295-297` ("כניסות לפאנל") sits above `pair_codes`, not above `admin_sessions`.

---

## 4. Dead code (each verified with grep over `lib api admin dev parent download.php`)

### 4.1 Functions with no production caller

| Function | Where | Notes |
|---|---|---|
| `enforceStatus()` | `lib/enforce.php:42` | no caller anywhere, not even tests |
| `openAlerts()` | `lib/alerts.php:95` | only `tests/integration.php`; `admin/alerts.php:36` runs its own SQL |
| `requestPendingCount()` | `lib/requests.php:90` | only a test |
| `serverUrlToken()` | `lib/signing.php:99` | only `tests/signing.php`; the server never signs a server-URL change |
| `verifyToken()` | `lib/signing.php:54` | only tests (verification happens on the device) |

### 4.2 Dead values / branches

- Audit kind `'check'` is filtered for in `children.php:348` and `activity.php:142,144` but never written (only `'nav'` is).
- `SETTING_STATES['needs_action']` is reachable only via result `blocked_by_apps`; fine — listed for completeness, not dead.
- `policyFor()` fallback array (`db.php:418-425`) lacks every column added later; callers paper over with `?? default`.
- `heartbeat` legacy `seconds` path (`heartbeat.php:56-60`) — kept for app versions < the batch protocol; the `upgradeBlock()` path (`appversion.php:174`) exists only for devices that send no version header (pre-1.43).

### 4.3 Effectively dead (reachable in code, unreachable in data) — see §5.1 for the proof

- `admin/user.php` actions `policy`, `youtube`, `yt_add`, `yt_del`, `add_rule`, `del_rule`, `toggle_rule` and the whole edit form (`:189-~480`), plus `lib/ui.php` `MODE_LABELS`, `POSTURE_LABELS`, `SCOPE_LABELS`, `YT_MODE_LABELS`, `DAY_NAMES`, `secOpen/secClose` that only that form uses.
- `admin/audit.php` as an activity viewer (it can only show rows of deleted users and `user_id = 0` events).
- `lib/privacy.php adminSeesActivity()` "true" branch.

### 4.4 Files

- `dev/appetize.json` — `publicKey` is empty; the Appetize panel shows only a hint.
- `setup/` — static WebADB page; makes no call to this server (no `fetch`, no `.php` reference).
- No `cron/` directory exists, although `SPEC.md:266,274,332` describes `cron/run.php`. All periodic work is piggy-backed on requests with `mt_rand` (`api/index.php:544-545`, `parent/api.php:426`, `heartbeat.php:40`) or after-response hooks (`searchTickAfterResponse`, `pushAfterResponse`).

---

## 5. Contradictions and duplicates

### 5.1 `adminSeesActivity()` can never be true once any account exists **[run]**

`migrateToAccounts()` runs on every DB open and does `UPDATE users SET account_id = <first account> WHERE account_id = 0` (`db.php:284-287`); it also creates the "main account" as soon as one user exists (`db.php:263-282`). So every `users` row — children, legacy users, and the admins themselves — has `account_id > 0` from the next request on. Consequences:

- `admin/user.php:37` refuses all policy/rule/YouTube edits for every user → the old panel's permission editor is dead.
- `admin/audit.php:19` shows only audit rows with no matching user.
- `admin/health.php:156` and `admin/alerts.php:37` always take the redacted branch.
- `tests/privacy.php` tests the "admin sees" branch with data that cannot exist in production.

### 5.2 What the old admin panel can still do to family children (not blocked by §5.1)

- `admin/index.php`: approve / suspend (deletes device tokens) / activate / **delete** any user of any family (`:19-58`). Its delete is a bare `DELETE FROM users` (`:51`) — unlike the parent's `childDelete()` (`children.php:69`) it leaves the child's `audit`, `alerts`, `traces` rows behind **[run]**. It can also delete another admin.
- `admin/user.php`: `del_device`, `reset_usage` on any child (`:130-135`, not in `$histAdmin`).
- `admin/alerts.php`: `reopen` writes YouTube mode `restricted` for any `user_id` (`:26-32`) with no `childOf`, no entitlement check (`youTubeModesFor`), and not recorded in policy history.
- `admin/categories.php` / `admin/market.php`: edit global catalogs that change what every family's children can open.

`app.json` labels this panel "🔐 פאנל הרשאות (זמני)"; README `:306` says it stays "until the parent app in stage 3" (stage 3 is done).

### 5.3 Three back-office identities, two "admin" notions

- `developers` table (dev console, cookie `mg_dev`) vs `users.is_admin = 1` (old panel, cookie `mg_admin`). The one-time migration copies each admin into `developers` **and** `parents` with the same password hash (`db.php:272-280`); afterwards the three rows drift independently.
- One sessions table (`admin_sessions`, `kind`), three cookies (`auth.php:138`), cookie path = script directory.
- Two CSRF mechanisms: form field `csrf` (`auth.php:252`, admin) vs header `X-CSRF` + `X-Migdalor` (`json.php:47-57`, dev/parent).
- Two login modes per interface: platform identity (`platformSession`) or local password (`passwordLoginOpen()` consults the platform config over HTTP, cached 60 s in `app_meta`).
- An admin row is also a valid device login: `do=login` selects from `users` with no `is_admin` filter (`api/index.php:301`).

### 5.4 Two ways for a device to authenticate

`do=login` (username `k######` + generated password, handed to the parent by `child_add` / `child_password`) and `do=pair` (one-time code). README `:369` says password login "remained as a backup, without self-registration" — but `do=register` is still implemented, public, and still present in the Android client (`Api.kt:166`). The two paths differ: `login` evaluates `accountState()` on the raw `users` row (legacy `users.expires_at`, no account status/expiry), `pair` does not.

### 5.5 Two JSON helper sets with different names

`api/index.php:38-70` defines `out/bad/body/field`; `lib/json.php` defines `out/fail/body/str/num`. `parent/api.php:218` calls `bad()` — which exists only in the other file (§6.1).

### 5.6 Entitlements: enforced in some paths, not in others

| Entitlement | Checked when saving | Checked at run time |
|---|---|---|
| `yt_filtered` (YouTube modes) | yes (`children.php:254`) | **no** — `ruleSetFor()` (`db.php:544`) uses the stored mode. Removing the module does not close YouTube for children already configured. Old panel passes all modes (`admin/user.php:106`); `admin/alerts.php` reopen and `policyRestore()` bypass it **[run]** |
| `reports_full` | yes (`activity.php:50`) | **no** — `reportLevel()` (`activity.php:34`) returns the stored `full`; `policyRestore()` restores it **[run]** |
| `search_index` / `search_web` | n/a | yes for the child (`search.php:419-428`); **no** for the parent's `site_find`, which calls Brave regardless (`sitefind.php:66`) and has no rate limit |
| `level_max` apps | read paths yes (`appsPayload`, `appsList`); `market*`, `chrome_managed`: yes | writes `apps_posture`, `apps_new`, `app_rule`, `app_limit`, `market_remove`: **no check** (harmless while the payload is gated) |
| `level_max` device | — | **never checked**: `device_setting` and the `device` block of the policy are served to every account (`api/index.php:197`, `parent/api.php:376`) |
| `yt_closed` | — | never read |
| `accounts.max_devices` vs `policies.max_devices` | two independent device limits: account quota refuses a new device; per-child limit silently evicts the oldest (`auth.php:74-83`) | — |

### 5.7 Old panel policy form vs `childPolicySave()`

README `:357` claims "`lib/children.php` is the only place that changes a child and policy; `admin/user.php` goes through it too". False for the `policy` action: `admin/user.php:47-102` writes `policies` directly, without the caps (`daily_quota_min ≤ 1440`, `max_devices ≤ 20`), without time-format validation, and it writes `users.expires_at` unvalidated. (Currently unreachable, §5.1.)

### 5.8 Smaller duplicates

- `cleanPackage()` (`appcontrol.php:74`) ≡ `marketPackage()` (`market.php:34`).
- The pending/day quota block is copied three times: `requests.php:49-53`, `apprequests.php:55-60`, `:91-96`.
- `expiryState()` (`accounts.php:48`) is a pure alias of `expiryStage()` (`policy.php:417`).
- Two outbound HTTP clients: `httpGet()` (`platforms.php:130`) and SSRF-guarded `safeHttpGet()` (`safefetch.php:81`).
- Child suspension is implemented twice: `parent/api.php:271-277` and `admin/index.php:37-43`; child approval too (`child_status → active` works on a `pending` row; `admin/index.php` `approve`).
- "Alerts": the README (`:266`) says a high-severity alert "appears on every page of the panel" — true only for the old admin panel (`ui.php:232,254`). The parent PWA has no alerts at all (0 references in `parent/app.js`); an enforcement gap silently turns the child's YouTube off and the parent is not told.
- Hard-coded production URLs: `appversion.php:21-22`, `platform.php:26,197`, `download.php:15` (while `server_url` is configurable in `data/config.json`).

### 5.9 Docs vs code (server side only)

- `SPEC.md:93` — "self-registration from the parent app, awaiting your approval": not implemented; accounts are created only by the developer.
- `SPEC.md:266,274,332` — `cron/`: does not exist.
- `README.md:5` still opens with the old product description (a browser gated by registration, per-user policy set by an admin). `README.md:227-228` install steps describe `admin/setup.php` + users registering from the app.
- `lib/accounts.php:6-7` — "no query here on audit…": `developerInvite` and logins write to `audit`.
- `api/index.php:5` action list is 12 actions short.

---

## 6. Bugs

### 6.1 `selftest_request` with no connected device → HTTP 500 **[read]**
`parent/api.php:218` calls `bad(...)`; `bad()` is defined only in `api/index.php:51`, which `parent/api.php` does not include. PHP throws `Error: Call to undefined function bad()`, caught at `:470` → generic "שגיאת שרת" 500 and an entry in `data/error.log`, instead of the intended message. Should be `fail()`.

### 6.2 Approving one request during a blocked time closes **all** the child's pending requests **[run]**
`requests.php:134-139`: after an approval, every other pending request is re-evaluated and marked `approved` unless it is denied for a non-time reason. But `evaluate()` returns the time verdict (`day_blocked` / `outside_window`) **before** it looks at the URL (`policy.php:532-536`), so while the child is outside the allowed day/window every pending request — unrelated sites, and app/market requests too (no `kind` filter) — is stamped `approved` with the first request's scope, without any rule being created. Demo: 3 pending (2 sites + 1 app) → all `approved`, 1 rule; the app request then appears in `appDecisions()` to the device as `approved, scope=page, apply_state=''`. The parent sees "and N more requests this opens"; the child is told "approved" and stays blocked.

### 6.3 Open self-registration lands in the first family's account **[read]**
`api/index.php:261-287`: `do=register` is public, has no rate limit, and inserts a `pending` user into `MIN(accounts.id)`. Effects: (a) strangers' rows appear at the top of that family's children list (`parent/api.php:241`) and the parent can activate them with `child_status`; (b) pending rows count toward `max_children` (`children.php:42`), so anyone can fill the first account's quota and block `child_add`; (c) unbounded row growth. README says self-registration was removed.

### 6.4 Removing a seed domain classification is silently undone **[run]**
`admin/categories.php:37` deletes the row; `seedCatalog()` (`db.php:296-310`) re-inserts all seed rows whenever the seed count is below the catalog size — i.e. on the very next request. The panel says "הסיווג הוסר".

### 6.5 Policy restore bypasses entitlements **[run]**
`history.php:179-228` writes back every `policies` column and all `platform_rules` from the snapshot with no re-validation: YouTube `full` and `report_level = full` come back on an account that no longer has `yt_filtered` / `reports_full`. Same root cause as §5.6.

### 6.6 Legacy `users.expires_at` still decides on the login/pair path **[run]**
`accountState()` uses `account_expires_at ?? expires_at` (`policy.php:444`). With a device token the account value is present; on `do=login` / `do=pair` the raw `users` row is passed (`api/index.php:310,330,347`), so a stale per-user `expires_at` (set by the old panel) yields `released` → the login response carries `state.code = released` and a **signed release token** (`api/index.php:100`) that tells the device to drop all restrictions. Conversely a really expired/suspended account is not reflected in that first payload. Demo: same child → `released` via login path, `active` via token path. Only rows that already have `users.expires_at` set are affected.

### 6.7 Enforcement-gap lock destroys the previous YouTube mode and nobody in the family is told **[run]**
`alerts.php:46-51` overwrites `platform_rules.mode` with `off` (previous `full`/`restricted`/`learn` is lost; the change is not in policy history). "Reopen" exists only in the old admin panel and always sets `restricted`. The parent app shows no alert; the parent just sees YouTube "off". The trigger is a client-supplied `client_allowed` flag (`api/index.php:394-398`).

### 6.8 Parent's child card ignores account status/expiry **[run]**
`childCard()` (`children.php:358`) evaluates the raw `users` row, so `allowed_now` is `true` while the account is `pending` (device sees `pending`). `simulateSite()` does add the account fields (`simulator.php:46-47`) — the two parent views can disagree.

### 6.9 Duplicate device rows can exhaust the account device quota **[read]**
`accountDeviceQuotaFull()` exempts a `device_id` already registered (`accounts.php:247`), but `registerDevice()` always inserts a new row and never replaces the row with the same `device_id` (`auth.php:66-73`). With a per-child `max_devices > 1`, re-pairing the same phone accumulates rows; `accountDeviceCount()` counts them all, so a genuinely new device is refused while fewer physical devices exist. The parent also sees ghost devices (which make every enforcement row "partial/unknown").

### 6.10 `dev_invite` writes a developer id into `audit.user_id` **[read]**
`accounts.php:390` `audit($byDevId, 'dev_invite', …)` — the column holds child ids everywhere else, so the row is attributed to whichever child has that id (and is deleted with that child by `childDelete`).

### 6.11 Minor **[read]**
- `do=trace` keeps the last 30 traces **globally** (`api/index.php:418`): one device can evict every other device's traces.
- `children` listing triggers a 5-second crawler tick after every home-screen load (`parent/api.php:149`).
- `admin/health.php:45-49` "all tables exist" checks only the 11 original tables.
- `lib/signing.php:21` `SIGN_KEY_FILE` is hard-wired to `lib/../data/signing.key` and ignores `GB_DATA_DIR`.
- `dev/api.php:106` `password` is allowed while attached to the platform (the parent API blocks it, `parent/api.php:132`).
- `pair` failures of any kind (quota full, child suspended) are counted as guesses against the IP (`api/index.php:343`).

### 6.12 **[suspected]**
- `app_request_applied` accepts a request stamped by §6.2 (`status=approved`, `apply_state=''`)? No — `apply_state` must be pending/applied/failed (`apprequests.php:188`), so the device gets 409 for it; what the Android side does with a decision of scope `page` is unknown (out of scope).
- Secrets at rest in SQLite in clear: `app_meta.sign_sk`, `app_meta.provision_sk`, `app_meta.brave_key`, `push_vapid.private_pem`. The DB is protected only by `data/.htaccess` (`Require all denied`) — Apache-only.
- `policyFor()` + `policyRev()` hash the whole `policies` row including `updated_at`; any no-op save forces every device to re-pull.

---

## 7. Server-side writes

### 7.1 Under `data/` (`dataDir()`, overridable by `GB_DATA_DIR`)

| Path | Writer | Deploy exclude in `deploy.yml` |
|---|---|---|
| `data/app.sqlite` (+ `-wal`, `-shm`) | everything, `db.php:37` | yes (`guarded-browser/data/*.sqlite*`, `:407`) |
| `data/apk/migdalor-<code>.apk`, `.part`, `.lock` | `download.php:18-53` (public endpoint triggers the download) | yes (`guarded-browser/data/apk/`, `:408`) |
| `data/error.log` | `errors.php:24`; deleted by `admin/health.php:18` | no exclude (not in the repo, so rsync without `--delete` leaves it) |
| `data/search.lock` | `search.php:256` | no exclude (same) |
| `data/config.json` (`server_url`) | **read only** (`db.php:319`); no code writes it — placed by hand | no exclude; safe only as long as nobody commits a file with that name |
| `data/signing.key` | **read only** (`signing.php:25`); optional manual override of the DB key | same |

`data/.htaccess` and `data/index.php` are in the repo.

### 7.2 Outside `data/`

None by this app's own file writes. Other side effects outside the folder: PHP `error_log()` to the server's PHP log (`api/index.php:552`, `download.php:60`, `push.php:178`, `search.php:294`, `parent/api.php:169`), and outbound HTTP: platform `sso.php?action=config` and `provision.php` (`platform.php:181,234`), GitHub release `latest.json` / APK, YouTube oEmbed/HTML, Google Play page (`market.php:102`), Brave Search, Web Push endpoints, crawled sites (`safefetch.php`).

---

## 8. Tests

All 36 PHP files pass locally (PHP 8.4): 1106 assertions. CI workflow `.github/workflows/guarded-browser-tests.yml` runs them in levels (syntax → unit → integration → contract).

| File | Covers |
|---|---|
| `policy.php` (184) | pure permission engine: URL normalisation, rules, categories, YouTube verdicts, time, order of precedence |
| `integration.php` (81) | real schema on temp SQLite, migrations, queries, alerts, upsert |
| `requests.php` (63) | site access requests, decide scopes, push flush with fake sender |
| `parents.php` (59) | parent login, temp password, account isolation, `children.php` saves |
| `platform.php` (56) | platform linking/bootstrap for dev and old panel |
| `appcontrol.php` (52) | app reporting, rules, posture, payload |
| `accounts.php` (51) | accounts, parents, developers, quotas, expiry |
| `safefetch.php` (40) | SSRF guard with fake DNS/exec |
| `appversion.php` (37) | latest version cache, update request/offer/state |
| `activity.php` (34) | report levels, what is stored, downgrade deletes |
| `apprequests.php` (32) | app open requests, temporary grants, applied ack |
| `enforce.php` (30) | enforcement state from device capabilities/reports |
| `tasks.php` (29) | task-based temporary approval |
| `search.php` (28) | crawler with fake network, index, per-child filter, Brave |
| `selftest.php` (26) | self-test request → cases → verdict |
| `market.php` (25) | market stock, Play link, private app, release |
| `history.php` (20) | versions, receipts, restore |
| `apptime.php` (19), `heartbeat.php` (19), `chrome.php` (19) | app screen time; heartbeat contract; managed-Chrome lists |
| `marketrequest.php` (18), `settingstatus.php` (18), `ytlearn.php` (18) | market request; per-setting apply status; YouTube learn mode |
| `devicesettings.php` (16), `signing.php` (16) | device settings defaults/save; Ed25519 tokens |
| `api_contract.php` (15) | the **only** HTTP-level test of `api/index.php` (php -S) |
| `simulator.php` (14), `setup.php` (14), `sitefind.php` (13) | simulator; perms bitmask decoding; site finder |
| `pairing.php` (12), `privacy.php` (12) | pair code incl. concurrency; what the admin sees (+ greps `admin/*.php` source) |
| `homesections.php` (11), `offlinemode.php` (11) | home sections; offline mode settings |
| `offline.php` (6), `browsers.php` (5), `gatepublic.php` (3) | offline QR token; browsers screen; every `do=` is in `app.json` public |
| `setup.mjs`, `sw.mjs` | setup page logic; parent service worker |

### Gaps

- **No test executes `parent/api.php`, `dev/api.php`, or any `admin/*.php`** (only lib functions; `privacy.php` reads admin source as text). The 57 + 22 actions' routing, CSRF, `must_change_pw` gate, history hook and `childOf` wiring are untested — which is why §6.1 survived.
- `api_contract.php` covers a handful of the 22 device actions; `register`, `login` denial paths, `trace`, `search`, `apps`, `app_usage` over HTTP are not covered.
- No test for `requestDecide` while the child is time-blocked (§6.2), for `register` (§6.3), for seed re-insertion (§6.4), for entitlement removal after configuration (§5.6/§6.5), for `users.expires_at` on the login path (§6.6), for duplicate `device_id` rows (§6.9).
- `tests/privacy.php` asserts a branch that production data cannot reach (§5.1).
- `download.php` and `lib/push.php` real send path (`pushSend`, JWT) have no test beyond the fake sender.
- No test that `migrate()` is idempotent on an old-schema database file (only fresh DBs).

---

## 9. Questions only the owner can answer

1. Old `admin/` panel: retire it? If yes, where do its still-unique functions go — global domain catalog, global market stock, alerts, device traces / error log (developer console?), and who may delete a child.
2. Is `do=register` (self-registration into the first account) supposed to exist at all? And is username/password device login still wanted next to pairing codes?
3. When an entitlement is removed from an account (YouTube module, full reports, apps level) — should what is already configured stop working immediately, or keep working until the parent changes it?
4. What is level `device` meant to add over `apps`, and what is module `yt_closed`? Neither changes anything on the server today.
5. Enforcement-gap auto-lock of YouTube: keep it? Should the parent be notified and be the one who reopens (today only the old admin panel can see/reopen)?
6. Legacy per-user `users.expires_at` / `users.note` / `users.email`: drop, or is a per-child expiry wanted?
7. Should parents see alerts ("probing", "enforcement gap") at all?
8. `SPEC.md` describes cron and parent self-signup — still planned, or should the new spec describe the request-piggy-backed maintenance and developer-created accounts as the design?
