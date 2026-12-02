#!/usr/bin/env bash
# talknook Termux installer + runner
# Author: Vaibhav (legal name) - https://github.com/thisisforlearn
# License: GPL-3.0
#
# One-liner (GitHub):
#   curl -fsSL https://raw.githubusercontent.com/thisisforlearn/talknook/main/termux-install.sh | bash
# One-liner (GitLab):
#   curl -fsSL https://gitlab.com/neko-meow/talknook/-/raw/main/termux-install.sh | TALKNOOK_REPO_URL=https://gitlab.com/neko-meow/talknook.git bash
#
# Re-run safe: reuses existing data/config. Installs `talknook` command for easy restart.

set -euo pipefail

TALKNOOK_REPO_URL="${TALKNOOK_REPO_URL:-https://github.com/thisisforlearn/talknook.git}"
TALKNOOK_DIR="${TALKNOOK_DIR:-$HOME/talknook}"
TALKNOOK_HOST="${TALKNOOK_HOST:-127.0.0.1}"
TALKNOOK_PORT="${TALKNOOK_PORT:-8080}"
TALKNOOK_BRANCH="${TALKNOOK_BRANCH:-main}"

info() { printf '\033[1;36m[talknook]\033[0m %s\n' "$*"; }
ok()   { printf '\033[1;32m[talknook]\033[0m %s\n' "$*"; }
warn() { printf '\033[1;33m[talknook]\033[0m %s\n' "$*"; }
err()  { printf '\033[1;31m[talknook]\033[0m %s\n' "$*" >&2; }

progress() {
  local step="$1" total="$2" label="$3"
  local pct=$((step * 100 / total))
  local filled=$((pct / 5))
  local empty=$((20 - filled))
  local bar=""
  for ((i=0; i<filled; i++)); do bar+="#"; done
  for ((i=0; i<empty; i++)); do bar+="-"; done
  printf '\r\033[1;36m[talknook]\033[0m [%s] %3d%% %s' "$bar" "$pct" "$label"
  if [ "$step" -eq "$total" ]; then printf '\n'; fi
}

TOTAL=7
STEP=0
step() { STEP=$((STEP+1)); progress "$STEP" "$TOTAL" "$1"; }

is_termux() { [ -n "${PREFIX:-}" ] && [ -d "/data/data/com.termux/files/usr" ]; }

step "Checking environment"
if is_termux; then
  PKG_CMD="pkg"
  BIN_DIR="$PREFIX/bin"
else
  PKG_CMD=""
  BIN_DIR="$HOME/.local/bin"
  mkdir -p "$BIN_DIR"
fi

step "Installing packages"
if is_termux; then
  pkg update -y >/dev/null 2>&1 || warn "pkg update had warnings; continuing"
  pkg install -y php git curl sqlite >/dev/null 2>&1 || {
    err "Package install failed. Run: pkg install php git curl sqlite"
    exit 1
  }
else
  for cmd in php git curl; do
    command -v "$cmd" >/dev/null 2>&1 || { err "Missing required command: $cmd"; exit 1; }
  done
fi

step "Cloning/updating talknook"
if [ -d "$TALKNOOK_DIR/.git" ]; then
  info "Existing install found at $TALKNOOK_DIR; updating code (data preserved)."
  git -C "$TALKNOOK_DIR" remote set-url origin "$TALKNOOK_REPO_URL" >/dev/null 2>&1 || true
  git -C "$TALKNOOK_DIR" fetch --depth 1 origin "$TALKNOOK_BRANCH" >/dev/null 2>&1 || warn "Could not fetch updates; using local copy."
  git -C "$TALKNOOK_DIR" reset --hard "origin/$TALKNOOK_BRANCH" >/dev/null 2>&1 || warn "Could not fast-update; using local copy."
else
  git clone --depth 1 --branch "$TALKNOOK_BRANCH" "$TALKNOOK_REPO_URL" "$TALKNOOK_DIR" >/dev/null 2>&1
fi

step "Preparing data directories"
mkdir -p "$TALKNOOK_DIR/data" "$TALKNOOK_DIR/cache" "$TALKNOOK_DIR/sessions" "$TALKNOOK_DIR/uploads" "$TALKNOOK_DIR/tests/tmp"
chmod 775 "$TALKNOOK_DIR/data" "$TALKNOOK_DIR/cache" "$TALKNOOK_DIR/sessions" "$TALKNOOK_DIR/uploads" "$TALKNOOK_DIR/tests/tmp" 2>/dev/null || true

step "Initializing database/config"
TALKNOOK_HOST="$TALKNOOK_HOST" TALKNOOK_PORT="$TALKNOOK_PORT" php "$TALKNOOK_DIR/scripts/init-cli.php"

step "Installing talknook command"
LAUNCHER="$BIN_DIR/talknook"
cat > "$LAUNCHER" <<'LAUNCH'
#!/usr/bin/env bash
set -euo pipefail
TALKNOOK_DIR="${TALKNOOK_DIR:-$HOME/talknook}"
TALKNOOK_HOST="${TALKNOOK_HOST:-127.0.0.1}"
TALKNOOK_PORT="${TALKNOOK_PORT:-8080}"
if [ ! -d "$TALKNOOK_DIR" ]; then
  echo "[talknook] Install dir not found: $TALKNOOK_DIR" >&2
  echo "[talknook] Run the Termux install one-liner from README first." >&2
  exit 1
fi
cd "$TALKNOOK_DIR"
TALKNOOK_HOST="$TALKNOOK_HOST" TALKNOOK_PORT="$TALKNOOK_PORT" php scripts/init-cli.php >/dev/null
echo "[talknook] Starting at http://$TALKNOOK_HOST:$TALKNOOK_PORT"
echo "[talknook] Press Ctrl+C to stop."
exec php -S "$TALKNOOK_HOST:$TALKNOOK_PORT" router.php
LAUNCH
chmod +x "$LAUNCHER"

add_alias() {
  local rc="$1"
  [ -f "$rc" ] || touch "$rc"
  if ! grep -q 'alias talknook=' "$rc" 2>/dev/null; then
    printf '\n# talknook\nalias talknook="%s"\n' "$LAUNCHER" >> "$rc"
  fi
}
add_alias "$HOME/.bashrc"
add_alias "$HOME/.profile"
[ -f "$HOME/.zshrc" ] && add_alias "$HOME/.zshrc"

step "Starting talknook"
ok "Installed. Start again anytime by typing: talknook"
ok "Data is preserved in: $TALKNOOK_DIR/data"
ok "URL: http://$TALKNOOK_HOST:$TALKNOOK_PORT"
if [ "$TALKNOOK_HOST" = "127.0.0.1" ]; then
  warn "Bound to localhost. For LAN/Tailscale/Cloudflare Tunnel, restart with: TALKNOOK_HOST=0.0.0.0 talknook"
fi
cd "$TALKNOOK_DIR"
exec php -S "$TALKNOOK_HOST:$TALKNOOK_PORT" router.php
