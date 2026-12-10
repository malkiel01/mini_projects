# Migdalor — Product Specification (target)

Status: **draft for owner approval**, 2026-12-10. Replaces `guarded-browser/SPEC.md` and the product parts of
`guarded-browser/README.md`.

This document describes the system as it should be. It does not describe the code as it is today. Every
difference between this document and the code is a task in `fix-tasks.md`.

How to read it:

- **D-n** points to an owner decision in `owner-brief.md` (the table rows ה-n). Those are binding.
- **OQ-n** marks a point the owner has not decided. The matching question is ש-n in `open-questions.md`. Nothing
  marked OQ may be built on an assumption; where a default is safe and reversible, the question says so.
- **As built** notes state what the code does today when that differs. Evidence is in `audit-2026-12/`.
- **Assumed** marks a small choice of this document that no decision covers. All of them are listed in OQ-29 for
  the owner to confirm or change.
- Behaviour with no mark exists in the code today, and no decision changed it. Appendix A lists everything that
  exists today and where this document puts it.
- The spec is written in English by owner request. All user-facing text in the product is Hebrew, RTL.

---

## 1. Product

Migdalor is a parental-control product for Android phones and tablets used by children. A parent decides what the
child may open and when; the child's device enforces it; the developer (the owner) runs the service for many
families (D-1).

Three actors:

| Actor | Uses | Scope |
|---|---|---|
| Developer | Developer console (web) | All accounts. Sees names and numbers, never content (D-27). |
| Parent | Parent app (PWA, installable on Android and iPhone) | One family account. |
| Child | Child app (Android APK) on a paired device | Own device only. Has no password and no login (D-10). |

First release to another family must contain four capability groups (D-5): filtered browser with access requests
and search; YouTube by approved channels; app control with screen time and a market; device-settings lock with
verification.

Out of the product (decided): payments (D-31), Google Play distribution (D-8), a closed native YouTube screen
(D-11), feature tiers and modules (D-12), the old admin panel (D-9), and password login or registration on a
child device (D-10).

Not decided (OQ-04): a child device on iOS, and filtering all device traffic through a local VPN. Neither is in
this document.

Deferred, kept in mind but not built now: a dedicated subdomain (D-21).

Today the only real users are the owner's own family (D-2). Their devices are live, so every schema or protocol
change needs an orderly migration that keeps a paired device working across the update.

## 2. Vocabulary

One name per concept. Code, UI and documents use these and no others.

| Term | Meaning | Names to retire |
|---|---|---|
| Account | One family. Holds parents, children, quotas, expiry. | tenant |
| Parent | An adult who manages one account. | admin, manager, `users.is_admin` |
| Developer | The service operator. | system admin, מנהל מערכת as a separate role from developer |
| Child | A profile inside an account. Owns the permissions. | user, username, profile |
| Device | One Android device paired to one child. | — |
| Permission | Anything a parent opens or closes for a child. | policy rule, posture, mode |
| Permanent permission | A permission with no end time. | — |
| Temporary permission | A permission that ends by itself: a grant with an end time, a one-time time bonus, or a time rule (hours, daily quota). | task, temp, grant (as separate concepts) |
| Full level | Device is Device Owner. | owner mode, kiosk, hermetic |
| Light level | Device is not Device Owner; Migdalor uses accessibility and the home-screen role. | soft, no_owner |
| Market | The list of apps a parent may release to a child. | store |
| Release | End-of-subscription state in which the device is freed. | released, expired |

The words "kiosk" and "browser mode" are retired (D-22); see 7.2.

## 3. Accounts

### 3.1 Opening an account (D-7)

- A parent signs up by themself in the parent app. The account is active at once, on a **trial of one month**.
- During or after the trial the developer sets the date the account is valid until. There is no payment flow
  (D-31); the developer extends manually in the console.
- The developer can also create an account from the console and invite its first parent *(Assumed, OQ-29)*.
- Every account has the same capabilities (D-12). The developer controls only: status, expiry date, maximum
  children, maximum devices.
- Sign-up starts from a platform identity (D-33, section 4). What it takes to get one is decided by the
  platform, not by this app.
- OQ-12: what Migdalor asks of a new sign-up beyond that (e-mail verification?), and the trial's default quotas.
- **As built:** no parent self-signup exists; accounts are created only by the developer. `level_max` and
  `modules` exist per account and are partly enforced.

### 3.2 Expiry and release (D-17)

Stages: active → warning → grace → released. Extension by the developer returns the account to active from any
stage.

| Stage | Parent sees | Child device |
|---|---|---|
| Warning | Notification and a banner in the parent app | No change |
| Grace | Daily notification and a banner | No change; enforcement is full |
| Released | Parent app locked except: renew, or delete children | **Everything is released**, including uninstall and factory-reset protection. A fixed banner says the subscription ended. |
| Extended | Everything returns | Enforcement returns on the next sync |

- Release reaches a device only as a message signed by the server and verified on the device. A device that
  cannot reach the server is never released for that reason.
- Expiry exists on the account. Whether a per-child expiry also exists is part of OQ-13 (proposed: no).
- OQ-13: length of warning and grace (as built: 7 days and 3 days), and whether a trial that ends goes through
  the same stages.
- OQ-18: at Full level, whether release also removes Device Owner automatically, or only when the parent deletes
  the children (as built: restrictions are cleared, ownership is kept until unpairing). Android may refuse to
  uninstall an app that is still Device Owner; if so, keeping ownership conflicts with D-17, and the device
  check FT-I09 in `fix-tasks.md` settles it.
- **As built:** a legacy per-child expiry column still decides on one code path and can release a device of an
  account that is valid.

### 3.3 Suspension and deletion (D-26)

- The developer can suspend an account. While an account is suspended its parents cannot sign in.
- What suspension is for, and what the children's devices do while it lasts, is open (OQ-27). **As built:**
  every device is disconnected: the app clears its settings and returns to the pairing screen, and must be
  paired again (section 5).
- The developer acts on whole accounts, never on a single child (proposed; OQ-26).
- An account is closed by its parent or by the developer *(Assumed, OQ-29)*.
- A parent can pause one child. What pausing does is part of OQ-27. **As built:** it disconnects all of the
  child's devices, which then need pairing again.
- Deleting a child, or closing an account, is a soft delete: the data is hidden at once, can be restored for 30
  days, and is then erased completely, including logs, alerts and traces that refer to it.
- OQ-24: what a child's device does during the 30 days after its child was deleted (proposal: unpaired and
  freed at once; restoring the child requires pairing again).

## 4. Parents and sign-in

- **A parent signs in to the parent app through the mbe-plus platform, for as long as Migdalor is hosted under
  it (D-33).** The platform identity is linked to a Migdalor parent. Migdalor still keeps its own parents,
  accounts and session, as the repository rules require (section 17, rule 3).
- If Migdalor moves to its own subdomain (D-21, later), sign-in is decided again: D-33 holds only while the app
  is under the platform.
- A parent can also open the parent app inside the child app ("parent entry"), and must authenticate every
  time; nothing of the parent's session may remain on the child device afterwards.
- OQ-14: more than one parent per account, and who may invite the second.
- OQ-30: whether Migdalor's own e-mail-and-password sign-in is removed for parents now that D-33 is decided (a
  removal needs the owner's approval, D-4), and whether it stays for the developer. **As built:** parents can
  sign in either through the platform or with Migdalor's own e-mail and password.
- The developer signs in to the console through the platform, with Migdalor's own password as the disconnected
  fallback (as built; OQ-30 confirms or changes it).
- There is exactly one back-office identity per role: `developers` for developers, `parents` for parents. The
  third identity (`users.is_admin`) is removed with the old panel (D-9).

## 5. Children and devices

- A parent adds a child (name only), within the account's quota.
- A device joins a child **only by pairing** (D-10): the parent app shows a one-time code as QR, valid 10
  minutes, bound to that child; the child app scans it. There is no username, no password and no registration
  on the device.
- Pairing a device that was paired before replaces its old record. It never creates a second record and never
  consumes quota twice.
- All devices of a child share that child's permissions.
- A parent can disconnect a device. Proposed, carried over from the old spec (OQ-27): a disconnected device
  locks itself on a "device disconnected" screen, with pairing as the only action, until it is paired again.
  At Full level it stays Device Owner, so a finder does not get a free phone.
  **As built:** there is no such screen. The app clears its settings and returns to the pairing screen; it does
  stay Device Owner. What the child can open in that state has not been checked on a device (`fix-tasks.md`,
  FT-D15 and FT-I12).

## 6. Enforcement levels (D-6, D-15, D-16)

There are two official levels. The level is a property of the device, shown to the parent on every device card.

| | Full level | Light level |
|---|---|---|
| Requires | Device Owner. As built, the accessibility service too, for: time per app, ending a grant while the app is open, blocking Android Settings, and noticing a newly installed app | Accessibility service, device-admin, Migdalor as home screen (OQ-17) |
| Set-up | Either path (D-16): QR on a factory-reset device, or a computer connection without reset | Install the APK and grant the permissions |
| Child can remove Migdalor | No | Yes, with effort. The parent is told so in plain words at set-up and on the device card. |
| Filtered browser, YouTube, search, requests | Yes | Yes |
| Block apps | Hard (suspended) | Soft (bounced when opened) |
| Hide apps | Yes | Not offered |
| Per-app and device time | Yes | Yes, while accessibility is on |
| Device settings (section 10) | Yes | Not offered |
| Managed Chrome | Yes | Not offered |
| Silent update of Migdalor | Yes | Child confirms the install |
| Factory-reset, safe-boot, debugging, add-user protection | Yes | No |

Rules:

- **The parent app shows only what the device can enforce** (D-15). A setting that needs Full level appears
  locked on a Light device, with a short explanation of how to upgrade the device. It cannot be switched on.
- If a child has devices of both levels, each setting shows per device where it applies.
- Both set-up paths must work on every supported Android version, and each is verified on a real device before
  release (section 16).
- When a required permission is lost (for example the child switches accessibility off), the device reports it,
  the parent is notified (section 12), and Migdalor blocks its own browser until the permission is back.

## 7. Permissions

### 7.1 Permanent and temporary (D-32)

> "יש הרשאות שנוכל לפתוח לילד קבוע והם ישארו תמיד. ויש הרשאות זמניות, הם יסגרו גם ללא תקשורת אינטרנט. אם
> סגרתי הרשאה כל שהיא או פתחתי הרשאה כל שהיא, היא תתבצע בשניה הראשונה שהוא יתחבר לאינטרנט, אפילו ללא ידיעתו."

- A **permanent** permission stays in force on the device with no time limit, online or offline. There is no
  "offline window" after which things close.
- A **temporary** permission ends on the device at its time, with or without a connection. Three kinds:
  a grant with an end time ("for an hour", "until Sunday"); a one-time time bonus; the time rules (allowed
  hours, daily quota).
- Ending temporary permissions offline requires a clock the child cannot move. The device keeps a trusted
  clock anchored to the last server time and to the device's monotonic uptime.
- OQ-28: what the device does after a reboot with no connection, when that anchor is gone. Proposal: at Full
  level the date-and-time lock is always on, so the device clock can be trusted; at Light level, grants and
  bonuses are treated as ended until the next sync, and the time rules follow a device clock that is never
  allowed to move backwards.
- **Any change a parent makes is applied the first moment the device is online**, without the child opening
  Migdalor and without any action by the child. The device must fetch changes in the background as soon as
  connectivity returns, at both levels.
- There is exactly one code path on the device that receives and applies permissions.
- **As built:** the browser applies a separate "offline content" rule after 3 minutes without sync, and closes
  after a 1–72 hour offline window; app permissions never close offline; the
  trusted clock returns a past time after a reboot; background sync can lag by 15 minutes or more; a second
  code path saves permissions without applying them.

### 7.2 Web permissions

Per child:

- Default: "only what I approved" or "everything except what I blocked".
- Site rules: exact address, whole site, or site with its sub-sites; each either allow or block.
- Category rules over the domain catalog, and content-type rules.
- Ad blocking.
- One switch: **"the child can type an address"** (D-22). Off: the child reaches sites only from the home
  screen and search. On: an address bar is shown and every address is checked.
- Downloads (D-29): one switch per child. When on, a download happens inside Migdalor, only from an allowed
  site and only for file types the parent allowed. A download never leaves to an unfiltered app.
- Content-type blocking must judge the real type of the response, not only the address ending.
- A link that opens another app (`tel:`, `mailto:`, app links) follows that app's permission (section 9) and
  never closes the browser *(Assumed, OQ-29)*. **As built:** the whole browser closes with a block message.

Decision order for an address, first match wins (OQ-11 confirms the two marked conflicts):

1. Account released → allow everything.
2. Device time is over or outside allowed hours → block (section 8).
3. Ad or tracker → block.
4. Explicit block rule → block.
5. Temporary grant that covers it and has not ended → allow.
6. Blocked content type → block. *(conflict A: an allowed site with a blocked content type)*
7. Explicit allow rule → allow.
8. Category rule → allow or block.
9. The child's default.

**As built:** both engines also have a YouTube step and an exception for Google search pages, and this list does
not place them yet. The YouTube step stays (section 7.4); the Google-search exception depends on OQ-10. Their
places in the order are set before the slices for this section are written (`fix-tasks.md`, FT-D07).

The server and the device run the same order from one shared set of test cases. The order is documented in one
place only: here.

### 7.3 Search

- One search box on the child's home screen.
- A child on "only what I approved" searches Migdalor's own index of approved sites and channels.
- A child on "everything except" searches the web through an external provider (Brave), with strict safe
  search; each result is checked and a blocked result is not shown at all. The privacy page states that the
  child's search text is sent to that provider, and the parent can switch external search off per child (D-28).
- OQ-10: whether the "search with Google" option that exists today stays.

### 7.4 YouTube (D-11)

- YouTube runs inside Migdalor's browser, filtered. Modes per child: off; approved channels only; everything
  except blocked.
- In "approved channels only": items from other channels are removed from every list; a tap on a non-approved
  item is stopped before navigation; Shorts of approved channels are allowed, the general Shorts feed is not.
- There is no closed native YouTube screen and no module for it.
- OQ-10: whether "learn mode" (built, undocumented) stays, and what it should mean to a parent.
- The YouTube app itself is an app like any other (section 9).

## 8. Time (D-14)

Two layers, both temporary permissions (7.1), both enforced on the device offline:

- **Device time:** allowed days and hours, and a daily quota, for the whole device. When device time is over,
  everything is blocked except what the parent marked "always allowed".
- **Per-app time:** an optional daily quota for each app. Migdalor's browser is one of the apps.

Also: a parent can give a one-time bonus (minutes today) and can reset today's count.

- OQ-19: which things are "always allowed" by default when device time is over (phone calls, messages, a
  parent-chosen list), and whether the existing "maximum continuous session" rule stays.
- **As built:** hours and daily quota apply only to Migdalor's browser; apps have a separate timer; when the
  browser's time is over the home screen also disables allowed apps, by accident rather than by design.

## 9. Apps

### 9.1 App control

- The device reports its installed apps. Per child, the parent sets a default for apps (allowed or blocked) and
  a rule per app: allowed, blocked, hidden (Full level only), with an optional daily time.
- A child who opens a blocked app sees a block screen and can ask for access (section 11).
- System apps needed for the phone to work are never blocked; the list is fixed in the spec's appendix once
  agreed (OQ-19).
- The Android Settings app: blocked for the child at Full level except screens Migdalor itself opens.
  OQ-23: what happens at Light level, where blocking Settings also blocks removing Migdalor.

### 9.2 Market (D-30)

- The developer keeps a global stock of apps. A parent can also add an app by its Google Play link, for their
  own account.
- The parent releases apps to a child; the child sees them in the market section and asks to install; the
  parent approves.
- After approval, Migdalor opens Google Play on that app's page behind a covering screen, and an automated
  helper presses "Install" for the child. The user-facing disclosure and the privacy page describe this screen
  reading exactly.
- When the helper fails (Play changed, no Google account, timeout): the covering screen closes Play, the child
  sees "installation did not complete", and the parent is notified. Play is never left open to the child. *(Assumed, OQ-29.)*

### 9.3 An app installed without approval (D-23)

It is blocked at once, the parent is notified, and the parent chooses: approve it, or remove it from the device
(removal is done by Migdalor at Full level; at Light level the parent is told to remove it by hand).

## 10. Device settings (Full level only)

- The parent can lock: mobile data, tethering, Bluetooth, location, USB transfer, installing apps, unknown
  sources, uninstalling apps, date and time, accounts, VPN, camera, screenshots.
- Wi-Fi is never lockable: without a network the device cannot reach the server, and could then never be
  released from afar. This is an owner rule of 2026-10-20, recorded in `lib/devicesettings.php`. It is not in
  the brief yet (`fix-tasks.md`, Q8 and FT-G05).
- Always on at Full level, not switchable: no factory reset, no safe boot, no adding users, no debugging.
- Next to every setting the parent sees one of a fixed set of states: saved · waiting for device · received ·
  applied · **verified** (read back from the system, with time) · failed · not supported on this Android
  version. "Verified" is shown only after a read-back that is newer than the last change.
- Managed Chrome (address lists, safe search, no incognito) is part of this section. OQ-10: keep or drop.
- **As built:** the camera lock is suspected not to work (the device-admin declaration lacks it; to be
  confirmed on a device, `fix-tasks.md` FT-I04); the parent app offers all
  of these on Light devices and reports "action needed on device".

## 11. Requests and grants

- From any block screen that allows it, the child can ask, with an optional reason.
- The parent gets a notification and decides: deny; approve permanently; approve temporarily (with an end time).
  For a site: this address, or the whole site.
- An approval reaches the device immediately when online (7.1) and the page or app opens by itself.
- Deciding one request decides that request only.
- Request history is kept 90 days (D-25).
- OQ-10: the "task" approval that exists today (approve a page with its resources for 5–240 minutes) overlaps
  with temporary approval. Proposal: one mechanism, "approve temporarily".
- **As built:** approving one request while the child is outside allowed hours marks all pending requests
  approved without creating any permission.

## 12. Notifications to the parent (D-18)

Sent as push to the parent's phone and listed in the parent app:

| Event | Sent |
|---|---|
| Access request (site, app, market) | Yes |
| Enforcement failure: a setting failed to apply, a required permission was removed, a bypass was detected | Yes |
| Automatic lock after an enforcement failure (section 13) | Yes |
| A new app was installed on the device, approved or not (9.3 covers the not-approved case) | Yes |
| A Migdalor update is waiting and needs an action on the device | Yes |
| A market installation failed (9.2) | Yes *(Assumed, OQ-29)* |
| Expiry stages (3.2) | Yes |
| Device silent for a day | **No push** (not chosen in D-18). OQ-16: still shown on the device card? |

Every alert that exists in the system is visible to the parent of that family. No alert is visible only to the
developer.

## 13. Automatic lock (D-19)

When the system detects that enforcement was broken (for example the child watched a video from a channel that
is not approved), it closes the affected area by itself: YouTube for a YouTube gap. The parent is notified, sees
what happened, and reopens it with one tap. Reopening restores exactly the permissions that were in force
before the lock. The lock and the reopening appear in the parent's alert list, and in the change history if
that history is kept (OQ-10).

**As built:** the lock overwrites the previous YouTube setting, is outside the history, and is visible only in
the old admin panel.

## 14. Screens

### 14.1 Child app

Pairing (once) · Set-up of the device's permissions · Home (search, tiles for browser, YouTube and allowed
apps, approved sites, time left) · Browser · Block screen with "ask" · Market · My settings (what I am allowed,
my time, my requests) · Parent entry · Update · Device disconnected (proposed, OQ-27; as built the pairing
screen returns) · Subscription ended.

When Migdalor is the home screen, the home screen always shows the child's allowed apps.

### 14.2 Parent app

Home (a card per child: connected, level, time today, pending requests, alerts) · Child (web, YouTube, apps,
market, time, device settings, devices, activity, change history) · Requests · Alerts · Devices and pairing ·
Account (parents, expiry, notifications, delete).

The parent can find a site to open for a child by address or by search, choose which sections the child's home
screen shows, and ask a device to install a waiting Migdalor update.

OQ-10 covers the extras built today: permission simulator, protection self-test, change history with restore,
offline code (QR that carries settings to a device with no internet).

### 14.3 Developer console

Accounts (search, filter by status and expiry; create; approve an expiry date; extend; suspend; delete) ·
Account (parents, children and devices by name and number, quotas, expiry) · Global domain catalog · Global
market stock · System (app versions in the field, errors and diagnostic traces with addresses removed, health
checks, search provider key) · Developers *(Assumed, OQ-29)* · DevLoop tasks.

The console never shows addresses, history, requests or permissions of a family (D-27).

OQ-10: the embedded phone preview (Appetize) is configured with an empty key today. Keep or drop.

## 15. Data and privacy (D-20, D-25, D-26, D-27, D-28)

This section is the source for both the code and `privacy.html`.

| Data | Kept | Seen by |
|---|---|---|
| Visited addresses, blocks, answered requests | 90 days | Parents of the account |
| Daily time summaries without addresses (device, per app, per site if the parent chose full reports) | 1 year | Parents |
| Installed-app list, per-app time, device settings state, enforcement reports | While the device is paired | Parents |
| Change history of permissions | OQ-25 (as built: last 100 versions per child) | Parents |
| Search text sent to the external provider | Not stored by Migdalor beyond the 90-day log | Parents; the provider receives the text |
| Diagnostic traces and error log | 30 entries / rolling; addresses removed before the developer sees them | Developer |
| Names of parents, children, devices; counts; versions; connection state | While the account exists | Developer and parents |
| Client IP on failed pairing attempts | Rate-limit window only *(Assumed, OQ-29)* | Nobody |

- A daily job erases what is past its time. It runs on a real schedule (cron on the server), not by chance on
  requests.
- Deleted children and closed accounts: erased after 30 days (3.3).
- OQ-22: whether the per-child report level (full / summary / off) stays.
- Screen reading by the accessibility service is limited to: detecting which app is in front, protecting
  Migdalor from removal at Light level, and the market install helper. The disclosure shown to the user lists
  exactly these.

## 16. Platform, distribution and quality

- Child app: Android 10 and above (D-24). Distributed only as an APK from Migdalor's own server (D-8), signed
  with one fixed key, updated by itself (silently at Full level).
- Parent app: PWA, updated with the deploy.
- Server: PHP 8.3 and SQLite; all runtime data under `guarded-browser/data/`.
- The server address may move. A move is accepted by a device only when signed by the server key.
- Secrets (signing key, push keys, provider keys): one documented location and one documented way to create
  and rotate each.
- **Nothing is called "works" until it was verified on a real device.** The spec keeps one device matrix
  (level × Android version × capability); a capability is released to other families only when its row is
  verified *(Assumed, OQ-29)*. OQ-20 asks what was already verified.
- Automated tests cover the parent API and the console API over HTTP, not only the device API, and they stop
  the deploy when they fail (slice B in `slices.md`).

## 17. Repository rules (`.claude/docs/app-rules.md`)

| # | Rule | Answer |
|---|---|---|
| 1 | `app.json`, gate, restricted | `gate: true` stays. `restricted` while in development: OQ-05, because it may lock out the owner's family. |
| 2 | Platform sign-in with disconnect | Developer: yes. Parents: yes, through the platform (D-33); whether a disconnected fallback stays is OQ-30. |
| 3 | Independence | Own users, database, cookies; no `require` outside the folder; no back link. Holds today. |
| 4 | DevLoop | Slice A in `slices.md`. |
| 5 | Request, error and action logs; health checks | In the console's System screen, after the old panel's health page moves there. |
| 6 | Users and permissions | Console: developers. Parent app: parents of the account. |
| 7 | `dev/open-items.json` | Created by slice A; filled from `fix-tasks.md`. |
| 8 | MBE cloud | Not needed. Nothing is stored there. |
| 9 | Data under `data/`, excluded, blocked | Whole `data/` excluded in `deploy.yml` except `.htaccess` (slice A). |
| 10 | Tests stop the deploy | Slice B. |
| 11 | Every login-free URL in `public` | Holds today; the removed `register` and `login` device actions leave the list. |
| 12 | Hebrew, RTL, phone first | All three interfaces. |

## 18. Open questions

All are in `open-questions.md` in Hebrew with an example, a recommendation and a default.

| OQ | Topic |
|---|---|
| 02, 03 | The owner's acceptance test; what bothers the owner today |
| 04 | A child device on iOS; filtering all device traffic through a VPN |
| 05 | `restricted` during development |
| 09 | What from the original product is obsolete in the owner's eyes |
| 10 | Keep or drop each built extra: temporary "task" approval, change history and restore, simulator, self-test, offline code, managed Chrome, YouTube learn mode, Google search option, browser extras, phone preview in the console |
| 11 | Two conflicts in the decision order |
| 12, 13 | Sign-up requirements and trial quotas; warning and grace lengths; per-child expiry |
| 14 | More than one parent per account |
| 16 | Silent device: shown without push? |
| 17 | Light level: is Migdalor required as the home screen |
| 18 | Release at Full level: remove Device Owner automatically? |
| 19 | "Always allowed" when device time is over; the session rule |
| 20 | What was verified on a real device |
| 22 | Per-child report level |
| 23 | Android Settings at Light level |
| 24 | Device of a deleted child during the 30 days |
| 25 | How long the change history is kept |
| 26 | The developer's authority over a single child |
| 27 | What suspending an account is for and what devices do; pausing one child |
| 28 | The device clock after a reboot with no connection |
| 29 | Seven small assumptions to confirm |
| 30 | Migdalor's own password sign-in after D-33: remove it for parents? keep it for the developer? |

Answered since the first draft: OQ-15 (how parents sign in) is now D-33.

## 19. Order of work

1. Slices A and B (`slices.md`): DevLoop, and tests that stop the deploy.
2. `fix-tasks.md` group A (exposure) and group B (bugs users hit).
3. Removals the owner approved (group C), each after what it still serves has moved.
4. The new model: permanent and temporary permissions, device time, immediate apply (sections 7 and 8).
5. Two official levels in the parent app (section 6); notifications, alerts and automatic lock in the parent
   app (sections 12 and 13).
6. Self-signup with trial; retention job and 30-day deletion.
7. Device verification of every row in the matrix; then the first other family.

Each step becomes slices with acceptance criteria after the owner approves this document.

---

## Appendix A — What exists today and where this document puts it

Source: `audit-2026-12/audit-server.md` section 1 and `audit-2026-12/audit-android.md` section 2. "Kept" means
the behaviour stays as it is today. "Open" means nothing is kept or removed until the owner answers. The owner
can strike any row.

### Developer console

| Exists today | Target | See |
|---|---|---|
| First-developer set-up, password sign-in, platform sign-in and linking | Kept | 4 |
| Invite another developer | Kept; listing and removing developers is added *(Assumed)* | 14.3, OQ-29 |
| Account list and account detail, names and counters only | Kept | 14.3, D-27 |
| Create an account with its first parent | Kept *(Assumed)* | 3.1, OQ-29 |
| Per-account enforcement level and modules | Removed | D-12 |
| Per-account quotas, expiry date, name, note | Kept | 3.1 |
| Account status `pending` | Removed: a sign-up is active at once | D-7 |
| Suspend an account (signs parents out, disconnects every device) | Open | OQ-27 |
| Extend an account by months | Kept | 3.2 |
| Add, reset, remove a parent; invite a parent to the platform | Open | OQ-14, OQ-30 |
| System overview, search-provider key, run the crawler now | Kept | 14.3 |
| Embedded phone preview (no key is configured) | Open | OQ-10 |
| Not there today | New: parent self-signup with trial; close an account; global domain catalog; market stock; errors and traces; DevLoop | 3.1, 3.3, 14.3 |

### Parent app

| Exists today | Target | See |
|---|---|---|
| Sign-in by platform identity, with linking to a parent | Kept; it is the way in | 4, D-33 |
| Sign-in by Migdalor's own e-mail and password | Open | OQ-30 |
| Children list and the child sheet | Kept | 14.2 |
| Add a child, which generates a username and a password; set a new password | Changed: name only, no credentials | D-10, 5 |
| Delete a child | Changed: restorable for 30 days | D-26 |
| Pause and reactivate a child (disconnects its devices) | Open | OQ-27 |
| Default (only approved / everything except), site rules, categories, content types, ad blocking | Kept | 7.2 |
| "Mode": kiosk or browser | Changed: one switch, "the child can type an address" | D-22 |
| Allowed days and hours, daily quota, for the browser only | Changed: they apply to the whole device | D-14, 8 |
| Maximum continuous session | Open | OQ-19 |
| Offline window (1–72 hours) and "offline content" rule | Removed | D-32 |
| Download switch (hands the file to another app) | Changed: filtered download inside Migdalor | D-29 |
| Search engine choice, own or Google | Open | OQ-10 |
| Home-screen sections of the child; maximum devices per child; time zone | Kept | 14.2, 5 |
| YouTube mode and the list of channels and videos | Kept; "learn" mode is open | 7.4, OQ-10 |
| Devices: pairing code and QR, disconnect, ask for an update, cancel | Kept | 5, 16 |
| Reset today's time | Kept | 8 |
| Apps: list, default for apps, default for newly installed apps, rule per app, daily limit per app | Kept; a new app without approval follows 9.3 | 9.1, D-23 |
| Managed Chrome; "browsers" screen | Open | OQ-10 |
| Market: view, release to a child, add an own app by Play link, remove | Kept | 9.2 |
| Device settings with a state per device | Kept, offered at Full level only | 10, D-15 |
| Offline code (QR that carries settings to a device) | Open | OQ-10 |
| Activity report for 7 or 30 days | Kept | 14.2 |
| Report level per child | Open | OQ-22 |
| Access requests for a site, an app, a market app | Kept; deciding one decides only that one | 11 |
| Push notifications, for requests only | Changed: more events | 12, D-18 |
| Simulator; protection self-test; change history with restore; "task" approval | Open | OQ-10 |
| Find a site to open, by address or by search | Kept | 14.2 |
| After release: delete all children | Kept | 3.2 |
| Not there today | New: alerts and the automatic lock, with reopening; enforcement level shown per device; one-time time bonus; close the account | 12, 13, 6, 8, 3.3 |

### Child app

| Exists today | Target | See |
|---|---|---|
| Pairing by a one-time code | Kept; the only way in | 5, D-10 |
| Sign-in by username and password; registration call on the server | Removed | D-10 |
| Set-up gate: five permissions, all required before Migdalor opens | Changed: what is required depends on the level | 6 |
| Home screen with sections; can be the phone's launcher | Kept; whether required at Light level is open | 14.1, OQ-17 |
| Browser enforcement, checked on the device and confirmed by the server | Kept | 7.2 |
| Address bar, by "mode" | Changed | D-22 |
| Hours, daily quota and session rule, inside the browser only | Changed: device time | D-14, 8 |
| YouTube filtering inside the browser | Kept | 7.4 |
| Search | Kept | 7.3 |
| Request access to a blocked site | Kept | 11 |
| Parent entry inside the app | Kept; no parent session may stay on the device | 4 |
| Blocking apps: soft by accessibility, hard by Device Owner; hiding | Kept, per level | 6, 9.1 |
| Request to open a blocked app; temporary grant with a local end time | Kept | 11, 7.1 |
| Daily time per app | Kept | 8 |
| Device settings applied and read back; fixed protections at Full level | Kept | 10 |
| Managed Chrome | Open | OQ-10 |
| Device Owner set-up: QR after reset, or from a computer | Kept; both must work | D-16, 6 |
| Market with the automated install helper | Kept; failure handling added *(Assumed)* | D-30, 9.2 |
| Detection of an app installed outside the market window; it is blocked | Changed: the parent decides | D-23, 9.3 |
| Self-update, mandatory, silent at Full level | Kept | 16 |
| Offline rules: content rule after 3 minutes, browser closes after the window | Removed | D-32 |
| Scanning an offline code from the parent | Open | OQ-10 |
| Signed release when the subscription ends | Kept | 3.2, D-17 |
| Protection self-test | Open | OQ-10 |
| Reports to the server: enforcement, installed apps, usage, update state | Kept | 10, 15 |
| Diagnostic trace upload | Kept | 15 |
| Browser extras: bookmarks, find in page, text size, desktop site, translate, dark mode, floating window | Open | OQ-10 |
| Not there today | New: device time; changes applied the moment the device is online; filtered downloads | 8, 7.1, 7.2 |

### Old admin panel (all of it goes, D-9)

| Exists today | Target | See |
|---|---|---|
| Approve, suspend, activate, delete any child; disconnect a device; reset a quota | Removed | D-9, OQ-26 |
| Permission editor (already refuses every save) and audit viewer | Removed | D-9 |
| Alerts list, with reopening of YouTube | Moved to the parent app | 12, 13, D-19 |
| Global domain catalog; global market stock | Moved to the developer console | 14.3 |
| Health page, error log, diagnostic traces | Moved to the developer console | 14.3 |

### Server

| Exists today | Target | See |
|---|---|---|
| Detection of an enforcement gap and automatic YouTube lock | Changed: visible to the parent, reversible | 13, D-19 |
| Search crawler and index | Kept | 7.3 |
| Cleanup of old data, run by chance on requests | Changed: a daily scheduled job | 15, D-25 |
| Signing key, push keys and provider keys stored in the database | Changed: one documented location and procedure | 16 |
| A server move accepted by the device without a signature | Changed: signed only | 16 |
| Legacy per-child expiry | Open (proposed: removed) | OQ-13 |
