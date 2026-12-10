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
- **Assumed** marks a small choice of this document that no decision covers. The seven of the first draft were
  confirmed by the owner (D-56) and carry that mark no longer. A new one may be added only together with a
  question in `open-questions.md`. Three were added on 2026-12-10 (sections 5, 11 and 15); their questions are
  listed in section 18 and wait for a number there.
- Behaviour with no mark exists in the code today, and no decision changed it. Appendix A lists everything that
  exists today and where this document puts it.
- The spec is written in English by owner request. All user-facing text in the product is Hebrew, RTL.

---

## 1. Product

Migdalor is a parental-control product for Android phones and tablets used by children. A parent decides what the
child may open and when; the child's device enforces it; the developer (the owner) runs the service for many
families (D-1).

The owner's test for the whole product (D-34): **blocking and verification.** The child cannot get around it,
and the parent sees that it is enforced.

**Planned, not in this document:** a child's Windows computer (D-58). It is part of Migdalor: the same parent,
the same children and the same permissions, and the computer is one more device (D-59). It is specified in a
spec series of its own, written now; it is built only after the Android product is stable (D-60). Everything
below describes Android.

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

Deferred, kept in mind but not built now: a dedicated subdomain (D-21); a child device on iOS, and filtering all
device traffic through a local VPN (D-36). None of them is in this document.

Today the only real users are the owner's own family (D-2). Their devices are live, so every schema or protocol
change needs an orderly migration that keeps a paired device working across the update.

## 2. Vocabulary

One name per concept. Code, UI and documents use these and no others.

| Term | Hebrew, in every interface | Meaning | Names to retire |
|---|---|---|---|
| Account | חשבון | One family. Holds parents, children, quotas, expiry. | tenant |
| Parent | הורה | An adult who manages one account. | admin, manager, מנהל, `users.is_admin` |
| Developer | מפתח | The service operator. | system admin, מנהל מערכת as a separate role from developer |
| Child | ילד | A profile inside an account. Owns the permissions. | user, username, profile, משתמש |
| Device | מכשיר | One Android device paired to one child. | — |
| Permission | הרשאה | Anything a parent opens or closes for a child. | policy rule, posture, mode |
| Permanent permission | הרשאה קבועה | A permission with no end time. | — |
| Temporary permission | הרשאה זמנית | A permission that ends by itself: a grant with an end time, a one-time time bonus, or a time rule (hours, daily quota). | task, temp, grant (as separate concepts) |
| Full level | רמה מלאה | Device is Device Owner. | owner mode, kiosk, hermetic |
| Light level | רמה קלה | Device is not Device Owner; Migdalor uses accessibility and the home-screen role. | soft, no_owner |
| Market | מרקט | The list of apps a parent may release to a child. | store, חנות |
| Release | שחרור | End-of-subscription state in which the device is freed. | released, expired |
| Freeze | הקפאה | A block of everything on one child's devices, set by a parent or by the developer, without unpairing (D-54). | pause, suspend (of a child), השהיה |

The Hebrew column is the one word each interface shows for the term (parent app, child app, developer
console). Each word is the one `owner-brief.md` uses for it: הרשאה, קבועה and זמנית are the owner's own words
(D-32); רמה מלאה and רמה קלה come from D-6 and D-45, מרקט from D-5 and D-30, שחרור from D-17, הקפאה from D-54;
the first five are the words of the brief throughout. **As built:** the interfaces mix them with other words:
the parent app shows "חנות" next to "מרקט" and "מנהל" for a parent, and it has no screen text for the levels or
for the freeze yet (`fix-tasks.md`, FT-G11, FT-F11, FT-F12).

The words "kiosk" and "browser mode" are retired (D-22); see 7.2.

## 3. Accounts

### 3.1 Opening an account (D-7)

- A parent signs up by themself in the parent app. The account is active at once, on a **trial of one month**.
- During or after the trial the developer sets the date the account is valid until. There is no payment flow
  (D-31); the developer extends manually in the console.
- The developer can also create an account from the console and invite its first parent (D-56).
- Every account has the same capabilities (D-12). The developer controls only: status, expiry date, maximum
  children, maximum devices.
- Sign-up starts from a platform identity (D-33, section 4). What it takes to get one is decided by the
  platform, not by this app.
- A trial account gets 3 children and 5 devices (D-41).
- OQ-12, the part still open: whether Migdalor asks a new sign-up for an e-mail verification of its own, beyond
  what the platform requires. The owner was not asked. Default: yes.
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
- Warning starts 7 days before the expiry date; grace lasts 3 days after it (D-42).
- Expiry exists on the account only. There is no expiry per child (D-42).
- OQ-31: whether a trial that ends goes through the same stages. Default: yes.
- At Full level, release clears the restrictions but Migdalor stays Device Owner; it gives ownership up only
  when the parent deletes the children (D-46). Android may refuse to uninstall an app that is still Device
  Owner. If the device check FT-I09 in `fix-tasks.md` shows that, D-46 conflicts with D-17 and the point goes
  back to the owner.
- **As built:** a legacy per-child expiry column still decides on one code path and can release a device of an
  account that is valid.

### 3.3 Suspension and deletion (D-26)

- The developer can suspend an account. While it is suspended, **the children's devices keep enforcing the
  permissions they last received, and the parents cannot change anything** until the suspension is lifted
  (D-54). Temporary permissions still end at their time (7.1). No device is disconnected and none needs pairing
  again. **As built:** parents are signed out, and every device is disconnected: the app clears its settings and
  returns to the pairing screen, and must be paired again (section 5).
- The developer can also suspend or delete a single child of any account (D-53), from the console. The console
  still shows names and numbers only (D-27). Deleting follows the soft delete below. OQ-33: whether the
  developer's suspension of a child is the freeze below, and who may lift it. Default: it is the freeze, and
  only the developer lifts it.
- An account is closed by its parent or by the developer (D-56).
- A parent can **freeze** one child (D-54): everything on that child's devices is blocked until the parent
  releases it. The devices stay paired, and releasing needs no pairing. OQ-33: whether phone calls and messages
  stay open during a freeze. Default: they do. **As built:** "pause" disconnects all of the child's devices,
  which then need pairing again.
- Deleting a child, or closing an account, is a soft delete: the data is hidden at once, can be restored for 30
  days, and is then erased completely, including logs, alerts and traces that refer to it.
- The devices of a deleted child are unpaired and freed at once (D-51). Restoring the child within the 30 days
  requires pairing again.

## 4. Parents and sign-in

- **A parent signs in to the parent app through the mbe-plus platform, for as long as Migdalor is hosted under
  it (D-33).** The platform identity is linked to a Migdalor parent. Migdalor still keeps its own parents,
  accounts and session, as the repository rules require (section 17, rule 3).
- If Migdalor moves to its own subdomain (D-21, later), sign-in is decided again: D-33 holds only while the app
  is under the platform.
- **Migdalor has no e-mail-and-password sign-in of its own, for anyone (D-57).** Parents and developers sign in
  through the platform only; there is no password fallback for the developer either. **As built:** parents and
  developers can also sign in with Migdalor's own e-mail and password, and the first developer is set up with
  one. The removal happens only after every existing parent and developer is linked to a platform identity,
  and, like every deletion, only with the owner's approval (D-4).
- A parent can also open the parent app inside the child app ("parent entry"), and must authenticate every
  time, through the platform; nothing of the parent's session or of the platform's may remain on the child
  device afterwards.
- An account can have up to 4 parents (D-43). OQ-32: who invites another parent and who may remove one.
  Default: any parent of the account invites, by a link; any parent can remove another, never the last one;
  the developer can remove a parent from the console.
- The developer signs in to the console through the platform.
- There is exactly one back-office identity per role: `developers` for developers, `parents` for parents. The
  third identity (`users.is_admin`) is removed with the old panel (D-9).

## 5. Children and devices

- A parent adds a child (name only), within the account's quota.
- A deleted child that is still inside its 30 days (3.3) does not count toward the children quota, and
  restoring it is refused while the quota is full, with a message that says so. **Assumed**; the owner has not
  been asked (section 18, point A). **As built:** deleting erases the child at once, so there is no such state,
  and the quota counts every child row of the account.
- A device joins a child **only by pairing** (D-10): the parent app shows a one-time code as QR, valid 10
  minutes, bound to that child; the child app scans it. There is no username, no password and no registration
  on the device.
- Pairing a device that was paired before replaces its old record. It never creates a second record and never
  consumes quota twice.
- All devices of a child share that child's permissions.
- A parent can disconnect a device. Proposed, carried over from the old spec, and not answered yet (OQ-27,
  part ג): a disconnected device
  locks itself on a "device disconnected" screen, with pairing as the only action, until it is paired again.
  At Full level it stays Device Owner, so a finder does not get a free phone.
  **As built:** there is no such screen. The app clears its settings and returns to the pairing screen; it does
  stay Device Owner. What the child can open in that state has not been checked on a device (`fix-tasks.md`,
  FT-D15 and FT-I12).

## 6. Enforcement levels (D-6, D-15, D-16)

There are two official levels. The level is a property of the device, shown to the parent on every device card.

| | Full level | Light level |
|---|---|---|
| Requires | Device Owner. As built, the accessibility service too, for: time per app, ending a grant while the app is open, blocking Android Settings, and noticing a newly installed app | Accessibility service, device-admin, and Migdalor as the home screen: all three are required (D-45) |
| Set-up | Either path (D-16): QR on a factory-reset device, or a computer connection without reset | Install the APK and grant the permissions |
| Child can remove Migdalor | No | Yes, with effort. The parent is told so in plain words at set-up and on the device card. |
| Filtered browser, YouTube, search, requests | Yes | Yes |
| Block apps | Hard (suspended) | Soft (bounced when opened) |
| Hide apps | Yes | Not offered |
| Per-app and device time | Yes | Yes, while accessibility is on |
| Android Settings app | Blocked, except screens Migdalor itself opens | Blocked as a whole; Wi-Fi is reached from a screen inside Migdalor (D-50) |
| Date and time | Locked always (D-55) | Not locked; see 7.1 |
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
- After a reboot with no connection that anchor is gone. What the device does then depends on its level (D-55):
  - **Full level:** changing the date and time is always locked (section 10), so the device clock is trusted.
  - **Light level:** grants with an end time and time bonuses are treated as ended until the next sync. The time
    rules (allowed hours, daily quota) go on by the device clock, which is never allowed to move backwards.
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
  never closes the browser (D-56). **As built:** the whole browser closes with a block message.

Decision order for an address, first match wins. The two conflicts the owner decided (D-40) are marked:

1. Account released → allow everything.
2. The child is frozen (3.3) → block.
3. Ad or tracker → block.
4. Explicit block rule → block.
5. Temporary grant that covers it and has not ended → allow, **also when device time is over or it is outside
   the allowed hours** *(D-40 ב: the parent gave it knowingly)*.
6. Device time is over or outside allowed hours → block (section 8).
7. Blocked content type → block, **also on a site the parent allowed** *(D-40 א)*.
8. Explicit allow rule → allow.
9. A YouTube address → the child's YouTube permissions decide, allow or block (7.4). The decision is final:
   a YouTube address never reaches the two steps below.
10. Category rule → allow or block.
11. The child's default.

**As built:** device time is judged before the temporary grant, so a grant does not open anything once time is
over. Both engines also have an exception for Google search pages, between the content type and the explicit
allow rule; it has no line here because it goes together with the "search with Google" option (7.3, D-39;
`fix-tasks.md`, FT-C16).

The YouTube step (9) sits where both engines have it today: after the explicit rules and the content type,
before the categories. No decision moved it. What follows from that place, also as today: an explicit block
rule on a YouTube address, a blocked content type and the time rules win over the YouTube permissions; an
explicit allow rule on a YouTube address opens it without the channel check; categories and the child's
default never apply to YouTube, also when YouTube is off for the child.

The server and the device run the same order from one shared set of test cases. The order is documented in one
place only: here.

### 7.3 Search

- One search box on the child's home screen.
- A child on "only what I approved" searches Migdalor's own index of approved sites and channels.
- A child on "everything except" searches the web through an external provider (Brave), with strict safe
  search; each result is checked and a blocked result is not shown at all. The privacy page states that the
  child's search text is sent to that provider, and the parent can switch external search off per child (D-28).
- There is no "search with Google" option (D-39). **As built:** the parent can choose Google instead of
  Migdalor's own search, per child.

### 7.4 YouTube (D-11)

- YouTube runs inside Migdalor's browser, filtered. Modes per child: off; approved channels only; everything
  except blocked.
- In "approved channels only": items from other channels are removed from every list; a tap on a non-approved
  item is stopped before navigation; Shorts of approved channels are allowed, the general Shorts feed is not.
- There is no closed native YouTube screen and no module for it.
- "Learn mode" stays, as built (D-39). No document describes it yet: its description is written here from the
  code before its slice is cut (`fix-tasks.md`, FT-G10).
- The YouTube app itself is an app like any other (section 9).

## 8. Time (D-14)

Two layers, both temporary permissions (7.1), both enforced on the device offline:

- **Device time:** allowed days and hours, and a daily quota, for the whole device. When device time is over,
  everything is blocked except (D-47): phone calls, messages, and what the parent marked "always allowed". A
  temporary grant that has not ended also stays open (D-40 ב), for a site and for an app alike.
- **Per-app time:** an optional daily quota for each app. Migdalor's browser is one of the apps.

Also: a parent can give a one-time bonus (minutes today) and can reset today's count.

- There is no "maximum continuous session" rule (D-47).
- **As built:** a "maximum continuous session" rule exists in the browser; hours and daily quota apply only to
  Migdalor's browser; apps have a separate timer; when the
  browser's time is over the home screen also disables allowed apps, by accident rather than by design.

## 9. Apps

### 9.1 App control

- The device reports its installed apps. Per child, the parent sets a default for apps (allowed or blocked) and
  a rule per app: allowed, blocked, hidden (Full level only), with an optional daily time.
- A child who opens a blocked app sees a block screen and can ask for access (section 11).
- System apps needed for the phone to work are never blocked. The phone and messages apps are among them
  (D-47); the full list is fixed in this spec's appendix before the slice for device time is cut.
- The Android Settings app is blocked for the child at both levels. At Full level, except the screens Migdalor
  itself opens. At Light level as a whole, and the child connects to a Wi-Fi network from a small screen inside
  Migdalor (D-50). This also keeps the child away from the screens that remove Migdalor.

### 9.2 Market (D-30)

- The developer keeps a global stock of apps. A parent can also add an app by its Google Play link, for their
  own account.
- The parent releases apps to a child; the child sees them in the market section and asks to install; the
  parent approves.
- After approval, Migdalor opens Google Play on that app's page behind a covering screen, and an automated
  helper presses "Install" for the child. The user-facing disclosure and the privacy page describe this screen
  reading exactly.
- When the helper fails (Play changed, no Google account, timeout): the covering screen closes Play, the child
  sees "installation did not complete", and the parent is notified. Play is never left open to the child (D-56).

### 9.3 An app installed without approval (D-23)

It is blocked at once, the parent is notified, and the parent chooses: approve it, or remove it from the device
(removal is done by Migdalor at Full level; at Light level the parent is told to remove it by hand).

## 10. Device settings (Full level only)

- The parent can lock: mobile data, tethering, Bluetooth, location, USB transfer, installing apps, unknown
  sources, uninstalling apps, accounts, VPN, camera, screenshots.
- Wi-Fi is never lockable: without a network the device cannot reach the server, and could then never be
  released from afar. This is an owner rule of 2026-10-20, recorded in `lib/devicesettings.php`. It is not in
  the brief yet (`fix-tasks.md`, Q8 and FT-G05).
- Always on at Full level, not switchable: no factory reset, no safe boot, no adding users, no debugging, and
  no changing the date and time (D-55; 7.1 depends on it). **As built:** date and time is a lock the parent can
  switch off.
- Next to every setting the parent sees one of a fixed set of states: saved · waiting for device · received ·
  applied · **verified** (read back from the system, with time) · failed · not supported on this Android
  version. "Verified" is shown only after a read-back that is newer than the last change.
- Managed Chrome (address lists, safe search, no incognito) is part of this section and stays, with the
  "browsers" screen that shows what each installed browser gets (D-39).
- **As built:** the camera lock is suspected not to work (the device-admin declaration lacks it; to be
  confirmed on a device, `fix-tasks.md` FT-I04); the parent app offers all
  of these on Light devices and reports "action needed on device".

## 11. Requests and grants

- From any block screen that allows it, the child can ask, with an optional reason.
- The parent gets a notification and decides: deny; approve permanently; approve temporarily (with an end time).
  For a site: this address, or the whole site.
- An approval reaches the device immediately when online (7.1) and the page or app opens by itself.
- Deciding one request decides that request only, with one exception. When an approval creates a permission
  that also opens another pending **site** request of the same child, that request is closed as approved
  together with it, and the parent is told how many were closed. Whether the new permission opens it is judged
  by the address alone, without the time rules. A denial closes nothing else, and app and market requests are
  never closed this way. **Assumed**; the owner has not been asked (section 18, point B).
- Request history is kept 90 days (D-25).
- There is one mechanism for an approval that ends: "approve temporarily". The separate "task" approval is
  removed (D-39). **As built:** a "task" approves a page with its resources for 5–240 minutes, next to the
  temporary approval.
- **As built:** after every approval the server judges all other pending requests of that child again, of
  every kind, and marks approved each one that is now allowed. A request that is blocked only by the time rules
  counts as allowed there, and time is judged before the address. So approving one request while the child is
  outside allowed hours marks all pending requests approved, app and market requests included, without
  creating any permission (`fix-tasks.md`, FT-B02).

## 12. Notifications to the parent (D-18)

Sent as push to the parent's phone and listed in the parent app:

| Event | Sent |
|---|---|
| Access request (site, app, market) | Yes |
| Enforcement failure: a setting failed to apply, a required permission was removed, a bypass was detected | Yes |
| Automatic lock after an enforcement failure (section 13) | Yes |
| A new app was installed on the device, approved or not (9.3 covers the not-approved case) | Yes |
| A Migdalor update is waiting and needs an action on the device | Yes |
| A market installation failed (9.2) | Yes (D-56) |
| Expiry stages (3.2) | Yes |
| Device silent for a day | **No push** (not chosen in D-18), and **no "has not connected" line on the device card** (D-44) |

Every alert that exists in the system is visible to the parent of that family. No alert is visible only to the
developer.

## 13. Automatic lock (D-19)

When the system detects that enforcement was broken (for example the child watched a video from a channel that
is not approved), it closes the affected area by itself: YouTube for a YouTube gap. The parent is notified, sees
what happened, and reopens it with one tap. Reopening restores exactly the permissions that were in force
before the lock. The lock and the reopening appear in the parent's alert list and in the change history (D-39).

**As built:** the lock overwrites the previous YouTube setting, is outside the history, and is visible only in
the old admin panel.

## 14. Screens

### 14.1 Child app

Pairing (once) · Set-up of the device's permissions · Home (search, tiles for browser, YouTube and allowed
apps, approved sites, time left) · Browser · Block screen with "ask" · Market · My settings (what I am allowed,
my time, my requests) · Wi-Fi (Light level, D-50) · Frozen (D-54) · Parent entry · Update · Device disconnected
(proposed, OQ-27 part ג; as built the pairing screen returns) · Subscription ended.

When Migdalor is the home screen, which Light level requires (D-45), the home screen always shows the child's
allowed apps.

The browser keeps its extras (D-39): bookmarks, find in page, text size, desktop site, translate, dark mode,
floating window. There is no "tasks" section and no scanning of an offline code (D-39).

### 14.2 Parent app

Home (a card per child: connected, level, time today, pending requests, alerts) · Child (web, YouTube, apps,
market, time, device settings, devices, activity, report level (D-49), change history with compare and restore,
freeze and release) · Requests · Alerts · Devices and pairing · Account (parents, up to 4 (D-43); expiry;
notifications; close the account).

The parent can find a site to open for a child by address or by search, choose which sections the child's home
screen shows, and ask a device to install a waiting Migdalor update.

Extras that stay (D-39): the permission simulator ("what would the child get on this site now, and why"); the
protection self-test the parent starts from afar; the change history with compare and restore, kept 90 days
(D-52). Removed (D-39): the offline code, a QR that carries settings to a device with no internet; D-32 makes
it unnecessary.

### 14.3 Developer console

Accounts (search, filter by status and expiry; create; approve an expiry date; extend; suspend; delete) ·
Account (parents, children and devices by name and number, quotas, expiry; suspend or delete a single child,
D-53) · Global domain catalog · Global market stock · System (app versions in the field, errors and diagnostic
traces with addresses removed, health checks, search provider key) · Developers: list, invite, remove (D-56) ·
DevLoop tasks.

The console never shows addresses, history, requests or permissions of a family (D-27).

There is no embedded phone preview (D-39). **As built:** an Appetize panel, configured with an empty key.

## 15. Data and privacy (D-20, D-25, D-26, D-27, D-28)

This section is the source for both the code and `privacy.html`.

| Data | Kept | Seen by |
|---|---|---|
| Visited addresses, blocks, answered requests | 90 days | Parents of the account |
| Daily time summaries without addresses (device, per app, per site if the parent chose full reports) | 1 year | Parents |
| Installed-app list, per-app time, device settings state, enforcement reports | While the device is paired | Parents |
| Change history of permissions | 90 days (D-52; as built: last 100 versions per child, with no time limit) | Parents |
| Search text sent to the external provider | Not stored by Migdalor beyond the 90-day log | Parents; the provider receives the text |
| Diagnostic traces | The newest 30 in total, over all devices of all accounts, and no single device can push out another device's newest trace (**Assumed**, section 18, point C); addresses removed before the developer sees them | Developer |
| Error log | Not set yet (section 18, point C) | Developer |
| Names of parents, children, devices; counts; versions; connection state | While the account exists | Developer and parents |
| Client IP on failed pairing attempts | Rate-limit window only (D-56) | Nobody |

- **As built, traces:** the server keeps the newest 30 uploads of all devices together, with no share per
  device, so one device that uploads 30 times removes every other device's traces (`fix-tasks.md`, FT-B09).
  **As built, error log:** one file that grows with no limit until the developer clears it by hand.
- A daily job erases what is past its time. It runs on a real schedule (cron on the server), not by chance on
  requests.
- Deleted children and closed accounts: erased after 30 days (3.3).
- The parent chooses a report level per child: full (every address), summary (per site and day), or off (D-49).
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
  verified (D-56).
- What was verified so far (D-48): the owner tried Migdalor on one device, a media player ("נגן"), and found it
  unstable: it sometimes blocked and sometimes did not, and Device Owner was lost unexpectedly. The model and
  the Android version are not known yet (OQ-20, still open for that part). So no row of the matrix counts as
  verified, and the instability he met is reproduced on a device before anything else is called stable
  (`fix-tasks.md`, group I).
- Automated tests cover the parent API and the console API over HTTP, not only the device API, and they stop
  the deploy when they fail (slice B in `slices.md`).

## 17. Repository rules (`.claude/docs/app-rules.md`)

| # | Rule | Answer |
|---|---|---|
| 1 | `app.json`, gate, restricted | `gate: true` stays. `restricted` is not switched on (D-37): it may lock out the owner's family. |
| 2 | Platform sign-in with disconnect | Developer and parents sign in through the platform only (D-33, D-57). The owner decided there is no password fallback, so Migdalor has no "disconnected" mode. This departs from the rule's "with disconnect"; control is told. |
| 3 | Independence | Own users, database, cookies; no `require` outside the folder; no back link. Holds today. |
| 4 | DevLoop | Slice A in `slices.md`. First in the order of work (D-37). |
| 5 | Request, error and action logs; health checks | In the console's System screen, after the old panel's health page moves there. |
| 6 | Users and permissions | Console: developers. Parent app: parents of the account. |
| 7 | `dev/open-items.json` | Created by slice A; filled from `fix-tasks.md`. |
| 8 | MBE cloud | Not needed. Nothing is stored there. |
| 9 | Data under `data/`, excluded, blocked | Whole `data/` excluded in `deploy.yml` except `.htaccess` (slice A). |
| 10 | Tests stop the deploy | Slice B. First in the order of work (D-37). |
| 11 | Every login-free URL in `public` | Holds today; the removed `register` and `login` device actions leave the list. |
| 12 | Hebrew, RTL, phone first | All three interfaces. |

## 18. Open questions

All are in `open-questions.md` in Hebrew with an example, a recommendation and a default. Eleven more (Q1 to
Q11) are still only in `fix-tasks.md` section 5.1 and will be moved there.

| OQ | Still open | Default |
|---|---|---|
| 12 (part) | Does Migdalor ask a new sign-up for an e-mail verification of its own | Yes |
| 20 (part) | Model and Android version of the device the owner tried, and how it was set up | Nothing counts as verified |
| 27 (part ג) | What a disconnected device shows until it is paired again | None; the screen is not built |
| 31 | Does a trial that ends go through warning and grace | Yes |
| 32 | Who invites another parent, and who may remove one | Any parent invites; any parent removes another, never the last; the developer too |
| 33 | The freeze: is the developer's suspension of a child the same freeze, and who lifts it; do phone calls and messages stay open | The same freeze, lifted only by the developer; they stay open |

Raised by `fix-tasks.md` section 4.4 and not asked yet. They have no number: the spec chat gives each one its
ש-n in `open-questions.md`. Until then this document goes by the default, marked **Assumed** where it stands.

| Point | Question | Default (Assumed) |
|---|---|---|
| A (section 5) | Does a deleted child, inside its 30 days, count toward the children quota | No; restoring is refused while the quota is full |
| B (section 11) | When an approval also opens another pending site request of the same child, is that request closed with it | Yes, site requests only, judged without the time rules |
| C (section 15) | Diagnostic traces: 30 in total, or a number per device; and how much of the error log is kept | 30 in total with a fair share per device; the error log is not specified until answered |

Answered on 2026-12-10, and now decisions:

| OQ | D | | OQ | D | | OQ | D |
|---|---|---|---|---|---|---|---|
| 02 | D-34 | | 13 | D-42 | | 23 | D-50 |
| 03 | D-35 | | 14 | D-43 | | 24 | D-51 |
| 04 | D-36 (with D-11, D-21, D-31) | | 15 | D-33 | | 25 | D-52 |
| 05 | D-37 | | 16 | D-44 | | 26 | D-53 |
| 09 | D-38 | | 17 | D-45 | | 27 (א, ב) | D-54 |
| 10 | D-39 | | 18 | D-46 | | 28 | D-55 |
| 11 | D-40 | | 19 | D-47 | | 29 | D-56 |
| 12 (quotas) | D-41 | | 20 (part) | D-48 | | 30 | D-57 |
| | | | 22 | D-49 | | | |

D-38 (OQ-09): of the original product, only what this document describes stays. D-58 to D-60 (the Windows
computer) answer no question; see section 1.

## 19. Order of work

1. Slices A and B (`slices.md`): DevLoop, and tests that stop the deploy. The owner confirmed these come first,
   without switching on `restricted` (D-37).
2. `fix-tasks.md` group A (exposure) and group B (bugs users hit).
3. Removals the owner approved (group C), each after what it still serves has moved.
4. The new model: permanent and temporary permissions, device time, immediate apply (sections 7 and 8).
5. Two official levels in the parent app (section 6); notifications, alerts and automatic lock in the parent
   app (sections 12 and 13).
6. Self-signup with trial; retention job and 30-day deletion.
7. Device verification of every row in the matrix; then the first other family.

Inside steps 2 to 5, what the owner named as bothering him today goes first (D-35): setting up a device, the
parent app, and a device whose state is unclear. The instability he met on a real device (D-48) belongs to the
same list.

Each step becomes slices with acceptance criteria after the owner approves this document.

---

## Appendix A — What exists today and where this document puts it

Source: `audit-2026-12/audit-server.md` section 1 and `audit-2026-12/audit-android.md` section 2. "Kept" means
the behaviour stays as it is today. "Open" means nothing is kept or removed until the owner answers; after the
answers of 2026-12-10 no whole row is Open. "Removed" is the target: the deletion itself is approved by the
owner one by one (D-4). The owner can strike any row.

### Developer console

| Exists today | Target | See |
|---|---|---|
| Platform sign-in and linking | Kept; it is the only way in | 4, D-57 |
| First-developer set-up with a password; password sign-in | Removed | 4, D-57 |
| Invite another developer | Kept; listing and removing developers is added | 14.3, D-56 |
| Account list and account detail, names and counters only | Kept | 14.3, D-27 |
| Create an account with its first parent | Kept | 3.1, D-56 |
| Per-account enforcement level and modules | Removed | D-12 |
| Per-account quotas, expiry date, name, note | Kept | 3.1 |
| Account status `pending` | Removed: a sign-up is active at once | D-7 |
| Suspend an account (signs parents out, disconnects every device) | Changed: devices keep enforcing, parents cannot change anything, nothing is disconnected | 3.3, D-54 |
| Extend an account by months | Kept | 3.2 |
| Add and remove a parent; invite a parent to the platform | Kept; up to 4 parents per account. Who else may invite and remove is open | 4, D-43, OQ-32 |
| Reset a parent's password | Removed with the password sign-in | 4, D-57 |
| System overview, search-provider key, run the crawler now | Kept | 14.3 |
| Embedded phone preview (no key is configured) | Removed | 14.3, D-39 |
| Not there today | New: parent self-signup with trial; close an account; suspend or delete a single child; global domain catalog; market stock; errors and traces; DevLoop | 3.1, 3.3, 14.3, D-53 |

### Parent app

| Exists today | Target | See |
|---|---|---|
| Sign-in by platform identity, with linking to a parent | Kept; it is the way in | 4, D-33 |
| Sign-in by Migdalor's own e-mail and password | Removed, after every parent is linked to the platform | 4, D-57 |
| Children list and the child sheet | Kept | 14.2 |
| Add a child, which generates a username and a password; set a new password | Changed: name only, no credentials | D-10, 5 |
| Delete a child | Changed: restorable for 30 days | D-26 |
| Pause and reactivate a child (disconnects its devices) | Changed: a freeze, with no disconnecting | 3.3, D-54, OQ-33 |
| Default (only approved / everything except), site rules, categories, content types, ad blocking | Kept | 7.2 |
| "Mode": kiosk or browser | Changed: one switch, "the child can type an address" | D-22 |
| Allowed days and hours, daily quota, for the browser only | Changed: they apply to the whole device | D-14, 8 |
| Maximum continuous session | Removed | 8, D-47 |
| Offline window (1–72 hours) and "offline content" rule | Removed | D-32 |
| Download switch (hands the file to another app) | Changed: filtered download inside Migdalor | D-29 |
| Search engine choice, own or Google | Removed: Migdalor's own search only | 7.3, D-39 |
| Home-screen sections of the child; maximum devices per child; time zone | Kept | 14.2, 5 |
| YouTube mode and the list of channels and videos, with "learn" mode | Kept | 7.4, D-39 |
| Devices: pairing code and QR, disconnect, ask for an update, cancel | Kept | 5, 16 |
| Reset today's time | Kept | 8 |
| Apps: list, default for apps, default for newly installed apps, rule per app, daily limit per app | Kept; a new app without approval follows 9.3 | 9.1, D-23 |
| Managed Chrome; "browsers" screen | Kept, at Full level | 10, D-39 |
| Market: view, release to a child, add an own app by Play link, remove | Kept | 9.2 |
| Device settings with a state per device | Kept, offered at Full level only | 10, D-15 |
| Offline code (QR that carries settings to a device) | Removed | 14.2, D-39 |
| Activity report for 7 or 30 days | Kept | 14.2 |
| Report level per child | Kept | 15, D-49 |
| Access requests for a site, an app, a market app | Kept. Changed: an approval closes with it only other site requests that the new permission opens (Assumed) | 11 |
| Push notifications, for requests only | Changed: more events | 12, D-18 |
| Simulator; protection self-test; change history with restore | Kept; the history is kept 90 days | 14.2, D-39, D-52 |
| "Task" approval | Removed: "approve temporarily" is the one mechanism | 11, D-39 |
| Find a site to open, by address or by search | Kept | 14.2 |
| After release: delete all children | Kept | 3.2 |
| Not there today | New: alerts and the automatic lock, with reopening; enforcement level shown per device; one-time time bonus; close the account; a parent invites another parent | 12, 13, 6, 8, 3.3, 4 |

### Child app

| Exists today | Target | See |
|---|---|---|
| Pairing by a one-time code | Kept; the only way in | 5, D-10 |
| Sign-in by username and password; registration call on the server | Removed | D-10 |
| Set-up gate: five permissions, all required before Migdalor opens | Changed: what is required depends on the level | 6 |
| Home screen with sections; can be the phone's launcher | Kept; required at Light level. The "tasks" section goes with the "task" approval | 14.1, D-45, D-39 |
| Browser enforcement, checked on the device and confirmed by the server | Kept | 7.2 |
| Address bar, by "mode" | Changed | D-22 |
| Hours, daily quota and session rule, inside the browser only | Changed: device time. The session rule is removed | D-14, D-47, 8 |
| YouTube filtering inside the browser | Kept | 7.4 |
| Search | Kept | 7.3 |
| Request access to a blocked site | Kept | 11 |
| Parent entry inside the app | Kept; no parent session may stay on the device | 4 |
| Blocking apps: soft by accessibility, hard by Device Owner; hiding | Kept, per level | 6, 9.1 |
| Request to open a blocked app; temporary grant with a local end time | Kept | 11, 7.1 |
| Daily time per app | Kept | 8 |
| Device settings applied and read back; fixed protections at Full level | Kept | 10 |
| Managed Chrome | Kept | 10, D-39 |
| Device Owner set-up: QR after reset, or from a computer | Kept; both must work | D-16, 6 |
| Market with the automated install helper | Kept; failure handling added | D-30, D-56, 9.2 |
| Detection of an app installed outside the market window; it is blocked | Changed: the parent decides | D-23, 9.3 |
| Self-update, mandatory, silent at Full level | Kept | 16 |
| Offline rules: content rule after 3 minutes, browser closes after the window | Removed | D-32 |
| Scanning an offline code from the parent | Removed | D-39 |
| Signed release when the subscription ends | Kept | 3.2, D-17 |
| Protection self-test | Kept | 14.2, D-39 |
| Reports to the server: enforcement, installed apps, usage, update state | Kept | 10, 15 |
| Diagnostic trace upload | Kept | 15 |
| Browser extras: bookmarks, find in page, text size, desktop site, translate, dark mode, floating window | Kept | 14.1, D-39 |
| Android Settings at Light level: only some screens are guarded | Changed: blocked as a whole, with a Wi-Fi screen inside Migdalor | 9.1, D-50 |
| Date and time lock, switchable by the parent | Changed: always on at Full level | 10, D-55 |
| Not there today | New: device time; changes applied the moment the device is online; filtered downloads; the frozen state; the Wi-Fi screen | 8, 7.1, 7.2, 3.3, 9.1 |

### Old admin panel (all of it goes, D-9)

| Exists today | Target | See |
|---|---|---|
| Approve, suspend, activate, delete any child; disconnect a device; reset a quota | Removed here. Suspending and deleting a single child are rebuilt in the developer console; the rest is not | D-9, D-53, 3.3 |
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
| Legacy per-child expiry | Removed | 3.2, D-42 |
