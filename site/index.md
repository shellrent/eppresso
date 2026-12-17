---
layout: home
title: eppresso, the EPP client for PHP

hero:
  name: eppresso
  text: The EPP client for PHP
  tagline: Talk to domain registries with typed commands and responses. Standard RFC EPP over HTTPS and TCP/TLS, plus the extensions of Registro.it, EURid, .it.com and the ICANN gTLDs.
  image:
    src: /eppresso-brandmark.svg
    alt: A cup of espresso, the logo of eppresso
  actions:
    - theme: brand
      text: Get started
      link: /docs/getting-started
    - theme: alt
      text: Introduction
      link: /introduction
    - theme: alt
      text: View on GitHub
      link: https://github.com/shellrent/eppresso

features:
  - icon: 🇮🇹
    title: Registro.it
    details: .it and edu.it over HTTPS, aligned to the Technical Guidelines v4.0. Reason codes, DNSSEC, typed poll messages and credit. Verified on the registry test environment.
    link: /docs/registro-it
  - icon: 🇪🇺
    title: EURid
    details: .eu over TCP/TLS with contact-ext 1.4, domain-ext 2.6, DNSSEC keys, name server and key groups and the registrar infos. Verified on the EURid tryout.
    link: /docs/eurid
  - icon: 🌐
    title: .it.com and ICANN gTLDs
    details: Login Security (RFC 8807), fee (RFC 8748), launch phases (RFC 8334), RGP (RFC 3915), secure authInfo transfer (RFC 9154) and a Verisign profile.
    link: /docs/generic-gtld
  - icon: 🔌
    title: Sessions that hold up
    details: One HTTPS session shared by every PHP process, or one TLS connection per process with keepalive. Connection limits across processes, and no blind resend of a command whose outcome is unknown.
    link: /docs/session-and-poll
  - icon: 🧾
    title: Typed from end to end
    details: Immutable DTOs checked against the registry rules before sending, a typed response for every command and exceptions that keep result code, reason, clTRID and svTRID.
    link: /docs/error-handling
  - icon: ✅
    title: Tested against the schemas
    details: Every request is validated against the official XSD schemas, the fixtures come from the registry documents, and PHPStan runs at level 9 also on the snippets of this documentation.
    link: /introduction
---

```bash
composer require shellrent/eppresso
```
