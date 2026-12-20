# Development and release gates

Effective from iteration 01. These gates adapt the observed local ScheduledSend practices
to DevOps Bridge. No prior project's test results or publication authorization transfer here.

## Reference examined

Read-only inspection of `GLPI ScheduleSend/glpi-scheduledsend`: `docs/TESTING.md`,
`docs/QA-SUMMARY.md`, `docs/RELEASE-GATE-1.2.1.md`, `docs/MARKETPLACE-DB-REVIEW.md`,
Composer scripts and `.github/workflows/ci.yml`. These show revision-bound evidence,
isolated/native separation, native fresh/migration checks, explicit release authorization,
runtime manifests and verification of the actual distributed bytes.

## Definition of done for every iteration

| Gate | Required evidence | Blocking policy |
|---|---|---|
| Scope and design | Requirement/story IDs, verified GLPI APIs, threat and entity boundaries | No invented APIs or silent scope substitution |
| Runtime integrity | SHA-256 inventory of exact shipped paths, tied to source revision | Any runtime modification invalidates previous runtime acceptance |
| Logic and syntax | Unit/negative tests and supported PHP matrix | Failure blocks candidate packaging in CI |
| Quality | Domain PHPStan level 6, pinned-core adapter analysis level 1, PSR-12 | No blanket ignores/baselines used to hide new findings; report analysis scope |
| Security | RBAC/entity/CSRF/privacy review; dependency audit; tracked threat cases | Missing high-risk controls block the affected feature; high/critical findings block stable |
| Native integration | Fresh/repeat install, additive upgrade, deactivate/reactivate and uninstall | Offline stubs never substitute for native acceptance |
| Distribution | Allowlisted archive, one devopsbridge root, no tooling/secrets/lab data, SHA-256, standard SBOM | Deterministic package validation required from first iteration |
| Final artifact | Extract candidate into disposable GLPI; test those exact bytes and both plugin locations | Source-only tests cannot qualify a different archive |
| Publication | Current catalog metadata/URLs, external review, GO report and explicit authorization | No automated release/tag/catalog publication; existing assets immutable |

Each result is one of PASS, FAIL, NOT RUN, BLOCKED or NOT APPLICABLE with a reason.
NOT RUN/BLOCKED do not become PASS through lack of access or a green subset of CI.
Keep original failures and rerun evidence; do not rewrite historical reports. Coverage
percentages and end-to-end exactly-once guarantees need actual measurements/proof.

## Security starts before feature implementation

Every endpoint/use case must identify actor rights, source-object/entity/connection/project
scope, input/output limits, CSRF behavior, transfer policy, redaction and retention. Include
negative HTTP authorization tests when an endpoint is introduced. Workers must revalidate
revocation and policy. Shared transport needs tested TLS/SSRF limits before production use.
Remote writes need durable intent, concurrent lock/recovery and uncertain-outcome reconciliation.

Every persistence change needs a native DB API review, migration inventory and backup/restore
test. Any necessary raw DDL/statement must be explicitly inventoried with verified justification;
a local exception never implies Marketplace approval.

## Candidate versus approved distribution

Local development archives are QA candidates only. They may be built on a HOLD decision to
test packaging, but must never be presented as qualified releases. CI candidate artifacts
depend on the checks that can run now. Stable promotion additionally requires all native,
Azure, security, E2E and external catalog gates in RELEASE_CHECKLIST.md.

The package builder uses an explicit runtime/document allowlist. It excludes `tools/`,
`tests/`, CI, ignored downloads, development dependencies and the draft catalog XML.
The CLI POC stays in the developer checkout. Runtime dependencies are currently absent;
the builder refuses to silently omit them if added later. SBOM metadata covers packaged
components; dev-tool auditing remains a separate Composer control.

## Evidence format

Record source revision (or "unversioned workspace"), runtime manifest digest, environment,
tool versions, command/CI URL, exit code, result, artifact name/hash and residual risks.
Snapshot failures and operator-supplied evidence with their provenance. Re-run affected
checks after changes. Only observed final-artifact native results can close installation gates.
