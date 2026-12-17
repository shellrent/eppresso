# Documentation Agent Notes

## Sources

The official registry specifications are kept outside the repository; do not commit the PDFs.

When documentation and source code disagree, verify against the current versions:

- Registro.it: `Linee_Guida_Tecniche_Sincrone_v4.0.pdf` (Synchronous Technical Guidelines v4.0, 2026-11-23)
- edu.it: `Registro_EDU_Linee_Guida_ITA.pdf` (edu.it addendum v1.0, 2018-08-01) and `Registro_EDU_Regolamento_ITA.pdf`
- Registro.it assignment rules: `Regolamento_assegnazione-v8.1.pdf`
- EURid: `registration_guidelines_-_part_2_-_epp_june2026.pdf` (Registration Guidelines Part 2, June 2026)
- .it.com: `it.com_integration_epp_v_1.9.pdf` (EPP integration manual v1.9)

Registro.it code follows v4.0 and the EURid namespaces and contact and domain rules follow June 2026. Parts of the EURid code (delete, transfer, DNSSEC, info parsing) and the .it.com code (v1.8) still follow older revisions; the alignment work is tracked in the project issues.

The PDFs are readable with Ghostscript when poppler is not installed:
`gs -q -dNOPAUSE -dBATCH -dSAFER -sDEVICE=txtwrite -o out.txt file.pdf`.

## Writing

- Describe what the library does today. If a specification feature is not implemented, or a
  registry is not reachable, say so plainly and link the GitHub issue that tracks it.
- Keep the registry support matrix and the known limitations in `README.md` up to date.
- Keep the numbered files in `docs/` aligned with the README and indexed in `docs/README.md`.
- PHP snippets must use existing classes and methods with their current signatures:
  `composer docs-check` extracts every ```php block of `README.md` and `docs/` and runs PHPStan
  level 9 on it (also in CI). `$client` is typed as `RegistroItClient` in `06-registro-it.md`,
  `EuridClient` in `07-eurid-eu.md`, `ItComClient` in `09-it-com.md` and `EppClient` elsewhere
  (see `tools/extract-doc-snippets.php`). Snippets must be complete statements with their `use`
  lines.
- Use `FileSessionStore::forEndpoint()` with a private persistent directory in examples, never
  `/tmp`, and keep `sessionTimeout` below the registry idle timeout.
- The guides are also the pages of https://eppresso.shellrent.dev (VitePress, `.vitepress/config.mjs`).
  Write links as relative paths of the source files, as GitHub needs them: the site rewrites them to
  its routes and sends links to non-page files to GitHub. A new guide goes in `ROUTES` and in the
  sidebar; `npm run docs:build` fails on dead links.
