# talknook Quality Plan

**Project:** talknook (Termux/self-host optimized fork of talkroot commit `ab4e6beccf465e9d5bc75292c952ffdcd5041a055222e486c77ce75ae36063cf`)  
**Author:** Vaibhav (legal name) - <https://github.com/thisisforlearn>  
**Date:** 2026-12-02  
**License:** GPL-3.0

## 1. Goal

Deliver a self-hostable talknook that keeps the original talkroot look and feel, but is optimized for Termux: one-liner install+run, SQLite default, idempotent reruns, and a simple `talknook` restart command. The result must be clean, documented, and safe to publish.

## 2. Scope and non-goals

| In scope | Out of scope / constraints |
|---|---|
| Rebrand talkroot -> talknook (text/config/docs) while preserving UI look/feel | Redesigning UI or changing product behavior beyond self-host needs |
| Termux one-liner install+run scripts (GitHub/GitLab raw URLs) | Running background services/systemd on Termux |
| SQLite default, persistent data dir, idempotent init | Bundling secrets, API keys, or personal credentials |
| CLI initializer for non-interactive setup | Replacing the existing web installer |
| Quality checks, lint, smoke verification | Claiming full runtime SQLite test on this Windows PHP without pdo_sqlite |

## 3. Quality gates

### Correctness
- [x] PHP syntax lint passes for all PHP files.
- [x] CLI init script syntax passes.
- [x] App boots without config and returns controlled install-needed response (503) instead of crash.
- [ ] Full SQLite runtime smoke on this machine blocked by missing `pdo_sqlite`; smoke script remains for environments with SQLite.

### Security
- [x] No secrets/API keys committed; `config.php` and runtime data gitignored.
- [x] Prepared statements and CSRF/session hardening preserved from base.
- [x] Termux installer creates config with 0640 where possible; admin password generated if not provided.
- [x] No destructive commands in scripts; rerun preserves data.

### Performance / Termux constraints
- [x] SQLite default avoids external DB service.
- [x] No Composer/framework/runtime bloat added.
- [x] Idempotent init avoids repeated schema seed corruption.
- [x] Single PHP built-in server via router.php; static files served directly.

### Maintainability / release
- [x] README includes required author/license/official places/commit rules/contact blocks.
- [x] GitHub and GitLab one-liners provided separately.
- [x] Remotes configured for both target repos; user will push.
- [x] Clean git history with attribution to Vaibhav / thisisforlearn.

## 4. Implementation checklist

1. **Base import** - copy talkroot ab4e6be source, remove `.git`, initialize clean talknook repo.
2. **Branding** - replace talkroot identifiers with talknook; preserve UI layout/CSS/feel.
3. **Termux installer** - `termux-install.sh` installs packages, clones/updates, initializes, installs `talknook` command + alias, starts server.
4. **CLI init** - `scripts/init-cli.php` creates config, applies schema, seeds admin/community idempotently.
5. **Config defaults** - SQLite default, `data/talknook.sqlite`, host/port env support.
6. **Docs** - README, research, quality plan, notice/license checks.
7. **Verification** - lint all PHP, basic HTTP smoke, review gitignore/secrets.
8. **Handoff** - commit, set remotes, provide push commands and Gotify notification.

## 5. Audit notes (self-audit)

| Area | Finding | Action | Status |
|---|---|---|---|
| Branding | Blind replace changed project strings | Reviewed key files; kept intentional "fork of talkroot" reference in README | Done |
| Encoding | NOTICE copyright symbol mangled during replace | Rewrote NOTICE as UTF-8 | Done |
| Install default | Web installer defaulted to MySQL/tests tmp path | Changed to SQLite default and `data/talknook.sqlite` | Done |
| Smoke test portability | smoke.ps1 had hardcoded PHP path | Made PHP path configurable/fallback | Done |
| SQLite runtime test | Windows PHP here lacks pdo_sqlite | Recorded limitation; lint + boot smoke passed | Known limit |
| Termux launcher | Rerun must preserve data | Launcher runs idempotent init; installer uses git fetch/reset without touching gitignored data | Done |

## 6. Commands used for verification

```powershell
# Lint all PHP
Get-ChildItem D:\self-host\talknook -Recurse -Filter *.php | ForEach-Object { php -l $_.FullName }

# Basic boot smoke without config.php
Start-Process php -ArgumentList '-S','127.0.0.1:18080','router.php' -WorkingDirectory D:\self-host\talknook
curl.exe -s -o NUL -w '%{http_code}' http://127.0.0.1:18080/
```

## 7. Release checklist

- [x] No `config.php`, secrets, DB files, or runtime junk staged.
- [x] README has required author/license/official places/commit rules.
- [x] GitHub/GitLab one-liners included.
- [x] Remotes point to talknook repos.
- [ ] User pushes to GitHub and GitLab (user requested to push themselves).
