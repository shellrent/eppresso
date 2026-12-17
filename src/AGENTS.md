# Source Agent Notes

## Architecture

- `Client/` owns transport, login/session flow, and registry-specific typed convenience methods.
- `Command/` owns XML request generation.
- `Response/` owns XML response parsing into typed objects.
- `Xml/Namespace/` is the only place for namespace URI constants.
- `Xml/*ExtensionBuilder.php` owns registry-specific extension XML.
- `Session/` holds the session state (`SessionState`: logged in, generation, last activity, cookies) and its storage behind `SessionStoreInterface` (`load`, atomic `save`, cross-process `synchronized`): `InMemorySessionStore` by default, `FileSessionStore` to share one session between processes.
- `EppConnection` owns the session flow: login always without cookies, only inside `synchronized()`; a new login and one resend when `isSessionNotOpen()` (Registro.it 2002/4015), reusing the session of another process when the stored generation is newer; activity recorded only after successes; 1500/2500–2502 close the stored session. Never nest `synchronized()` calls: `flock` is not reentrant.
- `Concurrency/` limits requests in flight across processes behind `ConcurrencyLimiterInterface` (`FileSemaphore`: N `flock` slot files, keyed by host). It is opt-in; when set, requests carry `Connection: close` so idle keep-alive connections cannot exceed the limit. Reusable for the TCP connection limits of M4.
- Cookies are applied by the client to each PSR-7 request with Guzzle's `CookieJarInterface` (`withCookieHeader()`/`extractCookies()`), so any PSR-18 `httpClient` works; never configure a cookie jar on the HTTP client.
- The transport is HTTP(S) only, through a PSR-18 client (Guzzle by default, configured with `HttpOptions`); `EppClient::execute()` returns `XmlParser`, and typed responses are built with `Response::fromXmlParser()` or the registry client wrappers.

## Command Pattern

Every EPP command implements `CommandInterface<TResponse>` and usually extends `AbstractCommand`
with `@extends AbstractCommand<TheResponse>` and a `parseResponse()` that returns it: `execute()` returns
that type, checked by PHPStan (`tests/Types/ClientReturnTypes.php`). `Hello` is not a command: its
answer is a `<greeting>`.

`AbstractCommand` generates a UUID v4 `clTRID` on construction.

Every response to a command extends `Response\AbstractResponse` (result code and message, clTRID,
svTRID, message queue, `ResponseInterface`): its constructor takes `ResponseMeta` first, built with
`ResponseMeta::fromXmlParser()`.

Every new command needs a schema validation case in `tests/Unit/Xsd/RequestSchemaTest.php` (see `tests/AGENTS.md`).

`XmlBuilder` creates the root `epp` document and a `command` element. Use `appendHello()` only for the EPP `hello` command, which is not wrapped in `command`.

## Writing Text in XML

`XmlBuilder::textElement($dom, $name, $value)` and `XmlBuilder::textElementNS($dom, $namespace, $qualifiedName, $value)`
are the only allowed ways to put text in an element. They add the value as a text node, so `& < > " '` are escaped,
and reject invalid UTF-8 and characters that XML 1.0 does not allow with an `InvalidArgumentException`.

Never pass a value to `DOMDocument::createElement()` or `createElementNS()`: PHP does not escape `&` there and
silently creates an empty element. Do not set `nodeValue` or `textContent` either. `TextElementUsageTest` scans `src/`
and fails on these calls. Attribute values set with `setAttribute()` are escaped by DOM and need no helper.

## Parser API

`XmlParser` is the shared low-level parser. Prefer these methods before writing custom XPath:

- `getResultCode()`
- `getResultMsg()`
- `isSuccess()`
- `getReason()`
- `getItReasonCode()`
- `getClTRID()`
- `getSvTRID()`
- `getResData()`
- `getResDataElement()`
- `getExtension()`
- `getXPath()`
- `getResults()` (every `<result>` with its values), `getItWrongValue()`
- `requiredText()`, `optionalText()`, `requiredDate()`, `optionalDate()`, `parseEnum()`, `fieldException()`

Response parsers never invent data. Follow the XSD: a missing optional field is `null`; a missing
mandatory field, an invalid date or an unknown enum value throws `EppParseException` built with
`fieldException()`, which carries the field, the value, the result code and the transaction IDs.
Never call `Enum::from()` on server data, and never fall back to `new \DateTimeImmutable()`.
Lists of statuses may skip unknown values, keeping the raw values where the registry needs them.

## Registry-Specific Rules

- `.it` domain nameservers must be serialized as `domain:hostAttr`; Registro.it does not support `domain:hostObj`.
- Guidelines v4.0 removed admin and tech contacts and the fax: every `.it` contact is a Registrant (`extcon:create` with `consentForPublishing` and `extcon:registrant`), and `ItContactValidator` checks the §3.1.1.1 rules in the DTO constructors. A `.it` domain references only its Registrant; `RegistroItClient::execute()` rejects the generic `DomainUpdate`.
- `.it` contact update cannot change name, org or the Registrant data: the address goes in `ItContactUpdateData::$newAddress`, sent as a `postalInfo` with only `addr`.
- `epp-deleted.nic.it` has its own client, `RegistroItDeletedClient`, with its own session; `RegistroItProfile(deletedServer: true)` accepts only `DELETED_SERVER_COMMANDS`. Never route commands between the two servers automatically.
- The Registro.it credit lives in `SessionState` (`credit`, `creditTime`): logins set it from `LoginResponse::credit()`, credit poll messages through `rememberCredit()`; a login without credit keeps the last one. An explicit login replaces the shared session (logout, then login, in the lock): never leave the old session open on the server.
- `.it` transfers go through `ItDomainTransfer` (one named constructor per op in `ItDomainTransferData`, `extdom:trade` for transfer-trade); restore is an `ItDomainUpdateData` operation (`<domain:chg/>` plus `Xml\RgpXml`). Transfer responses may lack `domain:trnData`: keep `ItDomainTransferResponse::$transfer` nullable.
- `.it` DNSSEC needs `RegistroItClient(dnssecAccredited: true)`: the login declares secDNS-1.1 and extsecDNS-1.0 only then, and `RegistroItProfile` rejects DS records otherwise. DS records are DS Data Interface only, checked by `ItDomainValidator::assertDsData()`; build and read secDNS with `Xml\SecDnsXml`.
- `.it` domain update carries one operation (name servers, statuses or Registrant, plus an optional authInfo; reason code 9041): keep `ItDomainUpdateData` buildable only through its named constructors. Name server rules of §6.11 live in `ItDomainValidator`, shared by create and update.
- `.it` domain create requires an authInfo of 8 to 32 characters (`ItDomainCreate`); the contact authInfo is ignored by the registry but the element is mandatory, so an empty `<contact:pw/>` is sent.
- A `.it` domain status has three parts (`domain:status`, `rgp:rgpStatus`, `extdom:ownStatus`): build `ItDomainStatus` with `fromValues()`, never from `domain:status` alone.
- `.it` poll payloads are mostly in `<extension>`: `ItPollMessageParser` maps each payload of Guidelines §6.7.4 to an `ItPollMessage`; anything unknown or invalid must become `ItUnknownMessage` and never throw, so the queue can always be acknowledged.
- A Registrant with a `schoolCode` is an `edu.it` Registrant: `ItContactValidator` calls `EduItValidator::assertRegistrant()` (nationality `IT`, entity type 2/4/5, 11-digit numeric `regCode`, non-empty `schoolCode`). The `schoolCode` of the Registrant of an edu.it domain is checked by the registry at domain create (9102), not by the client.
- EURid domain nameservers must be serialized as `domain:hostAttr`.
- EURid contact type for on-site contacts is `onsite` (June 2026 guidelines, element tables); use `EuridContactType::Onsite`, never a string literal. An unknown type in a response is an `EppParseException`, never a default.
- EURid domain create requires exactly one billing contact and at least one tech or on-site contact.
- EURid uses `contact-ext-1.4` and `domain-ext-2.6`: serialize their elements in the XSD sequence (`EuridExtensionBuilder`), the XSD tests catch any other order. The EURid rules of the guidelines (§5.2, §5.4, Table 35, §6.3, §6.5) live in `Validator\Eurid`, called by the EURid DTO constructors; profile-level rules (renew period, `contact:info` without authInfo) are in `EuridProfile::assertCommandAllowed()`.
- EURid transfers go through `EuridDomainTransfer` (`request()` with `domain-ext:transfer/request`, or `query()`); there is no approve, reject or cancel. Transfer codes are generated and cancelled with `EuridDomainInfo` (`EuridTransferCodeAction`), never together with an authInfo.
- EURid object commands (registrar data, DNS quality, DNSSEC eligibility, nsgroup, keygroup) extend `Command\Eurid\AbstractEuridObjectCommand`; the registrar infos use the prefix `registrar` of the official examples. Group updates replace the whole group.
- EURid responses read their extensions with `Xml\Eurid\EuridXml` (prefixes, flags, lists, `idn:mapping`). `idn:mapping` also lists the name servers: match names with `EuridXml::idnFor()`, never take the first entry. Poll contexts and object types are enums with a raw-string fallback: an unknown context must never throw.
- secDNS goes through `Xml\SecDnsXml` for every registry: DS Data Interface for Registro.it (keys rejected), Key Data Interface for EURid (DS records and `maxSigLife` rejected, rules in `EuridDomainValidator`), both for `.it.com`. Never mix the two interfaces in one `SecDnsData`/`SecDnsUpdateData`.
- A plain EURid `domain:delete` deletes the domain at once: it must only come from `EuridDomainDeleteData::immediate()`; never add a default mode or route the generic `DomainDelete` to EURid.
- Over TCP/TLS, `ConnectionSession` declares at login only the profile services that the greeting announces; keep the profile lists complete, never trimmed to a server.
- Domain and contact create always send `<authInfo>` (mandatory in RFC 5731/5733); an empty value becomes `<pw/>`.
- `.it.com` core operations use the standard commands; `ItComClient` adds the fee, DNSSEC and RGP restore helpers.

## Client Structure

- Layers, as decided in `docs/architecture/0001-transport-and-session.md`:
  - `Transport\TransportInterface` moves EPP messages (`HttpTransport`, `TlsStreamTransport`) and
    knows nothing about login. RFC 5734 framing: lengths in bytes (`strlen`, never `mb_strlen`),
    reads and writes in loops until complete, deadlines per message. A failure before sending is an `EppConnectionException`,
    a failure after the message may have reached the server an `EppOutcomeUnknownException`.
  - `Client\Session\SessionInterface` decides when to log in, keep alive and log in again
    (`SharedHttpSession` for Registro.it; `ConnectionSession` for TCP/TLS, which holds a
    `ConcurrencyLease` from connect to close). Clients over TCP are built with `overTls()`, the
    public constructor is the HTTP one.
  - `Client\Exchanger` (internal) sends, parses and logs one exchange for both.
  - `EppConnection` is the core: it checks commands against the profile and delegates to the
    session. Registry differences come from a `Client\Profile\RegistryProfileInterface`
    (`name()`, login URIs, `usesLoginSec()`, `isSessionNotOpen()`, `commandException()`,
    `parseLoginResponse()`, `assertValidNewPassword()`, `assertCommandAllowed()`).
- Login Security Extension (RFC 8807): the session sets `LoginData::$loginSec` only when the
  profile uses it and the loginSec URI is among the declared extURIs (over TLS, announced by the
  greeting); then no password ever appears in `<pw>`/`<newPW>`. Passwords are checked at client
  construction (`LoginData::assertValidPassword()`), never during a lazy login. Clients with
  their own options over TLS override `overTls()` and call `buildOverTls()`.
- Never resend a command whose outcome is unknown unless `isRetrySafe()` is true. New commands
  keep the default (false); only commands that change nothing override it, and
  `RetrySafeCommandTest` lists them.
- Logging goes through `ConnectionLog` (internal) to an optional PSR-3 logger: never write to a
  file or stream directly, pass every logged string through `Log\Redactor`, and keep the context
  keys documented in `docs/01-getting-started.md`. A failing logger must not interrupt a command.
  Loggers in the package (and in tests) declare `$message` without a native type, to work with
  psr/log 1-3 and the PECL `psr` extension.
- `AbstractEppClient` composes a connection with the profile of the client and exposes `execute()`,
  `executeRaw()`, `poll()`, `hello()`, `keepAlive()`, `login()`, `logout()` and `getSessionState()`.
- `EppClient`, `RegistroItClient`, `EuridClient` and `ItComClient` are siblings: each adds the typed
  operations its registry supports, with its DTOs. Never make a registry client extend `EppClient`:
  PHP cannot narrow a parameter type in an override (`domainCreate(ItDomainCreateData)`), and the
  generic operations would reach the registry.
- A profile rejects the commands its registry does not accept or that have a registry-specific
  replacement; every typed method has an integration case in `tests/Integration/Client/TypedApiTest.php`.

## Registry Naming

Public client classes use the registry name: `EppClient` (generic RFC/ICANN), `RegistroItClient`, `EuridClient`, `ItComClient`.

Below the client layer, namespaces and class prefixes use short registry codes:

- `It` means Registro.it (`.it`, `edu.it`): e.g. `Command\It`, `Response\It`, `ItContactCreate`, `ItReasonCodeException`, `ItNamespaces`.
- `ItCom` means `.it.com`: e.g. `Command\ItCom`, `Response\ItCom`, `ItComCommandValidator`.
- The fee extension (RFC 8748) is generic: build and read it with `Xml\FeeXml`, keep `Model\Fee`
  free of registry rules (the .it.com USD, periods and commands live in `ItComCommandValidator`),
  one period per `<fee:command>`, and sum amounts with `FeeAmount::sum()`, never floats.
- The launch extension (RFC 8334) is generic too: `Model\Launch` and `Xml\LaunchXml`; the .it.com
  sunrise and claims rules live in `ItComCommandValidator`. SMD files are sent as given, never
  decoded; marks of an info are kept as XML.
- RFC 9038: data the server moved into a success `<extValue>` is in
  `AbstractResponse::$unhandledNamespaces`; typed parsers may read it there too (as
  `RgpXml::parseStatuses()` does), never drop it. RFC 9154: transfer codes come from
  `Model\AuthInfo::generate()`; never store them.
- Generic commands (`Command\Domain`, `Command\Contact`, `Command\Host`) implement
  `ExtensibleCommand` with `HasRequestExtensions`: call `appendRequestExtensions()` before
  `<clTRID>` in any new one. Registry-wide extensions come from
  `RegistryProfileInterface::requestExtensions()` (e.g. Verisign namestoreExt), added by
  `EppConnection` only when the command has none of the same namespace.
- Never read a command's clTRID before `EppConnection` assigns it from the generator, unless the
  UUID is wanted; the sessions assign it to login and logout too.
- `Eurid` means EURid (`.eu`).

Never use the `It` prefix for `.it.com` code, and keep new Registro.it classes under the `It` prefix.

## Enums

Use enums for categorical values such as contact types, domain/contact/host statuses, transfer operations/statuses, period units, postal info types, and registry-specific entity/contact types.

## Style

Prefer small command/response classes over generic mappers. Add helper methods only when they remove repeated XML parsing/building logic across multiple classes.
