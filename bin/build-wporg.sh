#!/usr/bin/env bash
# wordpress.org build: no updater, and Update URI pointing at the directory.
set -euo pipefail
root="$(cd "$(dirname "$0")/.." && pwd)"
out="$root/dist/wporg"
rm -rf "$out"
(cd "$root" && npm ci --no-audit --no-fund --loglevel=error && npm run build) >&2
mkdir -p "$out/buildweb-audit"
cp -R "$root"/{buildweb-audit.php,uninstall.php,readme.txt,src,data,assets,build,ui,languages,package.json} "$out/buildweb-audit/"
rm -rf "$out/buildweb-audit/src/Updater"
main="$out/buildweb-audit/buildweb-audit.php"
sed -e 's|^\( \* Update URI: *\).*|\1https://wordpress.org/plugins/buildweb-audit/|' \
    -e "s|^define( 'BWA_VERSION'.*|&\\
define( 'BWA_DISTRIBUTION_WPORG', true );|" "$main" > "$main.tmp"
mv "$main.tmp" "$main"
# Fail loudly: a wrong header silently stops directory updates.
grep -q 'Update URI: *https://wordpress.org/plugins/buildweb-audit/' "$main"
grep -q "BWA_DISTRIBUTION_WPORG" "$main"
test ! -e "$out/buildweb-audit/src/Updater"
(cd "$out" && zip -qr buildweb-audit.zip buildweb-audit -x '*.DS_Store')
echo "$out/buildweb-audit.zip"
