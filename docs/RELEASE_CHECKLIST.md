# Release checklist and GO/HOLD

Current decision: **HOLD**. The implemented scaffold has native VM evidence in
[VM_QA_REPORT.md](VM_QA_REPORT.md); product-wide stable criteria below remain open.

- [ ] Confirm name/key availability, repository ownership, public support/security contacts.
- [ ] Pin declared GLPI 12 patches and runtime/database matrix; pass VM and Docker qualification.
- [ ] Pass install, interrupted upgrade/retry, disable preservation and local-only uninstall.
- [ ] Pass scoped connection CRUD, Entra/PAT auth, rotation and metadata discovery.
- [ ] Demonstrate ticket → User Story → real Tasks in Azure API and Boards UI.
- [ ] Pass partial-failure, concurrent execution and uncertain-result reconciliation tests.
- [ ] Pass field authority, comment privacy, no-auto-close and synchronization loop tests.
- [ ] Pass authenticated event/polling, delivery evidence, native change gate and optional Zabbix tests.
- [ ] Verify all dashboard KPIs and entity/project/period isolation.
- [ ] Pass unit, integration, Playwright E2E and authorization negatives.
- [ ] Pass PHPStan, code standards, dependency/license audit and secret scan.
- [ ] Resolve all high/critical findings; record reviewed lower-severity exceptions if any.
- [ ] Compile/test English/Spanish/French catalogs; verify light/dark, mobile and accessibility.
- [ ] Rehearse backup/restore and finish user/admin/release documentation.
- [ ] Validate catalog XML with current accepted schema/parser; fill approved public URLs.
- [ ] Add actual logo and synthetic-data screenshots; complete Marketplace review requirements.
- [ ] Build twice from fixed inputs with normalized archive paths/order/owners/timestamps.
- [ ] Verify exactly one devopsbridge root; no secrets, tools, caches or local sources.
- [ ] Produce glpi-devopsbridge-1.0.0.tar.gz, SHA-256 and standard SBOM.
- [ ] Attach redacted evidence per traceability row and issue a reviewed GO/HOLD report.
- [x] Owner authorized future GitHub stable release publication on 2026-12-20 under
      `kenllyacosta`, conditional on completing the roadmap and all stable quality gates.
      Catalog/Marketplace approval remains separate; this does not authorize an early stable release.

A future GO report must list tested revisions, environment/tool versions, results and evidence
locations, residual risks, compatibility claims and approver. Unavailable mandatory evidence
means HOLD. A green baseline workflow alone cannot authorize a stable release.
