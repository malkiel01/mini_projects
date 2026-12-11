# Migdalor — fix tasks

Status: **draft**, 2026-12-10. Written from the three code audits in `docs/audit-2026-12/`, the owner's 33
decisions in `docs/owner-brief.md`, the target in `docs/spec.md` (with its Appendix A) and
`docs/open-questions.md`, as they stood at commit `43aa1ff2`.

**Updated 2026-12-10, after the owner answered the open questions** (D-34 to D-60 in the brief). Nine tasks were
added (FT-C14 to FT-C17, FT-D28 to FT-D32), and the tasks that waited for an answer now say what to build.
A task line may still name an OQ that has been answered: section 5.2 gives the decision for each, and the
decision is what binds.

**Updated again 2026-12-10, after D-61 to D-86** (Q1 to Q11 of section 5.1, OQ-34 to OQ-56). No task was added
or removed. FT-C12 was rewritten (Android 7 stays, D-63, D-75); FT-A08, FT-B09, FT-B13, FT-D02, FT-D06, FT-D20,
FT-D22, FT-D23, FT-D24, FT-D27, FT-F09, FT-G06, FT-I01, FT-I02 and the head of groups E and I now name the
decision instead of a question. Slice ד' (`slices.md`, PR 1949) builds FT-D22 and closes FT-B09.

## 1. What this is

The spec describes Migdalor as it should be. This report lists every known difference between that target and
the code, as tasks a coder can pick up without reading the audits. Nothing here is built yet. These are not
slices: slices with acceptance criteria are cut from these tasks after the owner approves the spec, in the
order of spec §19.

**Numbering.** `FT-<group><number>`. Groups: A security and data exposure · B bugs · C removals the owner
decided · D gaps to the target · E dead code and duplicates · F legacy schema and naming · G documentation ·
H tests · I needs device verification.

**Priority.**

| | Meaning |
|---|---|
| P0 | Exposure or data loss that exists today. |
| P1 | Wrong behaviour that a parent, a child or the operator meets. In group D: a gap in the core of the first release to another family (D-5), or in a public promise. In groups H and I: the checks that protect P0 and P1 work and the live devices. |
| P2 | Clean-up, and gaps that nobody meets in daily use yet. |
| P3 | Nice to have, or work that only waits for an owner answer. |

A task whose evidence is [suspected] keeps the priority it would have if confirmed. FT-I14 confirms or lowers it.

**Fields of a task.**

- **Component:** server · android (the child app) · parent PWA · dev console · docs · platform-owned file.
- **Evidence:** where the audit found it, and how sure the audit was.
- **What to do**, **Done when** (something a person can observe), **Depends on** (other tasks).
- **Owner decision:** `D-n` is a binding decision in the brief. `OQ-n` is question ש-n in
  `open-questions.md`; most were answered on 2026-12-10 (section 5.2), and six are still open. `Qn` is one of the eleven questions of section 5.1;
  all of them were asked and answered on 2026-12-10 (D-61 to D-71).
- Group C adds **Move first** (what must exist elsewhere before anything is deleted). Group F adds **Data
  migration**.

**Evidence tags.** SRV = `audit-server.md`, AND = `audit-android.md`, DOC = `audit-docs.md`. "AND B5" is row B5
of the bug table in the Android audit, "AND C5" its contradictions list, "AND D5" its dead-code table. "DOC R5"
is a README claim, "DOC S5" an old-SPEC claim, "DOC O5" a claim in another document. Owner decisions always
carry a hyphen (D-5). [run] = the audit reproduced it by running code. [read] = verified by reading the code
path. [suspected] = plausible, not proven. "Re-read" marks a line opened again while this report was written.

**Paths** are relative to `guarded-browser/`. `A/` = `android/app/src/main/java/com/mbeplus/guardedbrowser/`,
`R/` = `android/app/src/main/res/`. Line numbers are those of the audit day; check them before editing.

**Rules that apply to every task.**

1. **Live devices (D-2).** The owner's family uses the system. A server change must keep the installed app
   working, and a task says "server first" or "app first" where the order matters. Every schema change goes
   through FT-F01.
2. **Every deletion is approved one by one (D-4).** A decision to remove something (D-9, D-10 and the others) is
   not the approval to delete it. The coder asks again when the deletion is ready.
3. **Open questions.** A task that names an OQ is built only as far as that question's stated default allows.
   Where the question has no default, the part that depends on it is not built.
4. **Platform-owned files.** `.github/workflows/*.yml`, `devloop/apps.json` and `.devloop.json` are not edited
   by the Migdalor coder. Such a task is a request to the platform; the owner decides who does it.
5. **No chat writes to the server.** A repair of production data is a migration that runs in the deploy. Reading
   production data is done by the deploy chat, read-only.

## 2. Summary

152 tasks (143 in the first edition, and nine added after the owner's answers of 2026-12-10).

| Group | P0 | P1 | P2 | P3 | Total |
|---|---|---|---|---|---|
| A. Security and data exposure | 2 | 5 | 2 | 1 | 10 |
| B. Bugs | 0 | 11 | 16 | 2 | 29 |
| C. Removals decided by the owner | 0 | 1 | 15 | 1 | 17 |
| D. Gaps to the target | 0 | 20 | 10 | 2 | 32 |
| E. Dead code and duplicates | 0 | 0 | 4 | 9 | 13 |
| F. Legacy schema and naming | 0 | 1 | 8 | 4 | 13 |
| G. Documentation | 0 | 1 | 7 | 3 | 11 |
| H. Tests | 0 | 8 | 4 | 1 | 13 |
| I. Needs device verification | 0 | 12 | 2 | 0 | 14 |
| **Total** | **2** | **59** | **68** | **23** | **152** |

By component. A task that touches several components is counted under each.

| Component | Tasks |
|---|---|
| server | 95 |
| android (the child app) | 79 |
| parent PWA | 27 |
| docs | 16 |
| dev console | 13 |
| platform-owned file | 4 (FT-A10, FT-C09, FT-E13, FT-H12) |

Waiting on the owner: the six questions still open in `open-questions.md` (section 5.2); the eleven of section
5.1 are all answered. More than twenty tasks end in a deletion: a product part is approved one by one, dead code
and replaced documents in one list, for one approval (rule 2 above, D-69).

## 3. Tasks

### Planned elsewhere, not repeated here

| Item | Where | State on 2026-12-10 | Why it matters for this report |
|---|---|---|---|
| Slice A: DevLoop | `docs/slices.md` | Draft PR 1933, blocked on the platform part | Its platform part replaces the two `data/` excludes in `.github/workflows/deploy.yml:407-408` by "all of `data/` except `.htaccess`". That closes SRV §7.1: `data/error.log`, `data/search.lock`, `data/config.json` and `data/signing.key` have no exclude today. |
| Slice B: a failing test stops the deploy | `docs/slices.md` | Migdalor part merged (PR 1932). The step in `deploy.yml` is missing. | Every test added in group H runs through `tests/run.sh`. Until the platform adds the step, the README line about it is untrue: FT-G02. |
| Deploy excludes for `docs/`, `tests/`, `team/` | `docs/slices.md` ("הלאה"), `team/board.md` row 5 | Platform, waiting | Re-read `.github/workflows/deploy.yml:401-408`: for Migdalor only `android/`, `data/*.sqlite*` and `data/apk/` are excluded. The audits and this report describe holes that are still open. Once their branch is merged, the next deploy uploads them to the production server, where anyone who may enter Migdalor through the gate can read them. It should be closed before any other family gets through that gate. |
| `restricted` and `sso` in `app.json` | `docs/slices.md` ("הלאה") | `restricted` is not switched on (D-37). Sign-in is through the platform only (D-33, D-57). | FT-D01 depends on both. |
| `dev/open-items.json` | Slice A | Created empty by slice A | Filled from this report after the spec is approved. |

No task exists for: payments (D-31), a subdomain (D-21, later), a child device on iOS and whole-device VPN
filtering (D-36, later), and a child's Windows computer (D-58 to D-60: part of Migdalor, specified in a spec
series of its own, built only after Android is stable).

---

### A. Security and data-exposure fixes

#### FT-A01 — Close the open registration endpoint `do=register`
- **Priority:** P0 · **Component:** server, android
- **Evidence:** SRV §6.3 [read], §2.1, §5.4; AND §4, D1 [read]; DOC R6, O14 [read]. Re-read `api/index.php:261-287`: anyone on the internet can call it, with no login and no rate limit, and a `pending` child row is inserted into the account with the lowest id, which is the owner's family. The row appears in that family's children list, a parent can activate it, and it counts toward the children quota. It is listed as public in `app.json:23`. The app still has the call (`A/Api.kt:164-169`) and nothing uses it.
- **What to do:** Delete the `register` branch from `api/index.php` and its entry from `"public"` in `app.json`. No installed app calls it, so the server goes first; delete `Api.register()` in the next APK. In the same deploy a migration lists the child rows that `register` created (they have an `audit` event of kind `register`). They are deleted only after the owner has seen the list.
- **Done when:** `POST api/index.php?do=register` answers "unknown action", with and without a session. `tests/gatepublic.php` and `php platform/check-apps.php` pass. No child with status `pending` remains that the owner did not recognise.
- **Depends on:** — · **Owner decision:** D-10, plus approval of the deletion (D-4). D-61 (Q1): "רשימה ואז מחיקה", the list first, then the deletion (slice ג').

#### FT-A02 — A parent's session can stay on the child's device
- **Priority:** P0 · **Component:** android
- **Evidence:** AND B12 [suspected], AND §1. `A/ParentActivity.kt:51-62` deletes the cookies `mg_parent` and `mp_session` only in `onDestroy`, which Android does not call when the process is killed or the app is swiped away. The cookie store is shared with the child's browser. "Parent entry" is offered to the child too (`A/HomeActivity.kt:565`). Spec §4: the parent authenticates every time and nothing of the session may remain on the device.
- **What to do:** Reproduce first (FT-I14). Then clear the parent's and the platform's cookies before the page loads and every time the screen leaves the foreground, and give parent entry a cookie store of its own (a separate WebView profile, or a separate process with its own data directory), so the child's browser never shares it. Do not rely on the two hard-coded cookie names: clear everything for the server host and for the platform's sign-in host in that store.
- **Done when:** After a process kill, a swipe from the recent-apps list and a reboot, parent entry always opens on the sign-in screen, and the child's browser sends no parent or platform cookie. Checked on a device.
- **Depends on:** FT-I14 · **Owner decision:** spec §4 (Appendix A: kept, "no parent session may stay on the device"); D-33 (sign-in is through the platform, so the platform's cookie counts too).

#### FT-A03 — The old admin panel can act on children of any family
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §5.2 [run] and [read]. `admin/index.php:19-58` approves, pauses, activates and deletes any child of any account (the list has no account filter, `:61-66`). Its delete is a bare `DELETE FROM users` (`:51`) that leaves the child's `audit`, `alerts` and `traces` rows behind. `admin/user.php:130-135` disconnects a device and resets a quota. `admin/alerts.php:26-32` rewrites a child's YouTube setting with no ownership check and outside the change history. DOC R8, R10, R13, §8. Only the operator (`users.is_admin = 1`) reaches the panel (`team/board.md`), so this is not one family reaching another. It contradicts D-27, and the delete destroys data only in part.
- **What to do:** Without waiting for the full removal (FT-C04), delete these seven POST actions. The panel and its link stay until the catalog, the market stock and the health page have moved. Add a migration that deletes `audit`, `alerts` and `traces` rows whose child no longer exists; keep rows with no child id and operator events (FT-B08).
- **Done when:** The three pages offer nothing that changes a child, a device or a child's YouTube setting. A POST of each old action changes nothing (test). The orphan count is zero after the deploy.
- **Depends on:** — (a parent can already switch YouTube back on from the child sheet; one-tap reopening is FT-D17) · **Owner decision:** D-9, D-27, plus approval of the deletion (D-4). D-53 (answer to OQ-26): the developer may suspend or delete a single child. Those two actions are rebuilt in the console (FT-D28); they are not kept here.

#### FT-A04 — A stale per-child expiry date can release a device of a valid account
- **Priority:** P1 (P0 if production holds a child with a per-child date) · **Component:** server
- **Evidence:** SRV §6.6 [run], §5.4, §3.1. `accountState()` uses `account_expires_at ?? expires_at` (`lib/policy.php:444`). With a device token the account's date is present. On `do=pair` and `do=login` the bare child row is passed (`api/index.php:310,330,347`), so an old `users.expires_at` yields "released", and the answer carries a signed release token (`api/index.php:100`) that tells the device to drop every restriction. In the other direction, an expired or suspended account is not reflected in that first answer. Only the old panel ever wrote the column (`admin/user.php:87`).
- **What to do:** Load "a child with its account's fields" in one function and use it on every path that judges state: pairing, login until FT-C05, the token path, and the parent's card (FT-B05). First ask the deploy chat for a read-only count of production rows where the column is not empty; that sets the priority. The column itself is not dropped here.
- **Done when:** The same child gets the same `state.code` through pairing and through `do=policy` (FT-H04). A child with a past per-child date in a valid account is not released when it pairs. Pairing into an expired or suspended account says so in the first answer.
- **Depends on:** — · **Owner decision:** D-42 (answer to OQ-13): expiry exists on the account only. This task fixes the inconsistency; the column is dropped in FT-F03.

#### FT-A05 — A download is handed to another app, outside the filter
- **Priority:** P1 · **Component:** android
- **Evidence:** AND C12 [read]. Re-read `A/BrowserActivity.kt:408-416`: when the child's download switch is on, the address is passed to whatever app answers `ACTION_VIEW` (another browser, the download manager), and that app fetches it unfiltered. Spec 7.2: a download never leaves to an unfiltered app.
- **What to do:** Remove the hand-off. Ship it together with the in-app download (FT-D09) so the family does not lose downloads in between. If group A ships first, the interim behaviour is the existing "downloads are not allowed" message.
- **Done when:** No `ACTION_VIEW` for a download remains in `BrowserActivity`. Tapping a file link never opens another app (device check).
- **Depends on:** FT-D09 (same release, preferred) · **Owner decision:** D-29.

#### FT-A06 — A server move is accepted without a signature
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND C5 [read]: `Api.maybeMove` (`A/Api.kt:67-93`, `:133-134`) takes `server_url` from any successful answer and only checks that the new host answers `ping` with `app=migdalor`. The comments at `A/Store.kt:85` and `A/Ed25519.kt:13-14` describe a signature check that does not exist. DOC S4 [read]: the server sends the address unsigned (`api/index.php:168`, `lib/heartbeat.php:76`). SRV §4.1: `serverUrlToken()` (`lib/signing.php:99`) is ready and has no caller. Spec §16 and Appendix A: signed only.
- **What to do:** Server first: send the address together with a token made by `serverUrlToken()`; old apps ignore the extra field. Then the app: accept a move only when the token verifies against the pinned server key, and ignore an unsigned address. Keep the `ping` check as a second condition.
- **Done when:** Unit tests (FT-H11): an unsigned address is ignored, a wrongly signed one is ignored, a correctly signed one is accepted. The two comments are true.
- **Depends on:** — · **Owner decision:** spec §16. D-21: a later move to a subdomain will use exactly this.

#### FT-A07 — At Light level the child can reach the screens that remove Migdalor
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B21 [read] for the code, [suspected] per manufacturer: the removal guard watches class names of `com.android.settings` only (`A/AppGuardService.kt:196-208`). Settings screens of other manufacturers, and the Accessibility screen where the service itself is switched off, are not guarded. AND §3: all of Settings is open for 3 minutes whenever Migdalor itself opened one settings screen (`A/AppPolicy.kt:30-33`, `:92-94`).
- **What to do:** The owner chose to block Settings as a whole at Light level (D-50); that is FT-D29. This guard stays as a second line behind it, and is verified per device family (FT-I08). In both cases the loss of a required permission must reach the parent (FT-D16).
- **Done when:** On every Light-level device in the matrix the child cannot switch the accessibility service off or deactivate the device-admin without the parent being notified.
- **Depends on:** FT-D11, FT-D16, FT-I08 · **Owner decision:** D-50 (Settings blocked at Light level, with a Wi-Fi screen), D-45 (home screen required). D-6 already accepts that Light level can be bypassed with effort; this task is about how much effort, and about the parent knowing.

#### FT-A08 — Secret keys sit in the database with no documented place or rotation
- **Priority:** P2 · **Component:** server, docs
- **Evidence:** SRV §6.12 [suspected]: `app_meta.sign_sk`, `app_meta.provision_sk`, `app_meta.brave_key` and `push_vapid.private_pem` are stored in clear in SQLite, protected only by `data/.htaccess`, which works on Apache only. DOC S27, 5.6 [read]: the signing key is generated into the database unless a hand-placed `data/signing.key` exists (`lib/signing.php:9-12`, `:24-35`); the search key is typed into the console (`lib/search.php:313-320`); the provisioning key is at `lib/platform.php:202-206`. Spec §16 and Appendix A: one documented location, and one documented way to create and rotate each.
- **What to do:** Move all four to separate files in Migdalor's data folder on the server (D-62), in a migration. The files are a new server path under `data/`: check with the platform chat that `deploy.yml` excludes them (the whole `data/` is meant to be excluded, spec §17 rule 9). Write one page in the README: for each secret, where it is, how it is created, how it is replaced, and what replacing it breaks. Devices pin the signing key on first contact (`A/Store.kt:92`), so replacing that key needs a planned hand-over.
- **Done when:** The page exists and matches the code. One function reads each secret.
- **Depends on:** FT-B11 · **Owner decision:** spec §16, D-62 (Q2, ש-34): separate files in the data folder.

#### FT-A09 — YouTube asset hosts are matched by a piece of the name
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B19 [read]: `isYouTubeAsset` uses `host.contains("gstatic.com")` and similar (`A/Policy.kt:387-391`), so a host such as `evil-ytimg.com.example` passes as an asset. It is reachable only as a sub-resource inside a YouTube page, so the impact is low.
- **What to do:** Match by exact host or by dot-suffix, as the rest of the engine does. Check the server's twin in `lib/policy.php` and add the case to the shared fixture (FT-H13).
- **Done when:** A unit test with a look-alike host fails before the change and passes after it, on both engines.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-A10 — The public `setup/**` entry also publishes build sources
- **Priority:** P3 · **Component:** server; platform-owned file if solved by a deploy exclude
- **Evidence:** SRV §2.1 [read]: `setup/**` in `"public"` also exposes `setup/package.json` and `setup/webadb-src/`. The audit calls it harmless. SRV §4.4: the page is static and makes no call to this server.
- **What to do:** List in `"public"` only the files the set-up page needs, or stop uploading the sources.
- **Done when:** `setup/package.json` and `setup/webadb-src/` are not served without a login. The set-up page still loads on a phone with no session.
- **Depends on:** — · **Owner decision:** none needed.

---

### B. Bugs

Wrong today, whatever the target says.

#### FT-B01 — "Run self-test" answers "server error" when the child has no connected device
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §6.1 [read], §5.5: `parent/api.php:218` calls `bad()`, which exists only in `api/index.php:51`. PHP throws, the catch at `:470` returns HTTP 500 and writes to `data/error.log`.
- **What to do:** Call `fail()`. The cause, two helper sets with different names, is FT-E04.
- **Done when:** The HTTP test of `selftest_request` with no device (FT-H01) gets the intended message, and nothing is written to the error log.
- **Depends on:** — · **Owner decision:** none needed for the fix. The self-test itself is OQ-10 item 4.

#### FT-B02 — Approving one request during blocked hours marks every pending request approved
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §6.2 [run]: after an approval, `lib/requests.php:134-139` re-judges all other pending requests and marks them approved unless they are denied for a reason other than time. `evaluate()` returns the time verdict before it looks at the address (`lib/policy.php:532-536`). So outside the allowed hours every pending request, app and market requests included, is stamped approved with the first request's scope, and no permission is created. The child is told "approved" and stays blocked. SRV §6.12 [suspected]: what the app does with such an app decision is unknown. Spec §11: deciding one request decides that request only.
- **What to do:** Close another pending request together with the decided one only when it is a site request that the newly created rule itself opens, judged without the time rules. Never touch app or market requests. If the spec sentence is meant with no such exception, remove the block entirely; ask the spec chat. Add a migration that finds app and market requests with status `approved` and an empty `apply_state`, which only this bug produces, and closes them. Check in `A/AppGrants.kt` what a decision with scope `page` does on the device.
- **Done when:** FT-H04: three pending requests (two sites, one app) outside the allowed hours; approve one; exactly one is approved and exactly one rule exists.
- **Depends on:** — · **Owner decision:** spec §11 (Appendix A: "deciding one decides only that one").

#### FT-B03 — The automatic lock overwrites the child's YouTube setting and cannot be undone exactly
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §6.7 [run]: `lockPlatform()` (`lib/alerts.php:46-51`) sets the YouTube mode to `off`. The previous mode is lost and the change is not in the change history. The only "reopen" is in the old panel and always sets `restricted` (`admin/alerts.php:26-32`). The lock is triggered by a flag the device sends (`api/index.php:394-398`).
- **What to do:** When locking, store what was in force and when. Write the lock into the change history. Add one server function, "reopen", that restores exactly the stored state through the normal save path.
- **Done when:** Test: mode `full`, a gap is detected, mode is `off` and the stored previous mode is `full`; reopen gives `full` again; both steps are in the history.
- **Depends on:** — (the parent-facing part is FT-D17) · **Owner decision:** D-19. The history entry applies only if the change history is kept (OQ-10 item 2).

#### FT-B04 — Pairing the same phone again adds device rows and can use up the account's device quota
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §6.9 [read]: `registerDevice()` always inserts a new row (`lib/auth.php:66-73`), while the quota check exempts a `device_id` that is already registered (`lib/accounts.php:247`). Rows pile up, the count includes them all, a new phone is refused, and the parent sees ghost devices that make every setting look "partial". SRV §5.6: the account quota refuses a new device, while the per-child maximum silently removes the oldest (`lib/auth.php:74-83`). Spec §5: pairing a device that was paired before replaces its record and never uses quota twice.
- **What to do:** In `registerDevice()`, replace the row that has the same `device_id` in the account. Add a migration that collapses existing duplicates and keeps the newest row of each device; the newest holds the token the phone uses. Both limits stay (Appendix A keeps "maximum devices per child").
- **Done when:** FT-H04: pair the same `device_id` three times; one row, quota count 1. Production has no two rows with the same child and `device_id`.
- **Depends on:** FT-F01 · **Owner decision:** spec §5.

#### FT-B05 — The child card in the parent app ignores the account's status and expiry
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.8 [run]: `childCard()` (`lib/children.php:358`) judges the bare child row, so `allowed_now` is true while the device is told the account is blocked. The simulator adds the account's fields (`lib/simulator.php:46-47`), so two parent views can disagree.
- **What to do:** Use the single loader of FT-A04.
- **Done when:** Test: for an account in grace and for a released one, the card and `do=policy` report the same state.
- **Depends on:** FT-A04 · **Owner decision:** none needed.

#### FT-B06 — Removing a built-in site classification is silently undone
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §6.4 [run]: `admin/categories.php:37` deletes the row. `seedCatalog()` (`lib/db.php:296-310`) re-inserts every seed row whenever the count is below the catalog's size, which is on the next request. The panel says "removed".
- **What to do:** Seed once, as a versioned migration (FT-F01), or remember which seed rows were removed. The editor that moves to the console (FT-C01) carries this fix.
- **Done when:** FT-H04: remove a seed row, open the database ten more times; the row stays removed.
- **Depends on:** FT-F01 · **Owner decision:** none needed.

#### FT-B07 — "Restore" in the change history writes an old snapshot back without checking it
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.5 [run], §5.6: `lib/history.php:179-228` writes every permission column and all YouTube rules from the snapshot with no validation. Today this brings back options the account no longer has. After the removals in this report it would bring back fields and values that no longer exist.
- **What to do:** Restore through the same validation as a normal save, and skip fields that no longer exist.
- **Done when:** FT-H04: restoring a snapshot that holds a removed field or a value that is no longer valid saves only what a normal save would accept.
- **Depends on:** — · **Owner decision:** OQ-10 item 2 (keep or drop the change history; if dropped, the restore code goes instead). D-12 removes the "options" half of the bug.

#### FT-B08 — Inviting a developer is logged under a child's id
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.10 [read]: `lib/accounts.php:390` writes the inviting developer's id into `audit.user_id`, a column that holds child ids everywhere else. The row is shown as that child's and is deleted with that child.
- **What to do:** Write operator events with no child id and the actor in the detail, or into the operator log of FT-F06. Repair existing rows of kind `dev_invite` in a migration.
- **Done when:** No `audit` row of an operator kind carries a child id. Deleting a child deletes no operator event (test).
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B09 — One device can push every other device's diagnostic traces out
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.11 [read]: `do=trace` keeps the last 30 traces of all devices together (`api/index.php:418`). Spec §15: 30 entries, rolling.
- **What to do:** Keep the newest 5 traces per device (D-74, D-77), with the device's id on each trace; erase a device's traces with the device. **Closed by slice ד'** (`slices.md`, steps 9 and 10, build item 5).
- **Done when:** Test: 40 uploads from device A leave the 5 newest traces of device B in place; A keeps 5.
- **Depends on:** — · **Owner decision:** spec §15, D-74 (per device), D-77 (5).

#### FT-B10 — The search crawler runs after every load of the parent's home screen
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.11 [read]: `parent/api.php:149` starts a 5-second crawler step after each `children` call. SRV §4.4: all periodic work hangs on requests because there is no scheduler.
- **What to do:** Move the crawler step to the scheduled job (FT-D22) and take it off the request path. "Run the crawler now" in the console stays.
- **Done when:** Loading the home screen causes no outbound request. The index still advances every day.
- **Depends on:** FT-D22 · **Owner decision:** none needed.

#### FT-B11 — The signing-key file path ignores the configured data folder
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.11 [read]: `SIGN_KEY_FILE` is fixed to `lib/../data/signing.key` (`lib/signing.php:21`) and ignores `GB_DATA_DIR`, so a test run or a moved data folder reads the wrong place.
- **What to do:** Build the path from `dataDir()`. It folds into FT-A08 if the secrets move.
- **Done when:** With `GB_DATA_DIR` set, no code path touches `data/` of the checkout (test).
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B12 — The developer can change the Migdalor password while signed in through the platform; the parent cannot
- **Priority:** P3 · **Component:** server
- **Evidence:** SRV §6.11 [read]: `dev/api.php:106` allows `password` while attached to the platform; `parent/api.php:132` blocks it.
- **What to do:** The owner decided that Migdalor's own password goes for everyone, the developer included (D-57). So the rule is "no password action in either API", and it is reached by FT-C17. Nothing is changed here before that.
- **Done when:** After FT-C17 neither API has a password action (FT-H01, FT-H02).
- **Depends on:** FT-C17 · **Owner decision:** D-57 (answer to OQ-30).

#### FT-B13 — Every failed pairing counts as a guess, and the caller's IP is stored for 90 days
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §6.11 [read]: any pairing failure, "quota full" and "child paused" included, is counted against the IP (`api/index.php:343`). DOC §3, §8 [read]: the IP is written into `audit.detail` (`api/index.php:339-343`), kept 90 days, and the privacy page does not mention it.
- **What to do:** Count only wrong or expired codes; this part needs no decision. Once OQ-29 item 6 is confirmed: keep the IP only for the length of the rate-limit window (15 minutes), in a short-lived table of its own.
- **Done when:** A refusal for a full quota does not move the counter. The scheduled job leaves no pairing IP older than the window (test).
- **Depends on:** FT-D22 · **Owner decision:** D-56 (OQ-29 item 6, confirmed). Slice ד' only erases pairing IPs from `audit` after an hour (step 1); the short-lived table of its own stays with this task.

#### FT-B14 — The parent's "find a site" search calls the paid provider with no limit
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §5.6 [read]: `site_find` calls Brave whatever the account's options are, and has no rate limit (`lib/sitefind.php:66`).
- **What to do:** Add a rate limit per parent. The option check disappears with FT-C08.
- **Done when:** Test: calls beyond the limit are refused with a clear message and make no outbound request.
- **Depends on:** — · **Owner decision:** none needed. D-28 is about the child's search text; this is the parent's.

#### FT-B15 — The server's address check never receives the session time
- **Priority:** P2 · **Component:** android, server
- **Evidence:** AND §8 [read]: the server's `check` reads `session_sec` and `content_type` (`api/index.php:376-378`). The app sends neither (`A/Api.kt:194-199`), so the server judges the "longest continuous session" rule as zero while the device enforces it.
- **What to do:** The owner dropped the session rule (D-47). Remove the rule, its setting in the parent sheet and the `session_sec` field, on both sides; app first, and the server keeps accepting the field until every device runs the new app. The column goes in FT-F05. The content-type half is FT-D08.
- **Done when:** The rule no longer exists on the server, in the app or in the parent sheet.
- **Depends on:** — · **Owner decision:** D-47 (answer to OQ-19), plus approval of the deletion (D-4).

#### FT-B16 — Saving a child sheet with no change makes every device download the permissions again
- **Priority:** P3 · **Component:** server
- **Evidence:** SRV §6.12 [suspected]: the fingerprint hashes the whole `policies` row, `updated_at` included (`policyFor()` with `policyRev()`).
- **What to do:** Leave `updated_at` out of the fingerprint.
- **Done when:** Test: a save that changes nothing leaves `rev` unchanged.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B17 — After a reboot the device's trusted clock can return a time in the past
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B1 [read]: `trustedNow` accepts the stored anchor whenever the current uptime is at least the anchor's uptime (`A/UsageMath.kt:41-42`, `A/UsageMeter.kt:86-95`). After a reboot the uptime restarts; once it passes the old value the stale anchor is used again and yields a past time until the next sync. Offline, this reopens approvals and rules that had ended and shifts the day and the hours window. Before that point the app falls back to the clock the child can change. The unit test covers only the other case (`UsageMathTest.kt:30-33`).
- **What to do:** Tie the anchor to the boot it was taken in, and discard it after any reboot. What the device does while it has no anchor is OQ-28 and is built in FT-D05; until then the fallback stays as it is today.
- **Done when:** Unit test: after a reboot, with uptime above the old anchor, the anchor is not used.
- **Depends on:** — · **Owner decision:** D-32 for the need. OQ-28 (no default) for the fallback.

#### FT-B18 — Heartbeats multiply each time the child returns to a browser that kept playing
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B2 [read]: `onResume` posts the heartbeat without removing a pending one (`A/BrowserActivity.kt:1299` against `:1377-1379`). AND B20 [read], minor: `onResume` refreshes the permissions on a screen that is already closing (`:176-180`, `:1303`).
- **What to do:** Remove the pending heartbeat before posting a new one. Skip the refresh when the screen is finishing.
- **Done when:** After ten rounds of background and foreground, one heartbeat per 30 seconds reaches the server.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B19 — Opening another site while the browser is alive in the background does nothing
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B3 [read] for the code, [suspected] for the exact task behaviour: `BrowserActivity` is `singleTask` (`android/app/src/main/AndroidManifest.xml:121`) and has no `onNewIntent`. `A/HomeActivity.kt:507` sends the new address to the old instance, which ignores it.
- **What to do:** Handle `onNewIntent`, and run the new address through the same decision path as a fresh open.
- **Done when:** With a video playing in the floating window, tapping another tile loads that tile (FT-I14).
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B20 — A link that opens another app (phone, e-mail) closes the whole browser
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B5 [read]: for `tel:`, `mailto:`, `intent:` and `market:` the normaliser returns nothing, the verdict is `bad_url`, and `refuse()` closes the browser with a block message (`A/Policy.kt:172`, `:514`; `A/BrowserActivity.kt:327-343`).
- **What to do:** Step 1, safe now: such a link never closes the browser; the tap is ignored. Step 2, after OQ-29 item 4: the link opens its app if that app is allowed for the child, and otherwise shows that app's block screen with "ask".
- **Done when:** Tapping a phone link on an allowed page leaves the page open. After step 2 the link follows the app's permission.
- **Depends on:** — · **Owner decision:** OQ-29 item 4 (Assumed in spec 7.2).

#### FT-B21 — A navigation inside a frame is judged as the main page and can close the browser
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B6 [read] for the code, [suspected] for how often it happens: `shouldOverrideUrlLoading` calls `decide(url, true)` without checking `request.isForMainFrame` (`A/BrowserActivity.kt:321-343`).
- **What to do:** Use the real main-frame flag. Cancel a blocked frame navigation without closing the page.
- **Done when:** A page with a blocked frame stays open and the frame stays empty.
- **Depends on:** FT-I14 · **Owner decision:** none needed.

#### FT-B22 — Permissions are stored on the device through more than one code path
- **Priority:** P1 · **Component:** android
- **Evidence:** AND C6, B8 [read]: `PolicySync.apply` is declared the single path (`A/PolicySync.kt:6-14`), but `RequestWatcher` saves a fetched policy directly (`A/AccessRequest.kt:99-100`): no staleness check, no clock anchor, no release handling, no enforcement, no update check. An older answer can overwrite a newer policy. AND C13 [read]: the offline-code path stores settings while the device is released and does not apply them. Spec 7.1: exactly one code path receives and applies permissions.
- **What to do:** Route `RequestWatcher` through `PolicySync.apply`, and make the store's save function private to it. The offline-code path is not routed: it is removed (FT-C15).
- **Done when:** One caller of `savePolicy` remains. FT-H10: an older answer cannot replace a newer policy through the request watcher.
- **Depends on:** — · **Owner decision:** spec 7.1 (D-32). D-39 removes the offline code.

#### FT-B23 — When browsing time is over, the home screen also disables allowed apps
- **Priority:** P1 · **Component:** android
- **Evidence:** AND C3, B9 [read]: the home screen's `allowed` flag comes from the server's browser state (`A/HomeActivity.kt:136-139`). When it is false every tile is disabled, app tiles and market install included (`:290-291`, `:336`, `:356`), although the app guard would allow those apps. Spec §8 calls it an accident.
- **What to do:** App tiles and the market follow the app decision (`AppPolicy.blocked`), not the browser's state. When device time exists (FT-D03) the tiles follow device time.
- **Done when:** With the browsing quota used up, an allowed app opens from the home screen.
- **Depends on:** — (replaced by FT-D03) · **Owner decision:** D-14.

#### FT-B24 — A pairing QR can leave the app tied to the wrong server
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B11 [read]: the server address in the QR is saved before pairing succeeds (`A/PairActivity.kt:65`, `A/Api.kt:47-53`). A typed code carries no address and never resets it. Clearing the store keeps it (`A/Store.kt:50-54`).
- **What to do:** Hold the QR's address in memory until pairing succeeds, then save it. A typed code uses the built-in address. Clearing the store resets it.
- **Done when:** FT-H11: a failed QR for server X, then a typed valid code, pairs with the built-in server.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B25 — Heavy work runs on every screen change
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B15 [read] for the code, [suspected] for the impact: `Updater.required()` builds a new encrypted store on each window change (`A/Updater.kt:80`, `A/AppGuardService.kt:115`); the market timer and the settings helpers do the same (`A/MarketInstall.kt:75-76`); the app lists are parsed from JSON on every read inside the blocking decision (`A/Store.kt:273-276`).
- **What to do:** One store per process. Cache the parsed lists and refresh them on save.
- **Done when:** A trace on a device shows no store construction per window change (FT-I14).
- **Depends on:** — · **Owner decision:** none needed.

#### FT-B26 — Short security windows are measured with the clock the child can change
- **Priority:** P2 · **Component:** android
- **Evidence:** AND C11 [read]: the market window, the 3-minute settings pass (`A/AppPolicy.kt:31`, `:93`), the install window (`A/Enforcer.kt:147`) and the update reminders use the device's wall clock. AND B16 [read]: so does the expiry check of the offline code (`A/OfflinePolicy.kt:22`, `:31`).
- **What to do:** Measure durations with monotonic uptime. Absolute end times use the trusted clock (FT-B17).
- **Done when:** Unit tests with an injected clock: moving the wall clock neither extends nor shortens any of these windows.
- **Depends on:** FT-B17 · **Owner decision:** none needed for the durations. The offline code is removed (D-39, FT-C15), so its expiry check is not fixed.

#### FT-B27 — Diagnostic traces are erased whenever the browser opens, and all carry the label "pip"
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B17 [read]: `Trace.reset()` on every browser open discards lines logged outside the browser, and a trace can be sent only from the browser (`A/BrowserActivity.kt:182`). AND §2, §4: sending is a long press on ⋮ (`:211`) and the label is always `"pip"` (`:1215`). DOC R7, O4: two documents and the hint in the old panel (`admin/health.php:138`) name the wrong gesture.
- **What to do:** Keep a rolling buffer across screens, label a trace by its source, and offer "send trace" from "my settings" too.
- **Done when:** An enforcement event logged while the browser is closed appears in the next uploaded trace.
- **Depends on:** — · **Owner decision:** none needed (Appendix A keeps trace upload).

#### FT-B28 — After "translate", resources from Google hosts bypass the filter until the next page
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B18 [read]: once the child taps translate, any sub-resource from `*.gstatic.com`, `translate.google.com` or `translate*.googleapis.com` skips the engine, the ad and content-type rules included (`A/BrowserActivity.kt:356`, `A/BrowserMath.kt:53-59`).
- **What to do:** The browser extras stay (D-39). Narrow the exception to the translate tool's own requests and keep the ad and content-type rules on them.
- **Done when:** Unit test: with translate active, a blocked content type from those hosts is still blocked.
- **Depends on:** — · **Owner decision:** D-39 (the browser extras stay).

#### FT-B29 — The camera lock probably never works
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B10 [suspected]: `R/xml/device_admin.xml:6-8` declares only `<force-lock/>`. Android requires `<disable-camera/>` for `setCameraDisabled`; without it a security exception is thrown and swallowed, and the result is `fail` (`A/Enforcer.kt:77`, `:94`, `:128`). The same affects lifting the lock in order to scan a code. Spec §10 states the failure as fact.
- **What to do:** Declare the policy. Check on a device whether a phone that was set up before the update picks the new declaration up (FT-I04).
- **Done when:** On a Full-level device the camera setting reaches "verified", and the camera app shows the system's "disabled" message.
- **Depends on:** — (FT-I04 verifies it) · **Owner decision:** spec §10 (the camera is a lockable setting).

---

### C. Removals decided by the owner

A decision to remove is not the approval to delete (D-4). Every task here ends with the owner's approval of that
specific deletion. "Move first" lists what must exist somewhere else before anything is deleted.

#### FT-C01 — Move the global site catalog editor from the old panel to the developer console
- **Priority:** P2 · **Component:** dev console, server
- **Evidence:** SRV §1.4, §5.2 [read]: `admin/categories.php` adds and removes classifications in the catalog that every family's category rules use. SRV §1.1: the console has no such screen. Appendix A: moved to the console (spec 14.3).
- **Move first:** this task is itself a "move first" for FT-C04.
- **What to do:** A console screen, and `dev/api.php` actions to list, search, add and remove a classification, through library functions and not inline SQL, with the fix of FT-B06.
- **Done when:** The developer adds and removes a classification in the console and a child's category rule follows. HTTP tests in FT-H02.
- **Depends on:** FT-B06 · **Owner decision:** D-9.

#### FT-C02 — Move the market stock editor from the old panel to the developer console
- **Priority:** P2 · **Component:** dev console, server
- **Evidence:** SRV §1.4 [read]: `admin/market.php` adds and removes apps in the global stock and shows how many children installed each. DOC §8: those figures cross families. Appendix A: moved (spec 14.3, 9.2).
- **Move first:** itself a "move first" for FT-C04.
- **What to do:** A console screen and actions for the stock. Install figures are numbers only, with no child or family name.
- **Done when:** The developer edits the stock in the console and a parent sees the change in the market tab.
- **Depends on:** — · **Owner decision:** D-9, D-27, D-30.

#### FT-C03 — Move health checks, the error log and diagnostic traces to the console's System screen
- **Priority:** P2 · **Component:** dev console, server
- **Evidence:** SRV §1.4 [read]: `admin/health.php` shows environment checks, the last 10 traces and `data/error.log`, with "clear log" and "probe YouTube". SRV §6.11: its "all tables exist" check covers only the 11 original tables (`admin/health.php:45-49`). SRV §7.2: five places write to the server's PHP log instead of the app's (`api/index.php:552`, `download.php:60`, `lib/push.php:178`, `lib/search.php:294`, `parent/api.php:169`). DOC S23, §8: traces are shown with the child's username, the device model and the body, with addresses hidden by a display pattern (`admin/health.php:140-156`). Spec 14.3, §15, §17 rule 5.
- **Move first:** itself a "move first" for FT-C04.
- **What to do:** The System screen gets: health checks over the full schema; the error log with "clear"; traces with addresses removed on the server before they are sent; the YouTube probe; the time of the last scheduled-job run (FT-D22); app versions in the field, as a count per version. Route the five stray writes to the app's own error log.
- **Done when:** Everything the operator used on the old health page is in the console. No trace or log line shown there contains an address (FT-H02).
- **Depends on:** — · **Owner decision:** D-9, D-27.

#### FT-C04 — Delete the old admin panel
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §1.4, §2.4 [read]: 10 pages, 22 POST actions, its own cookie `mg_admin`; its admins are rows of the child table with `is_admin = 1`. SRV §5.1 [run]: its permission editor refuses every save and its activity view can show nothing, because every row belongs to an account. SRV §4.3, §5.3, §5.7; DOC R8, R10, 5.17. `app.json:17` still links it as "(זמני)".
- **Move first:** FT-C01, FT-C02, FT-C03 (catalog, stock and health in the console). FT-D16 and FT-D17 (alerts and reopening in the parent app). FT-A03 (the child actions are already gone). FT-D28 (suspending and deleting a single child exist in the console, D-53). Every admin needs a working developer identity: an old migration copied each admin into `developers` and `parents` (`lib/db.php:272-280`); confirm it before deleting.
- **What to do:** Delete `admin/`, `lib/ui.php`, the admin-only parts of `lib/privacy.php`, `requireAdmin()` and `checkCsrf()` (`lib/auth.php:252`), the `mg_admin` cookie and the `admin` session kind, the old-panel kind in `lib/platform.php` (`:29-34`, `:69-76`), `tests/privacy.php` (replaced by FT-H05), and the link in `app.json`. Delete the `is_admin` rows from the child table in a migration.
- **Done when:** `admin/…` answers "not found". A search of the code finds no `mg_admin`, `requireAdmin` or `is_admin`. All tests and `php platform/check-apps.php` pass.
- **Depends on:** FT-A03, FT-C01, FT-C02, FT-C03, FT-D16, FT-D17, FT-F01 · **Owner decision:** D-9, plus the owner's approval of the deletion itself (D-4). D-53 for authority over a single child.

#### FT-C05 — Remove the child's username and password from the server and the parent app
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** SRV §1.2, §5.4 [read]: "add child" returns a generated username and password, and `child_password` sets a new one; `do=login` (`api/index.php:293-331`) accepts them. SRV §5.3: a row of an old-panel admin is also a valid device login, because `:301` selects with no filter. DOC R12, S6, 5.5: `parent/api.php:263`, `parent/app.js:1356-1358`. Appendix A: a child is added by name only; sign-in by password is removed.
- **Move first:** Nothing has to be paired again: a device holds a token however it connected (re-read `lib/children.php:140`, `api/index.php:327`). The app's login button (FT-C06) should go in the same or an earlier APK, otherwise it shows an error.
- **What to do:** Delete `do=login` and its `"public"` entry. "Add child" takes a name and returns no credentials. Delete `child_password` and the credentials panel in the parent app. Stop generating usernames; the columns go in FT-F03.
- **Done when:** `do=login` answers "unknown action". Adding a child leads straight to pairing. `tests/gatepublic.php` passes with 20 actions (after FT-A01).
- **Depends on:** FT-C06 · **Owner decision:** D-10, plus approval of the deletion (D-4).

#### FT-C06 — Remove the login screen from the child app
- **Priority:** P2 · **Component:** android
- **Evidence:** AND §1, §4 [read]: `LoginActivity` is live and reachable from the first screen through the button in `R/layout/activity_pair.xml:54-57` (`A/PairActivity.kt:53`). Files: `A/LoginActivity.kt`, `R/layout/activity_login.xml`, `Api.login` (`A/Api.kt:171`). AND D1, D14.
- **Move first:** nothing.
- **What to do:** Delete the activity, its layout, the button, `Api.login`, `Api.register` and the manifest entry.
- **Done when:** The first screen offers pairing only. The manifest lists no login activity.
- **Depends on:** — · **Owner decision:** D-10, plus approval (D-4).

#### FT-C07 — Remove the "closed YouTube" option
- **Priority:** P3 · **Component:** server, dev console
- **Evidence:** SRV §3.4, §5.6; DOC S11, S18 [read]: the flag `yt_closed` is in `ACCOUNT_MODULES` (`lib/schema.php:22`) and is a checkbox in the console (`dev/assets/app.js:17`). Nothing reads it, and no closed YouTube screen was ever built.
- **Move first:** nothing.
- **What to do:** Remove the flag and the checkbox, in one go with FT-C08.
- **Done when:** No `yt_closed` in the code.
- **Depends on:** — · **Owner decision:** D-11, plus approval (D-4).

#### FT-C08 — Remove enforcement levels and option packages per account
- **Priority:** P2 · **Component:** server, dev console, parent PWA
- **Evidence:** SRV §5.6 [read] and [run]: the options are checked on some paths and not on others (`lib/children.php:254`, `lib/activity.php:34,50`, `lib/search.php:419-428`, `lib/appcontrol.php:69-70`); device settings are served to every account (`api/index.php:197`, `parent/api.php:376`). DOC S10, 5.16. The console edits them (`account_update`); a new account starts with the lowest level and filtered YouTube only (`dev/assets/app.js:442`). The parent app shows texts such as "according to the account's package" (`parent/app.js:242`, `:611`, `:690`, `:1050`).
- **Move first:** The per-child switch for external search (FT-D10). Today the option `search_web` decides whether a child's search text goes to the external provider (re-read `lib/search.php:404-425`). The migration sets each child's switch from the account's current option, so nothing changes silently.
- **What to do:** Every account has every capability: remove the checks, the constants, the console fields and the parent-app texts. The columns are dropped in FT-F04.
- **Done when:** No `level_max` or `modules` in the code. The console's account form shows status, expiry, quotas, name and note only. A family that had fewer options sees every tab.
- **Depends on:** FT-D10 · **Owner decision:** D-12, plus approval (D-4).

#### FT-C09 — Remove the Google Play material
- **Priority:** P2 · **Component:** docs, android; platform-owned file `.github/workflows/android.yml`
- **Evidence:** DOC 5.14, S31, O5, O7, §7 [read]: `android/STORE.md` is a plan for a Play upload with four open blockers; `android/store/` holds the listing. Re-read `.github/workflows/android.yml:172-177,222-233`: the build makes an AAB and a listing zip and publishes the Release `guarded-browser-store`; `app.json:31-33` points the install card at that Release. AND C8, C14.
- **Move first:** The data table in `android/store/listing.md:91-98` is more complete than the privacy page; it goes into `privacy.html` (FT-G04). The signing notes in `STORE.md` go into the README (FT-G01), and so does its one technical note that stays true without Play: the deprecated `onBackPressed` is still used in `A/BlockedActivity.kt:165` and, unlisted there, in `A/HomeActivity.kt:96`. The card keeps one working install path: the direct APK (Release `guarded-browser-apk`, served by `download.php`).
- **What to do:** Delete `STORE.md` and `store/`. Ask the platform to stop building the AAB and the listing zip and to stop publishing the store Release. Point `install` in `app.json` at the direct APK. The Play requirement on `targetSdk` no longer applies. The in-app Market for the child is not part of this (D-30).
- **Done when:** The card installs the APK. The workflow has no AAB or store step. `php platform/check-apps.php` passes.
- **Depends on:** FT-G01, FT-G04 · **Owner decision:** D-8, plus approval (D-4). The workflow part is done by whoever the owner names.

#### FT-C10 — Remove the offline window and the "offline content" rule
- **Priority:** P2 · **Component:** server, parent PWA, android
- **Evidence:** DOC S13, 5.12, §3; AND §2, C10 [read]: after 3 minutes without sync the browser applies `offline_content` (all, approved, none), and after `offline_grace_h` (1 to 72 hours, default 24) it refuses everything (`A/OfflineMath.kt`, `A/BrowserActivity.kt:116-134`). Re-read: `lib/policy.php:68-69`, `lib/db.php:168-170`, `lib/children.php:188-195`, `api/index.php:139-140`, `parent/app.js:562-565,584`. Tests: `tests/offlinemode.php`, `OfflineMathTest`. AND D8, D13: leftovers `"yt_channel_allowed"` (`A/OfflineMath.kt:18`) and `UsageMath.GRACE_MS` (`A/UsageMath.kt:20`).
- **Move first:** The trusted-clock fix (FT-B17), so that time-limited permissions still end offline once the window no longer closes the browser.
- **What to do:** App first: remove the content rule and the window from the browser. Then the server and the parent sheet: remove the two settings. Keep sending the fields until every device runs the new app; the columns go in FT-F05. The offline code (the QR that carries settings) is removed separately, in FT-C15: `A/OfflinePolicy.kt`, the `offline_code` action and `tests/offline.php`.
- **Done when:** A device that was offline for more than 72 hours still opens what is permanently allowed. The parent sheet has no offline settings.
- **Depends on:** FT-B17; complete together with FT-D05 · **Owner decision:** D-32, plus approval (D-4).

#### FT-C11 — Replace "mode" by one switch, and retire the word "kiosk"
- **Priority:** P2 · **Component:** server, parent PWA, android, docs
- **Evidence:** AND §4, C7 [read]: `mode` is `kiosk` or `browser` (`A/Policy.kt:45,69-70`). It only decides whether the child can type an address (`A/BrowserActivity.kt:213-214`, `A/HomeActivity.kt:163,455`) and the wording of one refusal (`A/Policy.kt:555`). Re-read `lib/policy.php:26`. DOC R15: README:470 and `lib/enforce.php:9` promise a "hermetic kiosk" that no code implements. DOC §6.
- **Move first:** nothing.
- **What to do:** One yes/no per child, "the child can type an address" (yes = the old `browser`). The server keeps sending `mode`, derived from it, until every device is updated; the app reads the new field and falls back to `mode`. Remove "kiosk", "קיוסק" and "מצב רשימה" from the interface, the comments and the documents.
- **Done when:** The parent sheet shows one switch. A search for `kiosk|קיוסק` finds nothing outside archived documents.
- **Depends on:** FT-F01 · **Owner decision:** D-22, plus approval (D-4).

#### FT-C12 — Fix the crash on Android 7.0 and 7.1, and keep Android 7 as the minimum
- **Priority:** P2 · **Component:** android
- **Evidence:** Re-read `android/app/build.gradle.kts:17`: `minSdk = 24`. AND B7 [read]: the app crashes on Android 7.0 and 7.1 when it shows the update notification (`A/UpdateJob.kt:65` has no version check; `A/AppGrants.kt:121` and `A/GuardService.kt:66` have one). AND §3: branches for old versions.
- **What to do:** Add the missing version check at `A/UpdateJob.kt:65` (the notification channel exists from Android 8). Keep `minSdk = 24` and every old-version branch. The download page and the device matrix say "Android 7 and above". Not a removal any more; it stays in this group only so the numbering does not move.
- **Done when:** Device or emulator test on Android 7.0: the update notification shows and the app does not crash. The APK still declares minimum version 24. Lint finds no call that needs a higher version without a check.
- **Depends on:** — · **Owner decision:** D-63, D-75 (Q3, ש-35): Android 7 and above, for good; any Android 7 version; the owner's media player is one such device. Replaces D-24.

#### FT-C13 — Remove the account status "pending"
- **Priority:** P2 · **Component:** server, dev console, parent PWA
- **Evidence:** SRV §3.4 [read]: nothing creates a pending account; the branch in `accountBlock()` (`lib/accounts.php:239`) is reachable only if the developer sets the status by hand. Re-read: `lib/schema.php:19`; the console filters by it (`dev/assets/app.js:186-188`); the parent app has a "waiting for approval" banner (`parent/app.js:192`); the device shows "the account is waiting for the admin's approval" (`lib/policy.php:439`, DOC §6). Appendix A: removed, a sign-up is active at once. Child rows with status `pending` come only from `register` (FT-A01).
- **Move first:** FT-A01. A migration checks that no account is pending.
- **What to do:** Remove the value, the branch, the filter, the banner and the text.
- **Done when:** The account statuses are active and suspended, plus the closed state of FT-D24. No "pending" text in the three interfaces.
- **Depends on:** FT-A01, FT-F01 · **Owner decision:** D-7, plus approval (D-4).

#### FT-C14 — Remove the "task" approval
- **Priority:** P2 · **Component:** server, parent PWA, android
- **Evidence:** Spec §11 and Appendix A (as they stood before the answer): a "task" approves a page with its resources for 5 to 240 minutes, next to "approve temporarily". SRV §3.4 [read]: the `tasks` table, with `created_by` written and never read. AND §1 [read]: the child's home screen has a "tasks" section. The owner dropped it on 2026-12-10 (D-39, OQ-10 item 1). The audits did not list every file of the feature; list them before cutting the slice.
- **Move first:** A temporary approval of a site must open the page together with the resources it loads, so that nothing a task did is lost. Check it, and only then remove.
- **What to do:** Parent sheet first: remove the "task" choice from the approval dialog. Then the app: the "tasks" section and the task check in the address decision. Then the server: the actions and, in a migration, the table. A running task ends by itself within 240 minutes, so no data is converted.
- **Done when:** The parent sees one way to approve for a limited time. No "task" in the three interfaces or in the payload. The shared fixture (FT-H13) has no task case.
- **Depends on:** FT-D05, FT-F01 · **Owner decision:** D-39, plus approval of the deletion (D-4).

#### FT-C15 — Remove the offline code (the QR that carries settings to a device with no internet)
- **Priority:** P2 · **Component:** server, parent PWA, android
- **Evidence:** AND C13, B16 [read]: `A/OfflinePolicy.kt` stores settings while the device is released, does not apply them, and checks expiry with the wall clock (`:22`, `:31`). DOC R22: "offline parent code" in the child's "my settings" (`A/HomeActivity.kt:538-567`). Server: the `offline_code` action and `tests/offline.php` (named in FT-C10). The owner dropped it on 2026-12-10 (D-39, OQ-10 item 5); D-32 makes it unnecessary.
- **Move first:** Nothing. Permanent permissions stay offline and temporary ones end offline (FT-D05).
- **What to do:** Remove the entry in the parent app that shows the code, the scan in the child app with `OfflinePolicy`, the server action and its test.
- **Done when:** No interface offers an offline code. One caller of `savePolicy` remains (FT-B22).
- **Depends on:** — · **Owner decision:** D-39, plus approval of the deletion (D-4).

#### FT-C16 — Remove the "search with Google" option
- **Priority:** P2 · **Component:** server, parent PWA, android
- **Evidence:** Spec 7.3 and Appendix A (before the answer): the parent chooses, per child, Migdalor's own search or Google. `policies.search_engine` (FT-F05). Both engines carry an exception for Google search pages in the address decision (`lib/policy.php:526-605`, `A/Policy.kt:503-557`; FT-D07). The owner dropped it on 2026-12-10 (D-39, OQ-10 item 8).
- **Move first:** A child whose setting is Google today moves to Migdalor's own search. The owner's family uses the system (D-2): say so in the release note for the parents.
- **What to do:** Remove the choice from the parent sheet, the Google branch of the search, and the Google-search exception in both engines, in the same step as the new decision order (FT-D07). The column goes in FT-F05.
- **Done when:** Search has one provider path per default (spec 7.3). The shared fixture has no Google-search case.
- **Depends on:** FT-D07 · **Owner decision:** D-39, plus approval of the deletion (D-4).

#### FT-C17 — Remove Migdalor's own e-mail and password sign-in, for parents and for developers
- **Priority:** P2 · **Component:** server, parent PWA, dev console
- **Evidence:** SRV §1.1 [read]: first-developer set-up in password mode (`lib/accounts.php:365`), password sign-in for developers and parents, the "must change password" gate (`parent/api.php:151`), the password actions (`dev/api.php:106`, `parent/api.php:132`; FT-B12), "reset a parent's password" in the console. DOC O8–O11: `docs/sso-request.md:43` says the password "stays, always" (FT-G08). The owner decided on 2026-12-10 to remove it for everyone, the developer included (D-57, OQ-30); D-33 makes the platform the way in.
- **Move first:** Every existing parent and developer is linked to a platform identity: ask the deploy chat for a read-only count of those who are not. The first developer of a fresh installation is created through the platform, with no password step. A person who is locked out has a documented way back through the platform.
- **What to do:** Remove the password forms from the parent app and the console, the password and reset actions, the "must change password" gate and the set-up page of the password mode. In a later migration, the password columns (FT-F04). Repository rule 2 speaks of platform sign-in "with disconnect"; this removes the disconnected mode by the owner's decision, and control is told before the slice is cut.
- **Done when:** The only way into the parent app and the console is the platform. A search of the code finds no password check for a parent or a developer. FT-H01 and FT-H02 cover one way in.
- **Depends on:** FT-D01 for new parents; FT-F01 · **Owner decision:** D-57, D-33, plus approval of the deletion (D-4).

---

### D. Gaps to the target

The spec says it; the code does not do it yet.

#### FT-D01 — Parent self-signup with a one-month trial
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** DOC S12 [read]: not built. SRV §5.9, §1.1: accounts are created only by the developer (`account_create`). DOC R14: the platform bootstrap never creates a parent (`lib/platform.php:69-76`). Re-read `platform/docs/sso.md` section 6 and `platform/docs/auth.md:79`: as documented, the platform already lets an app open a platform account that has permission to that app only (`provision`, with an e-mail invitation), and lets a signed-in person who has no permission reach the addresses an app lists under `signed_in`. Migdalor uses the first today, for parents the developer invites. Spec 3.1.
- **What to do:** A sign-up path for a person the developer never invited: with a platform identity that is linked to no parent, or with an e-mail address for which Migdalor asks the platform to open an account. The new family account is active at once, valid for one month, with the trial quotas. The console shows new sign-ups, and the developer sets the valid-until date. Creating an account from the console stays. A sign-up address that is open to the internet gets a rate limit.
- **Done when:** A new identity signs up in the parent app, adds a child and pairs a device without the developer. The console lists the account with the end date of its trial.
- **Depends on:** FT-D18, FT-C13; the two platform mechanisms are confirmed with the platform chat before the slice is cut · **Owner decision:** D-7, D-33, D-31. D-41 (trial quotas: 3 children, 5 devices). OQ-12, the part still open (an e-mail verification by Migdalor itself; default: yes). OQ-31 (a trial ends through the same stages; default yes). D-56 (the developer can also create accounts). D-37 (`restricted` is not switched on, so it does not contradict a sign-up that is active at once).

#### FT-D02 — Device time and per-app time: data, API and parent screens
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** AND §2, C12 [read]: allowed days, hours and the daily quota apply only inside Migdalor's browser; per-app limits are a separate mechanism with its own counter (`lib/apptime.php`; DOC O1, 5.9). SRV §3.1: the fields are in `policies` (`days_mask`, `window_*`, `daily_quota_min`) and the usage in `usage`. Appendix A: "changed: they apply to the whole device". Spec §8.
- **What to do:** The existing day, hour and quota fields become device-time rules. The browser becomes one app among the per-app limits. Usage is counted for the device as a whole and per app. The payload carries a device-time block. The parent's "times" tab and the activity report show both layers. The "always allowed" list (D-47): phone calls, messages, and the apps the parent marked.
- **Done when:** A parent sets device hours and a device quota, and a separate quota for the browser. The report shows device time and time per app.
- **Depends on:** FT-F01 · **Owner decision:** D-14. D-47 (phone calls, messages and what the parent marked stay open; the session rule goes, FT-B15). D-40 ב (a temporary approval that has not ended wins over device time that has). D-64 (Q4, ש-36): on the day this ships no device has a device-time limit; today's hours and quota stay as the browser's own limit. The migration writes no device-time rule.

#### FT-D03 — Device time and per-app time: enforcement on the device
- **Priority:** P1 · **Component:** android
- **Evidence:** AND §2, §3 [read]: time is metered only while the browser is in front or playing. Per-app time needs the accessibility service even on a Device Owner phone (`A/AppPolicy.kt:77-81`), and ticks every 15 seconds with the screen on (`A/AppGuardService.kt:77-100`). AND C3.
- **What to do:** Count screen-on time for the whole device and per app, the browser included. When device time is over, or outside the allowed hours, block everything except the always-allowed set (D-47) and whatever has a temporary approval that has not ended (D-40 ב). Enforce all of it offline against the trusted clock. Home-screen tiles follow device time.
- **Done when:** On a device of each level: the quota ends, and every app except the always-allowed ones shows the block screen within the agreed delay, in airplane mode too (FT-I13).
- **Depends on:** FT-D02, FT-B17, FT-D11 · **Owner decision:** D-14, D-32, D-47, D-40, D-55.

#### FT-D04 — One-time time bonus
- **Priority:** P2 · **Component:** server, parent PWA, android
- **Evidence:** Appendix A: "new: one-time time bonus". Spec §8. D-32 names it as a temporary permission. Today only "reset today's time" exists (`usage_reset`, SRV §1.2).
- **What to do:** The parent gives N extra minutes for today, for the device. The bonus ends by itself at the end of the day and is enforced offline. "Reset today's count" stays.
- **Done when:** With the quota used up, a 15-minute bonus opens the device for 15 minutes of use, and nothing carries over to tomorrow.
- **Depends on:** FT-D02, FT-D03 · **Owner decision:** D-32, D-14.

#### FT-D05 — Temporary permissions end on the device without a connection
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND §2, C10 [read]: app approvals with an end time end on the trusted clock, but app permissions, device settings and approvals have no other offline expiry, and the browser's time rules run only inside the browser. AND §3: the end of an approval while the app is open needs the accessibility service; without it the device waits for the next sync, 15 minutes or more. Spec 7.1.
- **What to do:** List everything that has an end: a site or app approval with an end time, a bonus, the allowed hours, the daily quotas. Each is judged on the device against the trusted clock, for sites and for apps, at both levels, and closes what is open when it ends. After a reboot with no connection the device follows its level (D-55). Full level: changing the date and time is always locked, not a switch of the parent, so the device clock is trusted; the parent sheet no longer offers that lock. Light level: approvals with an end time and bonuses count as ended until the next sync, and hours and quotas go on by a device clock that is not allowed to move backwards.
- **Done when:** Unit tests with an injected clock for every kind. Device test offline (FT-I13).
- **Depends on:** FT-B17, FT-B26, FT-D03 · **Owner decision:** D-32, D-55. D-39 removes the "task" approval (FT-C14), so "approve temporarily" is the one mechanism.

#### FT-D06 — A parent's change reaches the device the moment it is online
- **Priority:** P1 · **Component:** android, server
- **Evidence:** DOC S26, S15 [read]: the 30-second heartbeat runs only while the browser screen is open (`A/BrowserActivity.kt:136`). Otherwise the accessibility service syncs every 5 minutes (`A/AppGuardService.kt:143`) and a job runs at most every 15 minutes (`A/UpdateJob.kt:51`). AND §1: there is no boot receiver. Spec 7.1, §11, and the owner's second quote in the brief.
- **What to do:** Sync at once when a network becomes available and after boot, without the child opening Migdalor, at both levels. While the device stays online, deliver a change within about a minute, by the device asking the server on a fixed interval; no push service (D-65). One cheap "anything new?" call per device.
- **Done when:** Device test: the parent closes a permission while the phone is in airplane mode with Migdalor closed. Within seconds of leaving airplane mode the permission is closed, with nobody touching the phone.
- **Depends on:** FT-B22 · **Owner decision:** D-32. D-65 (Q5, ש-37): about a minute, by polling.

#### FT-D07 — One decision order for an address, shared by server and device
- **Priority:** P2 · **Component:** server, android
- **Evidence:** DOC R4, R5 [read]: the documented order is false. The real one is in `lib/policy.php:526-605` (released, time, ads, block rule, content type, Google-search exception, allow rule, YouTube, categories, default), under a stale comment at `:507-518`. AND §2: the device mirrors it by hand (`A/Policy.kt:503-557`). AND §9: no parity test. Spec 7.2 lists the target order and says both sides run it from one shared set of test cases.
- **What to do:** First lock today's behaviour in the shared fixture (FT-H13). Then change both engines to the target order of spec 7.2, which now carries the owner's two answers (D-40), in one step. The server confirms the device's decisions and closes the page on disagreement, so the server must answer each device by the order of that device's app version until all are updated. Ask the spec chat where the YouTube step sits: the target list has no line for it. The Google-search exception is removed with FT-C16.
- **Done when:** Both engines pass the same fixture. The order is written only in spec 7.2.
- **Depends on:** FT-H13 · **Owner decision:** D-40 (a blocked content type beats an allowed site; a temporary approval that has not ended beats device time that has). D-39 removes the Google option and its step.

#### FT-D08 — Judge blocked content types by the real response, not by the address ending
- **Priority:** P2 · **Component:** android, server
- **Evidence:** AND D10, C12 [read]: the engine accepts a declared type and has a type table (`A/Policy.kt:293-304`, `:504`, `:530`), but no caller passes one; the type is taken from the address ending only. AND §8: the server's `check` accepts `content_type` (`api/index.php:376`) and the app never sends it. Spec 7.2.
- **What to do:** Pass the real type wherever Android provides it (the response headers of requests the app makes itself, the download listener, media elements), and send it to `check`.
- **Done when:** Device test: with video blocked, a video served from an address with no file ending, on an allowed site, does not play.
- **Depends on:** — · **Owner decision:** spec 7.2. OQ-11(a).

#### FT-D09 — Filtered download inside Migdalor
- **Priority:** P1 · **Component:** android, server, parent PWA
- **Evidence:** AND C12 [read]. Re-read `A/BrowserActivity.kt:408-416`: today a download is either handed to another app or refused. Appendix A: "changed: filtered download inside Migdalor".
- **What to do:** One switch per child, plus the file types the parent allows. The app downloads the file itself, checks the address and every redirect with the same decision function, checks the real file type (FT-D08), and saves the file on the device.
- **Done when:** An allowed site and an allowed type: saved. Another site, a redirect to another site, or another type: refused with a message. No other app opens.
- **Depends on:** FT-D08 · **Owner decision:** D-29.

#### FT-D10 — Per-child switch for external search
- **Priority:** P2 · **Component:** server, parent PWA
- **Evidence:** Re-read `lib/search.php:404-425`: a child on "everything except" is sent to Brave when the account has the option `search_web`; there is no switch per child. DOC §8 [read]: the child's search text leaves to Brave (`lib/search.php:380-383`) and the privacy page does not say so.
- **What to do:** A yes/no per child, "search the web through an external provider". Off: the child searches Migdalor's own index. The privacy page names the provider (FT-G04).
- **Done when:** With the switch off, no request leaves to the provider for that child (test with the fake fetcher).
- **Depends on:** — · **Owner decision:** D-28. The Google option (OQ-10 item 8) is not touched.

#### FT-D11 — Set-up ends in one of two defined levels
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND §1, §3 [read]: the set-up gate has five steps, all required (`A/Setup.kt:45-96`), and refuses entry to Migdalor until all exist; only the home screen checks it (`A/HomeActivity.kt:103`). "Home screen" and "Device Owner" are not steps, only reported bits (`HOME=64`, `OWNER=32`). AND D6, DOC R29: a dead "recommended" branch (`A/SetupActivity.kt:46,59,73`; the comment at `A/Setup.kt:16`). AND §3: even on a Device Owner phone, per-app time, the end of an approval while the app is open, blocking Settings and noticing a new app all need the accessibility service. Appendix A: "changed: what is required depends on the level". Spec §6.
- **What to do:** One table in the code says what each level requires. Set-up ends when the device meets one of them, and the device reports its level. A lost required permission sends the device back to set-up from any Migdalor screen. The Light row: the accessibility service, device-admin, and Migdalor as the home screen, all required (D-45); Settings is blocked as a whole (D-50, FT-D29). The spec's table lists only Device Owner for Full level: settle with the spec chat whether Full also requires the accessibility service, or whether those four functions get another mechanism.
- **Done when:** A device reports "Full" or "Light". A device that meets neither stays in set-up.
- **Depends on:** — · **Owner decision:** D-6, D-45, D-50.

#### FT-D12 — The parent app shows only what each device can enforce
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** AND C12 [read]: device settings have no effect without Device Owner and are reported `no_owner` (`A/Enforcer.kt:178-181`); "hide app" does not hide; `install_unknown = allowed` is reported "action needed on device" (`A/SettingsMath.kt:46-47`). SRV §5.6: device settings are offered to every account (`api/index.php:197`, `parent/api.php:376`). DOC 5.16. Spec §6, §10. Appendix A: "new: enforcement level shown per device".
- **What to do:** The server derives each device's level from the permissions it reports. The device card shows the level and, for Light, the plain statement that the child can remove Migdalor with effort. A setting that needs Full level (device settings, hide app, managed Chrome if it stays) is locked for a Light device, with a short "how to upgrade" text, and the server refuses to save it for a child whose devices are all Light. When a child has devices of both levels, each setting shows per device where it applies. The states `no_owner`, `needs_device` and `needs_action` are mapped to the spec's fixed set or removed.
- **Done when:** For a child with one Light device, no device setting can be switched on. With one device of each level, the setting shows "applies on X, not available on Y".
- **Depends on:** FT-D11 · **Owner decision:** D-15, D-6. OQ-10 item 6 (managed Chrome).

#### FT-D13 — Both Device Owner set-up paths work
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND B14 [suspected]: QR provisioning probably fails on Android 12 and above. No activity handles `GET_PROVISIONING_MODE` or `ADMIN_POLICY_COMPLIANCE`, and the admin receiver has no `PROFILE_PROVISIONING_COMPLETE` filter (`android/app/src/main/AndroidManifest.xml:103-110`; server side `lib/appversion.php:63-68`). AND C4 [read]: the PC path exists (`A/FullSetupActivity.kt`, `setup/`), while comments say only the QR path does. DOC §4.1 step 11: nothing was verified on a device.
- **What to do:** Add the provisioning handlers Android requires, and continue from provisioning into pairing. Keep the PC path. Describe both in the parent app.
- **Done when:** Each path ends with the device card showing "Full", on every Android version in the matrix (FT-I02, FT-I03).
- **Depends on:** the first runs of FT-I02 and FT-I03 · **Owner decision:** D-16.

#### FT-D14 — At Full level the Android Settings app is blocked, except the screens Migdalor opens
- **Priority:** P2 · **Component:** android
- **Evidence:** AND §3 [read]: Settings is never suspended (`A/Enforcer.kt:230`). It is blocked only through the accessibility service, and only if the parent chose to block it (DOC R17, `A/AppPolicy.kt:23`). The whole app is open for 3 minutes whenever Migdalor opened one settings screen (`A/AppPolicy.kt:30-33`, `:92-94`). Spec 9.1.
- **What to do:** At Full level, block Settings for the child by default, and limit the pass to the screen Migdalor opened.
- **Done when:** On a Full-level device the child cannot browse Settings. A set-up step that needs one screen still works.
- **Depends on:** FT-D11 · **Owner decision:** spec 9.1. Light level is FT-D29 (D-50).

#### FT-D15 — A disconnected device locks on a "device disconnected" screen
- **Priority:** P1 · **Component:** android, server
- **Evidence:** DOC S28, 5.22 [read]. Re-read `A/HomeActivity.kt:608-617`: when the token is refused the app clears its store and returns to the pairing screen; it stays Device Owner unless it was released first. What the app guard and the device restrictions do with an empty store was not audited. SRV §1.1, §2.1 [read]: suspending an account and pausing a child both work by deleting the device tokens; the token path checks the account's status and never the child's own. Spec §5 and 14.1 describe a lock screen, and the example in OQ-27 reads as if it exists today. It does not. *(Update 2026-12-10: the spec and OQ-27 now say so; the lock screen is part (ג) of OQ-27.)*
- **What to do:** Keep a "disconnected" state instead of clearing everything: a lock screen with pairing as the only action, blocking kept at both levels, Device Owner kept at Full level. The server tells the device, in a signed message, which case it is: disconnected (lock) or freed (deleted child, release).
- **Done when:** Device test at both levels (FT-I12): after "disconnect" in the parent app, nothing opens but the lock screen and the always-allowed set, until the device is paired again.
- **Depends on:** the first run of FT-I12 · **Owner decision:** spec §5. **OQ-27 part ג is still open and has no default, so the lock screen is not built yet.** Decided meanwhile: suspending an account and freezing a child no longer disconnect anything (D-54; FT-D30, FT-D31), so this state is left for a device the parent disconnected. The device of a deleted child is freed at once (D-51).

#### FT-D16 — Alerts in the parent app, with push for enforcement failures
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** SRV §3.1, §5.8 [read]: alerts are written by the device API and read only by the old panel; the parent app has none. DOC R9, S22 [read]: push exists only for requests (`lib/push.php:114-116`, `:156-171`). Re-read `lib/alerts.php`: two kinds, "enforcement gap" (high) and "probing" (12 blocks in 10 minutes). AND §3: the server already learns when a permission is missing, from the permission bits and the enforcement report. Spec §12. Appendix A: alerts move to the parent app.
- **What to do:** Parent API actions to list and acknowledge the alerts of the parent's own account. An Alerts screen, and a mark on the child card. Push for: a setting failed to apply, a required permission was removed, a bypass was detected. "Probing" is listed without push; it is not in D-18's list.
- **Done when:** Switching the accessibility service off on a paired phone produces a push and an alert line for that family's parents, and for nobody else (test with two accounts).
- **Depends on:** — · **Owner decision:** D-18, D-9.

#### FT-D17 — The automatic lock is visible to the parent and reopened with one tap
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** SRV §6.7 [run], §5.8: the lock turns YouTube off and tells nobody in the family; reopening exists only in the old panel. Spec §13.
- **What to do:** The lock creates an alert that says what happened, and a push. "Reopen" in the alert calls the restore function of FT-B03.
- **Done when:** Demo: a gap, YouTube off, a push and an alert; one tap; the previous setting is back. Both events are in the alert list.
- **Depends on:** FT-B03, FT-D16 · **Owner decision:** D-19.

#### FT-D18 — Notifications for the expiry stages
- **Priority:** P1 · **Component:** server, parent PWA
- **Evidence:** DOC S22, §4.1 step 10 [read]: the stages exist (`lib/policy.php:406-427`, 7 and 3 days) and the parent app shows banners (`parent/app.js:190-197`), but no notification is sent. Spec 3.2, §12.
- **What to do:** The scheduled job (FT-D22) sends a push when an account enters warning, every day in grace, and on release.
- **Done when:** Test with a moved clock: each stage sends its push once; grace sends one a day.
- **Depends on:** FT-D22 · **Owner decision:** D-18, D-17. D-42 (7 days of warning, 3 days of grace). OQ-31 (a trial too; default yes).

#### FT-D19 — Notifications for a new app, a waiting update and a failed market install
- **Priority:** P2 · **Component:** server, parent PWA, android
- **Evidence:** DOC S22 [read]: none of these is sent. SRV §1.3: the device already reports its apps and its update state. Spec §12.
- **What to do:** A push and an alert when a device reports an app it did not have before, approved or not; when a Migdalor update waits for an action on the device; when a market install failed (FT-D21).
- **Done when:** Each of the three events produces one push and one alert line.
- **Depends on:** FT-D16, FT-D20, FT-D21 · **Owner decision:** D-18. OQ-29 item 5 for the market failure. D-44: a device silent for a day gets no push and no line on the device card, so nothing is built for it.

#### FT-D20 — An app installed without approval: blocked, parent notified, parent decides
- **Priority:** P1 · **Component:** android, server, parent PWA
- **Evidence:** AND §3, C9 [read]: detection lives in the accessibility service (`A/AppGuardService.kt:42-54`) and covers only installs during a market window. The app is only marked blocked on the device (`A/MarketInstall.kt:62-66`), the list is never pruned, and the comment at `A/MarketMath.kt:7` says the app is removed. AND B13 [suspected]: un-hiding an app during the window is recorded as such an install. The parent is not told. Re-read `lib/appcontrol.php:34`: a "default for newly installed apps" exists (follow the default, allow, block). Spec 9.3.
- **What to do:** The device reports a new package at once. When the child's "default for newly installed apps" is "allow", the app opens at once and the parent gets an alert (D-66). Otherwise it is blocked: the server keeps the list, alerts the parent, and offers two actions: approve, or remove. At Full level Migdalor uninstalls the app; at Light level the parent is told to remove it by hand and it stays blocked. Ignore "package added" for apps that were only un-hidden.
- **Done when:** Device test at both levels, in both cases. Default "allow": side-load an app; it opens and an alert arrives. Any other default: it is blocked and a push arrives; "approve" opens it; "remove" uninstalls it at Full level.
- **Depends on:** FT-D16, FT-I06 · **Owner decision:** D-23, narrowed by D-66 (Q6, ש-38, not the recommendation): with "allow", the app opens at once with an alert.

#### FT-D21 — Market install helper: a defined failure, and a disclosure that matches
- **Priority:** P1 · **Component:** android, server, docs
- **Evidence:** AND C8 [read]: the helper searches Google Play's screen for buttons and clicks "Install" behind a cover (`A/MarketRobot.kt:57-91`), while the accessibility description says the screen is read in one case only (`R/values/strings.xml:4`). AND §3: without the accessibility service Play is shown openly for the 5-minute window; a missing Play throws and shows a toast; on a Device Owner phone the window also lifts the install lock (`A/Enforcer.kt:195-196`). DOC §8. Spec 9.2, §15.
- **What to do:** Define the outcomes in code: success, or failure (button not found, a sign-in or price screen, timeout, Play missing). On failure the cover closes Play, the child sees "ההתקנה לא הושלמה", and the server is told; this is the spec's assumption until OQ-29 item 5 is confirmed. Never show Play openly: without the helper, the market install is not offered. The accessibility description and the privacy page list exactly the three screen-reading cases of spec §15.
- **Done when:** Each failure ends on the child's home screen with the message and a report. The description text matches the code.
- **Depends on:** the first run of FT-I07 · **Owner decision:** D-30. OQ-29 item 5 (the failure handling is Assumed).

#### FT-D22 — A real daily clean-up job
- **Priority:** P1 · **Component:** server
- **Evidence:** DOC R23, §8 [read]: clean-up runs by chance: on 1 in 500 heartbeats (`api/index.php:544`) and 1 in 20 parent activity views (`parent/api.php:426`). Answered requests are cleaned only when a parent opens the list (`parent/api.php:436`, `lib/requests.php:22,170-171`). `alerts` has no clean-up at all. Per-app usage is kept 30 days (`lib/apptime.php:64`), usage batches 7 (`lib/heartbeat.php:40`). The shared caches `video_owner` and `search_pages` never expire. SRV §4.4: there is no `cron/`. Spec §15: a daily job on a real schedule.
- **What to do:** One command-line entry that refuses web requests and runs every clean-up by the table in spec §15: addresses, blocks and answered requests after 90 days; daily summaries after one year (`app_usage` included); alerts and ended tasks after 90 days (D-78, D-80); traces, 5 per device (D-77); pairing IPs; the error log after 90 days (D-74); a child's installed-app list and the parent's per-app decisions after 30 days with no paired device (D-79, D-83); the two shared caches after a year without use (D-81). Remove the by-chance hooks. Record the last run and show it on a console card, which is enough for now (D-82). The crawler step joins later (FT-B10); deleted children and closed accounts are steps added by FT-D23 and FT-D24. Built by slice ד' (`slices.md`, PR 1949), in two stages.
- **Done when:** On production the last-run time is under 24 hours old on three days in a row. No row older than its limit exists (console check).
- **Depends on:** FT-C03 for the display · **Owner decision:** D-25, D-26. OQ-25 (how long the change history is kept; default 90 days). D-67, D-76 (Q7, ש-39, not the recommendation): the platform's deploy installs the cron line; the platform chat adds it to `deploy.yml`. No longer waits for the owner. D-77 to D-83 (ש-47 to ש-53).

#### FT-D23 — Deleting a child is restorable for 30 days
- **Priority:** P2 · **Component:** server, parent PWA
- **Evidence:** DOC §8 [read]: `childDelete()` erases at once (`lib/children.php:69-77`). SRV §1.2: "delete all children" after release goes through `parent/api.php:141-147`. Appendix A: "changed: restorable for 30 days".
- **What to do:** Mark the child deleted, with a date. Hide it everywhere at once. Offer "restore" in the parent's account screen for 30 days. The daily job erases it afterwards, with the logs, alerts and traces that refer to it. A hidden child does not count toward the quota, and restoring it is refused while the quota is full (D-72). The erase after 30 days is one more step in the daily script of slice ד' (`lib/daily.php`).
- **Done when:** Delete: gone from every list. Restore on day 29: back with its permissions. Day 31: no row refers to it.
- **Depends on:** FT-D22, FT-D15, FT-F01 · **Owner decision:** D-26. OQ-24 (the device of a deleted child; default: freed at once, and restoring the child needs pairing again).

#### FT-D24 — Closing an account, restorable for 30 days, then fully erased
- **Priority:** P1 · **Component:** server, parent PWA, dev console
- **Evidence:** DOC S9, §8 [read]: no code deletes an account (`lib/schema.php:19` has no such status), although the privacy page promises deletion within 30 days on request. SRV §1.1. Appendix A: "new: close an account", in the console and in the parent app.
- **What to do:** A closed state, with a date. Closing signs the parents out and hides the account. The console can restore it for 30 days. Then the daily job erases the children and everything under them, the parents, sessions, push subscriptions, private market apps and logs, and revokes the parents' platform grant (`lib/platform.php:220`).
- **Done when:** Test: close; restore works on day 29; after day 30 no row with that account id exists in any table.
- **Depends on:** FT-D22, FT-D23 · **Owner decision:** D-26. The erase after 30 days is one more step in the daily script of slice ד'. OQ-29 item 2 (who may close: the parent or the developer; Assumed). OQ-24 for the devices.

#### FT-D25 — The developer console shows names and numbers only
- **Priority:** P2 · **Component:** server, dev console
- **Evidence:** DOC R27, §8, 5.17 [read]: for silent devices the console returns the child's display name, username, device name and account name (`lib/accounts.php:414-417`). The old health page shows traces with username, model and body (`admin/health.php:140-156`). D-27 allows names; addresses, history, requests and permissions are never shown.
- **What to do:** After FT-C03 and FT-C04, add an automated check that no console answer holds an address, a rule, a request text or a permission. The username disappears with FT-C05.
- **Done when:** The content test of FT-H02 passes for every console action, against a seeded family.
- **Depends on:** FT-C03, FT-C04, FT-H02 · **Owner decision:** D-27.

#### FT-D26 — Developers screen: list and remove developers
- **Priority:** P3 · **Component:** dev console, server
- **Evidence:** SRV §1.1 [read]: a developer can be invited (`lib/accounts.php:381`), but developers cannot be listed or removed. Spec 14.3.
- **What to do:** A list with "remove". The last developer cannot be removed.
- **Done when:** An invited developer appears in the list and can be removed, and their session ends.
- **Depends on:** — · **Owner decision:** D-56 (confirmed: several developers, listed and removable).

#### FT-D27 — Wi-Fi: the spec lists it as lockable, the code never allows locking it
- **Priority:** P3 · **Component:** server, parent PWA, docs
- **Evidence:** DOC R19, 5.7 [read]. Re-read `lib/devicesettings.php:36-40`: the comment records "Wi-Fi (owner, 2026-10-20): without a network the device cannot reach the server, and can then never be released remotely", so the key is never offered and is always sent as allowed. Spec §10 lists "Wi-Fi changes" among the settings a parent can lock.
- **What to do:** Nothing in code until the owner chooses. Then either the spec line is corrected, or the lock is offered together with a guard against a device that can no longer be reached.
- **Done when:** Spec and code say the same. *(Update 2026-12-10: spec §10 was corrected and now follows the 2026-10-20 rule. The owner confirmed the rule, D-68; this task is closed.)*
- **Depends on:** — · **Owner decision:** D-68 (Q8, ש-40): the rule stands; Wi-Fi is never locked.

#### FT-D28 — The developer can suspend or delete a single child, from the console
- **Priority:** P2 · **Component:** server, dev console
- **Evidence:** SRV §5.2 [read]: only the old panel acts on a single child today (FT-A03 removes those actions, FT-C04 the panel). The console acts on whole accounts. The owner decided on 2026-12-10, against the recommendation, that the developer may suspend or delete a single child too (D-53, OQ-26).
- **What to do:** In the account view of the console: "suspend" and "delete" next to each child, with an ownership check and a line in the operator's log. Delete is the soft delete of FT-D23, and the child's devices are freed at once (D-51). Suspend is built by the default of OQ-33: it is the freeze of FT-D31, only the developer lifts it, and the parent sees that it came from the developer. The console still shows names and numbers only (D-27, FT-D25). The old panel's other actions on a child (approve, activate, disconnect a device, reset a quota) are not rebuilt.
- **Done when:** The developer freezes one child of a test account and the child's device blocks; the parent cannot release it; the developer can. A deleted child is restorable for 30 days. The answers of the console API carry no content of the family (FT-H02).
- **Depends on:** FT-D23, FT-D25, FT-D31 · **Owner decision:** D-53, D-27. OQ-33 (default as above).

#### FT-D29 — At Light level the Android Settings app is blocked as a whole, with a Wi-Fi screen inside Migdalor
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B21, §3 [read]: at Light level only some class names of `com.android.settings` are guarded (`A/AppGuardService.kt:196-208`), and all of Settings is open for 3 minutes whenever Migdalor opened one settings screen (`A/AppPolicy.kt:30-33`, `:92-94`); FT-A07. The owner decided on 2026-12-10 to block Settings at Light level and to give the child a Wi-Fi screen (D-50, OQ-23).
- **What to do:** At Light level the accessibility service bounces every screen of the Settings app, of any manufacturer, except a screen Migdalor itself opened and only for as long as it is in front. Add a small screen inside Migdalor that lists Wi-Fi networks and connects to one. What Android lets an app that is not Device Owner do here differs by version (from Android 10 an app cannot simply join a network): find out per supported version what is possible, and report to the spec chat before building if the screen cannot connect by itself.
- **Done when:** Device test on every Light-level device of the matrix (FT-I08): the child cannot open any Settings screen, and can still join a new Wi-Fi network from Migdalor.
- **Depends on:** FT-D11; FT-I08 for the check · **Owner decision:** D-50, D-45.

#### FT-D30 — A suspended account keeps enforcing; its parents cannot change anything
- **Priority:** P1 · **Component:** server, android, parent PWA
- **Evidence:** SRV §1.1, §2.1 [read]: suspending an account deletes the device tokens and signs the parents out; each device then clears its store and returns to the pairing screen (`A/HomeActivity.kt:608-617`), and must be paired again when the suspension is lifted. The owner decided on 2026-12-10 that enforcement goes on and the parents do not change anything (D-54 א, OQ-27).
- **What to do:** Suspension no longer deletes tokens. The device's token path answers a suspended account with the last permissions, unchanged; temporary permissions still end at their time on the device. Every action of the parent API that changes something is refused with one clear message. Lifting the suspension needs no pairing. Server first: the installed app treats a refused token as "disconnected", so the server must stop refusing before anything else changes.
- **Done when:** Suspend a test account: its devices keep blocking and allowing as before, a parent's change is refused, and after lifting nothing needs to be paired (test over HTTP, and a device check in FT-I12).
- **Depends on:** FT-E05 · **Owner decision:** D-54.

#### FT-D31 — Freezing a child: everything blocked, nothing unpaired
- **Priority:** P1 · **Component:** server, android, parent PWA
- **Evidence:** SRV §1.1, §2.1 [read]: "pause" works by deleting the child's device tokens; the token path never checks the child's own status. Reactivating needs every device paired again. The owner decided on 2026-12-10 that pausing becomes a "freeze" without disconnecting (D-54 ב, OQ-27).
- **What to do:** A frozen state on the child, carried in the payload and applied the moment the device is online (FT-D06). The device blocks every site and app and shows a "frozen" screen; it stays paired, and at Full level stays Device Owner. Releasing restores exactly the permissions that were in force. The address decision gets the step "the child is frozen" (spec 7.2). By the default of OQ-33, phone calls and messages stay open during a freeze. The parent app says "freeze" and "release", not "pause".
- **Done when:** Device test at both levels: freeze, and nothing opens but the frozen screen (and calls and messages, by the default); release, and everything is as before, with no pairing.
- **Depends on:** FT-D06, FT-E05, FT-E12 · **Owner decision:** D-54. OQ-33 (calls and messages during a freeze; default: open).

#### FT-D32 — A parent invites another parent; up to 4 parents in an account
- **Priority:** P2 · **Component:** server, parent PWA
- **Evidence:** DOC S7 [read]: today only the developer adds a parent, from the console. `parents.status` is never anything but `active` (FT-F04). The owner decided on 2026-12-10 that an account has several parents, up to 4 (D-43, OQ-14).
- **What to do:** A limit of 4 parents per account, enforced on every path that adds one, the console included. By the default of OQ-32: any parent of the account invites another by a link; the invited person signs in through the platform (D-33) and is linked to the account; any parent can remove another, never the last one; the developer can remove a parent from the console. An invitation has a status and an end time.
- **Done when:** A parent invites a second parent, who signs in and sees the same children. A fifth parent is refused. The last parent cannot be removed.
- **Depends on:** FT-D01 (the same platform mechanisms) · **Owner decision:** D-43. OQ-32 (default as above).

---

### E. Dead code and duplicates

Deleting unused code is still a deletion. D-69 (Q9, ש-41): parts of the product are approved one by one (D-4);
code that nothing calls and documents that were replaced (this group, and the like in groups C, F and G) are
collected into one list, for one approval.

#### FT-E01 — Server functions that nothing calls
- **Priority:** P3 · **Component:** server
- **Evidence:** SRV §4.1 [read]: `enforceStatus()` (`lib/enforce.php:42`, no caller at all); `requestPendingCount()` (`lib/requests.php:90`, tests only); `verifyToken()` (`lib/signing.php:54`, tests only); `openAlerts()` (`lib/alerts.php:95`, tests only); `serverUrlToken()` (`lib/signing.php:99`, tests only).
- **What to do:** Delete the first two. Move `verifyToken()` to the test helpers. Keep `openAlerts()` and `serverUrlToken()`: FT-D16 and FT-A06 use them.
- **Done when:** The audit's search for unreferenced functions returns nothing.
- **Depends on:** FT-A06, FT-D16 · **Owner decision:** D-4, D-69: in the one list for approval.

#### FT-E02 — Dead values and branches on the server
- **Priority:** P3 · **Component:** server
- **Evidence:** SRV §4.2, §5.8 [read]: the audit kind `'check'` is filtered for (`lib/children.php:348`, `lib/activity.php:142,144`) and never written. The fallback array in `policyFor()` (`lib/db.php:418-425`) lacks every column added later, and callers patch it with defaults. `expiryState()` (`lib/accounts.php:48`) is an alias of `expiryStage()` (`lib/policy.php:417`).
- **What to do:** Remove the filter value. Build the fallback from the schema's defaults in one place. Keep one of the two function names.
- **Done when:** Tests pass. One function computes the stage.
- **Depends on:** — · **Owner decision:** D-4, D-69: in the one list for approval.

#### FT-E03 — Server paths kept only for app versions that are no longer in use
- **Priority:** P2 · **Component:** server, android
- **Evidence:** SRV §4.2 [read]: the heartbeat's old `seconds` path (`lib/heartbeat.php:56-60`); `upgradeBlock()` for devices that send no version header (`lib/appversion.php:174`). AND D11: the app always sends `seconds = 0` (`A/Api.kt:264-267`). AND §8: fields one side sends and the other ignores (`user.id`, `user.username`, `user.status` and `state.used_today_sec` in the permissions answer; `quota_left_sec` in the heartbeat answer); the app also sends its version and its permission bits as headers on calls that carry no token. DOC §7: old app versions treat a page-only approval as a whole-site one.
- **What to do:** Set a minimum supported app version. Older ones get the update screen. Then delete the paths, stop sending the fields nobody reads, and send the two headers only where the server uses them.
- **Done when:** The console shows no device below the minimum (FT-C03), and the paths are gone.
- **Depends on:** FT-C03 · **Owner decision:** D-2 (only after every active device is updated). D-4, D-69: in the one list for approval.

#### FT-E04 — Two sets of JSON helpers, and smaller duplicates
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §5.5, §5.8 [read]: `api/index.php:38-70` defines `out/bad/body/field`, and `lib/json.php` defines `out/fail/body/str/num`; the mix caused FT-B01. `cleanPackage()` (`lib/appcontrol.php:74`) equals `marketPackage()` (`lib/market.php:34`). The pending-per-day quota block is copied three times (`lib/requests.php:49-53`, `lib/apprequests.php:55-60`, `:91-96`). There are two outbound HTTP clients: `httpGet()` (`lib/platforms.php:130`) and the guarded `safeHttpGet()` (`lib/safefetch.php:81`).
- **What to do:** One helper set for all three APIs. One function for each duplicate. Every fetch of an address that came from a person goes through the guarded client.
- **Done when:** `bad()` no longer exists. Each duplicate has one definition.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-E05 — Changes to a child are written in more than one place
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §5.8, DOC R13 [read]: pausing a child is implemented in `parent/api.php:271-277` and again in `admin/index.php:37-43`; approval likewise. `parent/api.php:276` deletes devices directly. SRV §5.7: the old panel's permission form writes the tables itself, without the limits (`admin/user.php:47-102`). The README claims `lib/children.php` is the only place.
- **What to do:** Move the inline statements of the parent API into `lib/children.php`. The old panel's copies go with FT-A03 and FT-C04. Behaviour does not change.
- **Done when:** `parent/api.php` holds no SQL for children or devices.
- **Depends on:** FT-A03 · **Owner decision:** none needed for the move. What pausing a child does is OQ-27 and is not changed here.

#### FT-E06 — The phone preview in the console is configured with an empty key
- **Priority:** P3 · **Component:** dev console
- **Evidence:** SRV §4.4, §1.1 [read]: `dev/appetize.json` has an empty `publicKey`, and the panel shows only a hint. DOC §8: with a key, the real APK would be embedded at a third party (`dev/assets/app.js:622`).
- **What to do:** The owner dropped it (D-39). Delete the file, the panel and the README section.
- **Done when:** The panel is gone.
- **Depends on:** — · **Owner decision:** D-39, plus approval of the deletion (D-4).

#### FT-E07 — Stale comments on the server
- **Priority:** P3 · **Component:** server
- **Evidence:** SRV §2.1: `api/index.php:5` lists 10 of the 22 actions. SRV §3.4: `lib/schema.php:396` describes a column that does not exist, and `:295-297` sits above the wrong table. SRV §5.9: `lib/accounts.php:6-7`. DOC R4: `lib/policy.php:507-518`. DOC §7: `api/index.php:274` and `lib/db.php:257` ("until pairing, stage 4"). DOC O3, 5.21: stage numbers that match no document (`lib/db.php:128`, `lib/privacy.php:3`, `lib/policy.php:567`). DOC R21, 5.23, re-read `lib/appversion.php:6`: the header still says the latest version is cached for half an hour; it is 120 seconds.
- **What to do:** Correct or delete each. No stage numbers in comments.
- **Done when:** Each listed line is true or gone.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-E08 — Dead code in the child app
- **Priority:** P3 · **Component:** android
- **Evidence:** AND §5 [read]: D3 `AppTimeMath.leftMs()` (`A/AppTimeMath.kt:41`); D4 the hidden button `@+id/pip` (`R/layout/activity_browser.xml:33-35`); D5 `R/drawable/bg_status_ok.xml` and the colour `ok_soft`; D7 `MarketMath.action(installed = true)` (`A/MarketMath.kt:67`); D9 the unused result of `AppGrants.reconcile` (`A/AppGrants.kt:29-41`); D12 `Api.check(mainFrame = false)` (`A/Api.kt:194`). The other rows of that table are in: FT-C06 (D1, D14), FT-E09 (D2), FT-D11 (D6), FT-C10 (D8, D13), FT-D08 (D10), FT-E03 (D11), FT-E10 (D15, D16).
- **What to do:** Delete each, with its test-only use.
- **Done when:** A search finds none of the six.
- **Depends on:** — · **Owner decision:** D-4, D-69: in the one list for approval.

#### FT-E09 — The device-admin declaration describes a screen lock the app never uses
- **Priority:** P3 · **Component:** android
- **Evidence:** AND D2, C14 [read]: `DeviceAdmin.lock()` has no caller (`A/DeviceAdmin.kt:41-43`). The only declared policy is `<force-lock/>` (`R/xml/device_admin.xml:7`). The explanation text promises "to lock the screen when needed" (`A/DeviceAdmin.kt:38`), and the comment at `device_admin.xml:2` says "screen lock only, for now".
- **What to do:** Remove the unused function and policy, and rewrite the explanation to what the permission is really used for. Do it in the same change as FT-B29.
- **Done when:** The declared policies equal the ones the code calls.
- **Depends on:** FT-B29 · **Owner decision:** D-4, D-69: in the one list for approval.

#### FT-E10 — Stale and misplaced comments in the child app
- **Priority:** P3 · **Component:** android
- **Evidence:** AND D15 (`A/ServerVerdict.kt:15`); D16 (`A/Api.kt:222`, `A/Policy.kt:185-188`, `:559-560`, `A/Enforcer.kt:70`, `A/BrowserActivity.kt:1194-1204`); C2 (`android/app/src/main/AndroidManifest.xml:77-78` and `A/Setup.kt:32`: "hidden works without Device Owner"); C4 (`A/Setup.kt:19-21` and `A/DeviceAdmin.kt:17-18`: "owner only by QR after a reset"); C9 (`A/MarketMath.kt:7`); DOC R29 (`A/Setup.kt:16`); AND §4 (`A/Api.kt:96`, `A/Store.kt:49`, `A/Policy.kt:134`). All [read].
- **What to do:** Correct or delete each.
- **Done when:** Each listed comment is true or gone.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-E11 — Fallbacks in the app for an "old server"
- **Priority:** P3 · **Component:** android
- **Evidence:** AND §4 [read]: tiles built from rules when the server sends none (`A/Store.kt:349-355`); `SyncRules.isStale` with `issued_at = 0`; child id 0; an empty update hash; defaults when a device setting is missing (`A/Enforcer.kt:51-66`); `HomeMath.ALL`; `AppGrants.reconcile` without `temp`.
- **What to do:** Server and app are released from one repository. Remove each fallback once the production server sends the field, or state in one comment why it stays.
- **Done when:** Each fallback is gone or has a stated reason.
- **Depends on:** — · **Owner decision:** D-4, D-69: in the one list for approval.

#### FT-E12 — Four ways to take an app away from the child, with no shared list
- **Priority:** P2 · **Component:** android
- **Evidence:** AND C1, C2 [read]: the accessibility bounce (`A/AppGuardService.kt:129-131`), Device Owner suspend (`A/Enforcer.kt:214-217`), Device Owner hide (`:210-222`) and the home screen's own filter (`A/HomeActivity.kt:313-316`) each cover a different set. Settings, system apps under "block everything" and apps whose time is up are handled by the bounce only. On a Device Owner phone a suspended app never reaches Migdalor's block screen; the child has to find it under ⚙️, "blocked apps" (`A/HomeActivity.kt:556`), and a hidden app cannot be requested at all.
- **What to do:** One function produces the sets (allowed, blocked, hidden, time is up), and the four mechanisms consume it. Tapping a blocked app on Migdalor's home screen opens the block screen with "ask", at both levels.
- **Done when:** FT-H08 covers the function. The four mechanisms hold no list logic of their own.
- **Depends on:** FT-H08 · **Owner decision:** spec 9.1, §6.

#### FT-E13 — A dead branch for the old signing keystore in the build workflow
- **Priority:** P3 · **Component:** platform-owned file `.github/workflows/android.yml`
- **Evidence:** DOC O6 [read]. Re-read `android.yml:60,118-133`: a one-time migration from `keystore/release.jks.enc`, done on 2026-10-19. Only `android/keystore/signing.jks.enc` exists.
- **What to do:** Ask the platform to remove the branch and the `KS_LEGACY` variable.
- **Done when:** The workflow has one keystore path, and a build still signs with the same key.
- **Depends on:** — · **Owner decision:** none needed. Done by whoever the owner names for platform files.

---

### F. Legacy schema and naming cleanup

Active devices exist (D-2). Every task marked "Data migration: yes" runs through FT-F01, after a backup, in one
deploy, and is first tested on a copy of an old database (FT-H07).

#### FT-F01 — Migrations that run once, in order, with a version
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §3 [read]: schema creation and `migrate()` run on every request (`lib/db.php:49-51`). SRV §5.1 [run]: `migrateToAccounts()` rewrites `account_id` on every open (`lib/db.php:284-287`, `:263-282`). SRV §6.4: seeding repeats (`:296-310`). SRV §3.1: columns serve as "migration ran" markers (`policies.migrated_posture`, `shorts_v2`). SRV §8: no test runs `migrate()` on an old database.
- **What to do:** A schema version in the database. Each migration runs once, in order, inside a transaction. A copy of the database is kept in `data/` before a destructive step. Everything in group F, and the data repairs in groups A to D, use it.
- **Data migration:** none by itself.
- **Done when:** Opening the database twice runs nothing the second time (test). FT-H07 passes.
- **Depends on:** — · **Owner decision:** D-2.

#### FT-F02 — "User" becomes "child" in tables, columns and code
- **Priority:** P2 · **Component:** server, android
- **Evidence:** SRV §3.1; DOC S30, 5.24, §6 [read]: a child is a row in `users`. Older tables use `user_id`, newer ones `child_id` (`lib/schema.php:89` against `:319`). The policy payload has a `user` block of which the app reads only `user.name` (AND §4, `A/Store.kt:73`). Spec §2.
- **What to do:** Rename the table and the columns, and `$uid` to `$cid`. The payload sends both `user` and `child` until every device is updated.
- **Data migration:** yes. One table rename, and a column rename in each of about a dozen tables that carry `user_id`.
- **Done when:** The schema has no `users` table and no `user_id` column. An app one version behind still works.
- **Depends on:** FT-F01, FT-C04, FT-C05, FT-H07 · **Owner decision:** spec §2. D-2.

#### FT-F03 — Drop the child columns of the old product
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §3.1, §3.4 [read]: `users.is_admin`, `email`, `note`, `expires_at` and `approved_at` belong to "a registered user approved by an admin". `username` and `password_hash` go with FT-C05. `platform_sub` on this table serves only old-panel admins.
- **What to do:** Drop them after their code is gone. `expires_at` is among them (D-42), after FT-A04.
- **Data migration:** yes. Column drops, after a backup.
- **Done when:** The child table holds: id, account, name, status, timestamps.
- **Depends on:** FT-A04, FT-C04, FT-C05, FT-F01 · **Owner decision:** D-9, D-10, plus approval of the drop (D-4). D-42 for `expires_at`.

#### FT-F04 — Account and parent leftovers
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §3.4 [read]: `accounts.level_max` and `accounts.modules` (FT-C08). `accounts.approved_at` is written and never read. `parents.status` is never set to anything but `active`, and is checked in three places.
- **What to do:** Drop the first three after FT-C08. `parents.status` stays: an account has up to 4 parents (D-43), and an invited parent needs a real status (FT-D32). The password columns of `parents` and `developers` go with FT-C17.
- **Data migration:** yes. Column drops.
- **Done when:** Every column of `accounts` and `parents` is written and read somewhere.
- **Depends on:** FT-C08, FT-F01 · **Owner decision:** D-12, D-43, D-57, plus approval (D-4).

#### FT-F05 — Permission-table leftovers, and columns that are written but never read
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §3.1, §3.4 [read]: `policies.migrated_posture` and the `shorts_v2` marker (replaced by FT-F01). `rules.sort_order` has no editor. Written and never read: `access_requests.decided_by`, `push_subs.last_ok_at`, `tasks.created_by`. After their removals: `policies.offline_grace_h` and `offline_content` (FT-C10), `policies.mode` (FT-C11).
- **What to do:** Drop the markers and the columns of removed settings. For each write-only column, either show it (who answered a request matters once there are several parents) or drop it. Also drop `session_max_min` after FT-B15 (D-47) and `search_engine` after FT-C16 (D-39). `chrome_managed` and `report_level` stay (D-39, D-49).
- **Data migration:** yes. Column drops; `mode` is converted first.
- **Done when:** Every remaining column is written and read.
- **Depends on:** FT-C10, FT-C11, FT-F01 · **Owner decision:** D-32, D-22, plus approval (D-4).

#### FT-F06 — Split the mixed `audit` table
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §3.1 [read]: one table holds browsing history, blocks, login and pairing failures (the rate limiter reads it, `lib/auth.php:267`), a search counter and operator events. SRV §6.10. DOC §6, S30.
- **What to do:** Child activity (kept 90 days, seen by parents, erased with the child) in one table. Security and operator events in another, never tied to a child id.
- **Data migration:** yes. Rows are moved by kind.
- **Done when:** Deleting a child removes no security or operator event. The rate limiter reads the new table.
- **Depends on:** FT-B08, FT-B13, FT-F01 · **Owner decision:** D-25, D-27.

#### FT-F07 — The sessions table is called `admin_sessions`, and there are two CSRF mechanisms
- **Priority:** P3 · **Component:** server
- **Evidence:** SRV §3.2, §5.3; DOC §6 [read]: one table holds admin, developer and parent sessions by `kind`. Three cookies (`lib/auth.php:138`). A form-field token for the old panel (`lib/auth.php:252`) and a header token for the two APIs (`lib/json.php:47-57`).
- **What to do:** After FT-C04: rename the table, keep two kinds and one mechanism.
- **Data migration:** yes. A rename, or a drop that makes everyone sign in again.
- **Done when:** One sessions table, two kinds, one CSRF check.
- **Depends on:** FT-C04, FT-F01 · **Owner decision:** spec §4.

#### FT-F08 — Names that mean two things in the code
- **Priority:** P3 · **Component:** server, android
- **Evidence:** DOC §6 [read]: `lib/platform.php` (the mini_projects shell) against `lib/platforms.php`, `platform_rules` and `platform_items` (content sites such as YouTube). "Release" means four things: an account released at the end of its subscription, a market app released to a child (`market_releases`), a GitHub Release, and `A/Release.kt`. "Suspend" means three, "category" three. `lib/history.php` is the permission history, not the browsing history.
- **What to do:** Rename by the vocabulary of spec §2, starting with the two `platform` files and the four meanings of "release".
- **Data migration:** yes, if tables are renamed.
- **Done when:** Each of these words has one meaning in file, table and function names.
- **Depends on:** FT-F01 · **Owner decision:** spec §2.

#### FT-F09 — The app's Android id still carries the old product name
- **Priority:** P3 · **Component:** android
- **Evidence:** AND §4 [read]; re-read `android/app/build.gradle.kts:16`: `applicationId = "com.mbeplus.guardedbrowser"`. It cannot change without a reinstall. DOC §6.
- **What to do:** Nothing. The id stays (D-70). **Closed.**
- **Data migration:** no database change. A device migration for every phone.
- **Done when:** Decided, and recorded in the spec.
- **Depends on:** — · **Owner decision:** D-70 (Q10, ש-42): `com.mbeplus.guardedbrowser` stays for good.

#### FT-F10 — Old-product identifiers inside the app
- **Priority:** P3 · **Component:** android
- **Evidence:** AND §4 [read]: theme `Theme.GuardedBrowser`; preference files `gb_secure` and `gb_plain`; script bridge `GBMedia`; notification channel `gb_guard`; element ids `gb-style`, `gb-ads`, `gb-pin`. The foreground service is typed "media playback" with the text "הצפייה ממשיכה" (`android/app/src/main/AndroidManifest.xml:131-132`, `A/GuardService.kt`), although it also carries enforcement.
- **What to do:** Rename what is free to rename. Leave the preference file names: renaming them loses the device's token. Make the service text say what the service does.
- **Data migration:** none, as long as the preference files keep their names.
- **Done when:** Each listed name is renamed, or listed in the README as kept on purpose.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-F11 — Words from the old product shown to the child
- **Priority:** P2 · **Component:** android, server
- **Evidence:** AND §4 [read]: "בחשבון שלך" and "המנהל מפעיל זאת" (`A/Policy.kt:397,430,533`, `A/BrowserActivity.kt:1172`); "הוא מופיע בפאנל תחת אבחון" (`A/BrowserActivity.kt:1216`); re-read the download message in `A/BrowserActivity.kt:408-416`. DOC §6: "החשבון ממתין לאישור המנהל" (`lib/policy.php:439`).
- **What to do:** Rewrite each text with the words of spec §2: the child has no account and no admin; a parent decides.
- **Data migration:** none.
- **Done when:** No text shown to the child mentions the child's "account", an admin or a panel.
- **Depends on:** FT-G11 · **Owner decision:** spec §2.

#### FT-F12 — One Hebrew name per concept in the three interfaces
- **Priority:** P2 · **Component:** parent PWA, android, dev console
- **Evidence:** DOC §6 [read]: "מרקט" and "חנות" for the same thing (`parent/app.js:245`, `:1391`); "צימוד" and "חיבור מכשיר"; five names for Device Owner ("בעל מכשיר", "בקר מכשיר", "הגנה מלאה", "הקמה מלאה", "הרמטי"); "מנהל מערכת" for the developer (`app.json:13`); three QR codes named loosely. DOC R11: the tab "אתרים" became "דפדפנים". AND C12: two "screenshots" switches with different reach, one a browser flag and one a device setting.
- **What to do:** Apply the glossary of FT-G11 to every label.
- **Data migration:** none.
- **Done when:** Each concept of spec §2 has one label in all three interfaces.
- **Depends on:** FT-G11 · **Owner decision:** spec §2, D-22.

#### FT-F13 — Addresses are hard-coded in five files
- **Priority:** P2 · **Component:** server, android
- **Evidence:** SRV §5.8 [read]: `lib/appversion.php:21-22`, `lib/platform.php:26,197`, `download.php:15`, although `server_url` is configurable in `data/config.json`. Re-read: they are three different addresses. Migdalor's own (`lib/appversion.php:21`, and again as a fallback at `:65`), the platform's (`lib/platform.php:26,197`) and the GitHub Release (`lib/appversion.php:22`, `download.php:15`). AND §4: the app's default, `android/app/build.gradle.kts:24-25`. DOC §4.1 step 12: `app.json:35`.
- **What to do:** The server builds its own address from the one configured value. The platform's address and the Release address are one constant each. The app keeps one build default.
- **Data migration:** none.
- **Done when:** Each of the three addresses is written once on the server. The app has its one build default.
- **Depends on:** FT-A06 · **Owner decision:** D-21 (needed before any move).

---

### G. Documentation

#### FT-G01 — Rewrite the README as "what is built today"
- **Priority:** P2 · **Component:** docs
- **Evidence:** DOC §1, R1–R29, §4.2, §5, §7 [read]: three stacked layers. The first still describes the old product ("דפדפן מנוהל", registration, one admin) and holds most of the false statements; 29 false or stale claims are tabled. SRV §5.9.
- **What to do:** One short README in Hebrew: what is built, how to install, run and test it, where the data lives, what is undecided. The product itself is described only in `docs/spec.md`. Every item R1–R29 is corrected or removed. It takes in the secrets page (FT-A08) and the signing notes from `STORE.md` (FT-C09). The line at README:705 ("runs on real devices") stays out unless OQ-20 confirms it. The sentence about a Google search API closing on 2027-01-01 (README:643-646) is an explanation, not a dependency; it follows OQ-10 item 8.
- **Done when:** A second reader checks every statement against the code and finds none false.
- **Depends on:** the approved spec · **Owner decision:** D-3.

#### FT-G02 — The README says the deploy runs the tests; it does not yet
- **Priority:** P2 · **Component:** docs
- **Evidence:** `docs/slices.md`, status table: the line "runs ahead of reality". Re-read `README.md:696` and `.github/workflows/deploy.yml`: no step runs `guarded-browser/tests/run.sh`.
- **What to do:** Reword the line now: the tests will stop the deploy once the platform adds the step (slice B). Put the present tense back when criterion 4 of slice B is observed.
- **Done when:** The README states only what a deploy log shows.
- **Depends on:** slice B, platform part · **Owner decision:** none needed.

#### FT-G03 — Mark `SPEC.md` as superseded
- **Priority:** P2 · **Component:** docs
- **Evidence:** DOC §1, S1–S35, §4 [read]: a target from 2026-10-16, partly annotated with build status; 35 false or stale claims. The brief, section 2 item 10: it is replaced by `docs/spec.md`.
- **What to do:** Replace its body with a pointer to `docs/spec.md`, or delete it. Before that, give the spec chat the items the new spec does not carry, so that dropping them is a choice and not an accident: templates per age (S14), the extra "my settings" items (S19), inviting a second parent by link (S7, now OQ-14), and its section 19 of undecided points. Do not carry over "not in this stage" for a child on iOS and for whole-device VPN filtering: both are open (OQ-04).
- **Done when:** One spec exists.
- **Depends on:** the approved spec · **Owner decision:** D-3. Deleting the file needs approval (D-4).

#### FT-G04 — Bring `privacy.html` in line with the spec
- **Priority:** P1 · **Component:** docs
- **Evidence:** DOC §8, 5.18, 5.19 [read]. Two false statements: requests are said to be kept "until the parent answers", and they are kept 90 days; the operator is said to see "numbers only", and sees names too. One promise with no code: deletion of an account within 30 days. Omissions: the parties that receive data (the search provider, YouTube, Google Translate, the platform, push services); time per app; alerts; traces; permission snapshots; enforcement reports; the pairing IP; the second screen-reading case; the permissions the app requests; what Device Owner allows. AND C8.
- **What to do:** Rewrite from the table in spec §15. Fix the two false statements now. Publish each new promise only when its code is live (FT-D10, FT-D21, FT-D22, FT-D23, FT-D24). Take in the data table from `android/store/listing.md:91-98` (FT-C09).
- **Done when:** Every sentence on the page maps to a row in spec §15 and to code that does it.
- **Depends on:** FT-D10, FT-D21, FT-D22, FT-D24 for the new promises · **Owner decision:** D-20, D-25, D-26, D-27, D-28, D-30.

#### FT-G05 — `docs/enforcement-audit.md`: correct it and give it one role
- **Priority:** P2 · **Component:** docs
- **Evidence:** DOC §1, O1–O3, §3, §7 [read]: the most accurate document, with one contradiction inside it (line 64 says apps have no screen time, lines 138–148 describe it), a private stage numbering, and the only description of seven built features. Line 39 records an owner decision of 2026-10-22: mobile data is the parent's choice.
- **What to do:** Fix line 64 and the numbering. Hand the spec chat the owner decisions that live only here and in code comments (mobile data, 2026-10-22; Wi-Fi never locked, 2026-10-20), so they enter the brief. After the spec is approved, keep the file as the per-setting map of "who enforces, how it is verified" behind the device matrix, or fold it into FT-G06.
- **Done when:** No statement in it contradicts the spec or itself.
- **Depends on:** — · **Owner decision:** none needed for the corrections.

#### FT-G06 — `docs/device-matrix.md`: one matrix of level, Android version and capability
- **Priority:** P2 · **Component:** docs
- **Evidence:** DOC §1, O4, O5, R25, 5.10 [read]: a plan from 2026-10-22 in which every cell says "not tested". It names the wrong gesture for sending a trace (lines 53–54). The README claims device tests that no document records. Spec §16.
- **What to do:** Rebuild it in the spec's shape, from Android 7 up (D-63, D-75), with a result, a date and a device model per cell. It is the checklist for group I.
- **Done when:** Every capability of spec §6 to §10 has a row per level and Android version.
- **Depends on:** — · **Owner decision:** D-6, D-63, D-75 (replacing D-24). OQ-29 item 7 (a capability opens to other families only after its row is verified). OQ-20.

#### FT-G07 — `android/RELEASES.md` is not a release log
- **Priority:** P3 · **Component:** docs
- **Evidence:** DOC §1, O12; AND C14 [read]: three rows, all from 2026-10-20, each saying what to test, with no result. Nothing for the changes of 2026-10-22 and 23.
- **What to do:** Make it a real log, written with each published APK: version code, date, what changed, verified on a device or not.
- **Done when:** The newest row matches the newest published APK.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-G08 — Mark `docs/sso-request.md` as superseded
- **Priority:** P3 · **Component:** docs
- **Evidence:** DOC §1, O8–O11 [read]: it asks for an OAuth-style flow. What was built is the gate identity plus signed provisioning (`lib/platform.php`). Its line 43 says password sign-in "stays, always".
- **What to do:** A banner that says what was built and that parent sign-in is D-33; or delete the file.
- **Done when:** Nobody can mistake it for the design.
- **Depends on:** — · **Owner decision:** D-33, D-57 (the password does not stay). Deleting needs approval (D-4).

#### FT-G09 — `app.json`: the description and the link labels
- **Priority:** P2 · **Component:** server
- **Evidence:** DOC O13, S2, §6 [read]: the description says "אפליקציה נעולה במכשיר הילד" (`app.json:5`), which is true only at Full level, and leaves out app control, the market and device settings. Labels: "כניסת מנהל מערכת" (`:13`) and "פאנל הרשאות (זמני)" (`:17`).
- **What to do:** A description that fits both levels. Labels in the spec's vocabulary. The old-panel link goes with FT-C04.
- **Done when:** `php platform/check-apps.php` passes, and the card text matches spec §1.
- **Depends on:** FT-C04 for the link · **Owner decision:** D-6, spec §2.

#### FT-G10 — Built features that no document describes
- **Priority:** P2 · **Component:** docs
- **Evidence:** DOC §3 [read]: 12 features appear in no document (the change history with restore, the simulator, the operator's privacy filter, usage batches, the guarded fetch, "reset today's time", update state, the enforcement report, three old-panel screens, central error handling, the APK cache, the stored pairing IP). 7 appear only in `enforcement-audit.md`. 21 tables are in no table list.
- **What to do:** Each one is either in spec Appendix A or gets a line in the README's "what is built". The extras of OQ-10 are listed as "built, undecided", and are not removed.
- **Done when:** Every item of DOC §3 is found in the spec or in the README.
- **Depends on:** FT-G01 · **Owner decision:** OQ-10 (no default: what is undecided is neither specified nor deleted).

#### FT-G11 — One glossary, with the Hebrew word for each term
- **Priority:** P3 · **Component:** docs
- **Evidence:** DOC §6 [read]: 22 concepts with more than one name. DOC 5.21: three stage numberings that do not match each other. Spec §2 fixes the English terms and the names to retire.
- **What to do:** Ask the spec chat to add the Hebrew interface word for each term of spec §2. All documents, and FT-F11 and FT-F12, follow it. Remove "stage N" references.
- **Done when:** The glossary has one Hebrew word per term, and no document uses a retired name.
- **Depends on:** — · **Owner decision:** spec §2.

---

### H. Tests

Today: 36 PHP test files with 1106 assertions, all passing when the server audit ran them (SRV §8), and 20
Kotlin test classes with 176 tests, which the Android audit read and did not run (AND §9; CI runs them before
every build). Almost all of them call library functions directly. Re-read `tests/run.sh` and
`.github/workflows/guarded-browser-tests.yml`: both pick up every `tests/*.php` file into the integration level,
so a new server test needs no registration. Listing it under the contract level is one line in each, and the
workflow is a platform-owned file. Making a failed test stop the deploy is slice B and is not repeated here.
The README's own rule applies to every task below: a test for a bug is written first, and fails on the code
before the fix.

#### FT-H01 — Tests that call the parent API over HTTP
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §8 [read]: no test executes `parent/api.php`. The routing of its 57 actions, the `X-Migdalor` and `X-CSRF` headers, the "must change password" gate (`parent/api.php:151`), the change-history hook and the per-family isolation (`childOf`) are untested, "which is why" FT-B01 survived. Spec §16.
- **What to do:** A test that starts PHP's built-in server, as `tests/api_contract.php` does, and calls every action: with no session, without the CSRF header, as a parent of another family, and with valid input. Cover both ways a parent is identified today (the platform identity and the Migdalor cookie), as long as both exist. The test compares its own list of actions with the `switch` in the source, the way `tests/gatepublic.php` does for the device API.
- **Done when:** Every parent action is called at least once in each of the four ways. A call to a function that does not exist on any of these paths fails the run.
- **Depends on:** — · **Owner decision:** spec §16. D-57: the password path goes (FT-C17); until it is deleted the test covers both.

#### FT-H02 — Tests that call the console API over HTTP, with a check of what it returns
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §8 [read]: no test executes `dev/api.php` (22 actions). DOC R27: what the console returns about families is checked by nobody. Spec §16.
- **What to do:** The same pattern as FT-H01. Add one content test: seed a family with a known address, rule, request text and setting, call every console action, and assert that none of those strings appears in any answer.
- **Done when:** Every console action is called. The content test passes, and fails if a console answer is made to include a child's rule.
- **Depends on:** — · **Owner decision:** spec §16, D-27.

#### FT-H03 — Every device action tested over HTTP, with the answer shapes the installed app reads
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §8 [read]: `tests/api_contract.php` (15 assertions) is the only HTTP test of `api/index.php`, and covers a handful of its 22 actions. Not covered: the refusal paths of `login`, and `trace`, `search`, `apps`, `app_usage`. AND §8 lists the 20 actions the app calls and the fields it reads.
- **What to do:** One success case and one refusal case for each device action that remains after FT-A01 and FT-C05. Pin the field names the current app reads, so that a server change from this report that would break the installed app fails here before it reaches a phone.
- **Done when:** Each remaining `do=` action has both cases. Removing a field the app reads fails the test.
- **Depends on:** — · **Owner decision:** D-2, spec §16.

#### FT-H04 — Regression tests for the server bugs in this report
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §8 [read]: no test exists for deciding a request while the child is time-blocked (§6.2), for `register` (§6.3), for the re-seeding (§6.4), for restore against removed options (§5.6, §6.5), for the per-child expiry on the pairing path (§6.6), or for duplicate device rows (§6.9).
- **What to do:** One test per bug, written before its fix: FT-B02, FT-A01, FT-B06, FT-B07, FT-A04 with FT-B05, FT-B04. Add the lock-and-restore case of FT-B03 and the operator-event case of FT-B08.
- **Done when:** Each test fails on the commit before its fix and passes after it.
- **Depends on:** written together with each fix · **Owner decision:** none needed.

#### FT-H05 — Replace `tests/privacy.php`
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §8, §5.1 [run]: it asserts the "admin sees" branch with data that cannot exist in production, and reads the source of `admin/*.php` as text.
- **What to do:** Delete it together with the old panel (FT-C04). What it meant to protect is covered by the content test of FT-H02 and by the two-family alert test of FT-D16.
- **Done when:** No test asserts a state that production data cannot reach.
- **Depends on:** FT-C04, FT-H02 · **Owner decision:** D-27. Deleting the file needs approval (D-4).

#### FT-H06 — Tests for the APK download endpoint and for the real push sending path
- **Priority:** P2 · **Component:** server
- **Evidence:** SRV §8 [read]: `download.php`, and the real send path in `lib/push.php` (`pushSend`, the signed token), have no test beyond the fake sender. SRV §2.5: `download.php` is public, fetches the APK from the GitHub Release on the first request, caches it in `data/apk/`, and otherwise redirects. Re-read `lib/appversion.php:65,166`: the mandatory self-update of every device, and the set-up QR, download the APK through this file.
- **What to do:** Test `download.php` with a fake release source: cached, not cached, a download in progress, a failed download. Test the push token and encryption against a known vector, with the network faked.
- **Done when:** Both tests run in `tests/run.sh`.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-H07 — Run the migrations on a database with the old schema
- **Priority:** P1 · **Component:** server
- **Evidence:** SRV §8 [read]: every test starts from a fresh database; none runs `migrate()` on an old one or checks that a second run changes nothing. SRV §5.1 [run] shows what such a test would have caught.
- **What to do:** Keep a small database in the schema of the last production release, built from the repo's history and filled with invented rows only. Run all migrations on it twice, then run the suite on the result. Every task in group F, and every data repair in groups A to D, adds its before-and-after check here.
- **Done when:** The test fails when a migration is not repeatable, or loses or duplicates a row.
- **Depends on:** FT-F01 · **Owner decision:** D-2.

#### FT-H08 — Unit tests for the decision that blocks an app
- **Priority:** P1 · **Component:** android
- **Evidence:** AND §9 [read]: nothing tests `AppPolicy.blocked`, the single function that decides whether an app is blocked. Its order: released, always-allowed, launchers, market window, approval, time is up, settings pass, allowed, installed without approval, blocked, new-app default, default.
- **What to do:** Make the function depend only on its inputs (permissions, state, time) and test every step of the order, and every pair of steps that can collide. FT-B23, FT-D03, FT-D20 and FT-E12 build on it.
- **Done when:** Each step has a test, and the order is asserted.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-H09 — Unit tests for applying device restrictions and for the set-up steps
- **Priority:** P2 · **Component:** android
- **Evidence:** AND §9 [read]: no test for `Enforcer` (the block list, the order of suspend and hide, release and hand-back, the install window), for `EnforceReport`, for `Setup` (steps and permission bits), or for `OfflinePolicy.apply` (accepting a code, partial codes).
- **What to do:** Separate the decisions (which apps to suspend or hide, which restrictions to set, what to report, which level the device is at) from the Android calls, and test the decisions on the JVM. `OfflinePolicy` is not tested: the offline code is removed (FT-C15).
- **Done when:** The block list, the report and the level decision have table tests.
- **Depends on:** FT-D11 · **Owner decision:** D-39 for the offline code.

#### FT-H10 — Unit tests for storing and applying permissions on the device
- **Priority:** P1 · **Component:** android
- **Evidence:** AND §9 [read]: no test for `Store` (saving, the pinned identity of account and child, `clear`), for `PolicySync.apply`, for `RequestWatcher`, or for `AppGrants` (confirming and opening an approval).
- **What to do:** With a fake store: an older answer is never applied; permissions of another child or account are refused; the release transitions; what `clear` keeps and removes (FT-B24, FT-D15); the request watcher goes through the single path (FT-B22).
- **Done when:** The case of FT-B22 exists and fails on today's code.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-H11 — Unit tests for "which server do I trust" and "am I released"
- **Priority:** P1 · **Component:** android
- **Evidence:** AND §9 [read]: no test for `Api` (`maybeMove`, `useServer`, error mapping), and none for `Release.claims` from end to end. The first decides which server the app obeys; the second decides when the app drops every restriction.
- **What to do:** With a fake network: the three cases of FT-A06; the case of FT-B24; a release token for another account or another child, an expired one and a wrongly signed one are all refused.
- **Done when:** These cases exist. The ones that describe a bug fail on today's code.
- **Depends on:** — · **Owner decision:** none needed.

#### FT-H12 — First tests that run the app's screens on an emulator
- **Priority:** P3 · **Component:** android; platform-owned file `.github/workflows/android.yml` for running them in CI
- **Evidence:** AND §9 [read]: all 176 tests are plain JVM tests. Nothing runs `BrowserActivity` (navigation hooks, refuse and revert, heartbeat scheduling), `HomeActivity`, `AppGuardService`, the market flow, the updater or the scripts injected into YouTube. DOC §7: README:694 says "device level: no automation".
- **What to do:** A small set on an emulator: pairing against a local server, an allowed and a blocked navigation, a navigation inside a frame (FT-B21), a link that opens another app (FT-B20), and opening a second site while the browser is alive (FT-B19).
- **Done when:** The set runs on every Android build.
- **Depends on:** — · **Owner decision:** none needed. The workflow change is done by whoever the owner names for platform files.

#### FT-H13 — One file of address decisions, run by both engines
- **Priority:** P1 · **Component:** server, android
- **Evidence:** AND §9 [read]: there is no parity test between `PolicyEngine` in the app and `lib/policy.php`; the cases are mirrored by hand (`tests/policy.php` with 184 assertions, `PolicyEngineTest` with 33 tests). Spec 7.2: both sides run the same order from one shared set of test cases.
- **What to do:** One data file of cases (permissions, address, time, expected verdict and reason code), read by a PHP test and by a Kotlin test. Record today's behaviour first, the known differences included (FT-B15, FT-D08, FT-A09). Every later change to the order (FT-D07) changes the file first.
- **Done when:** Both suites read the same file. A change to one engine alone fails the other's test.
- **Depends on:** — · **Owner decision:** spec 7.2. OQ-11 for the order itself.

---

### I. Needs device verification

The Android audit ran nothing: every statement about a phone is inferred from code (AND, header). The project's
own documents say that no row was verified on a real device (DOC §7), and one README line says the opposite
(DOC R25). No chat holds a phone, so each task here ends as a short checklist that the owner runs himself (D-71);
no phone is available now, so the whole group waits for one. Its result is written into the device matrix
(FT-G06), which covers Android 7 and above (D-63, D-75). A failed check becomes a new task in group B.

#### FT-I01 — Run the device matrix once on real phones
- **Priority:** P1 · **Component:** android, docs
- **Evidence:** DOC §1, §7, R25, 5.10 [read]: `docs/device-matrix.md` is a plan whose every cell says "not tested"; `docs/enforcement-audit.md:3-4` says no row was checked on a real device; README:703-707 lists everything added since 2026-10-20 as untested, and README:705 claims the owner tested updates, blocking and code transfer. The repo cannot settle it. Spec §16.
- **What to do:** After FT-G06: run every row on at least one phone per level and per Android version in use, starting with the family's own phones. Record the result, the date and the model.
- **Done when:** No cell of the matrix is empty.
- **Depends on:** FT-G06 · **Owner decision:** OQ-20 (what was already checked, and on which phone; default: nothing). OQ-29 item 7. D-71 (Q11, ש-43): no phone is available now; the owner runs the checks himself, from a written checklist, once one is. Waits for a phone.

#### FT-I02 — Device Owner set-up by QR, on Android 7, 10, 12 and 14
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B14 [suspected]: the handlers Android 12 and above require are missing, so this path probably fails there (FT-D13).
- **What to do:** On a factory-reset phone of each version: scan the set-up QR, and continue to pairing. Run it before the fix, to confirm, and after it.
- **Done when:** The result per version is in the matrix. After FT-D13 all four end with the device card showing "Full".
- **Depends on:** — · **Owner decision:** D-16.

#### FT-I03 — Device Owner set-up from a computer
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND §2, C4 [read]: `FullSetupActivity` with the WebUSB page in `setup/` makes the app Device Owner over USB without a reset. It walks the parent through removing accounts, developer options and USB debugging, and polls for the result. Never verified (DOC §4.1 step 11).
- **What to do:** Run the path on a phone that is in use, with a computer and a cable, on each Android version in the matrix. Note what the parent has to remove or switch on, and whether the texts in the app match.
- **Done when:** The result per version is in the matrix, with the steps a parent really needs.
- **Depends on:** — · **Owner decision:** D-16.

#### FT-I04 — The camera lock, including on a phone that was set up before the fix
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B10 [suspected] (FT-B29).
- **What to do:** At Full level: lock the camera from the parent app and open the camera. Do it once on a phone set up after the fix, and once on a phone that was Device Owner before the update: Android may not pick up a new policy declaration for an admin that is already active.
- **Done when:** Both cases are recorded. If the second fails, the task names what the parent must do (for example, set up again) or the fix that avoids it.
- **Depends on:** FT-B29 · **Owner decision:** spec §10.

#### FT-I05 — Does tapping the background-playback notification stop the video?
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B4 [suspected]: the notification opens the home screen with "clear top" (`A/GuardService.kt:80-83`). The home screen sits below the browser in the same task, so the browser would be destroyed. The same when Migdalor is the phone's home screen and the child presses Home.
- **What to do:** Play a video with background playback allowed, and tap the notification; repeat with the Home button. If the video stops, the notification must bring the existing task to the front without clearing it.
- **Done when:** Recorded. If confirmed, fixed and checked again.
- **Depends on:** — · **Owner decision:** OQ-10 item 9 (the floating window is among the browser extras; background playback itself is a per-child permission).

#### FT-I06 — Is an app that was only un-hidden recorded as "installed without approval"?
- **Priority:** P2 · **Component:** android
- **Evidence:** AND B13 [suspected]: un-hiding an app makes Android announce "package added". The market window itself re-applies the restrictions and un-hides Google Play (`A/MarketInstall.kt:22-26,49-66`, `A/Enforcer.kt:212`, `A/AppGuardService.kt:42-46`), and the list is never pruned.
- **What to do:** At Full level: hide an app, open a market window, un-hide the app from the parent app, and look at what the device recorded.
- **Done when:** Recorded. FT-D20 handles the confirmed case.
- **Depends on:** — · **Owner decision:** D-23.

#### FT-I07 — The market install helper against the real Google Play
- **Priority:** P1 · **Component:** android
- **Evidence:** DOC §7 [read]: README:548-549 lists as never checked: the behaviour on a real phone with Google Play, a Google account and Device Owner, and the automatic tap itself. AND §3: the helper needs Google Play and a signed-in Google account, and at Full level the window lifts the install lock.
- **What to do:** At both levels: a free app; an app that is already installed; a paid app; no Google account; Play showing a sign-in or an update screen; no network. For each: what the child saw, and what state the phone was left in.
- **Done when:** Every case is in the matrix, and each ends in one of the outcomes FT-D21 defines.
- **Depends on:** FT-D21 for the final run; a first run before it tells what to define · **Owner decision:** D-30. OQ-29 item 5.

#### FT-I08 — Protection against removal at Light level, on real manufacturer screens
- **Priority:** P1 · **Component:** android
- **Evidence:** AND B21 [read] for the code, [suspected] per manufacturer (FT-A07).
- **What to do:** On each phone family in the matrix, at Light level, try as a child: uninstall Migdalor; deactivate its device-admin; switch its accessibility service off; force-stop it; replace the home screen. Record which Settings screens were reached and their class names.
- **Done when:** A table per manufacturer: which path is closed, which is open, and whether the parent was notified.
- **Depends on:** — · **Owner decision:** D-6. OQ-23, OQ-17.

#### FT-I09 — Release hands the phone back, at both levels
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND C13, §2 [read]: a released device drops every restriction, the always-on ones included (`A/Enforcer.kt:256-267`), and stays Device Owner until it is disconnected while released (`A/HomeActivity.kt:612`, `A/Enforcer.kt:270-273`). DOC §4.1 step 10: built from end to end, never verified on a device.
- **What to do:** Let a test account expire. At each level check that every app opens, that Settings is free, and that a factory reset is possible. Check in particular whether Android lets the child uninstall an app that is still Device Owner. If it does not, D-17 ("released, including the protection against uninstall") and the default of OQ-18 (stay Device Owner until the parent deletes the children) cannot both hold, and the owner has to choose. Then renew the account and check that enforcement returns without a new set-up.
- **Done when:** Recorded for both levels, with the uninstall answer.
- **Depends on:** — · **Owner decision:** D-17. OQ-18 (default: as built).

#### FT-I10 — Self-update: silent at Full level, confirmed by the child at Light level
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND §2, §3 [read]: the update is mandatory and locks the app on an update screen. A Device Owner installs silently. Otherwise the child confirms in Android's installer, and the screen is forced by the accessibility service or by a full-screen notification. `android/RELEASES.md` lists what to test, with no results (DOC O12).
- **What to do:** At both levels, from the installed version to the next: a normal update; a download that fails halfway; an APK that fails verification; the child declining the installer. Check that pairing, permissions and Device Owner survive, and that no case leaves the phone on the update screen with no way forward.
- **Done when:** Every case is in the matrix.
- **Depends on:** — · **Owner decision:** D-2. Spec §16.

#### FT-I11 — The YouTube filter against the live site
- **Priority:** P1 · **Component:** android, server
- **Evidence:** DOC §7 [read]: `docs/enforcement-audit.md:116` says hiding recommendations "depends on YouTube's page". AND §2: the filter is a script inside Migdalor's browser on the mobile site; it hides items and search results that are not approved, and asks the server about an unknown video.
- **What to do:** In each mode that stays: a video of an approved channel plays; a video of another channel does not, from a direct link, from search, from recommendations and from Shorts. Repeat whenever the server's YouTube probe (FT-C03) reports a change.
- **Done when:** Every case is in the matrix, with the date.
- **Depends on:** — · **Owner decision:** D-5. OQ-10 item 7 for the "learn" mode.

#### FT-I12 — A disconnected device, at both levels
- **Priority:** P1 · **Component:** android
- **Evidence:** DOC S28, 5.22 [read] (FT-D15). What the app guard and the Device Owner restrictions do once the app has cleared its store was not audited.
- **What to do:** Before FT-D15: disconnect a device from the parent app and record what the child can open at each level. After FT-D15: the lock screen, at both levels, after a reboot too.
- **Done when:** Both runs are recorded. The second matches spec §5.
- **Depends on:** FT-D15 for the second run · **Owner decision:** spec §5. OQ-27, OQ-24.

#### FT-I13 — Offline, from end to end
- **Priority:** P1 · **Component:** android
- **Evidence:** D-32. AND §2, C10, B1 [read]: nothing about offline behaviour was run on a device.
- **What to do:** In airplane mode, at both levels: a permanent permission still works after more than three days; a temporary approval ends on time; moving the phone's clock changes nothing; a reboot (FT-B17); and, back online with Migdalor closed, a change the parent made meanwhile is applied (FT-D06).
- **Done when:** Every case is in the matrix.
- **Depends on:** FT-B17, FT-C10, FT-D05, FT-D06 · **Owner decision:** D-32. OQ-28 for the reboot case.

#### FT-I14 — Reproduce the suspected findings before fixing them
- **Priority:** P1 · **Component:** android, server
- **Evidence:** AND B3, B6, B12, B15 and SRV §6.12 are marked [suspected], in full or for their impact: they depend on how Android behaves, or on code outside the audit's scope. The other suspected items have their own tasks: FT-I02, FT-I04, FT-I05, FT-I06, FT-I08.
- **What to do:** One short reproduction each, in this order: the parent's session after a process kill (FT-A02, first, because it is P0); the second site while the browser is alive (FT-B19); a blocked frame (FT-B21); the cost per screen change (FT-B25); what the app does with an app decision whose scope is `page` (FT-B02).
- **Done when:** Each item is marked confirmed or not reproduced, with the phone and the Android version. A task that was not reproduced is closed or lowered.
- **Depends on:** — · **Owner decision:** none needed.

---

## 4. Cross-checks

### 4.1 Every owner decision and its tasks

| Decision | Tasks |
|---|---|
| D-1 a product for other families | No single task. It sets the priority rule: a gap another family would meet is P1. |
| D-2 active devices exist | Rule 1; FT-F01, FT-F02, FT-H03, FT-H07, FT-E03, FT-I10, and every "server first" or "app first" note |
| D-3 the spec is the target, every gap is a task | This report; FT-G01, FT-G03 |
| D-4 every deletion is approved separately | Rule 2; all of group C; group E (D-69); FT-F03, FT-F04, FT-F05, FT-G03, FT-G08, FT-H05; FT-A01 (D-61) |
| D-5 the core of the first release | The priorities in group D; FT-I11 |
| D-6 two levels | FT-D11, FT-D12, FT-A07, FT-G06, FT-G09, FT-I08 |
| D-7 self-signup with a one-month trial | FT-D01, FT-C13 |
| D-8 direct APK only | FT-C09 |
| D-9 the old panel goes | FT-A03, FT-C01, FT-C02, FT-C03, FT-C04, FT-D16, FT-D17, FT-F03, FT-H05 |
| D-10 no child password, no registration | FT-A01, FT-C05, FT-C06, FT-F03 |
| D-11 closed YouTube dropped | FT-C07 |
| D-12 one package for every account | FT-C08, FT-F04 |
| D-13 | Replaced by D-32 |
| D-14 device time and per-app time | FT-D02, FT-D03, FT-D04, FT-B23 |
| D-15 Light level shows only what is enforced | FT-D12 |
| D-16 both Device Owner paths | FT-D13, FT-I02, FT-I03 |
| D-17 end of validity releases the device | FT-I09, FT-D18. No code gap was found; it was never verified on a phone. |
| D-18 notifications | FT-D16, FT-D18, FT-D19 |
| D-19 the automatic lock, reopened by the parent | FT-B03, FT-D17 |
| D-20 the spec decides privacy | FT-G04 |
| D-21 a subdomain, later | No task for the move. FT-A06 and FT-F13 prepare it. |
| D-22 one switch, "kiosk" retired | FT-C11, FT-F05, FT-F12 |
| D-23 an app without approval | FT-D20, FT-I06 |
| D-24 Android 10 and above | Replaced by D-63 and D-75 (below) |
| D-25 retention, with a real daily clean-up | FT-D22, FT-F06, FT-G04 |
| D-26 deletion after 30 days | FT-D23, FT-D24, FT-D22, FT-G04 |
| D-27 the developer sees names and numbers | FT-D25, FT-A03, FT-C02, FT-C03, FT-F06, FT-H02, FT-H05, FT-G04 |
| D-28 external search disclosed, with a switch per child | FT-D10, FT-G04 |
| D-29 filtered download | FT-D09, FT-A05, FT-D08 |
| D-30 the install helper stays | FT-D21, FT-I07, FT-G04 |
| D-31 no payments | No task. Nothing in the code handles payments. |
| D-32 permanent and temporary permissions | FT-C10, FT-D04, FT-D05, FT-D06, FT-B17, FT-B22, FT-F05, FT-I13 |
| D-33 parents sign in through the platform | FT-D01, FT-A02, FT-G08, and D-57 below |
| D-34 the test: blocking, and verification the parent sees | No single task. Every slice is measured against it. |
| D-35 what bothers the owner: device set-up, the parent app, unclear device state | Orders the work (spec §19): FT-D11, FT-D13, FT-I02, FT-I03; FT-D12, FT-D16; FT-B05, FT-D15 |
| D-36 iOS and VPN, later | No task |
| D-37 the rules first, `restricted` not switched on | Slices A and B (`slices.md`); FT-G02 |
| D-38 of the old product, only what the spec describes stays | Groups C, E and F as they are |
| D-39 extras: six stay, four go | Go: FT-C14, FT-C15, FT-C16, FT-E06. Stay: FT-B01, FT-B03, FT-B07, FT-B28, FT-D12, FT-G10, FT-I05, FT-I11 |
| D-40 the two conflicts in the decision order | FT-D07, FT-D08, FT-D03, FT-H13 |
| D-41 trial: 3 children, 5 devices | FT-D01 |
| D-42 7 and 3 days; expiry on the account only | FT-D18, FT-A04, FT-F03 |
| D-43 up to 4 parents | FT-D32, FT-F04 |
| D-44 no "has not connected" line on the device card | Nothing to build (FT-D19) |
| D-45 Light level requires the home screen | FT-D11, FT-A07, FT-I08 |
| D-46 Device Owner is given up only when the parent deletes | FT-I09 |
| D-47 always open: calls, messages, the parent's list; no session rule | FT-D02, FT-D03, FT-B15, FT-F05 |
| D-48 the owner's own trial on a device was unstable | FT-I01, FT-I14, FT-G06; the device is the media player (D-75); how it was set up is still open (OQ-20) |
| D-49 report level per child stays | FT-F05 |
| D-50 Settings blocked at Light level, with a Wi-Fi screen | FT-D29, FT-A07, FT-D11, FT-I08 |
| D-51 the device of a deleted child is freed at once | FT-D23, FT-D24, FT-D28, FT-I12 |
| D-52 change history kept 90 days | FT-D22 |
| D-53 the developer may suspend or delete a single child | FT-D28, FT-A03, FT-C04 |
| D-54 a suspended account keeps enforcing; a child is frozen, not disconnected | FT-D30, FT-D31, FT-D15, FT-E05, FT-I12 |
| D-55 after a reboot offline: by level | FT-D05, FT-B17, FT-D03, FT-I13 |
| D-56 the seven assumptions are confirmed | FT-D01, FT-D24, FT-D26, FT-B20, FT-D19, FT-D21, FT-I07, FT-B13, FT-G06, FT-I01 |
| D-57 no Migdalor password, for anyone | FT-C17, FT-B12, FT-F04, FT-G08, FT-H01 |
| D-58 to D-60 a child's Windows computer | No task here. Its own spec series; built after Android is stable. |
| D-61 the pending rows: list, then delete | FT-A01 (slice ג') |
| D-62 secrets in separate files in the data folder | FT-A08, FT-B11 |
| D-63, D-75 Android 7 and above, for good | FT-C12, FT-G06, FT-I01, FT-I02 |
| D-64 device time starts with no limit | FT-D02 |
| D-65 about a minute, by polling | FT-D06 |
| D-66 default "allow": a new app opens, with an alert | FT-D20, FT-I06 |
| D-67, D-76 the platform's deploy installs the cron line | FT-D22 (slice ד'); the line itself is platform work |
| D-68 Wi-Fi never locked | FT-D27 (closed), FT-G05 |
| D-69 dead code and replaced documents: one list | Groups C, E, F, G |
| D-70 the application id stays | FT-F09 (closed) |
| D-71 no phone now; the owner runs a checklist | Group I |
| D-72 a deleted child does not count toward the quota | FT-D23 |
| D-73 an approval closes other site requests it opens | FT-B02 |
| D-74, D-77 traces: 5 per device; error log 90 days | FT-B09 (slice ד'), FT-C03 |
| D-78 alerts 90 days | FT-D22 (slice ד') |
| D-79, D-83 the installed-app list and per-app decisions erased after 30 days with no device | FT-D22 (slice ד') |
| D-80 ended tasks 90 days | FT-D22 (slice ד') |
| D-81 the two caches: a year without use | FT-D22 (slice ד') |
| D-82 the console card is enough | FT-D22 (slice ד') |
| D-84 "use" of a cache row is any read or re-crawl | FT-D22 (slice ד') |
| D-85 the 30 days count from the first daily run with no device | FT-D22 (slice ד') |
| D-86 market releases and push subscriptions kept while child and account exist | FT-D22 (nothing erased), FT-D23, FT-D24 |

### 4.2 Spec Appendix A: every row that is Removed, Changed, Moved or New

| Appendix A row | Target | Tasks |
|---|---|---|
| Console: per-account enforcement level and modules | Removed | FT-C07, FT-C08, FT-F04 |
| Console: account status `pending` | Removed | FT-C13 |
| Console: listing and removing developers | Added (D-56) | FT-D26 |
| Console: parent self-signup with trial | New | FT-D01 |
| Console and parent app: close an account | New | FT-D24 |
| Console: global domain catalog; market stock; errors and traces | New, moved from the old panel | FT-C01, FT-C02, FT-C03 |
| Console: DevLoop | New | Slice A |
| Parent: add a child with a username and a password | Changed | FT-C05 |
| Parent: delete a child | Changed | FT-D23 |
| Parent: "mode" | Changed | FT-C11 |
| Parent: allowed days, hours and quota, for the browser only | Changed | FT-D02, FT-D03 |
| Parent: offline window and "offline content" rule | Removed | FT-C10 |
| Parent: download switch | Changed | FT-D09, FT-A05 |
| Parent: apps, "a new app without approval follows 9.3" | Kept, with a change | FT-D20 |
| Parent: device settings, "offered at Full level only" | Kept, with a change | FT-D12 |
| Parent: access requests, "deciding one decides only that one" | Kept, with a change | FT-B02 |
| Parent: push for requests only | Changed | FT-D16, FT-D18, FT-D19 |
| Parent: alerts and the automatic lock, with reopening | New | FT-D16, FT-D17, FT-B03 |
| Parent: enforcement level shown per device | New | FT-D12 |
| Parent: one-time time bonus | New | FT-D04 |
| Child app: sign-in by username and password; registration call | Removed | FT-C06, FT-A01 |
| Child app: set-up gate | Changed | FT-D11 |
| Child app: address bar, by "mode" | Changed | FT-C11 |
| Child app: hours, quota and session rule inside the browser | Changed | FT-D03. The session rule waits for OQ-19 (FT-B15). |
| Child app: parent entry, "no parent session may stay" | Kept, with a condition | FT-A02 |
| Child app: Device Owner set-up, "both must work" | Kept, with a condition | FT-D13 |
| Child app: market helper, "failure handling added" | Kept, with an addition | FT-D21 |
| Child app: an app installed outside the market window | Changed | FT-D20 |
| Child app: offline rules | Removed | FT-C10 |
| Child app: device time; changes applied the moment online; filtered downloads | New | FT-D03, FT-D06, FT-D09 |
| Old panel: actions on any child, on a device, on a quota | Removed | FT-A03 |
| Old panel: permission editor and audit viewer | Removed | FT-C04 |
| Old panel: alerts, with reopening of YouTube | Moved to the parent app | FT-D16, FT-D17 |
| Old panel: global catalog and market stock | Moved to the console | FT-C01, FT-C02 |
| Old panel: health page, error log, traces | Moved to the console | FT-C03 |
| Server: enforcement gap and automatic lock | Changed | FT-B03, FT-D17 |
| Server: clean-up by chance | Changed | FT-D22 |
| Server: keys in the database | Changed | FT-A08 |
| Server: server move without a signature | Changed | FT-A06 |

**Rows that were marked Open in the first edition.** The owner answered on 2026-12-10, and Appendix A now gives
each a target:

- Suspend an account; pause a child: Changed (D-54). FT-D30, FT-D31; FT-E05 moves code without changing behaviour. What a disconnected device shows is still open (OQ-27 part ג): FT-D15 waits.
- Add and remove a parent; invite a parent: Kept, up to 4 (D-43). FT-D32; who invites and removes is OQ-32.
- Migdalor's own e-mail and password sign-in, and "reset a parent's password": Removed (D-57). FT-C17, FT-B12; FT-H01 tests both ways in until then.
- Maximum continuous session: Removed (D-47). FT-B15; FT-F05 drops the column.
- Search engine choice: Removed (D-39). FT-C16. Managed Chrome and the "browsers" screen: Kept (D-39); FT-D12.
- Offline code: Removed (D-39). FT-C15.
- Report level per child: Kept (D-49).
- Simulator, self-test, change history: Kept (D-39). FT-B01 and FT-B07 fix one fault each; FT-B03 writes to the history; FT-D22 keeps it 90 days (D-52). "Task" approval: Removed (D-39). FT-C14.
- YouTube "learn" mode and the browser extras: Kept (D-39). FT-B28, FT-G10; FT-I05 and FT-I11 check them.
- Phone preview in the console: Removed (D-39). FT-E06.
- Home screen at Light level: required (D-45). FT-D11.
- Legacy per-child expiry: Removed (D-42). FT-A04, then FT-F03.
- New rows of Appendix A: suspend or delete a single child from the console (D-53), FT-D28; Settings blocked as a whole at Light level, with a Wi-Fi screen (D-50), FT-D29; the date and time lock always on at Full level (D-55), FT-D05; the frozen state, FT-D31.

### 4.3 Where each audit list went

- **Server audit.** Bugs: §6.1 FT-B01 · §6.2 FT-B02 · §6.3 FT-A01 · §6.4 FT-B06 · §6.5 FT-B07 · §6.6 FT-A04 · §6.7 FT-B03, FT-D17 · §6.8 FT-B05 · §6.9 FT-B04 · §6.10 FT-B08 · §6.11 FT-B09, FT-B10, FT-B11, FT-B12, FT-B13, FT-C03 · §6.12 FT-I14 with FT-B02, FT-A08, FT-B16. Dead code: §4 FT-E01, FT-E02, FT-E03, FT-C04, FT-E06, FT-A10, FT-D22. Contradictions: §5.1 FT-F01, FT-C04, FT-H05 · §5.2 FT-A03, FT-C01, FT-C02 · §5.3 FT-C04, FT-C05, FT-F07, FT-B12 · §5.4 FT-C05, FT-A04 · §5.5 FT-E04 · §5.6 FT-C08, FT-B07, FT-B14, FT-B04 · §5.7 FT-E05, FT-C04 · §5.8 FT-E02, FT-E04, FT-E05, FT-D16, FT-F13 · §5.9 FT-D01, FT-D22, FT-G01, FT-E07. Schema: §3 FT-F01 to FT-F07, FT-C07, FT-C08, FT-C13. Files written on the server: §7 slice A, FT-C03. Tests: §8 FT-H01 to FT-H07. Its eight questions (§9) are answered by D-7, D-9, D-10, D-11, D-12, D-18, D-19 and D-25, or carried by OQ-13.
- **Android audit.** Bugs: B1 FT-B17 · B2, B20 FT-B18 · B3 FT-B19 · B4 FT-I05 · B5 FT-B20 · B6 FT-B21 · B7 FT-C12 · B8 FT-B22 · B9 FT-B23 · B10 FT-B29, FT-I04 · B11 FT-B24 · B12 FT-A02 · B13 FT-I06, FT-D20 · B14 FT-D13, FT-I02 · B15 FT-B25 · B16 FT-B26 · B17 FT-B27 · B18 FT-B28 · B19 FT-A09 · B21 FT-A07, FT-I08. Contradictions: C1 FT-E12 · C2 FT-E12, FT-E10, FT-D12 · C3 FT-B23 · C4 FT-D13, FT-E10 · C5 FT-A06 · C6 FT-B22 · C7 FT-C11 · C8 FT-D21, FT-G04 · C9 FT-D20, FT-E10 · C10 FT-C10, FT-D05 · C11 FT-B26 · C12 FT-D12, FT-A05, FT-D08, FT-D02, FT-F12 · C13 FT-I09, FT-B22 · C14 FT-C09, FT-G07, FT-E09. Dead code D1 to D16: listed in FT-E08. Legacy (§4): FT-C06, FT-A01, FT-F02, FT-F09, FT-F10, FT-F11, FT-F13, FT-C11, FT-E11, FT-B27. API mismatches (§8): FT-B15, FT-D08, FT-E03. Tests (§9): FT-H08 to FT-H13.
- **Documentation audit.** README claims R1 to R29: FT-G01, and in code R4, R5 FT-D07 · R6 FT-A01 · R7 FT-B27 · R8, R10, R13 FT-A03, FT-C04, FT-E05 · R9 FT-D16 · R11 FT-F12 · R12 FT-C05 · R14 FT-D01 · R15 FT-C11 · R17 FT-D14 · R19 FT-D27 · R23 FT-D22 · R25 FT-I01 · R27 FT-D25 · R29 FT-D11. Old-spec claims S1 to S35: FT-G03, and in code S4 FT-A06 · S6 FT-C05, FT-C06 · S9 FT-D24 · S10, S11, S18 FT-C07, FT-C08 · S12 FT-D01 · S13 FT-C10 · S15, S26 FT-D06 · S16 FT-B10 · S22 FT-D16, FT-D18, FT-D19 · S23 FT-C03 · S27 FT-A08 · S28 FT-D15 · S30 FT-F02, FT-F06 · S31 FT-C09. Other documents: O1 to O3 FT-G05 · O4 FT-B27, FT-G06 · O5 FT-C09, FT-G06 · O6 FT-E13 · O7 FT-C09 · O8 to O11 FT-G08 · O12 FT-G07 · O13 FT-G09 · O14 FT-A01. Undocumented features (§3): FT-G10. The 24 contradictions between documents (§5): FT-G01 and FT-G03, and the code tasks named in them. Terms (§6): FT-F08, FT-F11, FT-F12, FT-G11. "Not decided, not tested" statements (§7): FT-G01 to FT-G08, FT-I01, FT-I07, FT-I11. The privacy page (§8): FT-G04, FT-D22, FT-D24, FT-D25, FT-B09, FT-B13.

### 4.4 Points for the spec chat

Places where the spec, the open questions and the code do not say the same thing. None of them is decided here.

**Update, 2026-12-10, by the spec chat after reading this list.** Points 1, 2, 3, 4 and 8 were corrected in
`spec.md` and `open-questions.md` in the commit that added this report: point 1 became part (ג) of OQ-27;
point 2 now follows the owner's rule, so Q8 only asks whether he wants to change it; point 8 is a note in
OQ-18. Point 5 is noted in spec 7.2 and still needs its place in the order. Points 6, 7, 9, 10 and 11 are open.
*(Later the same day, after the owner's answers: in point 5 the Google-search exception goes with the Google
option, D-39 and FT-C16; the YouTube step still needs its place. Point 8: the owner chose to keep Device Owner
until the parent deletes, D-46; FT-I09 still has to show whether Android allows it. Point 11: the owner chose to
take `docs` and `tests` out of the deploy now, done by the platform chat.)*
*(Later again, 2026-12-10, by a spec instance, after reading the code for each point.)* Point 5: the YouTube
step is step 9 of spec 7.2, after the explicit allow rule and before the categories, where both engines have
it today (`lib/policy.php:581-589`, `Policy.kt:543-548`); no owner choice was needed. Point 10: spec §2 has a
Hebrew word for each term, each taken from `owner-brief.md`. Points 6, 7 and 9 are written in spec §11, §15 and
§5 as **Assumed**, each with a question that the owner has not been asked yet (spec §18, points B, C and A).
Point 7 also found that the error log has no limit at all (`lib/errors.php:24-30`).
*(Later, 2026-12-10.)* Points A, B and C became OQ-44 to OQ-46 and were decided (D-72 to D-74, and D-77 for the
number of traces). Points 6, 7 and 9 are closed. Point 2 is closed by D-68.

1. **"Device disconnected" screen.** Spec §5 and 14.1 describe it with no mark, which by the spec's own rule means "exists today", and the example in OQ-27 says devices lock on it today. The code returns to the pairing screen and clears its store (FT-D15).
2. **Wi-Fi.** Spec §10 lists it as lockable. The code records an owner decision of 2026-10-20 that it is never locked (FT-D27, Q8). That decision and the one on mobile data (2026-10-22) are in no brief (FT-G05).
3. **Camera lock.** Spec §10 states as a fact that it cannot work. The audit marks it suspected (FT-B29, FT-I04).
4. **What Full level requires.** Spec §6 lists Device Owner only. Per-app time, ending an approval while the app is open, blocking Settings and noticing a new app need the accessibility service at Full level too (FT-D11).
5. **Decision order.** The target order in spec 7.2 has no line for the YouTube step or for the Google-search exception, which both engines have today (FT-D07).
6. **"Deciding one request decides that request only."** Today a second pending request for a site that the new rule opens is closed too. Is that still wanted (FT-B02)?
7. **Traces.** Spec §15 says "30 entries, rolling" and does not say whether per device or in total (FT-B09).
8. **Release at Full level.** D-17 lifts the protection against uninstall; the default of OQ-18 keeps Device Owner. Android may not allow uninstalling an app that is Device Owner (FT-I09).
9. **A deleted child inside its 30 days.** Does it count toward the children quota (FT-D23)?
10. **Hebrew words.** The glossary in spec §2 has English terms only; the interfaces need one Hebrew word each (FT-G11).
11. **Deployed documents.** `docs/`, `tests/` and `team/` are uploaded to the production server by every deploy (the first table of section 3).

## 5. Questions still open for the owner

### 5.1 New questions

All eleven were asked on 2026-12-10 (Q1 as D-61; Q2 to Q11 as ש-34 to ש-43) and all are answered (D-61 to
D-71, with D-75 and D-76 for the follow-ups of Q3 and Q7). The tasks now name the decision.

1. **Q1 (FT-A01).** The open registration let anyone on the internet add a child "waiting for approval" to your family's account. May the ones you do not recognise be deleted, after you see the list? With no answer: the registration is closed anyway, and the rows stay. **Answered 2026-12-10 (D-61): "רשימה ואז מחיקה".** He first sees the pending rows that have no device; only those are deleted, and only after he approves the list. Slice: `docs/slices.md`, slice ג'.
2. **Q2 (FT-A08), ש-34.** Where should the server's secret keys be kept: inside the database, as today, or in separate files in the data folder? With files, a copy of the database does not carry the keys. With no answer: they stay in the database, and the page that documents them is written for that. **Answered (D-62): separate files in the data folder.**
3. **Q3 (FT-C12), ש-35.** Is any child's phone that is in use today running Android 9 or older? Such a phone would stop getting updates, and because updates are mandatory it could get stuck on the update screen. With no answer: the minimum version is not raised. **Answered (D-63, D-75): yes, the media player; Android 7 and above for good. FT-C12 rewritten.**
4. **Q4 (FT-D02), ש-36.** On the day "device time" ships, your children's current hours and daily quota exist for the browser only. Should they become limits on the whole phone as they are, or should the phone start with no limit until you set one? Example: "16:00 to 19:00, one hour a day" would close every app outside those hours. Suggested, and assumed with no answer: start with no device limit, and keep today's values as the browser's own limit. **Answered (D-64): as suggested.**
5. **Q5 (FT-D06), ש-37.** While the phone stays online, how fast must a change you make arrive: within seconds, or within about a minute? Seconds need a push channel on the child's phone, such as Google's. A minute can be done by the phone asking the server regularly. With no answer: about a minute, and at once when a phone comes back online. **Answered (D-65): about a minute.**
6. **Q6 (FT-D20), ש-38.** You decided that an app installed without approval is blocked until you decide (D-23). The apps screen also keeps your "default for newly installed apps". When that default is "allow", is a new app open at once and you only get a notification, or is it still blocked until you decide? With no answer: blocked until you decide. **Answered (D-66), not the recommendation: open at once, with an alert.**
7. **Q7 (FT-D22), ש-39.** The daily clean-up needs one scheduled entry (cron) on the server, and no chat may create it. Will you add it in cPanel when the slice is ready, or should the platform's deploy install it? Without it the clean-up keeps running by chance, and D-25 is not met. **Answered (D-67, D-76), not the recommendation: the platform's deploy installs it.**
8. **Q8 (FT-D27), ש-40.** On 2026-10-20 you ruled that Wi-Fi can never be locked, because a phone with no network can never be released from afar. The new spec lists Wi-Fi among the settings a parent can lock. Does the earlier rule stand? With no answer: it stands, as the code already works. *(The spec line was corrected on 2026-12-10 and follows the rule.)* **Answered (D-68): it stands.**
9. **Q9 (groups C, E, F, G), ש-41.** You approve each deletion separately (D-4). Does that also cover code that nothing calls and documents that were replaced, or only parts of the product? With no answer: everything is brought to you one by one, more than twenty approvals. **Answered (D-69): one list, one approval.**
10. **Q10 (FT-F09), ש-42.** The app's hidden technical id is still `com.mbeplus.guardedbrowser`, from the old product. Keep it for good, or rename it now, while only your family's phones would have to be set up again? Nobody sees it except in Android's app details. With no answer: it stays. **Answered (D-70): it stays.**
11. **Q11 (FT-I01 and all of group I), ש-43.** Which phones (model and Android version) are available for the device checks, and will you run them yourself from a checklist? Fourteen tasks need a real phone, and no chat has one. With no answer: the checks wait, and with them the opening of Migdalor to another family (spec §19, step 7). **Answered (D-71): none now; the owner runs them from a checklist.**

### 5.2 The questions of `open-questions.md`, after the owner's answers of 2026-12-10

Still open:

| Question | Default if the owner does not answer | Tasks that wait or depend |
|---|---|---|
| OQ-12, in part: an e-mail verification by Migdalor itself at sign-up | Yes | FT-D01 |
| OQ-20, in part: how Device Owner was set up on the media player the owner tried (its version is no longer needed, D-75) | Nothing counts as verified | FT-G01, FT-G06, FT-I01 |
| OQ-27, part ג: what a disconnected device shows | None | FT-D15, FT-I12 |
| OQ-31 a trial that ends goes through warning and grace | Yes | FT-D01, FT-D18 |
| OQ-32 who invites another parent, and who removes one | Any parent invites; any parent removes another, never the last; the developer too | FT-D32 |
| OQ-33 the freeze: the developer's suspension of a child; calls and messages | The same freeze, lifted only by the developer; calls and messages stay open | FT-D28, FT-D31 |

Answered. A task line that still names one of these is read with the decision:

| Question | Decision | What it does to the tasks |
|---|---|---|
| OQ-02, OQ-03, OQ-09 | D-34, D-35, D-38 | No task changes. D-35 orders the work (spec §19). |
| OQ-04 iOS, VPN | D-36: later | No task |
| OQ-05 `restricted` | D-37: not switched on; the rules first | FT-D01 is not contradicted |
| OQ-10 ten extras | D-39: items 2, 3, 4, 6, 7, 9 stay; items 1, 5, 8, 10 go | New FT-C14, FT-C15, FT-C16; FT-E06 unblocked. FT-B22, FT-B26, FT-H09 no longer fix or test the offline code. FT-B28, FT-D12, FT-G10, FT-I05, FT-I11 no longer wait. FT-F05 drops `search_engine`. |
| OQ-11 two conflicts | D-40: (a) a blocked content type wins; (b) a temporary approval wins | FT-D07, FT-D08, FT-D02, FT-D03, FT-H13 |
| OQ-12 trial quotas | D-41: 3 children, 5 devices | FT-D01 |
| OQ-13 warning, grace, expiry per child | D-42: 7 and 3 days; account only | FT-D18; FT-A04; FT-F03 unblocked |
| OQ-14 more than one parent | D-43: up to 4 | New FT-D32; FT-F04 keeps `parents.status` |
| OQ-16 a silent device on the card | D-44: not shown | Nothing built in FT-D19 |
| OQ-17 home screen at Light level | D-45: required | FT-D11 unblocked; FT-A07, FT-I08 |
| OQ-18 Device Owner after release | D-46: kept until the parent deletes | FT-I09 |
| OQ-19 what stays open; the session rule | D-47: calls, messages, the parent's list; the rule goes | FT-D02, FT-D03 unblocked; FT-B15 removes the rule; FT-F05 |
| OQ-20 what was verified (in part) | D-48: tried on one device, unstable | FT-I01, FT-I14 |
| OQ-22 report level | D-49: kept | FT-F05 |
| OQ-23 Settings at Light level | D-50: blocked, with a Wi-Fi screen | New FT-D29; FT-A07, FT-D11, FT-D14, FT-I08 |
| OQ-24 the phone of a deleted child | D-51: freed at once | FT-D23, FT-D24, FT-D28, FT-I12 |
| OQ-25 change history | D-52: 90 days | FT-D22 |
| OQ-26 authority over one child | D-53: suspend or delete, against the recommendation | New FT-D28; FT-A03, FT-C04 |
| OQ-27 parts א and ב | D-54: a suspended account keeps enforcing; a child is frozen | New FT-D30, FT-D31; FT-D15, FT-E05, FT-I12 |
| OQ-28 the clock after a reboot offline | D-55: by level | FT-D05 unblocked; FT-B17, FT-D03, FT-I13 |
| OQ-29 seven assumptions | D-56: all confirmed | Item 1 FT-D01 · item 2 FT-D24 · item 3 FT-D26 · item 4 FT-B20 (step 2 unblocked) · item 5 FT-D19, FT-D21, FT-I07 · item 6 FT-B13 · item 7 FT-G06, FT-I01 |
| OQ-30 Migdalor's own password sign-in | D-57: removed for everyone | New FT-C17; FT-B12, FT-F04, FT-G08, FT-H01 |
| OQ-34 secret keys | D-62: separate files | FT-A08 |
| OQ-35 Android 9 or older | D-63, D-75: Android 7 and above, for good (not the recommendation, in part (b)) | FT-C12 rewritten; FT-G06, FT-I01, FT-I02 |
| OQ-36 device time on launch day | D-64: stays the browser's limit | FT-D02 |
| OQ-37 how fast a change arrives | D-65: about a minute | FT-D06 |
| OQ-38 default "allow" for a new app | D-66: opens at once, with an alert (not the recommendation) | FT-D20 |
| OQ-39 the daily cron line | D-67, D-76: the platform's deploy (not the recommendation) | FT-D22 no longer waits |
| OQ-40 Wi-Fi never locked | D-68: stands | FT-D27 closed |
| OQ-41 deletion approval | D-69: one list | Groups C, E, F, G |
| OQ-42 the technical id | D-70: stays | FT-F09 closed |
| OQ-43 phones for checks | D-71: none now; the owner, from a checklist | Group I waits for a phone |
| OQ-44 a deleted child and the quota | D-72: not counted | FT-D23 |
| OQ-45 an approval and other requests | D-73: other site requests close | FT-B02 |
| OQ-46 traces and error log | D-74: per device; 90 days | FT-B09, FT-D22 |
| OQ-47 traces per device | D-77: 5 | FT-B09 (slice ד') |
| OQ-48 alerts | D-78: 90 days | FT-D22 (slice ד') |
| OQ-49 what a device reported | D-79: erase all, the parent's per-app decisions too (not the recommendation) | FT-D22 (slice ד') |
| OQ-50 ended tasks | D-80: 90 days | FT-D22 (slice ד') |
| OQ-51 the two caches | D-81: a year without use (not the recommendation) | FT-D22 (slice ד') |
| OQ-52 the console card | D-82: enough for now | FT-D22 (slice ד') |
| OQ-53 when D-79 erases | D-83: after 30 days with no device | FT-D22 (slice ד') |
| OQ-54 "use" of a cache row | D-84: any read or re-crawl | FT-D22 (slice ד') |
| OQ-55 start of the 30 days | D-85: first daily run; pairing resets | FT-D22 (slice ד') |
| OQ-56 market releases, push subscriptions | D-86: while the child and the account exist | FT-D22, FT-D23, FT-D24 |

Only OQ-27 part ג has no default; it holds back the disconnected state (FT-D15). Device time (FT-D02, FT-D03),
the two levels (FT-D11) and offline expiry (FT-D05) no longer wait for an answer in this file, and FT-D02 no
longer waits for Q4 (D-64). Group I waits for a phone (D-71), not for an answer.

### 5.3 What the answers added, and what is still not written

- Written after the answers: FT-C14 to FT-C17 (the four extras that go, and the password sign-in), FT-D28 to FT-D32 (a single child in the console, Settings at Light level, suspension, freeze, several parents).
- **The six extras that stay (D-39)** are now in the spec. The change history, the simulator, the self-test, managed Chrome and the browser extras have not been checked against the code line by line; "learn" mode has no description at all. FT-G10 lists them, and each is checked before its slice.
- **D-36**: a child device on iOS, and filtering the whole device through a VPN, are deferred. Nothing is built for either.
- **D-58 to D-60**: a child's Windows computer. No task here; it has a spec series of its own.
- **OQ-27 part ג**: when it is answered, FT-D15 is rewritten.
- **D-35 and D-48** (what bothers the owner; his unstable trial on a device) can reorder this report: set-up (FT-D11, FT-D13), the parent app, and device state come first inside each step of spec §19.
