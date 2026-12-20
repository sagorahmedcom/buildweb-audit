#!/usr/bin/env bash
# Usage: bin/build-zip.sh [output-dir]   -> buildweb-audit.zip with a buildweb-audit/ top folder.
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
out="$(mkdir -p "${1:-$root/dist}" && cd "${1:-$root/dist}" && pwd)"
stage="$(mktemp -d)"
trap 'rm -rf "$stage"' EXIT
(cd "$root" && npm ci --no-audit --no-fund --loglevel=error && npm run build) >&2
mkdir "$stage/buildweb-audit"
cp -R "$root"/{buildweb-audit.php,uninstall.php,readme.txt,src,data,assets,build,languages} "$stage/buildweb-audit/"
rm -f "$out/buildweb-audit.zip"
(cd "$stage" && zip -qr "$out/buildweb-audit.zip" buildweb-audit -x '*.DS_Store')
echo "$out/buildweb-audit.zip"
