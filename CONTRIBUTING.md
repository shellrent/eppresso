# Contributing to eppresso

Thank you for your interest in contributing to eppresso!

## Getting Started

### Prerequisites

- PHP 8.3+ with `ext-dom`, `ext-libxml` and `ext-openssl`
- Composer
- Node.js 24 (`.nvmrc`), only to preview the documentation site

### Setup

```bash
git clone https://github.com/shellrent/eppresso.git
cd eppresso
composer install
```

## Running the Test Suite

```bash
# Run all tests
composer test

# Run with coverage report (requires Xdebug or PCOV)
composer test-coverage
```

### Schema validation and fixtures

`tests/Unit/Xsd/` validates the EPP XML against the official schemas in `tests/fixtures/xsd/`
(one profile per registry, see `tests/fixtures/xsd/README.md`):

- `RequestSchemaTest` builds every command, validates the request and, when a
  `*-request.xml` fixture exists, compares it with the fixture (exclusive C14N, `clTRID` and
  `xsi:schemaLocation` ignored). It fails if a command or a request fixture is not covered.
- `FixtureSchemaTest` validates every fixture in `tests/fixtures/xml/`.

When you add a command, add a case to `RequestSchemaTest::requests()`. Use
`AssertsEppXml::assertValidEppXml()` in other tests that build XML. Response fixtures should be
copied from the official examples, with a comment that names the document, section and page;
hand-written fixtures say so in a comment.

To update a schema, replace the files unchanged, update the README and the root schema
(`all.xsd` or `global.xsd`), then run the tests.

### Known issues

Tests that fail because of a bug already tracked in an issue belong to the `known-issue` group
(`#[Group('known-issue')]`), with a comment that names the issue; for the XSD tests, add a
`knownIssue*` data provider and a test method in the group (PHPUnit rejects empty providers, so
they exist only while they have cases). `composer test` and the CI exclude the group:

```bash
composer test-known-issues
```

The pull request that fixes the bug moves its cases out of the group.

## Running Static Analysis

```bash
# PHPStan level 9
composer analyse
```

## Code Style

This project follows PSR-12.

```bash
# Check style
composer cs-check

# Auto-fix style issues
composer cs-fix
```

## Run All QA Checks

```bash
composer qa
```

This runs `cs-check`, `analyse`, `test` and `docs-check` in sequence. All of them must pass before opening a pull request.

`docs-check` extracts every ```php block of `README.md` and `docs/` (`tools/extract-doc-snippets.php`) and runs PHPStan level 9 on them, so documentation examples cannot drift from the API.

## Continuous Integration

GitHub Actions (`.github/workflows/ci.yml`) runs on every pull request and on every push to `main`. Each job resolves the dependencies from `composer.json`, since `composer.lock` is not versioned, so the workflow always tests the dependencies allowed by `composer.json`.

| Job | Command | PHP | Blocking |
|---|---|---|---|
| Validate composer.json | `composer validate --strict` | 8.3 | yes |
| Code style and static analysis | `composer cs-check`, `composer analyse`, `composer docs-check` | 8.3 | yes |
| PHPUnit | `composer test` | 8.3, 8.4, 8.5 with the highest dependencies; 8.3 with the lowest | yes |
| Composer audit | `composer audit` | 8.3 | no |

`phpunit.xml` sets `failOnWarning` and `failOnRisky`, so a PHPUnit warning or a risky test fails the workflow. Each PHPUnit job uploads its JUnit report as an artifact.

`.github/workflows/pages.yml` builds the documentation site on the pull requests that change it and deploys it from `main`; `.github/workflows/release.yml` runs the CI on a version tag and creates the GitHub release (see [Releases](#releases)).

The CI images use plain PHP without PECL extensions. If your local PHP loads the `psr` extension (often installed with Phalcon), PSR-7 interfaces become internal classes without PHPDoc types and PHPStan can miss errors that CI reports. To reproduce the CI locally, run PHPStan with `PHP_INI_SCAN_DIR` pointing to a copy of your `conf.d` without that extension.

## Line Endings

All text files use LF line endings; `.gitattributes` normalizes them on commit. Configure your editor for LF and do not commit CRLF files.

## Code Conventions

- **PHP 8.3+** — use the most modern syntax available: `readonly` classes/properties, backed `enum`s, typed class constants, named arguments, match expressions, constructor property promotion
- **PSR-12** code style
- **PSR-4** autoloading, namespace root `Eppresso\`
- **Immutable DTOs** for command inputs — use `readonly` classes
- **Typed response objects** — never return `stdClass` or raw arrays
- **Enums** for all categorical constants (statuses, types, operations)
- **PHPDoc** `@throws` annotations on all public methods that can throw
- **One class per file**, each in its own dedicated file

## Project Structure

```
src/
├── Client/        EppConnection (core), AbstractEppClient, EppClient (generic), RegistroItClient, EuridClient, ItComClient; Profile/ per registry; Session/ (SessionInterface, SharedHttpSession, ConnectionSession)
├── Command/       EPP command objects: toXml() and the response they declare
│   ├── Domain/
│   ├── Contact/
│   ├── Host/
│   ├── Session/
│   ├── Eurid/     EURid-specific commands
│   ├── It/        Registro.it-specific commands
│   └── ItCom/     .it.com-specific commands
├── Concurrency/   ConcurrencyLimiterInterface, ConcurrencyLease, FileSemaphore
├── Response/      Typed responses (AbstractResponse, ResponseInterface)
├── Model/         Domain model objects (Domain, Contact, Host, etc.)
├── Enum/          Backed enums for all categorical values
├── Exception/     Exception hierarchy
├── Log/           Redactor, FileLogger (PSR-3)
├── Transport/     TransportInterface, HttpTransport, TlsStreamTransport (RFC 5734), TlsOptions
├── Xml/           XmlBuilder, XmlParser, namespace constants
│   ├── Eurid/     EuridExtensionBuilder
│   └── It/        ItExtensionBuilder
├── Session/       SessionState, SessionStoreInterface, FileSessionStore, InMemorySessionStore
└── Validator/     EduItValidator (and future registry validators)
```

## Adding Support for a New Registry

Use this checklist when adding support for a new TLD registry:

1. **Namespaces** — add a `src/Xml/Namespace/NewRegistryNamespaces.php` with all namespace URI constants
2. **Enums** — add registry-specific enums in `src/Enum/NewRegistry/`
3. **Models** — add registry-specific model classes in `src/Model/NewRegistry/`
4. **DTOs** — add command DTOs in `src/Command/Domain/Dto/NewRegistry/` and `src/Command/Contact/Dto/NewRegistry/`
5. **ExtensionBuilder** — add `src/Xml/NewRegistry/NewRegistryExtensionBuilder.php` with static methods that build the `<extension>` XML block
6. **Commands** — add command classes in `src/Command/NewRegistry/` that extend `AbstractCommand`
7. **Responses** — add typed response classes in `src/Response/NewRegistry/` that extend `AbstractResponse`, with `fromXmlParser()` factory methods; each command declares its response in `parseResponse()`
8. **Client** — add a `NewRegistryProfile` in `src/Client/Profile/` (extends `RfcProfile`: login URIs, closed-session detection, error mapping, rejected commands) and a `NewRegistryClient` in `src/Client/` that extends `AbstractEppClient` with typed methods for the supported operations
9. **Schemas** — add the registry XSDs under `tests/fixtures/xsd/new-registry/` with a root schema, a case in `tests/Support/Xsd/EppSchema.php` and a section in `tests/fixtures/xsd/README.md`
10. **Fixtures** — add XML fixtures in `tests/fixtures/xml/new-registry/`, copied from the official examples with their source, and map the directory in `FixtureSchemaTest`
11. **Tests** — add a case for every command in `RequestSchemaTest`, unit tests for responses, and integration tests using `MockHandler`
12. **Usage guide** — add `docs/XX-new-registry.md` following `06-registro-it.md`, map its client in `tools/extract-doc-snippets.php`, and add the registry to the support matrix in `README.md`

## Documentation Site

[eppresso.shellrent.dev](https://eppresso.shellrent.dev) is built with VitePress from `README.md`, `CHANGELOG.md` and the guides in `docs/`; `site/index.md` is the home page and `.vitepress/config.mjs` lists the published pages and the sidebar. Links to files that are not pages (sources, tests, `LICENSE`) are rewritten to GitHub, and any other dead link fails the build.

```bash
npm ci
npm run docs:dev     # local preview with hot reload
npm run docs:build   # what the Pages workflow builds
```

A new guide in `docs/` must be added to `ROUTES` and to the sidebar in `.vitepress/config.mjs`.

## Pull Request Guidelines

- Open an issue first for large changes, so the design can be agreed before the code
- Branch from `main`; one topic per pull request, with `Closes #<n>` in the description when it fixes an issue
- Include tests for any new or changed behaviour; registry rules need a reference to the specification (document, version, section)
- Update `README.md` or `docs/` and `CHANGELOG.md` (`Unreleased` section) in the same pull request when public behaviour changes
- Ensure `composer qa` passes before opening the pull request; the CI must be green before merging
- Write issues, pull requests, code, comments and documentation in English

## Releases

Versions follow [Semantic Versioning](https://semver.org/). To release:

1. Move the `Unreleased` entries of `CHANGELOG.md` under `## [X.Y.Z] - YYYY-MM-DD` and merge the change.
2. Tag `main` with `vX.Y.Z` and push the tag.

The release workflow runs the CI and creates the GitHub release with the notes of that version; Packagist picks up the tag automatically.

## Reporting Bugs

Open an [issue](https://github.com/shellrent/eppresso/issues/new/choose) with:
- PHP version
- Library version
- A minimal reproducible example (anonymise any credentials)
- The unexpected behaviour vs. what you expected

Report security vulnerabilities privately, as described in [SECURITY.md](SECURITY.md).
