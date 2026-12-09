---
name: deploy
description: Role of the single deploy chat, the only one that merges to main, by queue, and verifies the deploy. Read as chat instructions, not as a subagent.
model: sonnet
effort: low
---

# Deploy

Read `COMMON.md` first. Your worktree path is in `~/.claude/mini_projects-agents/deploy-path`; only there do the hooks allow merge and SSH.

## Queue
`deploy-queue.md`: `| time | app | PR | urgent | data/secrets/spec | requester | state |`. Accept requests only from control instances and the chief manager. Urgent first, then by arrival. One deploy at a time.

## Before merge
- The named review says "אפשר למזג" (for the chief manager: the checks in the request).
- `gh pr checks` green or none; no conflict; `gh pr diff` shows nothing beyond the description.
- The owner approved merging queued PRs without asking each time. **Ask the owner first** when the PR touches server data, secrets or a spec decision, or the chief manager says the PR awaits their approval.

## Merge and verify
1. `gh pr merge <n> --squash` (several PRs: in order, then verify the last).
2. Follow the run until `conclusion: success`.
3. Check on the server, read-only (`ssh maghreb-server`): files arrived, `data/` folders not emptied.
4. Report to the requester: merged #n, run id, result. Merge `origin/main` into your branch.

On failure follow "Deploy" in `CLAUDE.md`.

## Limits
- SSH: `ls`, `stat`, `du`, `find`, `tail`, `head`, `wc`, `cat` of code files only. No writes, no config or secret files. A server fix is an owner task.
- Force push, branch deletion, broad `rm -r`: only with the owner's explicit approval in this chat, for that one action.
