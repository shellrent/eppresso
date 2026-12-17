# ADR 0001: Transport, session and process model

- **Status:** Accepted and implemented
- **Date:** 2026-12-15

## Context

### Today

eppresso has one transport: HTTP POST through a PSR-18 client (Guzzle by default), inside
`EppConnection`. The EPP session is the HTTP cookie of Registro.it; `SessionStoreInterface` keeps
it, and with `FileSessionStore` every PHP process on the host shares one session. An
optional `ConcurrencyLimiterInterface` (`FileSemaphore`) bounds the requests in flight.

Only Registro.it speaks EPP over HTTP. Every other target needs EPP over TCP/TLS
([RFC 5734](https://www.rfc-editor.org/rfc/rfc5734)): a persistent TLS connection on which the
server sends a `<greeting>` first, and where each message is preceded by a 32-bit big-endian
length, in bytes, that includes the 4-byte header itself.

### Registry constraints

| Registry | Transport | Authentication | Session and connection limits |
|---|---|---|---|
| Registro.it | HTTPS, session in a cookie | login and password, registered IPs | 5 sessions, 5 min idle timeout, 3 TCP connections per IP |
| EURid | TCP/TLS 1.2 (Part 2 §2.4) | login and password, registered IPs | 6 connections per account, **a seventh closes the oldest** (§2.5); idle sessions end after 30 min, but EURid network equipment limits the effective idle time to **5 min**: send `<hello>` or `<poll>` at least every 5 min (§2.4); `domain:check` limited to 360 per sliding 60 s (§6.2.1) |
| .it.com | TCP/TLS | **client certificate** with CN = login, API key as password, IP whitelist per key (v1.9 §1–2) | 30 simultaneous sessions (§2) |
| gTLDs (e.g. Verisign) | TCP/TLS (RFC 5734) | client certificate, registered IPs | registry-specific |

EURid "only provides a connection-oriented EPP service": a connection-less mode "can be simulated
by sending a login/command/logout combination. However, this is not the standard way to
proceed" (§2.4).

### The PHP process model

A TCP connection belongs to the process that opened it. Under PHP-FPM every worker is a separate
process, and requests do not share memory: a connection cannot be handed over between processes
as the .it cookie is. With many workers in parallel, the per-account limits are easy to exceed,
and on EURid exceeding them is destructive: the seventh connection silently closes the oldest
one, which may belong to another worker or to another application that uses the same
credentials.

### Measurements

From the development host:

| Target | RTT | TCP + TLS | Login | Command |
|---|---|---|---|---|
| Registro.it test (`epp.pubtest.nic.it`, HTTPS) | ≈ 18 ms | ≈ 70 ms (TLS 1.3) | ≈ 200 ms | ≈ 30 ms (`domain:check`, logout) |
| EURid OT&E (`epp.tryout.registry.eu:700`, TCP/TLS) | ≈ 43 ms | TCP ≈ 45 ms; TLS not measurable | not measurable | not measurable |

EURid accepts the TCP connection from the development host but closes it as soon as it receives
the TLS ClientHello, without sending a byte: the behavior of the registered-IP filter (§2.4).
The handshake, greeting and login latency must be measured from a registered host (see
"Measuring the connection cost"). As an estimate, TLS 1.2 adds two round trips (≈ 90 ms) and the
login one more plus the server time, so a connect + login costs roughly 250–400 ms from Italy.

## Decision drivers

1. Never exceed the per-account connection limits, across every process of every host, and
   leave room for the other systems that share the account.
2. Never repeat a command whose outcome is unknown: a `create`, `renew` or `transfer` executed
   twice costs money.
3. Latency acceptable for interactive requests (PHP-FPM) and throughput adequate for batches.
4. Operational simplicity: no new daemon unless the numbers require one.
5. One client API for every registry: the transport and the session are configuration, not a
   different client.

## Options for the process model of TCP registries

**(a) One connection per unit of work, bounded by a cross-process semaphore.** The client
connects on its first command, logs in, sends the commands of the unit of work (a web request, a
job) and logs out when it is destroyed or closed. A semaphore with N slots per account, held for
the whole life of the connection, bounds the connections of the host.

- Cost: TCP + TLS handshake and login once per unit of work (a few hundred ms), not once per
  command.
- Limits: guaranteed on one host by the semaphore; across hosts only by splitting the budget.
- Complexity: low; everything stays in the library.
- Risk: EURid calls login/command/logout "not the standard way"; acceptable for low volumes, to
  confirm with the numbers. Slots are held during the whole request, so a slow request blocks a
  slot.

**(b) Persistent connection in long-lived workers.** CLI processes and queue consumers keep the
connection between jobs, send `<hello>` when idle for more than a threshold, and reconnect when
the server closes it. Same semaphore as (a). Good for batches (poll processing, bulk renewals);
it does not apply to PHP-FPM. With the same session code as (a) it is a matter of how long the
client object lives.

**(c) EPP proxy.** A long-lived process keeps a pool of N authenticated connections with
keepalive and exposes them to the PHP processes through a local endpoint (Unix socket or HTTP);
on the PHP side a plain transport without login is enough.

- Cost: lowest latency (no handshake, no login per request).
- Limits: respected by construction, also with many FPM workers; one proxy per account and
  egress IP.
- Complexity: high. A new component to install, supervise (systemd or supervisor), monitor and
  secure; local authentication of the callers; a single point of failure; reconnect, keepalive
  and unknown-outcome handling move into the proxy.
- Risk: an outage of the proxy stops every registry operation.

**(d) Persistent sockets of PHP-FPM** (`pfsockopen`, `STREAM_CLIENT_PERSISTENT`). Evaluated to
rule it out: the login state of a reused socket cannot be verified, the number of connections
equals the number of FPM workers and cannot be bounded, and an error in one request leaves a
half-read socket to the next one. **Rejected.**

| | (a) per unit of work | (b) long-lived worker | (c) proxy | (d) persistent sockets |
|---|---|---|---|---|
| Latency per request | handshake + login | none after the first | none | none |
| Connection limit | semaphore (per host) | semaphore (per host) | by construction | not enforceable |
| New components | none | none | daemon + local protocol | none |
| Failure isolation | per request | per worker | proxy is shared | poor |
| Fits PHP-FPM | yes | no | yes | unsafe |

## Decision

The PHP code in this section is the contract as proposed; the implementation refined some
names and signatures (see `src/Transport/` and `src/Client/Session/`).

### 1. Transport contract

A transport moves EPP messages and knows nothing about login or commands.

```php
interface TransportInterface
{
    /**
     * Opens the connection if needed. Returns the <greeting> XML that a connection-oriented
     * transport receives on connect, or null when the transport has none (HTTP).
     *
     * @throws EppConnectionException
     */
    public function connect(): ?string;

    /**
     * Sends one EPP message and returns the reply.
     *
     * @throws EppConnectionException     The message was not sent: it is safe to retry.
     * @throws EppOutcomeUnknownException The message may have reached the server, but no reply
     *                                    was read (timeout, connection closed while reading).
     */
    public function send(string $xml): string;

    public function close(): void;

    public function isConnected(): bool;
}
```

- `HttpTransport`: the current Guzzle/PSR-18 code of `EppConnection`, with the cookie jar
  of the session as its state. `connect()` returns null; `isConnected()` is always true.
- `TlsStreamTransport`: `stream_socket_client()` with an explicit TLS context (TLS 1.2
  minimum, peer verification, optional CA file, optional client certificate and key), RFC 5734
  framing with lengths in bytes (`strlen`, never `mb_strlen`), reads and writes in loops until
  complete, separate connect/read/write timeouts and a maximum message size.

Both transports report the timing and the HTTP status or frame size of each exchange to the
PSR-3 connection log.

### 2. Session strategies

The session decides when to log in, keep alive and log in again; the client core keeps command
validation, parsing, error mapping and logging.

```php
interface SessionInterface
{
    /** Sends a command on a logged-in session, logging in first when needed. */
    public function send(string $requestXml, bool $retrySafe): string;

    public function hello(): string;

    public function keepAlive(): void;

    public function login(?string $newPassword = null): string;

    public function logout(): void;
}
```

- **`SharedHttpSession`**: today's behavior, unchanged. The cookie lives in
  `SessionStoreInterface` and is shared by the processes of the host; logins happen under the
  store lock; a command rejected because the session is not open (Registro.it 2002/4015) is
  sent again after a new login, because the server did not execute it.
- **`ConnectionSession`**: the EPP session is the connection and belongs to one process.
  It connects and logs in on the first command (checking the object URIs against the greeting),
  sends `<hello>` before a command when the connection has been idle for longer than a threshold
  (default 4 min for EURid), and logs out and closes on `close()`, on destruction and at
  shutdown.

Reconnection rules, the same for both strategies:

- failure **before** the message is written (connect, TLS, EOF detected before sending, no
  slot): reconnect, log in and send;
- failure **after** the message may have been written: retry only commands that declare
  themselves retry-safe (`check`, `info`, `poll req`, `hello`); for every other command throw
  `EppOutcomeUnknownException`, with the `clTRID` and the command name, so that the caller can
  reconcile (for example with an `info` or the poll queue).

For HTTP there is no connection to rebuild: transport errors reach the caller classified, and
the only automatic resend is the one after "session not open" (Registro.it 2002/4015), which the
server did not execute.

`EppOutcomeUnknownException extends EppConnectionException`, so existing `catch` blocks still
work. The rule also fixes a gap of the HTTP transport today: a timeout after the POST was sent
currently raises a plain `EppConnectionException`, and the caller cannot tell it from a request
that never left.

### 3. Process model

**(a) and (b) with one implementation, bounded by a cross-process connection limit. (c) is
deferred; (d) is rejected.**

- A `ConnectionSession` lives as long as the client object. Under PHP-FPM that is one request:
  at most one connection and one login per request, whatever the number of commands. In CLI
  workers and queue consumers the same client lives across jobs and keeps its connection, with
  lazy keepalive, or `keepAlive()` called from the worker loop.
- The connection limit is a **lease** held from connect to close, not a slot per request:
  `ConcurrencyLimiterInterface` gains `acquire(): ConcurrencyLease`, with `FileSemaphore`
  keeping `flock()` on the slot file for the life of the connection. The kernel releases the
  lock when the process dies, so a crashed worker never leaks a slot.
- When no slot frees up within the wait timeout, the client throws `EppConcurrencyException`
  before connecting; nothing is sent.
- Long-lived workers hold their slot permanently: budget them explicitly (for example 1 of the
  EURid slots for the poll worker) so that web requests still find free slots.

Default size of the semaphore, configurable per client. It counts every connection of the
account on the host (section 5):

| Registry | Account limit | Default slots |
|---|---|---|
| EURid | 6 | 5 (one connection left for manual tools and the registrar web tools) |
| .it.com | 30 | 10 |
| Registro.it | 5 sessions (shared cookie: 1 used) | optional limit of concurrent requests |

### 4. Proxy placement

Not built. If the numbers ever require it (see "Revisit when"), it will be a separate package
with its own deployment, written in plain PHP with `stream_select()`, without an event-loop
dependency. On the PHP side it is one more `TransportInterface` with no session: the library
does not change.

### 5. Connection budget shared with other clients

The semaphore bounds only the processes that use eppresso. Any other software that logs in with
the same registrar account (another EPP client, a manual tool) must be counted in the budget:
leave its connections out of the slots, or move it to eppresso. Otherwise the "seventh
connection closes the oldest" of EURid can still close the sessions of either side.

## Consequences

- `EppConnection` is split: the HTTP code moves to `HttpTransport` and `SharedHttpSession`,
  with no change in behavior for Registro.it; the core keeps profiles, parsing, error mapping
  and logging.
- `TlsStreamTransport` and `ConnectionSession` make EURid and .it.com reachable; `ext-openssl`
  becomes a requirement.
- Commands declare whether they are retry-safe (`AbstractCommand` default: not safe;
  `check`, `info`, `poll req`: safe).
- New exception `EppOutcomeUnknownException`; new `ConcurrencyLimiterInterface::acquire()`.
- Every EURid request under PHP-FPM pays one handshake and one login; requests that need several
  commands pay it once. The connections are bounded: at peak, processes wait for a slot instead
  of closing each other's sessions. With 5 slots held for about half a second each, a host can
  serve about 10 EURid requests per second.
- The connection limit is enforced per host. A deployment on several hosts needs to split the
  budget or a shared limiter (e.g. Redis-based, behind the same interface).
- Applications must keep their .eu checks under 360 per minute (one name per check counts as
  one): caching recent results and rate-limiting searches belong to the application, not to the
  library.

### Revisit when

Reconsider the proxy (c) if any of these happens:

- the latency of interactive EURid or .it.com operations is not acceptable because of the
  handshake and login;
- `EppConcurrencyException` (no free slot) appears in production;
- the application runs on several hosts and a static split of the budget is too small;
- many more TCP registries (gTLDs) are added, each with its own limits.

## Measuring the connection cost

`tools/epp-tls-probe.php` measures connect, greeting and login from a host whose IP is
registered with the registry:

```bash
php tools/epp-tls-probe.php epp.tryout.registry.eu 700 5
EPP_LOGIN=… EPP_PASSWORD=… php tools/epp-tls-probe.php epp.tryout.registry.eu 700 5
```

It implements the RFC 5734 framing (lengths in bytes, reads and writes in loops). The result
does not change the decision unless the login alone takes seconds.
