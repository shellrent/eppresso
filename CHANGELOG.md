# Changelog

All notable changes to this project will be documented in this file.

The format is based on [Keep a Changelog](https://keepachangelog.com/en/1.0.0/),
and this project adheres to [Semantic Versioning](https://semver.org/spec/v2.0.0.html).

## [Unreleased]

## [1.0.0] - 2026-12-17

First public release, on GitHub and Packagist.

### Added

- Generic client for ICANN gTLDs. Extensions on the generic domain, contact and host
  commands (`Command\Extension\ExtensibleCommand::withExtension()`) and on every typed method of
  `EppClient`: `FeeCheckExtension`, `FeeExtension`, `LaunchExtension`, `SecDnsExtension`,
  `RgpRestoreExtension`, Verisign `NamestoreExtension` and `IdnLangExtension`; the generic
  responses read `fee`, `launch` and `rgpStatuses`. `EppClient::domainRestore()` (RFC 3915) and
  `contactTransfer()` (`Command\Contact\ContactTransfer`, `ContactTransferResponse`, RFC 5733).
  `ContactUpdateData` removes the phone, fax or organization (`removeVoice`, `removeFax`,
  `removeOrg`). `DomainInfo` takes `hosts` (`Enum\DomainInfoHosts`). `ClTridGeneratorInterface`
  and `UuidClTridGenerator` (optional prefix), set with `AbstractEppClient::useClTridGenerator()`,
  login and logout included. `AbstractEppClient::declaredServices()`. `PollResponse::$transfer`
  and `$pendingAction` (`Model\TransferData`, `Model\PendingActionData`) for the trnData and
  panData of domains and contacts. `VerisignClient` and `Client\Profile\VerisignProfile`:
  namestoreExt sub-product from the TLD on every object command, idnLang for IDN creates.
  `RegistryProfileInterface::requestExtensions()`.

- `.it.com` manual v1.9 completed: `ItComClient` methods for contacts (`contactCheck()`,
  `contactInfo()`, `contactCreate()`, `contactUpdate()`, `contactDelete()`) and hosts
  (`hostCheck()`, `hostInfo()`, `hostCreate()`, `hostUpdate()`, `hostDelete()`); `poll()` gives
  the transfer message in `transfer`. `ItComProfile` checks for every command a clTRID of at most
  100 characters, at most 100 names in a check, contacts with one `int` postalInfo and only
  client statuses on contacts and hosts. Fixtures from §7–§14, §16, §18, §22 and §24.

- RFC practices of .it.com and the gTLDs. RGP (RFC 3915): `DomainInfoResponse` and
  `ItComDomainInfoResponse` have `rgpStatuses` (`isRestorable()` on .it.com), also read when
  the server moved `rgp:infData` into `<extValue>`; `Model\Rgp\RestoreReport` and
  `RgpXml::appendRestoreReport()` for `<rgp:restore op="report">`, sent by
  `ItComDomainRestoreData(report:)`; `RgpXml` is public. Secure authinfo (RFC 9154):
  `Model\AuthInfo::generate()` (20 random printable characters, 128 bits),
  `ItComClient::setTransferCode()` and `removeTransferCode()`,
  `ItComDomainUpdateData(removeAuthInfo: true)` (`<domain:null/>`),
  `ItComDomainInfoResponse::$authInfoSet`. Unhandled namespaces (RFC 9038): every response has
  `unhandledNamespaces` (`Response\UnhandledNamespace`) and `unhandledNamespace()`,
  `XmlParser::getUnhandledNamespaces()`, `PollResponse::$msgData` falls back to the first moved
  element, and the client logs a warning. `ItComClient` declares
  `secure-authinfo-transfer-1.0` and `unhandled-namespaces-1.0`;
  `RfcNamespaces::SECURE_AUTHINFO_TRANSFER` and `UNHANDLED_NAMESPACES`.

- Launch phases, RFC 8334: models `Model\Launch\LaunchPhase` (sunrise, landrush,
  claims, open, custom with a name), `LaunchCheck` (claims, availability, trademark),
  `LaunchCreate` (sunrise with SMD files, claims with `LaunchNotice`, application or
  registration), `LaunchInfo`, `LaunchApplication` (update, delete, create response) and the
  response models `LaunchCheckData`, `LaunchCheckResult`, `LaunchClaimKey` and
  `LaunchInfoData` (status and the marks as XML); enums in `Enum\Launch`; `Xml\LaunchXml`;
  `RfcNamespaces::LAUNCH`, `SIGNED_MARK` and `MARK`. `.it.com` (manual v1.9 §25): `launch` in
  `ItComDomainCheckData`, `ItComDomainCreateData` and `ItComDomainUpdateData`;
  `domainInfo(launch:)` and `domainDelete(launch:)` with the new commands
  `Command\ItCom\ItComDomainInfo` and `ItComDomainDelete`; `launch` in the check, create
  (`isApplication()`) and info responses; `launch-1.0` declared at login; sunrise and claims
  rules in `ItComCommandValidator`.

- Generic fee extension, RFC 8748: `Xml\FeeXml` builds `<fee:check>` (optional currency,
  one `<fee:command>` per `FeeCheckCommand` with `customName`, `phase`, `subphase` and at most
  one period) and the transform commands, and reads `<fee:chkData>` and the transaction data
  for every registry. New `FeeCommandName` cases `Delete`, `Update` and `Custom`; enum
  `FeeApplied`; models `FeeItem` (amount, description, lang, refundable, grace period,
  applied), `FeeCommandResult` (fees, credits, `standard`, reason, phase, `total()`) and
  `FeeCheckData` (`resultFor()`); `FeeTransactionData` gains `period`, `fees`, `credits` and
  `total()`. Every `<fee:fee>` and `<fee:credit>` is read, `avail` defaults to true, and
  totals are exact decimal sums (`FeeAmount`). Fixtures from RFC 8748 §5 and the .it.com
  manual v1.9 §5.

- .it.com rules of the manual v1.9 in `ItComCommandValidator`: periods also in months
  (1 to 120, rounded up to 1-10 years), name servers optional (0 to 6), host objects and host
  attributes never together in create and update, fee checks only for create, renew,
  transfer and restore, fee currency only USD (`ItComDomainCheckData::$feeCurrency`).

- Login Security Extension, RFC 8807: `LoginData(loginSec: true)` sends
  `[LOGIN-SECURITY]` in `<pw>`/`<newPW>` and the passwords in `<loginSec:pw>`/`<loginSec:newPW>`,
  with an optional `Model\LoginSec\LoginSecUserAgent`; `LoginResponse::$loginSecEvents`
  (`Model\LoginSec\LoginSecEvent`, enums `LoginSecEventType` and `LoginSecEventLevel`),
  `warnings()` and the new `errors()`. `ItComClient` sends the API key this way by default
  (`overTls(loginSec: false)` turns it off); `EppClient` on request (`loginSec: true` in the
  constructor and in `overTls()`). Over TCP/TLS it is used only if the greeting announces it.
  Warning events are logged at warning, error events at error, also those of a refused login.
  Passwords that the server would refuse with 2004 (`[LOGIN-SECURITY]`, or with loginSec
  shorter than 6 characters or with irregular whitespace) are rejected when the client is
  created; with loginSec a new password has no maximum length. `RfcNamespaces::LOGIN_SEC`,
  `RegistryProfileInterface::usesLoginSec()`.

- EURid commands of §2.3.5: `EuridClient::getCredit()` (registrarFinance: payment mode,
  balance, available, overdue and due amounts as decimal strings), `getHitPoints()`,
  `getRegistrationLimit()`, `dnsQualityInfo()`, `dnssecEligibilityInfo()`, and check, create,
  info (with an optional transfer code), update (whole content) and delete of name server
  groups and key groups (`nsgroup*()`, `keygroup*()`), with the models
  `Model\Eurid\EuridRegistrarFinance`, `EuridHitPoints`, `EuridRegistrationLimit`,
  `EuridDnsQuality`, `EuridDnssecEligibility`, `EuridNameServerGroup`, `EuridKeyGroup` and
  `EuridGroupAvailability`. `Validator\Eurid\EuridGroupValidator` checks group names (§7.3.2,
  §8.4.2) and name servers (at most 9, 4-255 characters, no duplicates); keys follow the domain
  rules.

- EURid check, info, renew and poll parsing: `EuridClient::domainCheck()` returns
  `EuridDomainCheckResponse` with `EuridDomainAvailability` (reason, `availableDate`, statuses,
  homoglyph `blockedBy`, IDN forms); `domainRenew()` returns `EuridDomainRenewResponse` with
  `deletionDateRemoved`; `EuridDomainExtData` reads every field of `domain-ext-2.6:infData`
  (`reserved`, `suspended`, `seized`, `delayed`, `maxExtensionPeriod`, registrant country and
  citizenship, available, deletion, suspension and withdrawal dates) and `EuridDomain::$idn`
  the IDN forms (`Model\Eurid\EuridIdnName`). `EuridPollMessage` gains `registrar`,
  `context()`/`objectType()` (enums `EuridPollContext` and `EuridPollObjectType` of §9.7) and
  `domainName()`.

- DNSSEC Key Data Interface: `Model\SecDns\KeyData` (flags, protocol, alg, pubKey);
  `SecDnsData::$keyData`, `SecDnsUpdateData::$addKeyData` and `$remKeyData`, and an optional
  `DsData::$keyData`, built and read by `Xml\SecDnsXml` (`keyData()`). EURid: keys in
  `EuridDomainCreateData::$keyData`, `EuridDomainUpdateData::$secDns` (add, remove, remove
  all), `EuridDomainTransferData::request(keyData:)`, `EuridDomain::$keyData` and
  `EuridTransferDetails::$keyData`, checked against §6.3.2 (at most 4 keys, flags, protocol,
  algorithms, base64, no key group together); DS records and `maxSigLife` are rejected for
  EURid (2102), keys for Registro.it (§5.3).

- EURid transfer and transfer codes: `EuridClient::domainTransfer()` takes
  `EuridDomainTransferData::request()` (transfer code, registrant, billing contact, tech or
  on-site contacts, optional reseller, name servers, nsgroups, keygroup, period and registrar
  reference, sent in `domain-ext:transfer/request`) or `query()`, and returns
  `EuridDomainTransferResponse`, whose `transfer` (`Model\Eurid\EuridTransfer`) is null
  without `domain:trnData` and carries the `domain-ext:trnData` details of a query.
  `requestTransferCode()` and `cancelTransferCode()` send `authInfo:request` and
  `authInfo:cancel` (authInfo-1.1); `EuridDomain::$transferCode` holds the code and its
  `validUntil`. `domainInfo()` sends `Command\Eurid\EuridDomainInfo`.

- EURid domain delete with an explicit mode: `EuridClient::domainDelete()` takes
  `EuridDomainDeleteData::scheduled($name, $date)` (`domain-ext:schedule/delDate`, sent in UTC
  as EURid writes it, e.g. `2024-02-28T00:00:00.0Z`, at most 10 years ahead), `cancelScheduled($name)` (`domain-ext:cancel`) or `immediate($name)`
  (plain `domain:delete`, which EURid executes at once). `EuridDomainDeleteResponse` tells a
  scheduled deletion (`isScheduled()`, 1001) from a deleted domain (`isDeleted()`, 1000 to an
  immediate delete). The generic `DomainDelete` stays rejected by `EuridClient::execute()`.

- EURid client-side checks, Registration Guidelines Part 2 (June 2026):
  `Validator\Eurid\EuridContactValidator` and `EuridDomainValidator`, run when the EURid DTOs
  are built, reject what the registry would refuse with 2003, 2102, 2306 or 2308: more than one
  postalInfo or a postalInfo `int`, a missing postal code or voice, phone and fax extensions,
  `disclose`, statuses, the contact and domain authInfo in updates, a tech or billing contact
  without `org`, `whoisEmail` outside registrants, `countryOfCitizenship` outside registrants
  who are natural persons, an admin contact, contacts other than tech in a domain update,
  periods other than 1-10 years or 12-96 months in multiples of 12 (also for
  `domainRenew()`), more than 9 name servers, 36 glue records, 5 on-site contacts or 9
  nsgroups, and duplicates.
- `registrarReference` of `domain-ext-2.6`: `EuridDomainCreateData::$registrarReference`,
  `EuridDomainUpdateData::$newRegistrarReference` (`domain-ext:chg`) and
  `EuridDomainExtData::$registrarReference` in domain info. `EuridContact` gains the
  `contact-ext-1.4` flags `hasReservedDomain`, `hasDomainOnHold`, `hasDomainRegistryLock` and
  `hasDomainRegistrarLock` (null for contacts that are not registrants).

- edu.it Registrant rules applied when `ItContactCreateData` is built: a Registrant with a
  `schoolCode` must have nationality `IT`, entity type 2, 4 or 5 (reason code 8100) and a
  numeric tax code of 11 digits as `regCode`, and the `schoolCode` must not be empty
  (`EduItValidator::assertRegistrant()`, called by `ItContactValidator`).

- `RegistroItDeletedClient`: the client of `epp-deleted.nic.it`, where the domains deleted
  less than 7 days ago are registered (Guidelines §3.1.3). It offers domain check, info and
  create and contact create and update, and rejects every other command before sending (the
  server answers 2002/4007); `RegistroItProfile` takes `deletedServer` and lists the accepted
  commands in `DELETED_SERVER_COMMANDS`. `PRODUCTION_URL` and `TEST_URL` hold the endpoints.

- Registro.it credit: `ItLoginResponse` reads `extepp:creditMsgData` from the login
  response (`credit()`, a decimal string); `SessionState` keeps the last credit and its time
  (`credit`, `creditTime`), updated by every login and by the credit messages of `poll()`, which
  are also logged (warning when low). `RegistroItClient::getCredit()` returns it as
  `Model\It\ItCredit`; `getCredit(refresh: true)` logs in again without opening a second
  session.

- Registro.it transfer, transfer-trade and restore: `Command\It\ItDomainTransfer` with
  `ItDomainTransferData::request()`, `trade()` (with `extdom:trade`), `query()`, `cancel()`,
  `approve()` and `reject()`; `RegistroItClient::domainTransfer()` returns
  `ItDomainTransferResponse`, whose `transfer` (`Model\It\ItTransfer`, with the trade data) is
  null when the response has no `domain:trnData`. `ItDomainUpdateData::restore()` sends the
  restore of §3.7.4 (empty `domain:chg` with `rgp:update`). `Xml\RgpXml` builds the RGP
  restore for Registro.it and `.it.com`.

- Registro.it DNSSEC: `RegistroItClient` takes `dnssecAccredited` (default `false`); when
  set, the login declares `secDNS-1.1` and `extsecDNS-1.0`, otherwise commands with DS records
  are rejected before sending. `ItDomainCreateData::$dsData` adds one DS record to a create;
  `ItDomainUpdateData::dsRecords()` adds, removes or removes all DS records, and
  `nameservers()` takes them too (same operation for the registry). DS records are checked
  against §5.1, §5.11 and §6.11 (key tag, algorithms, digest types and lengths, at most 1 in a
  create and 2 added in an update, no duplicates, no `maxSigLife`). `ItDomain` gains `dsData`,
  `dsDataToValidate` and `removeAllDsToValidate` (`secDNS:infData` and
  `extsecDNS:infDsOrKeyToValidateData`).

- `Command\It\ItDomainUpdate` and `ItDomainUpdateData`: a Registro.it domain update with
  one operation, built with `ItDomainUpdateData::nameservers()`, `statuses()`, `registrant()` or
  `authInfo()` (a new authInfo can go with any of them), so that an update the registry rejects
  with reason code 9041 cannot be built. Name servers are always `hostAttr`, with glue only in
  `add`; only the four client statuses are accepted; a Registrant change requires the new
  authInfo. `RegistroItClient::domainUpdate()` takes `ItDomainUpdateData` and returns
  `ItDomainUpdateResponse`, with the `targetStatus` the registry reports (e.g. `pendingUpdate`).
- `Validator\It\ItDomainValidator`: the §6.11 name server rules, also applied by
  `ItDomainCreate` — a host subordinate to the domain needs one IPv4 address and at most one
  IPv6 address, other hosts take no addresses, and names and addresses must not repeat.

- Typed Registro.it poll messages: `RegistroItClient::poll()` returns
  `Response\It\ItPollResponse` (a `PollResponse`) whose `message` is the payload of
  Guidelines v4.0 §6.7.4 as an `ItPollMessage` (`Model\It\Poll`): password reminder, wrong
  namespace, credit, remapped IDN, DNS check error and warning (`ItDnsValidation` with tests,
  name servers and queries, plus the DNSSEC tests of `extsecDNS`), status change (target
  `ItDomainStatus`), simple, lost delegation, transfer (with `extdom:trade`), debit or refund,
  bulk transfer refund and contact update. Unknown or invalid payloads become
  `ItUnknownMessage` with the XML, so they never block the queue. `Enum\It\ItPollMessageType`
  lists the kinds. `RegistroItClient::processPollQueue()` reads, handles and acknowledges the
  messages, acknowledging each one only after the handler returns.

- Registro.it domain info: `ItDomain::$status` is an `ItDomainStatus` with the
  `domain:status` values, the `rgp:rgpStatus` values (`Enum\RgpStatus`) and the
  `extdom:ownStatus` values (`Enum\It\ItOwnStatus`), with `has()` and `compound()` for the
  notation of the Guidelines (`inactive/dnsHold`, `pendingDelete/redemptionPeriod`, …);
  `ItDomain::$nsToValidate` lists the name servers waiting for the DNS check; with
  `domainInfo(..., withRegistrant: true)` (`Command\It\ItDomainInfo`, `extdom:infContacts`
  with `op="registrant"`) `ItDomain::$registrantContact` holds the Registrant.
- `Response\It\ItDomainCreateResponse`: `RegistroItClient::domainCreate()` and
  `ItDomainCreate` return it, with `remappedIdn` (`Model\It\ItRemappedIdn`) when the registry
  registered an IDN name with remapped characters (`extdom:remappedIdnData`).

- EPP over TCP/TLS in the clients: `XClient::overTls(TlsOptions, login, password, …)`
  builds any client on `TlsStreamTransport` with `Client\Session\ConnectionSession`. The session
  is the connection of this process: it connects and logs in on the first command, sends a
  `<hello>` before a command after `keepAliveAfter` idle seconds, reconnects before sending when
  the connection is gone, resends after an unknown outcome only retry-safe commands, and logs out
  on `close()`, on destruction and at the end of the process. `close()` is available on every
  client (a no-op over HTTP).
- `ConcurrencyLimiterInterface::acquire()` and `ConcurrencyLease`: a slot held from connect to
  close; `FileSemaphore::forAccount()` for per-account limits (EURid 6 connections, .it.com 30
  sessions).
- `Transport\TlsStreamTransport` and `TlsOptions`: EPP over TCP/TLS (RFC 5734) with the
  greeting on connect, lengths in bytes, reads and writes until complete, connect/read/write
  timeouts, a message size limit, TLS 1.2 minimum with peer verification, optional CA file and
  client certificate. Failures before sending are `EppConnectionException`, after sending
  `EppOutcomeUnknownException`. The clients use it once the TCP session is done.
  `ext-openssl` is now required.
- `EppOutcomeUnknownException`: a transport failure after the command may have reached
  the server (timeout while reading, connection closed, HTTP 5xx), with `command` and `clTRID`.
  It extends `EppConnectionException`, which now means that the command was not sent. Error
  records carry `outcome` (`not sent` or `unknown`).
- `CommandInterface::isRetrySafe()`: true for check, info, transfer query and poll req.
- `Transport\TransportInterface` and `HttpTransport`, `Client\Session\SessionInterface` and
  `SharedHttpSession` (ADR 0001 in `docs/architecture/`).
- PSR-3 logging: optional `logger` on every client, with `debug` exchanges, `info` logins
  (with the trigger), logouts and sessions closed by the server, `warning` login warnings
  (`LoginResponse::warnings()`) and `error` failures; each record has a structured context
  (`registry`, `endpoint`, `command`, `clTRID`, `svTRID`, `resultCode`, `reasonCode`,
  `durationMs`, `httpStatus`). A failing logger is reported with `error_log()` and never
  interrupts a command.
- `Log\Redactor` for every log path: passwords (also `loginSec`), authInfo, cookies,
  authorization headers and URL user info always; with `maskPersonalData`, the personal data of
  contacts too.
- `Log\FileLogger`: a PSR-3 logger for files and streams, with ISO 8601 UTC timestamps, JSON
  context and `LogWriteException` on write failures.
- `RegistryProfileInterface::name()`; new dependency `psr/log`.
- `changePassword()` on every client: a login with `<newPW>`, checked before sending (6-16
  characters, 8-16 on Registro.it, different from the current one); the client uses the new
  password for its next logins.
- `getLastLoginResponse()`: the response of the last login, also an automatic one.
- Optional limit of concurrent requests across processes: `concurrencyLimiter` with
  `FileSemaphore` (N `flock` slots per host, wait timeout, `EppConcurrencyException`), for
  registries that limit connections per IP (Registro.it: 3). When set, each request closes its
  connection. Tests with real processes check that the limit holds.
- `composer docs-check` (also a CI job): runs PHPStan level 9 on every PHP snippet of `README.md` and `docs/`.
- XSD validation in the test suite: every command request and every fixture is validated against
  the IANA, Registro.it and EURid schemas, and request fixtures are compared with the generated XML.
  Cases that fail because of tracked bugs run with `composer test-known-issues`.
- CI with GitHub Actions on pull requests and on `main`: `composer validate --strict`, code style,
  PHPStan, documentation snippets, PHPUnit on PHP 8.3, 8.4 and 8.5 (and 8.3 with the lowest
  dependencies) with JUnit reports, and a non-blocking `composer audit`. A version tag creates the
  GitHub release from this changelog.
- Public repository on GitHub (`shellrent/eppresso`) and documentation site at
  [eppresso.shellrent.dev](https://eppresso.shellrent.dev), built with VitePress from `README.md`
  and `docs/`.

### Changed

- `guzzlehttp/guzzle` is required at `^7.19.1` instead of `^7.1`: every earlier 7.x version has
  published security advisories, and Composer refuses to install them. `guzzlehttp/psr7`
  (`^2.13.8`), which `HttpTransport` uses directly, is now an explicit requirement.
- RFC conformance of the generic model, breaking: `ContactType::Registrant` is removed
  (RFC 5731 has no registrant contact type); `DomainCreateData::$registrant` is optional, and the
  Registro.it, EURid and .it.com DTOs require it (`requireRegistrant()`); the clTRID of a command
  is generated when first read; `ItComPollResponse` and `Model\ItCom\ItComTransfer` are replaced
  by `PollResponse::$transfer` (`TransferData`, `id` instead of `name`); the Registro.it and
  EURid contact update DTOs reject field removals.

- `ItComDomainRestoreResponse::$rgpStatus` (string) is replaced by `$rgpStatuses`
  (`list<RgpStatus>`); an RGP status outside RFC 3915 is an `EppParseException`.

- `ItComClient::domainInfo()` sends `ItComDomainInfo`, without the `hosts` attribute (its
  default is `all`), and `domainDelete()` sends `ItComDomainDelete`.

- Fee, breaking: `FeeCheckCommand` takes one optional `period` instead of `periods`;
  `FeeCharge` no longer defaults to and requires USD (the currency is optional, any ISO 4217
  code); `FeeCommandPrice` is replaced by `FeeCommandResult` (`total()` instead of `fee`);
  `FeeTransactionData::$fee` and `$credit` are replaced by `fees`, `credits` and `total()`;
  `ItComDomainCheckResponse::$feeCurrency` and `$feeResults` are replaced by `$fee`
  (`FeeCheckData`). `ItComFeeParser` and `ItComExtensionBuilder` are replaced by
  `Xml\FeeXml`; `ItComCommandValidator::assertYearPeriod()` by `assertPeriod()`. A .it.com
  create no longer requires 2 to 6 name servers.

- Registry profiles implement `RegistryProfileInterface::usesLoginSec()`; `RfcProfile` and
  `ItComProfile` take a `loginSec` flag. `XmlParser::optionalText()` also reads attributes.
  The client constructors and `overTls()` throw `InvalidArgumentException` for a password the
  server would refuse.

- `EuridPollMessage::$code` is an int and `$objectUnicode` nullable, as in poll-1.2.xsd; a
  pollData without a mandatory element is an `EppParseException` instead of empty strings.

- `SecDnsData` takes DS records or keys (`dsData` now defaults to `[]`) and rejects both or
  neither; `SecDnsUpdateData` rejects DS records and keys together (RFC 5910 §4).
  `ItComSecDnsParser::parseInfo()` takes the `XmlParser`.

- EURid uses `contact-ext-1.4` and `domain-ext-2.6` instead of `contact-ext-1.3` and
  `domain-ext-2.4`, and declares `secDNS-1.1` at login. The login declares the services
  of the official EURid greeting: registrar finance, hit points, registration limit, DNS
  quality and DNSSEC eligibility are objURIs, not extURIs as Table 10 of the guidelines
  suggests. `EuridContactUpdate` always sends `contact-ext:update`, with an empty `chg` when no
  EURid field changes, as the official examples do.
- Over TCP/TLS the login declares only the objects and extensions of the profile that the
  greeting announces (RFC 5730 §2.9.1.1), and logs a warning for the others, instead of
  declaring them all and having the login refused.
- EURid API: `EuridContactUpdateData` loses `newType` (the contact type cannot change,
  2102); `EuridClient::contactInfo()` loses `$authInfo`, and `execute()` rejects a
  `ContactInfo` with an authInfo (2102); `EuridContactCreateData`, `EuridContactUpdateData`,
  `EuridDomainCreateData` and `EuridDomainUpdateData` validate their data when built (see
  Added).
- The `known-issue` test group is empty after the EURid alignment: the XSD tests no longer have the
  `knownIssue*` providers, which PHPUnit rejects when empty; add a case with
  `#[Group('known-issue')]` when a tracked bug needs one.

- `EduItValidator` checks the Registrant instead of a domain name: the domain-based
  `validateEntityTypeForEduIt()`, `validateSchoolCodePresence()` and
  `validateNationalityCodeForEduIt()` are replaced by `assertRegistrant()` and
  `isEduItRegistrant()`. The schoolCode of the Registrant of an edu.it domain is checked by
  the registry at domain create (9102).
- `login()` and `changePassword()` of the shared HTTP session log out the stored session
  before logging in, inside the store lock, so the registrar never has one more session open.
  `SessionInterface` gains `rememberCredit()`.
- `RegistroItClient::execute()` rejects the generic `DomainTransfer`.
  `ItTransferMessage` wraps an `ItTransfer` in `$transfer` instead of repeating its
  fields.
- The secDNS-1.1 builders moved from `ItComExtensionBuilder` to `Xml\SecDnsXml`, shared by
  `.it.com` and Registro.it. The Registro.it login lists `contact` before `domain`, as in
  the Guidelines examples.
- `RegistroItClient::domainUpdate()` takes `ItDomainUpdateData` instead of the generic
  `DomainUpdateData`, and `execute()` rejects the generic `DomainUpdate`.
- `ItDomain` replaces `extData` (`ItDomainExtData::$rawStatuses`, removed) with `status`,
  `nsToValidate` and `registrantContact`. `RegistroItClient::domainInfo()` sends
  `Command\It\ItDomainInfo`.
- `EppConnection` is built with `EppConnection::overHttp()` or `EppConnection::overTls()` instead
  of its constructor; `SessionInterface` gains `close()`.
- `EppConnection` delegates HTTP to `HttpTransport` and the session flow to `SharedHttpSession`;
  the behavior with Registro.it is unchanged. An HTTP 5xx status or a network error after
  sending now throws `EppOutcomeUnknownException` instead of a plain `EppConnectionException`
  (a subclass, so existing `catch` blocks still work). `EppConnectionException` is no longer
  final.
- `debugOutput` and `errorOutput` are replaced by `logger` (a PSR-3 logger, e.g.
  `new FileLogger($path)` or `new FileLogger($path, LogLevel::ERROR)`) and `redactor`. The
  log format changes accordingly.
- `login()` returns the `LoginResponse` instead of nothing. Registry profiles parse it
  (`RegistryProfileInterface::parseLoginResponse()`), so registry data can be added by
  subclasses of `LoginResponse`.
- `EppCommandException` keeps every `<result>` of the response in `results` (`list<EppResult>`,
  each with its `<value>`/`<extValue>` as `ResultValue`), offers `getReasons()`, and its message
  includes every reason. `ItReasonCodeException` adds `wrongValue` (`ItWrongValue`:
  element, namespace and value). `XmlParser` gains `getResults()` and `getItWrongValue()`. The
  error log includes every reason and the wrong value, redacted for passwords.
- Typed API and new client structure. **The client hierarchy changes:** `RegistroItClient`,
  `EuridClient` and `ItComClient` no longer extend `EppClient`. All four extend
  `AbstractEppClient` and compose an `EppConnection` (HTTP, session, login, logging) configured
  by a registry profile (`Client\Profile\*Profile`: login URIs, closed-session detection, error
  mapping, rejected commands). Code that type-hints `EppClient` for a registry client must use
  the concrete client or `AbstractEppClient`; subclasses overriding `getObjURIs()`,
  `getExtURIs()`, `handleErrorResponse()` or `isSessionNotOpen()` must provide a profile instead.
  - `execute()` returns the typed response that the command declares
    (`CommandInterface<TResponse>::parseResponse()`, checked by PHPStan) instead of `XmlParser`;
    `executeRaw()` returns the `XmlParser`.
  - Typed methods on every client: `EppClient` has all the RFC domain, contact and host
    operations; registry clients have the operations their registry supports, with their DTOs.
    Registry clients reject in `execute()` and `executeRaw()` the commands their registry does
    not accept or that have a registry-specific replacement (e.g. a generic `DomainCreate` on
    `RegistroItClient`).
  - Every response extends `AbstractResponse` and implements `ResponseInterface`: `resultCode`,
    `resultMsg`, `clTRID`, `svTRID`, `messageQueue` (`MessageQueue`) and `isPending()`. The
    constructors take a `ResponseMeta` first. `svTRID` is now `?string` (it was `''` when
    missing).
  - `Hello` no longer implements `CommandInterface` (its answer is a `<greeting>`); use
    `hello()` or `keepAlive()`.
- Session handling rewritten. The constructor of the clients changes: `cookiePath` and
  `sessionStatePath` are replaced by `sessionStore` (`SessionStoreInterface`; default
  `InMemorySessionStore`, `FileSessionStore::forEndpoint()` to share one session between
  processes), `httpClient` is now any PSR-18 client, and the new `httpOptions` (`HttpOptions`)
  configures timeouts, proxy and TLS of the default Guzzle client. `sessionTimeout` defaults to
  240 s instead of 3600 s. `getSession()` and `SessionManager` are replaced by
  `getSessionState()` and `SessionState`. New `keepAlive()` and `EppSessionException`.
- Registro.it aligned to the Technical Guidelines v4.0, in production since 2026-11-23, which
  removed admin and tech contacts and the fax:
  - `ItDomainCreate` rejects `adminContact`, `techContact` and `billingContact` (reason code
    9089) and requires 2 to 6 name servers; it no longer sends `domain:contact`.
  - `ItContactCreateData::$registrant` is mandatory, and the constructor checks the rules of
    §3.1.1.1 with `InvalidArgumentException`: ID of 1-16 letters, digits or hyphens without the
    `DUP` prefix, one `postalInfo` of type `loc`, `voice`, `sp` and `pc` present, no fax, `org`
    equal to `name` (required unless the entity type is 1, with country equal to nationality),
    `consentForPublishing` true unless the entity type is 1 or 3.
  - `ItContactUpdateData`: `newRegistrantData` is removed (the Registrant data cannot be
    changed) and `newAddress` replaces `newPostalInfo`, since name and org cannot be changed;
    `newPostalInfo` and `newFax` are rejected. `ItExtensionBuilder::buildContactCreate()`
    requires the Registrant and `buildContactUpdate()` takes only `consentForPublishing`.
  - `RegistroItClient::execute()` rejects a `DomainUpdate` that adds or removes contacts.
  - `EntityType::ForeignerNaturalPerson` is renamed `ForeignNonNaturalPerson`: type 7 means
    foreign subjects other than natural persons. New `isNaturalPerson()` and
    `requiresConsentForPublishing()`.
  - The `.it` request fixtures are the examples of Guidelines v4.0 (§3.1.1.3, §3.1.2.3, §3.2.1.2).
- `exDate` of `DomainCreateResponse`, `DomainRenewResponse`, `ItComDomainCreateResponse` and
  `ItComDomainRenewResponse` is now `?\DateTimeImmutable`: it is optional in RFC 5731 and is
  `null` when the server omits it (e.g. a pending `.it.com` sunrise create).
- `TransferStatus::ServerRejected`, which RFC 5730 does not define, is replaced by
  `TransferStatus::ServerCancelled`.
- `EppParseException` exposes `field`, `value`, `resultCode`, `clTRID`, `svTRID` and
  `commandSucceeded()`; `XmlParser` gains `requiredText()`, `optionalText()`, `requiredDate()`,
  `optionalDate()`, `parseEnum()` and `fieldException()` for response parsers.
- `DomainCreateData::$authInfo` and `ContactCreateData::$authInfo` are now `string` with default
  `''` instead of `?string` with default `null`: the authInfo is always sent (see Fixed). Code
  that passes `authInfo: null` explicitly must drop the argument or pass `''`.
- `ItDomainCreate` rejects a domain authInfo shorter than 8 or longer than 32 characters
  (Registro.it Guidelines v4.0 §6.11) with `InvalidArgumentException`.
- Documentation revised to match the current API and state: examples build typed responses with
  `fromXmlParser()` (`execute()` returns `XmlParser`), the README has a registry support matrix and
  a known limitations section (EURid, `.it.com` and gTLDs are not reachable without TCP/TLS), the
  Registro.it examples use a `sessionTimeout` below the 5-minute registry timeout and private
  session files, and unsupported features are no longer claimed. `AGENTS.md` files consolidated.
- Line endings of all text files normalized to LF and enforced with `.gitattributes`.
- Test fixtures for Registro.it and `.it.com` responses replaced with the examples of the official
  documentation (Guidelines v4.0, EPP Manual v1.9); invalid hand-written fixtures fixed.
- `tests/`, CI and QA configuration are excluded from the Composer package archive.

### Fixed

- Over TCP/TLS, `hello()` on a connection the server had closed opened a new connection but kept
  the session as logged in: the next command was sent without a login and failed (EURid: 2201
  "Not logged in."). It now ends the session, so the next command logs in, and takes the services
  from the new greeting. On the EURid tryout, with more than six connections, this turned every
  session the server ended into a failure.

- EURid: a command answered with 2201 "Not logged in." (the session was ended by the server, e.g.
  by a seventh connection of the account) logs in again and is sent once more, as Registro.it does
  with 2002/4015; other 2201 answers stay errors.

- An empty response body is an `EppParseException`, not a `ValueError` of `DOMDocument`.

- The EURid poll fixtures are the official examples: the old hand-written one paired
  `TRANSFER`/`AWAY` with code 2101, which is `LEGAL`/`AWAY` in §9.7.1 (`TRANSFER`/`AWAY` is 2306
  or 2312).

- `.it.com` domain info no longer returns a null `secDns` when the reply has keys only
  (`secDNS:keyData`), and reads the key nested in a `dsData`.

- EURid contact-ext elements follow the order of the schema: `whoisEmail` was sent
  before `vat` and `lang`, so a contact create or update with a WHOIS email was invalid.

- Registro.it domain statuses: the client read only `domain:status` and expected compound
  values such as `inactive/dnsHold` that the registry never sends, so `dnsHold`, `noRegistrar`,
  `autoRenewPeriod`, `redemptionPeriod` and the other .it statuses were lost; they are now read
  from `extdom:ownStatus` and `rgp:rgpStatus`.
- Registro.it sessions no longer get stuck:
  - when the server ends the session (2002/4015), the client logs in again and sends the
    command once more, or reuses the session that another process has opened meanwhile;
  - `<login>` is always sent without cookies, so it is never sent on an open session (4014);
  - the session cookie and state are one JSON file written atomically and changed only under
    a lock, so a process can no longer overwrite a new cookie with an old one, and a corrupted
    file counts as a closed session instead of throwing;
  - only successful commands extend the session; 1500 and 2500–2502 close it;
  - a custom HTTP client no longer disables session sharing: the client applies the cookies
    itself with Guzzle's `CookieJarInterface`;
  - the login lock throws `EppSessionException` instead of running unlocked when it cannot be
    acquired; `logout()` runs under the lock;
  - a multi-process test against a mock server checks one login per session.
- EURid on-site contacts use the type `onsite` of the June 2026 guidelines instead of `on-site`,
  which the server rejected in contact create and in the `domain-ext` contacts of domain create
  and update. `EuridContactInfoResponse` no longer turns an unknown contact type into `Tech`: it
  throws `EppParseException`, as it does when `contact-ext:infData`, its type or its language is
  missing. `EuridDomainInfoResponse` accepts only `onsite`. The duplicate
  `EuridNamespaces::CONTACT_TYPE_ON_SITE` constant is removed; use `EuridContactType::Onsite`.
- Response parsers no longer replace a missing or invalid date with the current time, nor throw
  `ValueError` on an unknown enum value: create, renew and transfer responses, the greeting
  `svDate` and the host address type now throw `EppParseException` when a mandatory field is
  missing or invalid, and return `null` for missing optional fields. A transfer with status
  `serverCancelled` is parsed; an EURid transfer request without `resData` raises
  `EppParseException` with `commandSucceeded()` true instead of `ValueError`.
- `HostStatus::PendingTransfer` (RFC 5732) was missing, so the status was silently dropped.
- Domain and contact create always send `<authInfo>`, which RFC 5731 and RFC 5733 make mandatory:
  without a value the request was rejected as not valid for the schema (2001). When no value is
  given, an empty `<pw/>` is sent: Registro.it and EURid ignore the contact authInfo, EURid also
  ignores the domain one, and RFC 9154 (declared by `.it.com`) requires accepting it for domains. Applies to `DomainCreate`, `ContactCreate`, `ItDomainCreate`,
  `ItContactCreate`, `EuridDomainCreate`, `EuridContactCreate` and `ItComDomainCreate`.
- XML values containing `&` are no longer sent as empty elements: `DOMDocument::createElement()`
  with a value does not escape `&`, so passwords, authInfo, names, organizations, addresses and
  any other text were silently dropped. Every command now writes text through
  `XmlBuilder::textElement()`/`textElementNS()`, which escape `& < > " '`; a test scans `src/` to
  prevent new calls with a value, and every command is tested with special and multibyte characters.
- Values that cannot be written as XML 1.0 text (invalid UTF-8, control characters other than tab,
  line feed and carriage return) are rejected with `InvalidArgumentException` instead of producing
  a request that is not well-formed. DOM warnings raised while building or serializing a request
  become a `RuntimeException`.
- The redaction of passwords in the debug and error logs no longer treats an empty element such as
  `<contact:pw/>` as an opening tag, which hid the rest of the message up to the next password.
- The debug log no longer throws a `TypeError` when a response has a numeric header name.

- `Eppresso\Client\ItClient` renamed to `Eppresso\Client\RegistroItClient` to tell Registro.it apart from `.it.com` (`ItComClient`). No alias is provided. `It`-prefixed commands, responses, and exceptions are unchanged.
- Composer package renamed from `eppresso/eppresso` to `shellrent/eppresso`; update `composer require` accordingly. The `Eppresso\` namespace is unchanged.
- Declared `ext-libxml` as a requirement and dropped the unused `ext-simplexml`.
- Upgraded the development dependency PHPStan to `^2` (level 9 unchanged).
- `ItExtensionBuilder::buildDomainCreate()` and `buildDomainUpdate()` now declare a `null` return type, matching their behavior.

### Removed

- `composer.lock` and local Claude settings are no longer tracked; file permissions normalized to `644`.

## [0.1.0] - 2026-02-26

### Added

- Full EPP RFC 5730/5731/5732/5733 implementation
  - Domain commands: `check`, `info`, `create`, `delete`, `renew`, `transfer`, `update`
  - Contact commands: `check`, `info`, `create`, `delete`, `update`
  - Host commands: `check`, `info`, `create`, `delete`, `update`
  - Session commands: `hello`, `login`, `logout`, `poll`
- Persistent session management via cookie file (`FileCookieJar`) — no re-login on every call
- Strongly typed response objects for all commands — no `stdClass`, no raw arrays
- Immutable `readonly` DTOs for all command inputs
- PHP 8.3 modern syntax throughout: backed enums, `readonly` classes, typed class constants, named arguments, match expressions
- PHPStan level 9 compliance
- PHPUnit 11 test suite with 479 tests

- **Registro.it (.it) extensions**
  - `extcon` contact extension: `consentForPublishing`, Registrant data (`nationalityCode`, `entityType`, `regCode`)
  - `extdom` domain info: compound status strings (e.g. `inactive/dnsHold`)
  - `extepp` error extension: `reasonCode` extraction from error responses
  - `ItReasonCodeException` with granular reason codes (4xxx–10xxx ranges)
  - `EduItValidator` for edu.it domain and Registrant validation
  - `EduItReasonCodes` constants for edu.it-specific reason codes (8100–8105, 9100–9103)
  - `RegistroItClient` with typed wrappers: `domainInfo()`, `contactInfo()`, `contactCreate()`, `contactUpdate()`
  - `EntityType` enum with 7 values and `isValidForEduIt()` helper

- **EURid (.eu) extensions**
  - `contact-ext-1.4` contact extension: `type`, `naturalPerson`, `lang`, optional `vat`, `whoisEmail`, `countryOfCitizenship`
  - `domain-ext-2.6` domain extension: onsite/reseller contacts, nsgroups, keygroup in create/update; `onHold`, `quarantined` in info
  - `poll-1.2` poll extension: structured `pollData` with `context`, `objectType`, `object`, `action`, `code`, `detail`
  - `EuridContactType` enum: `billing`, `tech`, `registrant`, `onsite`, `reseller`
  - `EuridClient` with typed wrappers: `domainInfo()`, `contactInfo()`, `contactCreate()`, `contactUpdate()`, `domainCreate()`, `domainUpdate()`, `pollEurid()`
  - `EuridDomainInfoResponse`, `EuridContactInfoResponse`, `EuridPollResponse` typed response objects

[Unreleased]: https://github.com/shellrent/eppresso/compare/v1.0.0...HEAD
[1.0.0]: https://github.com/shellrent/eppresso/releases/tag/v1.0.0
