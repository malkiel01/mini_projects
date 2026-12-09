# What every app must have

| # | Rule | How to check |
| --- | --- | --- |
| 1 | `app.json` with `id` = folder, `"gate": true`; in development also `"restricted": true` | `php platform/check-apps.php` |
| 2 | Login through the platform, with a disconnect option (`platform/docs/auth.md`, `sso.md`) | `"sso"` in `app.json`; own login when disconnected |
| 3 | Independent: own users, database, cookie; no `require` outside the folder; no back-to-tools link | `grep` for `require.*\.\./\.\.` and `\.\./index.html` |
| 4 | Developer account: DevLoop | listed in `devloop/apps.json` and `.devloop.json`; `php devloop/tools/sync.php --check` |
| 5 | Developer account: request, error and action logs, health checks | developer screen |
| 6 | Developer account: users and permissions (shared module when it exists) | management screen |
| 7 | Roadmap in `dev/open-items.json` | `platform/devboard.php?app=<id>` |
| 8 | MBE cloud and plugins as needed; the spec says what is stored there | via `mbe-cloud/drives` and signed requests, never `require` |
| 9 | Data only under `<app>/data/`, excluded in `deploy.yml`, blocked by `data/.htaccess` | compare every write path with `deploy.yml` |
| 10 | Tests that stop the deploy | a step in `deploy.yml` |
| 11 | Every URL opened without login is in `"public"` | walk the entry points (portal, webhook, app API) |
| 12 | Hebrew, RTL, phone first | `phone-first-design` skill |

Server: LiteSpeed, PHP 8.3, no Node.
