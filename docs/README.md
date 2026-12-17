# Documentation

User guides for eppresso. Start with the root [README](../README.md) for the registry support
matrix and the known limitations.

1. [Getting Started](01-getting-started.md): installation, client configuration, sessions, logging
2. [Domain Commands](02-domain-commands.md)
3. [Contact Commands](03-contact-commands.md)
4. [Host Commands](04-host-commands.md)
5. [Session and Poll](05-session-and-poll.md)
6. [Registro.it (.it, edu.it)](06-registro-it.md)
7. [EURid (.eu)](07-eurid-eu.md): TCP/TLS, verified on the tryout
8. [Error Handling](08-error-handling.md)
9. [.it.com](09-it-com.md): TCP/TLS, not verified on the registry yet
10. [Generic gTLD / ICANN](10-generic-gtld.md): extensions, clTRID, Verisign; not verified on a registry

Architecture decisions:

- [ADR 0001: Transport, session and process model](architecture/0001-transport-and-session.md)
  (accepted)

The official registry specifications are not distributed with the package; see
[`AGENTS.md`](AGENTS.md) for the versions the documentation follows.
