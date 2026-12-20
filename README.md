# BuildWeb Audit

WordPress site audit with approve-then-fix for AI agents. User-facing notes: [readme.txt](readme.txt).

## Develop

    BWA_WP=/path/to/throwaway/wordpress php tests/run.php   # plugin symlinked into wp-content/plugins
    composer install && vendor/bin/phpcs

## Release

1. Bump `Version` and `BWA_VERSION` in `buildweb-audit.php` and `Stable tag` in `readme.txt`.
2. `git tag v1.2.0 && git push --tags`. The release workflow attaches `buildweb-audit.zip`.
3. For wordpress.org only: `bin/build-wporg.sh` (removes the updater, rewrites `Update URI`).

## Agent use

Abilities `buildweb-audit/*`: `run-audit`, `get-findings`, `get-finding`, `request-approval`, then the owner approves in wp-admin, then `get-approval-status` and `apply-fix`.

## Build

The admin screens are React (`ui/`). After a fresh clone run `npm ci && npm run build`; release zips already include the built files.
