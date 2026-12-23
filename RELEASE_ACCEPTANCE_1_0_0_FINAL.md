# DevOps Bridge 1.0.0 — final release acceptance

Date: 2026-12-23 UTC / 2026-12-22 America/La_Paz.

**GO for this exact stable package in the existing private GitHub repository.**
**HOLD for public catalog/GLPI Marketplace submission and approval.** The owner authorized
completion, integration and release publication. Repository visibility remains unchanged.
This supersedes the development HOLD for this package; historical evidence is preserved.

## Immutable inputs

- Product version-freeze commit: `9395d8a05fb98ce982155e28f016e37a81e76b0f`.
- Archive: `glpi-devopsbridge-1.0.0.tar.gz`.
- SHA-256: `01aaf9f6a97fe8142d42367d183a4d985c664876690ca574024c98be4953b588`.
- Runtime-manifest SHA-256: `b4ce787fc6a879bce4be92694560bcdb2603238c2403fab72b539585595b2bc7`.
- Exactly 198 installed files under one `devopsbridge` root, without extra files/links.
- Two clean Windows builds and an independent Ubuntu build match byte-for-byte.
- Later changes are QA/evidence only. Publication requires the final merge to reproduce
  these bytes; the merge SHA is recorded in release-side `QA-METADATA.json`.

The allowlist excludes tests, tools, Git data, development dependencies, private fixtures,
sessions, keys, credentials and catalog proposal XML. Companions: SHA256SUMS,
RUNTIME-SHA256SUMS, sbom.cdx.json, QA-METADATA.json and this report. The SBOM builder's
qualification marker identifies the original QA build stage; this external decision
records the subsequent exact-byte qualification without rewriting the tested archive.

## Gates

| Gate | Result and practical scope |
|---|---|
| PHP | PASS: 26 unique offline suites and syntax on 8.3.38, 8.4.29 and 8.5.14 |
| Analysis/style | PASS: domain PHPStan level 6, pinned GLPI adapters level 1, PHP_CodeSniffer |
| Dependencies | PASS: Composer validation/locked audit, no advisories reported; no runtime Composer/npm packages shipped |
| Secrets | PASS: full selected source (~1.95 MB) and 107-commit history, redacted Gitleaks 8.30.0, no leaks found |
| MySQL/plugins | PASS: exact archive, MySQL 8.4/PHP 8.5, lifecycle/security/recovery and 10 browser tests |
| MySQL/marketplace | PASS: same archive, lifecycle/security/recovery and 10 browser tests |
| MariaDB/plugins | PASS: same archive, MariaDB 10.11/PHP 8.5, lifecycle/security/recovery and 10 browser tests |
| MariaDB/marketplace | PASS: same archive, lifecycle/security/recovery and 10 browser tests |
| Data lifecycle | PASS per cell: fresh/repeat install, interrupted additive upgrade recovery, disable/reactivate preservation, uninstall/reinstall |
| Drafts/recovery | PASS: scoped revision/generation conflicts, encrypted browser-saved payload, seven-day purge, rotation preservation across six populated encrypted groups |
| Durable operations | PASS: native outbox/association/authorization, independent-process locking, controlled rejected retry and uncertain-result fixtures |
| Traditional VM | PASS: GLPI 12.0.3/PHP 8.3.6/MariaDB 10.11.14; active 1.0.0/schema 0.1.10; exact 198 files |
| Backup | PASS: private coordinated database/config/key capture before upgrade, key unchanged through capture; previous runtime retained |
| Native UX | PASS: six browser cases; 36 pages, three languages, two themes, three viewports; preferences restored; save/append/Preview, empty fields and listing links |
| Live Entra readback | PASS: 20 field/state/assignee/hierarchy/correlation checks on synthetic 2359/2360; no new remote creation or retry |
| Security delta | PASS within finite source scope: two focused independent reviews and a fresh final delta reviewer found no concrete boundary violation |
| Transport | PASS: 25 actual cURL TLS/redirect/body/header/deadline/JSON/retry/POST checks plus three certificate/redaction checks, isolated networkless loopback |
| Translations | PASS: msgfmt checks reproduce shipped Spanish/French MO files; native EN/ES/FR UX passed |
| Catalog structure | PASS: 21 cached official-parser checks, versioned v1.0.0 download URL; external acceptance not claimed |
| Distribution | PASS: 10 adversarial/reproducibility tests, identical builds/installs, CycloneDX 1.6 official schema with offline references |
| GitHub Actions | NOT RUN by owner instruction; commits/merge use [skip ci]; no hosted green statuses fabricated |

Private machine-checked evidence: `stable-final-20261223-summary.json` in the authorized
lab evidence directory. It binds individual log digests to archive/manifest and verifies
four native cells, 40 container browser passes, six VM browser passes, 20 live read checks,
deployment, analysis, TLS, parser and SBOM. Prior approved live Entra creation remains
historical evidence in TICKET_UX_QA.md. The owner's earlier 2357/2358 Boards confirmation
is manually supplied evidence. Legitimate later Task batches do not duplicate the parent.

## Security scope

The prior finite baseline audit is context, not fresh certification of changed code.
Read-only delta reviews covered draft storage/mutex/CAS, native policy refresh, flow
enrollment/status/processing, confirmation binding, UI rendering, metadata cron/transport
and registration. A distinct final reviewer verified no runtime logic changed during
the stable version freeze. Reviewers executed no target code or live probes and performed
no cryptanalysis. Functional QA is separately identified above.

Metadata refresh makes no Azure Work Item changes; it does write local cache/attempt
timestamps and purge expired drafts. Browser deadlines apply to draft save/discard only;
remote creation retains durable intent and uncertain-outcome reconciliation. No confirmed
high/critical finding or unresolved source-grounded candidate was identified in scope.
Deployment proxy controls and future processes/providers are not certified by this review.

## Preserved failures and limits

- First clean-export MySQL run: 9/10 browser cases; the READMY fixture rejected the new
  export directory. A QA-only path guard now confines the reader to that export's private
  container scratch directory. The unchanged archive passed all four cells on run 2.
- First native-analysis attempt could not access root-created scratch; run 2 used the
  correct local access and passed. No product change was needed.
- VM browser suite passed 6/6; its first readback lacked a retained fixture. A new UTF-8
  fixture was derived from immutable synthetic approval. The next attempt assumed no
  follow-up batch existed. The verifier now requires one original kind=create operation
  while allowing legitimate later Tasks. Final readback passed all 20 checks. No provider
  state, permission or original operation was altered to make checks pass.
- Genuine QA sessions were destroyed and transport files removed.
- Automatic review blocked a broad upstream filename search; explicit pinned-core reads
  resolved access. The source-review access blocker is closed.
- Automatic review blocked fresh online npm audit due to external metadata transfer.
  The unchanged lock matches the retained 2026-12-21 zero-advisory report: SHA-256
  `9e3e7d6bf59027c66c72f543d6eeff4f71581708993ecc32995369aec94153aa`.
  This is historical evidence, not a fresh query. npm dependencies are QA-only and
  excluded from the plugin; the current Composer audit passed independently.

## Scope and distribution

Included: scoped connections/discovery, Entra/PAT, guided rich-text story/Task creation
with real hierarchy, templates, existing/shared same-entity links and later Tasks,
durable recovery, encrypted drafts, metadata maintenance, retained manual observations,
bounded linked PR/run reads and the local dashboard. GLPI retains ticket validation
and closure authority; no automatic closure or private attachment transfer is introduced.

Deferred by owner: Zabbix, bidirectional sync/comments, hooks/polling, full delivery
ingestion, deployment gates and routing/import-export/API expansion.

Compatibility: GLPI **12.0.3 only**, PHP 8.3–8.5, MySQL 8.4/MariaDB 10.11 as tested.
The repository remains private. Public URL reachability, name/key reservation, catalog
submission and Marketplace approval are unqualified. This GO covers the private GitHub
release only; it is not Marketplace approval or anonymous public availability.
