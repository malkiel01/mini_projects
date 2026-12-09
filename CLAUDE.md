# Project rules — mini_projects

## Language
- Rules, agent files, skills and messages between chats: **English**.
- Talk to the owner in **Hebrew**. Commits, PRs, app documentation and UI: Hebrew. File, folder and code identifiers: English.
- Every message **to the owner** ends with a short Hebrew summary as the last line: `> **סיכום:** …`. When a topic is expanded above, point to it by heading name.

## Deploy
- `main` is the only deploying branch. The source of truth is `branches:` in `.github/workflows/deploy.yml`, not GitHub's default branch.
- Never add a second deploying branch (both upload to the same folder and `index.html` goes to whoever deployed last). Report one if you find it.
- Cycle: branch from updated `main` → commit → push → PR → merge by the deploy chat → `conclusion: success`. A run still in progress is not success.
- `rsync` runs **without `--delete`** on purpose: the server holds runtime files that are not in the repo. A new tool that writes data on the server needs its own `--exclude` in `deploy.yml`, or the next deploy overwrites user data irreversibly.
- When a deploy fails, find the exact signature in the log first:
  - `Connection closed by <ip> port 22` + `code 255` without `Permission denied`: the server dropped the connection. Not the key, not the code. Waits between retries are 30, 90, 180 seconds.
  - `Permission denied`: authentication; check `DEPLOY_SSH_KEY`.
  - If an earlier run succeeded with the same secrets, do not touch the secrets.
  - Full table: `.claude/skills/deploy-to-cpanel/references/troubleshooting.md`.

## What no chat can do
Tell the owner exactly what to do and where:
- `workflow_dispatch`, rerun, cancel a run (403) → owner, GitHub Actions UI.
- Read or write secrets, change repo settings → owner, GitHub Settings.
- Write to the server → only through GitHub Actions. SSH: deploy chat only, read-only.

## New tool
```
<tool-name>/            English, kebab-case
  app.json              registration — without it the tool is not listed
  index.html            lang="he" dir="rtl"
  README.md             what it does, what is still undecided
  assets/css/app.css  assets/js/app.js  assets/icon.svg
```
```json
{ "id": "<tool-name>", "name": "שם בעברית", "icon": "🧰",
  "description": "משפט או שניים", "category": "daily", "entry": "index.html" }
```
- Never edit the root `index.html`; it is built from all `app.json` files.
- `id` = folder name. `category` from `platform/categories.json`. Several entry points: `links: [{label, href}]` instead of `entry`.
- `"gate": true` blocks unauthorised entry; every URL opened without login must be listed in `"public"`. `"restricted": true` closes the app to everyone until an admin approves it per app.
- Download/install fields (`install`, `apk`, `store`) and the rest: `platform/README.md`.
- Check before push: `php platform/check-apps.php` (a broken `app.json` stops the deploy).

## Every app is independent of the shell
- Platform users are never users of the inner apps. An app that needs users has its own users, database and cookie, and no `require` outside its folder.
- No "back to tools" link (`../`, `../index.html`). Its Android app opens anything outside its folder externally. Login comes through the gate (`platform/docs/auth.md`).

## One chat, one app
A chat working on one app never edits another app's code, docs or data. It tells the owner what it needs and the owner decides.

## Shared modules
DevLoop is edited only in `devloop/src`, then `php devloop/tools/sync.php`. Never edit the copy inside an app (a deploy gate fails). See `devloop/README.md` and the `devloop` skill.

## Graphify
Run it only when the owner explicitly asks. It is an aid, not a source of truth: verify against the code before changing anything. Version 0.9.113 misses functions inside IIFEs assigned to a variable, so scan those areas directly.

## Agents and security
- All app work follows `.claude/agents/COMMON.md` (structure, roles, models, flow).
- Hooks in `.claude/hooks/` block by chat folder: reading secrets (everyone); merge, server SSH, force push, branch deletion, `rm -r` outside the folder (everyone but deploy); editing rules, agents, skills, hooks and settings (everyone but the chief manager).
- Blocked? Do not work around it, not by script and not through another chat.
