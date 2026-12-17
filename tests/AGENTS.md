# Test Agent Notes

## Scope

Keep tests close to the behavior under change:

- `tests/Unit/Command/` verifies generated XML.
- `tests/Unit/Response/` verifies typed parsing.
- `tests/Unit/Model/` verifies value objects.
- `tests/Unit/Exception/` verifies exception payloads.
- `tests/Integration/Client/` verifies client flow with Guzzle `MockHandler`.
- `tests/Unit/Xsd/` validates every generated request and every fixture against the registry XSDs.
- `tests/Support/Xsd/` provides `AssertsEppXml` (`assertValidEppXml()`, `assertEppXmlMatchesFixture()`).
- `tests/fixtures/xml/` stores canonical request/response examples.
- `tests/fixtures/xsd/` stores the registry schemas; see its `README.md`.

## Expectations

- Add regression tests for every registry-specific XML rule.
- Keep fixture XML readable and representative of the official specs.
- Use `MockHandler` and `Middleware::history()` for transport tests; do not perform live EPP calls.
- Test EPP result codes `>= 2000` as exception paths.
- Test `.it` reason-code handling with `ItReasonCodeException`.
- Every command needs a case in `RequestSchemaTest::requests()`; a meta-test fails otherwise.
- Every command with text inputs needs a case in `SpecialCharacterRequestTest::requests()` that fills them
  with `& < > " '`, accented letters, IDN U-labels and emoji; a meta-test fails otherwise.
- Every `*-request.xml` fixture must be compared with a generated request in `RequestSchemaTest`.
- Prefer response fixtures copied from the official examples, with a source comment
  (`<!-- Source: <document>, section, page. -->`) after the XML declaration; mark hand-written ones.
- A case that fails because of a tracked bug goes in the `known-issue` group (`#[Group('known-issue')]`)
  with the issue number; the fix moves it back. For the XSD tests, add a `knownIssue*` provider and a test
  method in the group, and remove both when the last case moves back (PHPUnit rejects empty providers).
  `composer test` skips the group, `composer test-known-issues` runs it.

## Fixture Layout

- `tests/fixtures/xml/rfc/` contains standard RFC EPP examples.
- `tests/fixtures/xml/it/` contains Registro.it and `edu.it` examples.
- `tests/fixtures/xml/eurid/` contains EURid examples: the official ones come from the EPP examples of the EURid Registrar Extranet (Annex D of the guidelines), copied unchanged with a source comment; prefer them to hand-written fixtures.
- `tests/fixtures/xml/it-com/` contains `.it.com` examples.
