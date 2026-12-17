# XML schemas for tests

These schemas validate the EPP messages that the tests generate or load as fixtures
(`tests/Support/Xsd/AssertsEppXml.php`). They are used only by the test suite and are
excluded from the Composer package archive (`.gitattributes`).

Each directory is one profile with a root schema that imports all the others, as listed in
`tests/Support/Xsd/EppSchema.php`.

## `rfc/` — generic EPP and .it.com

Root schema: `all.xsd` (written for this project).

| File | Specification | Source |
|---|---|---|
| `epp-1.0.xsd`, `eppcom-1.0.xsd` | RFC 5730 | IANA XML registry |
| `domain-1.0.xsd` | RFC 5731 | IANA XML registry |
| `host-1.0.xsd` | RFC 5732 | IANA XML registry |
| `contact-1.0.xsd` | RFC 5733 | IANA XML registry |
| `secDNS-1.1.xsd` | RFC 5910 | IANA XML registry |
| `rgp-1.0.xsd` | RFC 3915 | IANA XML registry |
| `fee-1.0.xsd` | RFC 8748 | IANA XML registry (`schema/epp/fee-1.0.xsd`) |
| `loginSec-1.0.xsd` | RFC 8807 | IANA XML registry (`schema/epp/loginSec-1.0.xsd`) |
| `launch-1.0.xsd` | RFC 8334 | IANA XML registry |
| `mark-1.0.xsd`, `signedMark-1.0.xsd` | RFC 7848 (imported by `launch-1.0.xsd`) | IANA XML registry |
| `xmldsig-core-schema.xsd` | XML Signature (imported by `signedMark-1.0.xsd`) | W3C |

IANA URL: `https://www.iana.org/assignments/xml-registry/schema/<file>`. The RFC schemas are
code components of IETF documents, available under the BSD License described in the IETF
Trust Legal Provisions; the W3C schema is under the W3C Software License stated in the file.

## `it/` — Registro.it (`.it`, `edu.it`)

Root schema: `all.xsd` (written for this project). All other files are the schemas that
Registro.it provides to its registrars for the Synchronous Technical Guidelines v4.0, copied
unchanged: `epp-1.0`, `eppcom-1.0`, `domain-1.0`, `host-1.0`, `contact-1.0`, `secDNS-1.1`,
`rgp-1.0`, `extepp-2.0`, `extcon-1.0`, `extdom-2.0`, `extsecDNS-1.0`, and the wrappers
`domain-itnic.xsd` and `rgp-itnic.xsd`. The `gov.it` schemas (`extgovcon`, `extgovdom`) are
not included because the client does not support `gov.it`.

## `eu/` — EURid (`.eu`)

Root schema: `global.xsd` (provided by EURid). All files are the schema package from the
EURid Registrar Extranet (Library – Technical – XML), matching the Registration Guidelines
Part 2 of June 2026, copied unchanged.

The Registro.it and EURid schemas are not publicly downloadable: they are distributed to
accredited registrars and are kept here only to test this client.

## Updating

1. Replace the files with the new version, unchanged, and update this README.
2. Update the root schema if namespaces were added or removed.
3. Run `composer test`: every request and fixture is validated against the new schemas.
