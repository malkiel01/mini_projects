# Audit — `guarded-browser/android/` (Migdalor child app), as built

Read-only audit. All paths relative to `guarded-browser/android/app/src/main/` unless stated; Kotlin files are in
`java/com/mbeplus/guardedbrowser/`. "Server" = `guarded-browser/api/index.php`.
Scope read in full: 58 Kotlin source files (~6,000 lines), manifest, gradle, all resources, 20 unit-test files,
`RELEASES.md`, `STORE.md`, `store/listing.md`. Nothing was built or run; device behaviour is inferred from code.

Labels: **[V]** verified by reading the code. **[S]** suspected (depends on Android platform behaviour or on
server/parent code outside scope).

---

## 1. Component inventory (manifest + real navigation)

| Component | Manifest | What it does | How it is reached | Reachable? |
|---|---|---|---|---|
| `GuardApp` (Application) | `AndroidManifest.xml:53` | `Api.init(Store)`; schedules `UpdateJob` (`GuardApp.kt:12-17`) | process start | yes |
| `PairActivity` | `:63` MAIN/LAUNCHER, exported | Pairing: scan QR (`migdalor:pair?c=..&s=..`) or type 8-char code → `do=pair`. Button "כניסה עם שם משתמש וסיסמה" → `LoginActivity` (`PairActivity.kt:53`). If already has token → Setup or Home | app icon; `HomeActivity.unpair()`; `SetupActivity.toPair()` | yes |
| `LoginActivity` | `:70` | **Legacy** username+password → `do=login` (`LoginActivity.kt:46`) | only from the `legacy` button on `PairActivity` (`res/layout/activity_pair.xml:54`) | yes (legacy, live) |
| `SetupActivity` | `:86` | Permission gate: 5 steps, all `required=true` (`Setup.kt:45-96`). "המשך" enabled only when all done | `PairActivity.goHome()` when `!Setup.ready`; `HomeActivity.onResume` when `!Setup.ready` (`HomeActivity.kt:103`) | yes |
| `HomeActivity` | `:79` exported, `singleTask`, HOME+DEFAULT category | Child home: search bar, sections (favourites, tasks, sites, YouTube, apps+market, my requests), ⚙️ "my settings" dialog, 🔄 sync. Policy refresh on every `onResume`. Can be the phone launcher | after pairing/setup; as launcher; `GuardService` notification; `MarketInstall` "done"; `UpdateActivity` when no longer required | yes |
| `BrowserActivity` | `:118` `singleTask`, PiP | Filtered WebView browser, heartbeat, usage meter, PiP/background playback, YouTube filter, tools menu | `HomeActivity.open(url)` (`HomeActivity.kt:507`), self-relaunch after approved request (`BrowserActivity.kt:899`) | yes |
| `BlockedActivity` | `:88` `singleTask`, excludeFromRecents | "App X is blocked / time is up / cannot uninstall Migdalor"; "ask parent to open"; polls `do=requests` | `AppGuardService.bounce()`; `HomeActivity.showBlockedApps()` | yes |
| `ParentActivity` | `:71` | Unfiltered WebView locked to `<server>/parent/` + platform login pages; deletes `mg_parent` / `mp_session` cookies in `onDestroy` | ⚙️ dialog → "👨‍👩‍👧 כניסת הורה" (`HomeActivity.kt:565`) — always offered, to the child too | yes |
| `FullSetupActivity` | `:87` | Guided "device owner via PC/ADB" (WebUSB page `<server>/setup/`): accounts, developer options, USB debugging; polls every 2 s for owner status | ⚙️ dialog → "🛡️ הגנה מלאה" only when not owner and not released (`HomeActivity.kt:558`) | yes |
| `UpdateActivity` | `:125` | Mandatory-update lock screen; owner → auto-start silent install; else button | `Updater.lock()` from Home/Browser/AppGuardService; full-screen notification from `UpdateJob` | yes |
| `CaptureActivity` (zxing lib) | `:74` | QR scanner | `PairActivity.scan`, `HomeActivity.offlineScan` | yes |
| `AppGuardService` (Accessibility) | `:93` | App blocking, per-app time, removal guard, update nag/check, grant timer, PACKAGE_ADDED receiver, hosts `MarketRobot` | enabled by user in Accessibility settings (Setup step) | yes |
| `GuardService` (foreground, mediaPlayback) | `:131` | Keeps process alive while browser plays in background/PiP; also used to show a "blocked" notification for 6 s | `BrowserActivity.onPause` / `refuse()` | yes |
| `UpdateJob` (JobService) | `:127` | Every ≥15 min with network: `do=policy` → `PolicySync.apply`; owner → silent update; else full-screen notification | `GuardApp.onCreate` | yes |
| `MigdalorAdmin` (DeviceAdminReceiver) | `:103` | Device admin / device owner component. Only overrides `onDisableRequested` (`DeviceAdmin.kt:20-23`) | Setup step; QR provisioning; `dpm set-device-owner` | yes |
| `Updater$InstallResult` (receiver) | `:129` | PackageInstaller session result | `Updater.install` | yes |

No component is unreachable. There is no boot receiver (the permission `RECEIVE_BOOT_COMPLETED` is only for the
persisted job, `AndroidManifest.xml:23`). There is no registration screen in the app.

Navigation gates in `HomeActivity.onResume` (`HomeActivity.kt:98-109`), in order: not paired → Pair; missing
required permission → Setup; update required → UpdateActivity; else refresh policy.

---

## 2. Capability inventory as built

| Capability | Main files | Server action(s) | Notes |
|---|---|---|---|
| **Policy sync** | `PolicySync.kt`, `Store.savePolicy` (`Store.kt:62-82`), `SyncRules.kt` | `policy` | 5 callers: Home (`HomeActivity.kt:125`), Browser (`BrowserActivity.kt:1315`), `UpdateJob` (`:29`), `AppGuardService.checkUpdate` (`:148`, every 5 min / 30 s with pending app request), `BlockedActivity` (`:133`), `FullSetupActivity` (`:58`). `RequestWatcher` (`AccessRequest.kt:99-100`) calls `policy` but bypasses `PolicySync` (see §6) |
| **Browser / WebView enforcement** | `BrowserActivity.kt`, `Policy.kt` (`PolicyEngine`) | `check`, `heartbeat`, `policy` | Local decision first (`decide`, `:50-55`); three hooks: `shouldOverrideUrlLoading` (`:321`), `shouldInterceptRequest` (`:350`), `doUpdateVisitedHistory`/`onPageFinished` → `enforceCurrent` (`:487`). Server confirms every allowed main-frame navigation after the fact (`verifyWithServer`, `:430`) and closes on disagreement. Order: time window → quota → session → ads → deny rule → blocked content type → Google search → allow rule → platform (YouTube) → category → posture (`Policy.kt:503-557`) |
| **Time window / daily quota / session cap** | `PolicyEngine.withinWindow/Quota/Session`, `UsageMeter.kt`, `UsageMath.kt` | `heartbeat` (batches) | Applies **only to the Migdalor browser**. Metered every 5 s while browser on screen or in background/PiP; heartbeat every 30 s only while `BrowserActivity` lives |
| **YouTube** | `PolicyEngine.youTubeVerdict` (`Policy.kt:395`), `YouTubeFilter.kt`, `YouTubeLearn.kt`, `YouTubeLearnMath.kt`, `BrowserActivity` `YtBridge` (`:689`) | `check` (unknown video → server), `yt_allowed`, `yt_learn_report` | Modes off / learn / restricted / full. In-page JS hides non-approved items and search; learn mode stops autoplay. Runs inside the Migdalor WebView only (m.youtube.com), not the YouTube app |
| **Search** | `HomeActivity.submitSearch/runSearch` (`:449-475`) | `search` | `search_engine=google` → opens google.com/search with `safe=active` in the browser; else server search. Home bar also filters tiles locally. Browser address bar only in `mode=browser` (`BrowserActivity.kt:214`) |
| **Access request (site)** | `AccessRequest.kt` (+`RequestWatcher`) | `request`, `requests`, `policy` | Offered for codes `not_listed`, `category_deny`, `yt_not_approved` only |
| **Pairing** | `PairActivity.kt`, `PairLink.kt` | `pair` | QR may carry a server URL (`Api.useServer`, `Api.kt:47`) |
| **Legacy login** | `LoginActivity.kt` | `login` | see §4 |
| **Parent login inside app** | `ParentActivity.kt` | (web: `<server>/parent/`, platform login) | not an API call; see §7 B12 |
| **Home screen / launcher** | `HomeActivity.kt`, `Setup.isHome/requestHome` (`Setup.kt:109-129`), `HomeMath.kt` | `policy`, `requests`, `apps` | Sections controlled by `policy.home_sections`; "apps" section forced on when Migdalor is the launcher (`HomeActivity.kt:203`) |
| **App control** | `AppPolicy.kt`, `AppGuardService.kt`, `Enforcer.kt` (suspend/hide), `NewAppMath.kt`, `AppsReport.kt` | `apps`, `policy` (`apps.*`) | Accessibility bounce (soft) + device-owner suspend/hide (hard). See §3, §6 |
| **App open request / temporary grant** | `BlockedActivity.kt`, `AppGrants.kt`, `AppGrantMath.kt` | `app_request`, `requests`, `app_request_applied`, `policy` (`apps.temp`, `apps.decisions`) | Grant end enforced locally on trusted clock |
| **Per-app daily time** | `AppGuardService.tickTime` (`:77-100`), `AppTimeMath.kt`, `AppPolicy.timeUp` | `app_usage` | Needs accessibility. 15 s tick, screen-on only |
| **Device settings (DPM)** | `Enforcer.kt` (`SETTINGS` map `:51-66`, `applySettings`, `results`), `SettingsMath.kt` | `policy` (`device`), `enforce_report` | 12 user-restriction keys + camera + screenshot. Always-on in owner mode: no factory reset, safe boot, add user, debugging (`Enforcer.kt:34-37`) |
| **Managed Chrome** | `Enforcer.applyChrome` (`:308`), `ChromeMath.kt` | `policy` (`apps.chrome`), `enforce_report` | Owner only: URL block/allow list, SafeSearch, no incognito |
| **Device-owner setup paths** | (a) QR provisioning — server `lib/appversion.php:63-68`; (b) `FullSetupActivity.kt` + server `setup/` (ADB `dpm set-device-owner`) | — | App has no provisioning handler activities (§7 B14) |
| **Market / robot install** | `MarketInstall.kt`, `MarketMath.kt`, `MarketRobot.kt`, `HomeActivity.appsSection/showMarketMore` | `market_request`, `apps`, `policy` (`apps.market`, `apps.market_more`) | Opens Google Play on the app page for 5 min; with accessibility on, a full-screen overlay hides Play and the service clicks "Install" |
| **Self-update** | `Updater.kt`, `UpdateActivity.kt`, `UpdateJob.kt`, `UpdateMath.kt` | `policy`/`heartbeat` (`update`), `update_state` | Mandatory. Owner: silent. Non-owner: user confirms. APK verified (package, version, cert, sha256) |
| **Offline behaviour** | `OfflineMath.kt`, `BrowserActivity.meter` (`:116-134`), `OfflinePolicy.kt` | — | Browser only: after 3 min without sync apply `offline_content` (all/approved/none); after `offline_grace_h` (1–72 h) browser refuses everything. App blocking keeps using the stored policy indefinitely |
| **Offline QR transfer** | `OfflinePolicy.kt`, `HomeActivity.scanParentCode` (`:45`) | — | Signed token `migdalor:policy?t=`; applies device settings + apps policy only (not web rules) |
| **Signed release ("subscription ended")** | `Release.kt`, `Ed25519.kt`, `SyncRules.release`, `PolicySync.applyRelease` (`:51`), `Enforcer.release/relinquish` | `policy` (`release`, `sign_pubkey`, `account_id`, `child_id`) | Key pinned TOFU (`Store.kt:92`). Released ⇒ `Store.policy()` returns allow-all (`Store.kt:280`), no app blocking, owner restrictions cleared but ownership kept; unpair while released ⇒ `clearDeviceOwnerApp` (`HomeActivity.kt:612`) |
| **Self-test** | `SelfTest.kt`, `SelfTestMath.kt`, `Enforcer.readBack` | `policy` (`selftest`), `selftest` | No page loaded; evaluates URLs in the engine, reads back suspension and restrictions |
| **Reporting** | `EnforceReport.kt`, `AppsReport.kt`, `Api.updateState`, headers `X-Migdalor-App`, `X-Migdalor-Perms` (`Api.kt:114-116`), `Trace.kt` | `enforce_report`, `apps`, `app_usage`, `update_state`, `yt_learn_report`, `trace`, `check` (activity log + `client_allowed`) | `trace` only on long-press of ⋮ in the browser (`BrowserActivity.kt:211`), always with label `"pip"` (`:1215`) |
| **Browser extras** | `BrowserTools.kt`, `BrowserMath.kt`, `BrowserActivity.showMenu` (`:1010`) | — | bookmarks, find in page, text zoom, desktop UA, translate (Google element), dark mode, blocked-parts list (🧩), PiP, copy URL, ad hiding/skip |

---

## 3. Enforcement mechanisms and preconditions

Setup gate (`Setup.kt:45-96`): notifications (+full-screen-intent on API 34), battery-optimisation exemption,
device admin (or owner), accessibility, install-unknown-apps (or owner / API<26). All five are `required=true`.
"Home launcher" and "device owner" are not Setup steps; they are reported as bits `HOME=64`, `OWNER=32`.

| Feature | Needs | If the precondition is missing |
|---|---|---|
| Web filtering, YouTube modes, search, browser time window/quota/session, offline rules, screenshot flag in browser (`FLAG_SECURE`) | nothing (inside Migdalor's own WebView) | n/a. But the Setup gate refuses entry to Migdalor at all until all five permissions exist (`HomeActivity.kt:103`) |
| Blocking other apps (soft: HOME + `BlockedActivity`) | Accessibility | No blocking at all without owner. Server learns via `X-Migdalor-Perms` and `enforce_report.access=false`. Migdalor itself sends the child back to `SetupActivity` on next open, but other apps stay open |
| Blocking other apps (hard: `setPackagesSuspended`) | Device Owner | Not applied; `EnforceReport` sends `settings={}` / chrome `no_owner` (`Enforcer.kt:178-181`). System apps are **not** suspended under `deny_all` unless explicitly blocked (`Enforcer.kt:244-246`); Settings app is never suspended (`Enforcer.kt:230`) |
| Blocking the Settings app | Accessibility (even in owner mode) | Not blocked. Also open for 3 min whenever Migdalor itself opened a settings screen (`AppPolicy.kt:30-33`, `:92-94`) |
| Per-app daily time limit | Accessibility (even in owner mode — `withTime=false` for suspension, `AppPolicy.kt:77-81`) | Not counted, not enforced, nothing reported |
| Temporary grant expiry while the app is open | Accessibility (timer in service) or owner (re-suspend happens on next `Enforcer.apply`, which itself is triggered from the service or a sync) | Without accessibility in owner mode the re-suspend waits for the next policy sync (`UpdateJob` ≥15 min, or opening Migdalor) |
| Hiding apps (`setApplicationHidden`) | Device Owner | App is only blocked (server also sends hidden apps in `blocked`); it is filtered out of Migdalor's own lists (`HomeActivity.kt:313-315`, `:588-589`). Invisible to the child only if Migdalor is the launcher — and the stock launcher is never blocked (`AppPolicy.kt:85`) |
| Device settings (wifi, mobile data, tethering, bluetooth, location, usb, install apps, unknown sources, uninstall apps, date/time, accounts, vpn, camera, screenshots) | Device Owner | Not applied; each key reported `no_owner`. The parent UI can set them regardless |
| Uninstall protection (hard) + no factory reset / safe boot / add user / debugging | Device Owner | — |
| Uninstall protection (soft) | Device Admin active + Accessibility | Admin alone only forces "deactivate admin first". Accessibility watches `com.android.settings` classes containing `DeviceAdmin` / `InstalledAppDetails` / `AppInfoDashboard` and `*packageinstaller*` + `Uninstall`, then checks the window mentions "מגדלור" (`AppGuardService.kt:196-208`). Disabled in owner mode, when released, and during the 3-minute settings pass |
| Managed Chrome | Device Owner (+ Chrome installed) | `chrome=no_owner` / `not_installed` |
| Silent self-update | Device Owner | Child must confirm in Android's installer; update screen is forced by accessibility service every 2 min on app switch (`AppGuardService.kt:115-121`) or by a full-screen notification (needs notification + FSI permission) |
| Market install: Play opened for 5 min | Play installed + Google account; in owner mode the window also lifts `DISALLOW_INSTALL_APPS` (`Enforcer.kt:195-196`) | throws → toast "Play not found" |
| Market robot (overlay + auto-click) | Accessibility | Play is shown openly to the child for the window |
| "Stray" detection (other app installed during window) | Accessibility (the `PACKAGE_ADDED` receiver lives in the service, `AppGuardService.kt:42-54`) | Not detected |
| Offline QR scan when camera is blocked | Device Owner (to lift camera, `Enforcer.allowCamera`) — otherwise camera is not blocked anyway | — |
| App list visible to child | Home section "apps" on, or Migdalor is launcher | — |

What works with **no** special permission in principle (but is still behind the Setup gate): the filtered browser only.

---

## 4. Legacy from the old product

| Item | Where | Status |
|---|---|---|
| Username + password login screen | `LoginActivity.kt`, `res/layout/activity_login.xml`, button `legacy` in `activity_pair.xml:54-57`, `Api.login` (`Api.kt:171`), server `do=login` (`api/index.php:293-331`) | **Live and reachable** from the first screen. Comment calls it a "backup" (`PairActivity.kt:18`, `LoginActivity.kt:12-13`). After login it goes straight to Home (no explicit Setup step, but Home's gate catches it) |
| Self-registration | `Api.register` (`Api.kt:164-169`) | **Dead in the app** (no caller, no screen). Server `do=register` is still live and unauthenticated (`api/index.php:261-287`; attaches the new `pending` user to `MIN(accounts.id)`) |
| "User" vocabulary | payload `user{id,username,name,status}` — app reads only `user.name` (`Store.kt:73`); `Store.clear` comment "יציאה מהחשבון … של המשתמש" (`Store.kt:49`); `RuleSet` comment "על משתמש" (`Policy.kt:134`); refusal texts "בחשבון שלך", "המנהל מפעיל זאת" (`Policy.kt:397,430,533`; `BrowserActivity.kt:1172`); `Api.call` doc "הרשמה, כניסה" (`Api.kt:96`) | Live strings/comments from the old product. Identity used for security is `account_id` + `child_id` (`Store.kt:99-116`) |
| `mode` = `kiosk` / `browser` | `Policy.kt:45,69-70` | Live. Only effects: address typing in browser (`BrowserActivity.kt:214`), URL typing on home (`HomeActivity.kt:163,455`), wording of one refusal (`Policy.kt:555`). Default when missing is `kiosk` + `deny_all` |
| `max_devices` / "admin panel" language | server-side; app texts "הוא מופיע בפאנל תחת אבחון" (`BrowserActivity.kt:1216`), "המנהל" | Live strings |
| Tiles fallback from rules for "old server" | `Store.tiles()` (`Store.kt:349-355`) | Compatibility path; live only if server sends no `tiles` |
| Many "old server" fallbacks | `SyncRules.isStale` (`issued_at=0`), `Store.childId` 0, `updateSha` empty, `deviceSetting` null → defaults (`Enforcer.kt:51-66`), `HomeMath.ALL` when no `home_sections`, `AppGrants.reconcile` without `temp` | Live compatibility code; unnecessary if server and app are released together |
| Hard-coded server URL | `build.gradle.kts:24-25` `API_BASE` default `https://mbe-plus.com/mini_projects/guarded-browser/`; overridable by `-PapiBase`, by pairing QR `s=` (`Api.useServer`), and by `server_url` in any OK response after a `ping` (`Api.maybeMove`, `Api.kt:67-93`) | Live |
| Package / app id `com.mbeplus.guardedbrowser`, theme `Theme.GuardedBrowser`, prefs `gb_secure`/`gb_plain`, JS bridge `GBMedia`, channel `gb_guard`, ids `gb-style`/`gb-ads`/`gb-pin` | throughout | Old product name baked into identifiers; cannot change the package id without reinstall |
| Diagnostics label `"pip"` for every trace | `BrowserActivity.kt:1215` | Leftover from the PiP debugging period |
| Foreground service type `mediaPlayback` + text "הצפייה ממשיכה" | `AndroidManifest.xml:131-132`, `GuardService.kt` | From the "video browser" product; today also carries enforcement heartbeat |

---

## 5. Dead code (verified by grep across `main/` and `test/`)

| # | Item | Location | Evidence |
|---|---|---|---|
| D1 | `Api.register()` | `Api.kt:164-169` | no caller anywhere |
| D2 | `DeviceAdmin.lock()` | `DeviceAdmin.kt:41-43` | no caller. Therefore the only declared admin policy `<force-lock/>` (`res/xml/device_admin.xml:7`) and the explanation "לנעול את המסך בעת הצורך" (`DeviceAdmin.kt:38`) describe nothing the app does |
| D3 | `AppTimeMath.leftMs()` | `AppTimeMath.kt:41` | only used in `AppTimeMathTest.kt:48` |
| D4 | Hidden button `@+id/pip` | `res/layout/activity_browser.xml:33-35` | comment says "the code uses it"; no `b.pip` reference exists |
| D5 | `@drawable/bg_status_ok` (+ colour `ok_soft` only used by it) | `res/drawable/bg_status_ok.xml` | not referenced from code or layouts |
| D6 | "recommended" (optional) step branch | `SetupActivity.kt:59,73` ("מומלץ", "אפשר להמשיך. את המומלצים…") | every step in `Setup.steps` is `required=true`; `allFlags()` (`SetupActivity.kt:46`) only serves this branch |
| D7 | `MarketMath.action(installed=true)` → `"open"` | `MarketMath.kt:67` | sole production caller passes `false` (`HomeActivity.kt:334`); only the test hits it |
| D8 | Offline code `"yt_channel_allowed"` | `OfflineMath.kt:18` | `PolicyEngine` never produces this code (channels yield `yt_item_allowed`, `Policy.kt:445`) |
| D9 | Return value of `AppGrants.reconcile` (`started`) | `AppGrants.kt:29-41`, `AppGrantMath.Result.started` | caller ignores it (`PolicySync.kt:37`) |
| D10 | `PolicyEngine.evaluate(declaredType=…)` and MIME table `TYPE_MIME` | `Policy.kt:293-304,504,530` | no production caller passes a declared type; content type is decided by URL extension only. Server `check` accepts `content_type` (`api/index.php:376`) but the app never sends it |
| D11 | `Api.heartbeat(seconds=…)` | `Api.kt:264-267` | always `0` (`BrowserActivity.kt:444,1395`); usage travels in `batches` |
| D12 | `Api.check(mainFrame=false)` | `Api.kt:194` | every caller passes `true` |
| D13 | `UsageMath.GRACE_MS` | `UsageMath.kt:20` | only the default of a parameter that the single caller always overrides (`BrowserActivity.kt:121`) |
| D14 | `@+id/title` in `activity_login.xml` | layout | unused id (harmless) |
| D15 | Doc reference to `ServerVerdict.page()` | `ServerVerdict.kt:15` | function does not exist |
| D16 | Orphan KDoc lines with no function | `Api.kt:222` (heartbeat url doc above `apps`), `Policy.kt:185-188` (hostMatches doc above Google block), `Policy.kt:559-560` (empty "JSON parsing" header), `Enforcer.kt:70` ("מפעיל או מסיר כל הגדרה" above `allowCamera`), `BrowserActivity.kt:1194-1204` (pinVideo doc above `sendTrace`) | misplaced comments |

No dead classes, activities, layouts or manifest entries were found. `strings.xml` has only 2 strings, both used;
all UI text is hard-coded Hebrew in Kotlin/layouts.

---

## 6. Contradictions and duplicate mechanisms

**C1. Four overlapping ways to "remove" an app from the child, with different coverage.**
Accessibility bounce (`AppGuardService.kt:129-131`), owner suspend (`Enforcer.kt:214-217`), owner hide
(`Enforcer.kt:210-222`), and launcher filtering (`HomeActivity.kt:313-316`). They do not share one list:
- Settings app: accessibility only. System apps under `deny_all`: accessibility only (not suspended). Time-up apps: accessibility only. New-app default and "strays": both.
- A hidden app is also suspended (it stays in `block`).
- In owner mode a suspended app never reaches `BlockedActivity`; the child must go ⚙️ → "אפליקציות חסומות" (`HomeActivity.kt:556`), and hidden apps are excluded from that list, so a hidden app cannot be requested at all.

**C2. Two launchers of truth for "hidden".** Manifest comment (`AndroidManifest.xml:77-78`) and `Setup.kt:32` say
"with Migdalor as home, hidden works without device owner". The code never blocks other launchers
(`AppPolicy.kt:85`, `store.launchers` = every HOME-capable package), and the "apps" section shows *all allowed*
apps, not a curated set. Being the launcher is optional and can be reverted by the child in Settings (unless Settings is blocked).

**C3. Browser time rules leak into app launching.** `HomeActivity.allowed` comes from the server's *browser*
state (window/quota/suspension, `HomeActivity.kt:136-139`). When it is false every tile is disabled, including
app tiles (`HomeActivity.kt:290-291`, `:356`) and market install (`:336`). If Migdalor is the launcher, a spent
browsing quota or closed browsing window stops the child from opening any allowed app from the home screen —
while `AppGuardService` itself would allow those apps. [V]

**C4. Two device-owner paths, documented as one.** `Setup.kt:19-21` and `DeviceAdmin.kt:17-18` state owner is
possible only by QR on a factory-reset phone. `FullSetupActivity.kt:17-25` implements owner *without* reset via ADB.
The UI in `FullSetupActivity` says "בלי לאפס את הטלפון".

**C5. Signed vs unsigned server move.** `Store.kt:85` and `Ed25519.kt:13-14` say `server_url` is signed and
rejected without a valid signature. `Api.maybeMove` (`Api.kt:67-93`, `:133-134`) accepts `server_url` from any OK
JSON response and only checks that the new host answers `ping` with `app=migdalor`. No signature check exists.

**C6. Policy application paths.** `PolicySync.apply` is the declared single path (`PolicySync.kt:6-14`), but
`RequestWatcher` saves a fetched policy with `store.savePolicy` directly (`AccessRequest.kt:99-100`): no staleness
check, no `policySeq`/clock anchor, no release handling, no `Enforcer.apply`, no update check, no listeners.
`OfflinePolicy.apply` is a third path (apps + device only).

**C7. Mode vs posture.** `mode` (kiosk/browser) and `posture` (deny_all/allow_all) are independent axes
(`PolicyEngineTest.postureIsIndependentOfMode`). Combination kiosk+allow_all = everything allowed but the child
cannot type an address; browser+deny_all = can type, nearly everything refused.

**C8. Accessibility disclosure vs behaviour.** `strings.xml:4` says the service reads screen content in exactly one
case (uninstall screens). `store/listing.md:85` says it reads only the foreground package name, "not screen
content". `MarketRobot.kt:57-91` searches Google Play's window for button texts and performs `ACTION_CLICK` on
"Install" on the user's behalf, behind an overlay.

**C9. `MarketMath.kt:7` says a stray app is "removed in device-owner mode".** The code only marks it blocked
(`MarketInstall.kt:62-66`); nothing uninstalls. `store.marketStrays` is only ever added to, never pruned.

**C10. Offline grace.** `OfflineMath` (per-policy `offline_grace_h`, 1–72 h) vs `UsageMath.GRACE_MS` (fixed 24 h,
unused). Grace applies to the browser only; app policy, device settings and grants have no expiry offline.

**C11. Trusted time is used inconsistently.** Trusted clock: rule expiry, window, grants, app time, offline window.
Device wall clock: market window (`MarketMath.open` callers), settings pass (`AppPolicy.kt:31,93`), install window
(`Enforcer.kt:147`), update nag throttles, offline QR `exp` check (`OfflinePolicy.kt:22,31`).

**C12. UI offers what the code cannot enforce.**
- Device settings panel: no effect without device owner (reported `no_owner`).
- "Hide app": no real hiding without owner (C2).
- `install_unknown = allowed`: reported as `needs_device` because Android still needs a per-app grant (`SettingsMath.kt:46-47`).
- `allow_downloads`: hands the URL to an external app via `ACTION_VIEW` (`BrowserActivity.kt:409-416`) — i.e. another browser or the download manager, outside the filter.
- Blocked content types: extension-based only (D10).
- `block_screenshots` in policy covers the Migdalor browser window only; the device-wide one is the separate `screenshot` device setting (owner).
- Daily quota / hours: browser only; per-app limits are a separate mechanism with a separate counter.

**C13. Release semantics.** "Released" clears even the always-on owner protections (factory reset, debugging,
uninstall block — `Enforcer.kt:256-267`) but keeps ownership. `OfflinePolicy.apply` still stores settings while
released but does not apply them.

**C14. Docs vs code in `android/` docs.**
- `STORE.md:46-47` lists only `BlockedActivity` as using `onBackPressed`; `HomeActivity.kt:96` does too.
- `STORE.md:33-35` describes a one-time keystore migration from `release.jks.enc`; only `keystore/signing.jks.enc` exists — the paragraph is history.
- `RELEASES.md` has three rows, all dated 2026-10-20; code comments record owner-requested changes on 2026-10-22/23 (market, robot, per-app time, browser tools) with no rows.
- `device_admin.xml:2` "screen lock only, for now" — lock is never used (D2), and the same receiver is the device-owner component.

---

## 7. Likely bugs

| # | Bug | Location | Label |
|---|---|---|---|
| B1 | **Trusted clock goes wrong after a reboot.** `trustedNow` treats the anchor as valid whenever `nowElapsed >= anchorElapsed`. After a reboot `elapsedRealtime` restarts; once uptime exceeds the stored anchor value the stale anchor is used again and returns `anchorServerMs + small delta` — a time in the past — until the next successful sync. Offline this re-opens expired grants/rules, shifts the day key and the hours window. Before that point it falls back to the wall clock the child can change. The unit test covers only `nowElapsed < anchor` (`UsageMathTest.kt:30-33`) | `UsageMath.kt:41-42`, `UsageMeter.kt:86-95` | [V] |
| B2 | **Heartbeat loops multiply.** `onResume` posts `beat` without removing a pending one; when the browser kept running in background/PiP (`onPause` keepGoing branch does not remove it) each return adds another self-re-posting chain | `BrowserActivity.kt:1299` vs `:1377-1379` | [V] |
| B3 | **`BrowserActivity` is `singleTask` with no `onNewIntent`.** If an instance is alive (PiP / background playback), opening another tile delivers the intent to the old instance, which ignores the new URL | `AndroidManifest.xml:121`, `HomeActivity.kt:507`; no `onNewIntent` in `BrowserActivity.kt` | [V] code, [S] exact task behaviour |
| B4 | **Background-playback notification kills playback.** Its content intent starts `HomeActivity` with `CLEAR_TOP`; Home is `singleTask` and below the browser in the same task, so the browser is destroyed. Same when Migdalor is the launcher and the child presses Home (non-PiP background mode) | `GuardService.kt:80-83` | [S] |
| B5 | **Non-http links close the whole browser.** `tel:`, `mailto:`, `intent:`, `market:` → `normalize` returns null → `bad_url` → `refuse()` (finishes the activity with a "blocked" dialog) instead of ignoring the click | `Policy.kt:172,514`; `BrowserActivity.kt:327-343` | [V] |
| B6 | **Sub-frame navigations are judged as main-frame** in `shouldOverrideUrlLoading` (`decide(url, true)` without checking `request.isForMainFrame`); a disallowed iframe navigation calls `refuse()` and closes the browser | `BrowserActivity.kt:321-343` | [V] code, [S] how often WebView calls it for iframes |
| B7 | **Crash on Android 7.0/7.1.** `UpdateJob.notifyUpdate` creates a `NotificationChannel` with no SDK check; `minSdk=24`, class exists from API 26. (`AppGrants.kt:121` and `GuardService.kt:66` do guard) | `UpdateJob.kt:65` | [V] |
| B8 | **`RequestWatcher` bypasses `PolicySync`** (see C6): an approved site request stores the policy without applying app/device enforcement, release, update, or the staleness guard — an older response can overwrite a newer policy | `AccessRequest.kt:99-100` | [V] |
| B9 | **Home `allowed` flag blocks app launching** (see C3) | `HomeActivity.kt:139,290,356` | [V] |
| B10 | **Camera setting probably always fails.** `device_admin.xml` declares only `<force-lock/>`; `setCameraDisabled` requires the admin to declare `<disable-camera/>` (SecurityException otherwise, swallowed → result `fail`). Also affects `Enforcer.allowCamera` | `res/xml/device_admin.xml:6-8`; `Enforcer.kt:77,94,128` | [S] |
| B11 | **QR pairing can strand the app on a wrong server.** `Api.useServer` persists the QR's `s=` before pairing succeeds; typed codes carry no server and never reset it; `Store.clear` keeps `api_base` | `PairActivity.kt:65`, `Api.kt:47-53`, `Store.kt:50-54` | [V] |
| B12 | **Parent session can survive in the child's WebView cookie jar.** Cookie deletion happens only in `ParentActivity.onDestroy` (not guaranteed: process kill, swipe from recents). The cookie store is shared with `BrowserActivity`. Cookie names `mg_parent` / `mp_session` are hard-coded | `ParentActivity.kt:51-62` | [S] |
| B13 | **Unhide may be recorded as a "stray install".** `setApplicationHidden(false)` makes Android broadcast `PACKAGE_ADDED`; `MarketInstall.start` itself calls `Enforcer.apply` right after opening the window (and un-hides Play if it was hidden). Any package un-hidden during a market window is added to `marketStrays`, which is never pruned | `MarketInstall.kt:22-26,49-66`, `Enforcer.kt:212`, `AppGuardService.kt:42-46` | [S] |
| B14 | **QR device-owner provisioning likely fails on Android 12+.** No activity handles `GET_PROVISIONING_MODE` / `ADMIN_POLICY_COMPLIANCE`, and the admin receiver has no `PROFILE_PROVISIONING_COMPLETE` filter | `AndroidManifest.xml:103-110`; server `lib/appversion.php:63-68` | [S] |
| B15 | **Expensive work on every accessibility event.** `Updater.required()` builds a new `Store` (EncryptedSharedPreferences + MasterKey) on each window change; `MarketInstall.tick` every 15 s; `AppPolicy.openSettings`, `Updater.note/recover` likewise. `store.launchable` / `appsBlocked` etc. re-parse JSON on each access inside `AppPolicy.blocked` | `Updater.kt:80`, `AppGuardService.kt:115`, `MarketInstall.kt:75-76`, `Store.kt:273-276` | [V] code, [S] impact |
| B16 | **Offline QR expiry uses the device clock**, not the trusted clock (replay is still prevented by `iat`) | `OfflinePolicy.kt:22,31` | [V] |
| B17 | **`Trace.reset()` on every browser open** discards enforcement/update/market trace lines logged outside the browser; traces can be sent only from the browser | `BrowserActivity.kt:182` | [V] |
| B18 | **Translate exception is page-global.** After the child taps "translate", any sub-resource from `*.gstatic.com`, `translate.google.com`, `translate*.googleapis.com` bypasses the engine (including ad/type rules) until the next page start | `BrowserActivity.kt:356`, `BrowserMath.kt:53-59` | [V] |
| B19 | **`isYouTubeAsset` uses substring host match** (`host.contains("gstatic.com")` etc.), so `evil-ytimg.com.example` style hosts pass as assets — only reachable as a sub-resource inside a YouTube-platform URL, so low impact | `Policy.kt:387-391` | [V] |
| B20 | **`refuse()` before listeners are set** in `onCreate` leaves `PolicySync.listen(onPolicyChanged)` registered (fine, removed in `onDestroy`) but `onResume` still calls `refreshPolicy()` on a closing screen | `BrowserActivity.kt:176-180,1303` | [V], minor |
| B21 | **Removal guard is class-name based** on `com.android.settings` only; OEM settings screens with other class names, and the Accessibility settings screen itself (turning the service off), are not guarded | `AppGuardService.kt:200-205` | [V] code, [S] per-OEM |

---

## 8. Server API actions

**Called by the app (20):**
`ping` (GET, `Api.kt:74`), `pair`, `login`, `policy`, `check`, `heartbeat`, `yt_allowed`, `yt_learn_report`,
`request`, `requests`, `app_request`, `app_request_applied`, `market_request`, `apps`, `app_usage`, `search`,
`enforce_report`, `selftest`, `update_state`, `trace`.

**Defined in `Api.kt` but never called:** `register` (`Api.kt:164`).

**Offered by the server, never called by the app:** `register` (`api/index.php:261`), `platform_key`
(`api/index.php:254`, not a device action). All other `do=` branches are used.

**Called by the app but missing on the server:** none.

**Field-level mismatches:**
- `check`: server reads `content_type` and `session_sec` (`api/index.php:376-378`); app sends neither (`Api.kt:194-199`) → server evaluates session as 0 and type by URL only.
- `heartbeat`: `seconds` always 0 (kept for old clients).
- Policy payload fields the app ignores: `user.id/username/status`, `state.used_today_sec`; app-side reads of fields I did not see in the payload section I read: none.
- Server returns `quota_left_sec` in heartbeat; app does not use it there.
- App sends headers `X-Migdalor-App` (version code) and `X-Migdalor-Perms` (permission bits) on every call, including unauthenticated ones.

---

## 9. Unit tests

20 test classes, 176 `@Test` methods, all pure-JVM (`junit:4.13.2` only; no Robolectric, no instrumented tests).
CI runs `gradle test` before building (`.github/workflows/android.yml:91-92`).

| Covered | Test file (tests) |
|---|---|
| Web policy engine: normalisation, scopes, deny-wins, categories, content types, YouTube parsing/modes/search endpoints, ads, window/quota, Google safe search | `PolicyEngineTest` (33) |
| Update rules (install window, archive checks) | `UpdateMathTest` (20) |
| Sync rules (staleness, release transitions, claims) | `SyncRulesTest` (16) |
| Device-setting result mapping | `SettingsMathTest` (14) |
| Server verdict parsing | `ServerVerdictTest` (11) |
| Usage/time maths, day key, trusted clock (partial — see B1) | `UsageMathTest` (10) |
| Offline gate/status | `OfflineMathTest` (9) |
| Temporary grants | `AppGrantMathTest` (9) |
| Per-app time, self-test states, YouTube learn, market window/robot step, Ed25519 verify, pair link, access-request eligibility, browser maths, enforce maths, chrome spec, new-app, home maths | 7,7,7,6,5,4,4,4,4,2,2,2 |

**Obvious gaps (nothing tests these):**
- `AppPolicy.blocked` — the single decision function for app blocking (precedence of release, ALWAYS, launchers, market window, grant, time-up, settings pass, allowed, strays, blocked, new-app, posture).
- `Enforcer` (block list, suspend/hide ordering, release/relinquish, install window interplay) and `EnforceReport`.
- `Store` (JSON persistence, identity pinning, `savePolicy`/`saveApps`, `clear`).
- `PolicySync.apply` orchestration; `RequestWatcher`; `AppGrants.confirm/openNow`.
- `OfflinePolicy.apply` (token acceptance, partial codes) and `Release.claims` end-to-end.
- `Api` (`maybeMove`, `useServer`, error mapping); `Setup` steps/flags.
- All of `BrowserActivity` (navigation hooks, revert/refuse, cover, PiP, heartbeat scheduling), `HomeActivity`, `AppGuardService` (foreground tracking, removal guard), `MarketInstall`/`MarketRobot` flow, `Updater` download/install, the injected JS (`YouTubeFilter`, `YouTubeLearn`, tools).
- Trusted clock after reboot with uptime ≥ old anchor (B1).
- No server↔client parity test for `PolicyEngine` vs `lib/policy.php` beyond hand-mirrored cases.
