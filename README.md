# talknook

**A small, fast, self-hosted community forum - tuned for Termux and low-resource hosting.**

`talknook` is a fork of [talkroot](https://github.com/thisisforlearn/talkroot/tree/ab4e6beccf465e9d5bc75292c952ffdcd5041a055222e486c77ce75ae36063cf) (commit `ab4e6beccf465e9d5bc75292c952ffdcd5041a055222e486c77ce75ae36063cf`), optimized for self-hosting on Termux. It keeps the same website look and feel, while making install/run simple on Android/Termux with SQLite by default.

**Author: Vaibhav (legal name)**  
GitHub: <https://github.com/thisisforlearn> · Hugging Face: <https://huggingface.co/neko-i-am-a-cat> · GitLab: <https://gitlab.com/neko-meow>

---

## License

GNU GENERAL PUBLIC LICENSE  
Version 3, 29 June 2007

Copyright © 2026 Vaibhav (talknook)

Full license: <https://www.gnu.org/licenses/gpl-3.0.en.html> (a copy is included in `LICENSE`).

---

## What talknook is

- **Same feel:** Reddit-style community discussions, same UI/layout/CSS/JS feel as the original talkroot.
- **Self-host first:** SQLite default, no Composer/framework, one PHP app.
- **Termux optimized:** one-liner install + run, rerun reuses data, `talknook` command to start again.
- **Safe defaults:** prepared statements, CSRF tokens, hashed passwords, session hardening, output escaping.

### Included features

- Accounts: register/login/logout, password change, profiles, karma, sessions.
- Communities: create, join/leave, moderator roles.
- Posts: text, link/video, uploaded images or external image links.
- Comments: nested replies with safe plain-text formatting.
- Votes: up/down on posts and comments.
- Sorting/search: hot, new, top, search, saved, hidden.
- Inbox/moderation/admin: messages, notifications, reports, moderation queue, admin panel.

---

## Termux: one copy-paste command

### GitHub one-liner

```bash
curl -fsSL https://raw.githubusercontent.com/thisisforlearn/talknook/main/termux-install.sh | bash
```

### GitLab one-liner

```bash
curl -fsSL https://gitlab.com/neko-meow/talknook/-/raw/main/termux-install.sh | TALKNOOK_REPO_URL=https://gitlab.com/neko-meow/talknook.git bash
```

### What the one-liner does

1. Installs Termux packages: `php`, `git`, `curl`, `sqlite`.
2. Clones/updates talknook (default install dir: `$HOME/talknook`).
3. Creates `config.php` if missing (SQLite default, gitignored).
4. Initializes DB/schema idempotently (rerun reuses existing data).
5. Installs a `talknook` command in `$PREFIX/bin` and adds a shell alias fallback.
6. Starts the server.

### Start again

After install, just run:

```bash
talknook
```

Optional environment variables:

```bash
TALKNOOK_HOST=127.0.0.1 TALKNOOK_PORT=8080 talknook
TALKNOOK_HOST=0.0.0.0 TALKNOOK_PORT=8080 talknook
```

---

## Make it available on the internet (Tailscale / Cloudflare Tunnel)

talknook runs as a normal local HTTP server. You can expose it with your own tunnel/proxy.

### Localhost default (safe)

Default bind is `127.0.0.1`. This is safest on-device.

### Tailscale

- Start talknook on localhost: `talknook`
- Use Tailscale Serve/Funnel on your device to proxy to `http://127.0.0.1:8080`.
- Keep admin credentials strong and change the initial password after first login.

### Cloudflare Tunnel

- Start talknook: `TALKNOOK_HOST=127.0.0.1 TALKNOOK_PORT=8080 talknook`
- Run `cloudflared tunnel --url http://127.0.0.1:8080` (or your named tunnel config).
- Set `site_url` in `config.php` to your public HTTPS URL for correct links/cookies.

### LAN access

For LAN/Tailscale direct IP access, bind to all interfaces:

```bash
TALKNOOK_HOST=0.0.0.0 TALKNOOK_PORT=8080 talknook
```

Only do this on trusted networks; treat it as a public-facing service.

---

## Manual self-host / local development

Requirements: PHP 8.3+ with `pdo_sqlite` (SQLite) or `pdo_mysql` (MySQL).

```bash
git clone https://github.com/thisisforlearn/talknook.git
cd talknook
php scripts/init-cli.php
php -S 127.0.0.1:8080 router.php
```

Open `http://127.0.0.1:8080`.

For GitLab clone:

```bash
git clone https://gitlab.com/neko-meow/talknook.git
```

---

## Configuration

- `config.php` is generated locally and is **gitignored**.
- Default DB is SQLite at `data/talknook.sqlite`.
- MySQL is still supported (useful for hosted panels/InfinityFree-style setups).
- Change the admin password immediately after first login (`/settings`).

---

## Official places where the code is available

the official places where the code is avible is at this:

1. github-https://github.com/thisisforlearn/talknook
2. gitlab-https://gitlab.com/neko-meow/talknook [note the most update one will be GitHub]
3. email requaest at the following email (sorted by property)

a. nekomeowpurr@proton.me  
b. nekosite@proton.me (backup)

## Commit rules

" the code can be committed by using the official project link that are in this readme:

through:

1. GitHub.com
2. by e-mail

priority (are given)

a. nekomeowpurr@proton.me  
b. nekosite@proton.me (backup)

 and if u want to give some suggestion for the project then u can email by suggestion"

All commits are attributed to **Vaibhav** / GitHub profile <https://github.com/thisisforlearn>.

---

## Project layout

```text
index.php               single PHP entry point
router.php              PHP built-in server router
install.php             web installer (MySQL/SQLite)
termux-install.sh       Termux one-liner installer/runner
scripts/init-cli.php    CLI initializer (creates config + DB + admin seed)
src/                    bootstrap, database, auth, store, router logic
views/                  server-rendered templates
assets/css|js           hand-written stylesheet and tiny JS enhancer
schema/                 MySQL and SQLite schemas
data/                   SQLite DB (gitignored)
uploads/ cache/ sessions/ runtime dirs (gitignored)
docs/                   research and notes
tests/                  smoke checks
QUALITY_PLAN.md         quality plan and audit record
```

---

## Smoke test

```powershell
powershell -ExecutionPolicy Bypass -File tests\smoke.ps1
```

---

## Contact

Questions and code requests: <nekomeowpurr@proton.me> (backup: <nekosite@proton.me>).  
Suggestions: same address, subject starting `suggestion:`.
