# Linked Pull Requests UI and local qualification — 2026-12-21

Decision: **HOLD for stable publication**. The manual PR view is implemented and qualified
within the limits below. No GitHub Actions, push, PR, merge, tag, release or visibility
change was performed. This increment does not complete US10–US20 or stable 1.0 acceptance.

## Exact distributed candidate

- Runtime source: `ce4c6d73b7f9af0d558fa14248c14fd728903bf8`.
- QA extensions: `5d8d31b81a1890593c727b81b9bba8644fec44da`; test-harness fixes:
  `a76bdf632b35f390c9a8270114225f018da04d0c`. Additional native rendering probe is test-only.
- Version `0.1.0-dev`, schema `0.1.8`; no new persistent tables or rights.
- Archive SHA-256: `b73638a56266a96fc00796a9ad64d4ba0eea7ad195feddf9d6457b6da55e28bc`.
- Runtime manifest SHA-256: `9610f658b79ee1d7b359f63392b77f0a6c170c2c7628082a1508fa4681b9d741`.
- 179 distributed files. Independent Windows/Ubuntu builds matched all candidate bytes.
- Hardened extraction and exact installed-file verification passed on the traditional VM
  and all four local Docker cells. QA-only additions leave all four candidate assets identical.
- Coordinated main/clone database and matching key backups preceded native installation
  and mutable clone probes. Installation replaced the entire extracted plugin directory;
  previous code is retained outside the web root. No live overlays or GLPI core changes.

## Delivered behavior

The ticket integration now links to **Linked Pull Requests**, with native Twig fields,
responsive alignment and Spanish/French catalogs. GET is local only. A POST refresh derives
the associated parent, project, repository and PR references server-side; arbitrary remote
IDs are never accepted from the form. VIEW/ticket access is mandatory; a live refresh also
requires SYNC, native ticket UPDATE, an active synchronization-enabled connection, current
metadata and a valid owner/association. Native GLPI Origin/Fetch Metadata applies.

Requests are bounded to 16 KiB and ten actions/session/minute; at most eight native PR
links are followed. Project identity, Work Item type/revision, association version, owner,
actor and connection policy are revalidated around reads and before rendering. Any failed
read or scope/revision drift discards the entire response. Results are not persisted or
cached; no ticket, Work Item, pipeline, source content, artifact or deployment is modified.

`NativeExecutionState` rereads the real plugin/global execution state for manual observation
and PR capabilities, rejecting disabled/suspended/unknown states despite stale request
caches. The native absent-mode default is allowed, replicas rejected. This is not the
historical generation/revision guard required for bidirectional mutations.

## Results

| Validation | Observed result |
|---|---|
| Full offline PHP suite | PASS, 1,140 checks each on Windows PHP 8.3.38, 8.4.29 and 8.5.14; final runs reject stderr diagnostics |
| Domain static analysis | PASS, configured PHPStan level 6 on all three PHP versions |
| Native adapter static analysis | PASS, level 1 against pinned GLPI 12.0.3; current project source explicitly scanned |
| Runtime PSR-12 | PASS on all three PHP versions |
| Dependency/manifest controls | Strict Composer validation PASS; unchanged dependency lock has a current no-advisory audit |
| Secret scan | PASS, redacted current-source Gitleaks; not a full OWASP/security certification |
| Distribution tests | PASS, 10 reproducibility/inventory/path tests |
| SBOM | PASS, CycloneDX 1.6 against checksum-pinned official schemas, no network reference resolution |
| Traditional VM | PASS, GLPI 12.0.3 / PHP 8.3.6 / MariaDB 10.11.14, exact 179 installed files |
| Native delivery logic/provenance | PASS, 69 synthetic checks plus six installed-class provenance checks |
| Fresh native execution state | PASS, 10 isolated clone checks; stale cache ignored and original state restored |
| Populated native Twig rendering | PASS, three synthetic escaping/minimization/row checks; no fabricated authenticated session |
| Native browser negative/layout tests | PASS, 3 tests including role/entity/origin/input/method/rate boundaries and 18 language/theme/viewport combinations |
| Real Entra read-only flow | PASS, fresh native discovery and existing story 2355 read; zero PR links, correct empty response, zero remote writes |
| Real populated PR response | NOT RUN; no approved populated native PR fixture selected |
| Live pipeline run and Assigned To | NOT RUN; approved fixture/identity information requested, no identity guessed |
| Hosted CI and stable/publication gates | NOT RUN / HOLD, as requested; no gate silently waived |

PHP 8.4/8.5 portable tools were obtained from the official Windows PHP release index and
verified with its published SHA-256. Their tool-only archives are excluded from distribution.
Final local logs: `.qa-tmp/linked-pr-final-20261221143140/` in this worktree.

## Local Docker matrix

All cells used the exact candidate and pinned official GLPI image, sequentially on the lab VM:

| Database | Plugin location | PHP | Result |
|---|---|---|---|
| MySQL 8.4.13 | plugins | 8.5.14 | PASS |
| MySQL 8.4.13 | marketplace | 8.5.14 | PASS |
| MariaDB 10.11.20 | plugins | 8.5.14 | PASS |
| MariaDB 10.11.20 | marketplace | 8.5.14 | PASS |

Each cell passed native fresh/repeat installation, disable preservation, local uninstall,
reinstall, 150 outbox/association/authorization checks, 44 observation checks, 18 row-lock
checks, 35 advisory-lock checks, 39 key-rotation preservation checks with exact database/key
restoration, 39 rich-text checks, 69 delivery checks and ten execution-state checks. Native
browser coverage includes the actual delivery route with a storage-only synthetic ticket,
mobile layout, assets/PAT controls and the four classic plugin-list links. Containers and
volumes for all four dedicated QA projects were removed successfully. No VM database,
native key or Azure credentials were copied into containers. The main GLPI site remained HTTP 200.

The extra populated-Twig rendering probe ran on the VM only, not in those four matrix cells.

## Preserved failures

- First Docker MySQL/plugins attempt stopped at the rich-text probe with “Could not open
  input file”. The transferred host fixture had mode 600, and that probe alone lacked the
  chmod applied to the other copied probes. The harness now explicitly grants read access
  inside the disposable container. All four cells passed on attempt 02; attempt 01 remains.
- First linked-delivery unit pass exposed acceptance of an explicit null relations value
  through null coalescing. It is now rejected before any PR request.
- PHP 8.5 initially emitted a deprecation in the isolated mutex mock's null array offset.
  The mock now models SQL NULL explicitly. Its 29 checks passed on all three runtimes,
  followed by clean complete suites. No warning suppression or runtime behavior change.

## Private VM evidence and cleanup

Under `/home/ubuntu/devopsbridge-lab/evidence/`:

- `linked-ui-v1-native-analysis.log`
- `linked-ui-v1-native-linked-delivery-attempt-02.log`
- `linked-ui-v1-native-execution-state-attempt-02.log`
- `linked-ui-v1-native-render-attempt-01.log`
- `linked-ui-v1-browser-attempt-01.log`
- `linked-ui-v1-live-attempt-01.log`
- `linked-ui-v1-container-{mysql,mariadb}-{plugins,marketplace}-attempt-02.log`
- `linked-ui-v1-sbom.log`, `linked-ui-v1-final-installed-exact.log`

Per-cell detailed evidence remains in the private container source's `.qa-tmp/` directories.
No GLPI screenshots were exported. Browser preferences were restored. Connection 15 remains
active with transfer/sync disabled; 16–18 remain inactive with transfer/sync disabled. No
credential was created, rotated or revoked. The native `glpi` account remains active;
`normal`, `post-only` and `tech` remain inactive as authorized.

## Remaining stable blockers

Complete historical edit/lifecycle guards before native field mutations; then qualify
bidirectional field authority, identity mapping, private comments, loop control and native
scheduled automation. Service Hooks, full Repos/Pipelines/tests/deployments, native change
approval gates, optional Zabbix, dashboard, process/access matrices and complete catalog,
documentation, recovery and stable security qualification remain open. Current read-state
fences and a green local matrix do not make those features complete or authorize 1.0.
