# talknook research notes

**Author:** Vaibhav (legal name) - <https://github.com/thisisforlearn>  
**Scope:** Base talkroot constraints + Termux self-hosting adaptations for talknook.

## 1. Base: talkroot (InfinityFree-friendly)

talknook is based on talkroot commit `ab4e6beccf465e9d5bc75292c952ffdcd5041a055222e486c77ce75ae36063cf`. The base design choices remain valuable for Termux because both environments benefit from low overhead:

- **Single PHP app, no framework/Composer** - low RAM/CPU, simple deployment.
- **SQLite/MySQL dual support** - SQLite is ideal for single-node self-hosting; MySQL remains for hosted panels.
- **PHP built-in server router** (`router.php`) - no Apache/Nginx required.
- **Prepared statements, CSRF, password hashing, session hardening** - baseline security preserved.
- **No cron/polling/background workers** - request-driven design fits constrained environments.

## 2. Termux self-hosting constraints

Termux runs on Android userspace. Practical constraints:

| Constraint | Impact | talknook response |
|---|---|---|
| No systemd by default | Services don't auto-start like Linux servers | Foreground `php -S` server; `talknook` command for easy restart; user can use Termux:Boot if desired |
| Package management via `pkg`/`apt` | Dependencies must be installable from Termux repos | One-liner installs `php git curl sqlite` |
| File paths under `$PREFIX`/`$HOME` | Hardcoded Linux paths break | Use `$HOME/talknook` default, `$PREFIX/bin` for launcher, env overrides |
| Process killed when app/swipe closes (depends on settings) | Server may stop | Document restart via `talknook`; keep data in persistent `data/` |
| SQLite preferred for single-user/small community | MySQL/MariaDB adds service overhead on phone | SQLite default; MySQL remains supported |
| Network exposure | Phones move networks; public exposure needs tunnel | Default localhost bind; document Tailscale Serve/Funnel and Cloudflare Tunnel; allow `TALKNOOK_HOST=0.0.0.0` |

## 3. One-liner design

Two one-liners are provided (same script, different raw URL/repo env):

- **GitHub:** `curl -fsSL https://raw.githubusercontent.com/thisisforlearn/talknook/main/termux-install.sh | bash`
- **GitLab:** `curl -fsSL https://gitlab.com/neko-meow/talknook/-/raw/main/termux-install.sh | TALKNOOK_REPO_URL=https://gitlab.com/neko-meow/talknook.git bash`

Properties:
- Idempotent: rerun updates code, preserves `config.php` and `data/`.
- Installs launcher: `$PREFIX/bin/talknook` (Termux) or `$HOME/.local/bin/talknook`.
- Adds alias fallback in `.bashrc`/`.profile`/`.zshrc`.
- Initializes DB via `php scripts/init-cli.php`.

## 4. Security notes

- Do not commit `config.php`, `data/*.sqlite`, sessions, uploads, or secrets.
- Default bind `127.0.0.1`; expose only intentionally via tunnel/LAN.
- Change generated/initial admin password immediately after first login.
- Tailscale/Cloudflare tunnels should be configured by the user; talknook only documents integration points.

## 5. Verification

- PHP lint: all project PHP files pass `php -l`.
- Boot smoke: without config, app returns controlled install-needed response (503), not a fatal crash.
- Full SQLite runtime smoke requires `pdo_sqlite`; include/retain smoke scripts for environments where it is available.
