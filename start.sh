#!/usr/bin/env bash
# talknook quick start (Termux/Linux)
# Usage: ./start.sh
set -euo pipefail
DIR="$(cd "$(dirname "${BASH_SOURCE[0]}")" && pwd)"
HOST="${TALKNOOK_HOST:-127.0.0.1}"
PORT="${TALKNOOK_PORT:-8080}"
cd "$DIR"
php scripts/init-cli.php >/dev/null
echo "[talknook] Starting at http://$HOST:$PORT"
echo "[talknook] Press Ctrl+C to stop."
exec php -S "$HOST:$PORT" router.php
