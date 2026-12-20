# Conventions

- PHP 7.4 syntax: no enums, readonly or constructor promotion. WordPress 6.0 minimum, abilities need 6.9.
- Namespace `BuildWeb\Audit`, prefix `bwa_`, text domain `buildweb-audit`.
- A new check is one class in `src/Checks/{Domain}/` extending `AbstractCheck`, `PageCheck`, `WocCheck` or `FormCheck`. Nothing else to wire.
- A check never writes. "Could not tell" is `skip()`, never an issue.
- A bounded fix is a `Strategy` in `src/Fixes/`, listed in `Fixes::BUILT_IN`, with a complete undo snapshot.
- Never add: eval, drop-ins, mu-plugins, telemetry, or any API path that approves a fix.
- Test with `tests/run.php` against a throwaway site.
- Admin screens are React in `ui/`, built to `build/` (`npm run build`). Classic JSX runtime for WordPress 6.0. `Admin\Data` carries approval nonces: never expose it over REST.
