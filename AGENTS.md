# eppresso Agent Notes

General rules for the whole repository. Area-specific notes:

- `src/AGENTS.md`: architecture, conventions and registry rules of the code;
- `tests/AGENTS.md`: test layout, schema validation, fixtures and the `known-issue` group;
- `docs/AGENTS.md`: specification sources and writing rules for the documentation.

## Project

`eppresso` is a PHP 8.3+ EPP client SDK for standard RFC EPP plus registry-specific support for
Registro.it (`.it`, `edu.it`), EURid (`.eu`), `.it.com` and the ICANN gTLDs, distributed as the
`shellrent/eppresso` Composer package. The namespace root is `Eppresso\` (PSR-4).

Registro.it is reached over HTTPS (PSR-18, Guzzle by default); EURid, `.it.com` and the gTLD
registries over TCP/TLS (RFC 5734, `TlsStreamTransport`). The repository is public on GitHub
(`shellrent/eppresso`); the documentation site is published at https://eppresso.shellrent.dev.
Open work and known limitations are GitHub issues.

The official registry specifications are the source of truth for registry behavior; the
versions to follow are listed in `docs/AGENTS.md`. Do not commit the PDFs.

Issues, pull requests, code, comments, documentation and every repository file are in English.

## Engineering Rules

- Use modern PHP 8.3+ features when they make the code clearer: typed constants, constructor
  property promotion, readonly DTOs/classes, enums, match expressions, named arguments, and
  explicit nullable types.
- Keep the package dependency-light; prefer PHP standard extensions and existing project helpers.
- Preserve typed DTOs and typed response objects. Do not return `stdClass` or raw arrays from
  public response APIs.
- Use immutable DTOs for commands with many inputs or conditional fields.
- Use namespace constants from `Eppresso\Xml\Namespace`; do not hardcode namespace URIs inside
  command or parser logic.
- HTTP status codes never throw: requests go through PSR-18 `sendRequest()` and the default Guzzle client keeps `http_errors => false`; EPP application errors are parsed from XML result codes.
- Public methods document relevant `@throws`.
- Maintain PHPStan level 9 and PSR-12 compatibility.

## Error Handling

- HTTP or transport failures throw `EppConnectionException`.
- EPP XML responses with result code `>= 2000` throw `EppCommandException` or a
  registry-specific subclass.
- Registro.it responses with `extepp:reasonCode` throw `ItReasonCodeException`.
- Always preserve result code, message, reason, `clTRID`, and `svTRID` where available.

## Documentation and Changelog

Every pull request that changes public behavior updates `README.md` or `docs/` and
`CHANGELOG.md` in the same pull request. Prefer updating the existing root files (`README.md`,
`CHANGELOG.md`, `CONTRIBUTING.md`, `SECURITY.md`) over adding new root Markdown files.

## Verification

Run these before handing off changes when dependencies are installed:

```bash
composer cs-check
composer analyse
composer test
composer docs-check
```

Keep `composer test` free of PHPUnit runner warnings so CI can rely on its exit code. GitHub
Actions (`.github/workflows/ci.yml`) runs the same checks on PHP 8.3, 8.4 and 8.5; see
`CONTRIBUTING.md`. When the documentation changes, also run `npm run docs:build`: the site fails
on dead links.
