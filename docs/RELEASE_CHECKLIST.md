# Release checklist and GO/HOLD

This is the reusable publication checklist under the owner's revised [1.0 scope](V1_SCOPE.md).
Unchecked boxes are a template, not the live acceptance result. The revision-bound decision
for the final 1.0.0 package is recorded in `RELEASE_ACCEPTANCE_1_0_0_FINAL.md` in the source
repository. Historical broader-roadmap HOLD reports are superseded as scope definitions,
not converted to PASS. Deferred features are not advertised as available.

GitHub release qualification and external catalog/Marketplace approval are separate decisions.
A release in a private repository does not establish public URL reachability or catalog approval.

- [ ] Confirm name/key availability, repository ownership, public support/security contacts.
- [ ] Pin declared GLPI 12 patches and runtime/database matrix; pass VM and Docker qualification.
- [ ] Pass install, interrupted upgrade/retry, disable preservation and local-only uninstall.
- [ ] Pass scoped connection CRUD, Entra/PAT auth, rotation and metadata discovery.
- [ ] Demonstrate ticket → User Story → real Tasks in Azure API and Boards UI.
- [ ] Pass partial-failure, concurrent execution and uncertain-result reconciliation tests.
- [ ] Pass current manual-observation privacy/no-auto-close and authorization tests; document that bidirectional sync/comments are deferred.
- [ ] Qualify bounded current delivery reads; document deferred polling, hooks, deployment evidence, approval gates and Zabbix.
- [ ] Verify scoped dashboard metrics, missing-evidence semantics, definitions and entity/project/period isolation.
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
