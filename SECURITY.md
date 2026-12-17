# Security Policy

## Supported Versions

Security fixes are released for the latest minor version and applied to the `main` branch.

## Reporting a Vulnerability

**Please do not report security vulnerabilities in public issues.**

Report them privately with GitHub's
[private vulnerability reporting](https://github.com/shellrent/eppresso/security/advisories/new),
or by email to **tobia.zanarella@shellrent.com**.

Include in your report:
- A description of the vulnerability
- Steps to reproduce (with anonymised credentials if applicable)
- The potential impact
- Any suggested fix, if you have one

### What to expect

- **Acknowledgement** within 48 hours of your report
- **Status update** within 7 days (confirmed, rejected, or in progress)
- **Fix and disclosure** coordinated with you once a patch is ready

We follow responsible disclosure: we ask that you do not publish or share details of the vulnerability until a fix has been released.

## Security Considerations

eppresso handles EPP credentials (registrar login and password) and communicates with domain registry servers. Keep the following in mind:

- **Session files** — the `FileSessionStore` file contains the session cookie, which gives access to the open EPP session: keep it in a private directory, not in `/tmp`. The files are created with mode 0600
- **Logs** — the PSR-3 records hide passwords (also `loginSec`), authInfo values, cookies, authorization headers and URL credentials, but `debug` records contain the complete XML with the personal data of contacts: keep `debug` off in production or use `new Redactor(maskPersonalData: true)`, and protect the log files
- **Credentials** should never be committed to version control
- **TLS verification** is enabled by default (`'verify' => true` in the Guzzle client) — do not disable it in production
- **AuthInfo passwords** are transmitted as EPP XML payloads — ensure your transport channel is TLS-secured
