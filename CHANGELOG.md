# Changelog

## 0.1.0-dev — Unreleased

- Added authenticated discovery and scoped caching of project work-item types, field
  constraints/defaults/allowed values and states, preserving unknown derived fields safely.
- Added eight separate native profile permissions and default-deny ticket transfer policy.
- Added local diagnostics for inactive connections and unsaved credentials/settings.
- Qualified live read-only Azure discovery and isolated native schema 0.1.2 lifecycle;
  fixed schema-cache handling for same-process uninstall/reinstall.

- Added entity-scoped administrative connection creation/editing, blank-secret preservation,
  GLPIKey encryption/rotation registration, Entra client-credentials acquisition and PAT fallback.
- Added a bounded read-only project test, public IPv4 DNS pinning and native reauthentication.
- Added connection/authentication/HTTP negative tests and native connection UI/security tests.
- Schema 0.1.1 adds the connection table; uninstall removes local connections only.

- Initial GLPI 12 research and architecture decisions.
- Native lifecycle scaffold and restricted administrative information tab.
- Azure project connectivity CLI POC and child hierarchy preview generation.
- Offline validation suite, baseline CI and product planning documentation.
- Live lifecycle, Azure integration and E2E qualification remain pending.
- Adopted revision-bound ScheduledSend-style quality gates, locked PHPStan/PHPCS tools,
  redacted secret scanning and reproducible candidate packaging with SHA-256/SBOM.
- Added an aligned native HTTP settings form, configuration shortcut and original SVG mark.
- Added native VM lifecycle probes and Playwright configuration/authorization/CSRF tests.
- Qualified the scaffold on a real GLPI 12.0.3 VM, with native lifecycle, both plugin locations,
  responsive/theme/translation checks, a schema-validated SBOM and logical snapshot restore.
- Fixed SVG MIME detection and widened translated form labels following native visual QA.
- Compared NexTool's public module capabilities and added local field-rule/empty-policy,
  privacy-grant and classification-routing engines plus a synthetic dry-run CLI.
- Added explicit shared-link, action-right/API, safe catalog import/export and polling
  requirements to the 1.0 backlog; these native integrations remain pending.
