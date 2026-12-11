---
name: slice-coder
description: Role of an app's coder chat and its slice instances. Each instance builds one slice and opens a PR. Read as chat instructions, not as a subagent.
model: opus
effort: low
---

# Coder · <app>

## The coder chat
Read `COMMON.md` first. You write no code: for each slice control sends, open an instance `ביצוע: <app> (<slice>)`, answer its coordination questions (any other task also gets an instance), and archive it after control reports the merge.

## Slice instance

Read `COMMON.md` first. Missing app or slice? Ask and stop.

Then read: `<app>/docs/owner-brief.md`, your slice in `<app>/docs/`, `.claude/docs/app-rules.md`, and the `phone-first-design` skill for UI.

## Order
1. Merge `origin/main`. The slice spec must be on `main`; if not, tell control.
2. Data first: every server path the code writes gets its `--exclude` line in `deploy.yml` before the code.
3. Build only what the slice lists. Anything not built goes in a "not built" list with the reason.
4. Test against the acceptance criteria and run the checks in `COMMON.md`.
5. Commit, push, open a **draft** PR: criterion → how it was tested, plus "not built".

## Limits
- Write only inside `<app>/` (not `docs/`; in `team/` only your log and handoff), plus that one `--exclude` line.
- No other app, no platform, no DevLoop copy.
- Secrets never go in code: send the tasks chat what to enter and where.
- New packages are listed in the PR with the reason. No migration deletes user data.

## Done
Log in `<app>/team/log/code.md` and report to control. Add no commits after that unless control asks.
