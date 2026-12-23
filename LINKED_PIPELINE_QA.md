# Native associated pipeline observation — 2026-12-21

Decision: **PASS for the bounded read-only increment; stable 1.0 remains HOLD**.
Source branch: `feat/linked-pipeline-run`, based on `936ce3e`. See
STABLE_READINESS_20261221.md for the committed requirements still lacking implementation.
No stable version/tag, GitHub push, Actions run, merge, release or visibility change occurred.

## Behavior and authority

The native ticket delivery page now includes aligned Pipeline ID/Run ID controls and a
minimal run report using GLPI fields/Twig. It supports the same current ticket READ/UPDATE,
VIEW/SYNC, exact-entity connection, enabled observation and reviewed metadata requirements
as the existing linked PR reader. Source association, actor, connection fingerprint and
plugin execution state are freshly checked around remote reads and before presentation.

`LinkedPipelineRun` verifies project GUID/name, parent project/type/revision and the build's
Work Item references before requesting run metadata. The authorized parent must be present.
It rejects foreign/unrelated, malformed, duplicate, oversized and changing references.
The list budget is 200, using a 201-result sentinel; it does not present truncated evidence
as complete. References and parent revision are checked again before returning a report.
This is bounded optimistic observation, not an atomic transaction across Azure requests.

The report shows only identifiers, name, state/result and UTC timestamps. Its HTTPS link is
constructed locally; provider URLs, variables, YAML, resource details, logs and artifacts
are neither exposed nor followed. The result is transient, with no new persistence/migration.
There is no queue/deploy/approval action and no ticket closure or field synchronization.
Spanish/French strings were added and MO files compiled with `msgfmt --check --check-format`.

## Exact candidates

| Item | SHA-256 / result |
|---|---|
| v1 archive, Docker matrix input | `dbdb25489d92f34de23aa9bb7e515567de378aff0c41ef5c4274b7e79f505a7f` |
| v2 final archive | `2d7328278c7868a99300464642900feaefd6d1616e3803debf33ea6f35a0e067` |
| Both runtime manifests | `5c75eb581290d51ca7bc0dfd2a19f44a38e0492a4eafd238d1a047c12351305a` |
| Final installed inventory | 180 files exactly match v2; no extra files or links |
| SBOM | 178 packaged components; CycloneDX 1.6 official schema PASS |

Local outputs are in `dist/linked-pipeline-v1/` and `dist/linked-pipeline-v2/` in this worktree.
They remain unqualified development QA candidates named `0.1.0-dev`, not stable releases.
v2 changes only whitespace/heading structure in DELIVERY_READERS.md from v1; runtime manifests
are byte-identical. Docker used the exact v1 archive. Final VM installed-byte, populated Twig,
browser, real-denial and preservation proofs ran against v2. Do not describe Docker as having
tested the entire v2 archive. Final source-to-v2 byte equality and repeat-build equality passed.

## Results

| Check | Result and scope |
|---|---|
| Offline Composer test entrypoints | All 23 PASS on PHP 8.3.38/8.4.29/8.5.14; final added negatives also PASS on all three |
| Associated-run negatives | Final 89 checks: fresh authorization at all 13 boundaries, project/root/pipeline/run IDOR, schema/list budget, privacy and races |
| Base delivery reader suite | 113 checks, also exercised by the associated-run script |
| Syntax | 177 PHP files PASS; modified JS syntax PASS |
| PHPStan / standards | Domain level 6, pinned native adapter level 1 and PSR-12 PASS; no new suppressions |
| Dependencies/secrets | Composer validate and current locked audit PASS (no advisories); Gitleaks source scan PASS |
| Package controls | Ten packaging tests PASS; deterministic builds, unchanged runtime manifest and final source/archive equality PASS |
| Native populated rendering | Installed provenance, PR/run escaping, allowlisted output, native number fields and safe external link attributes PASS |
| Native browser | Three tests PASS; anonymous, action-specific rights/entity negatives, Origin/body/method/quota checks; 18 language/theme/viewport combinations |
| Live native browser | One test PASS after bounded fixture activation; both numeric fields align at 1440/844/390; unrelated run returns 400; prior flags restored |
| Independent Azure denial | Known QA story 2355 vs run 3014 rejected for missing association after exactly three GETs; run metadata never requested |
| Independent preservation | 35 checks PASS: story 2357/Task 2358, all 18 authored fields, exactly one run 3014, main unchanged, original connection/credential preservation and QA flags restored |

The unrelated-run diagnostic is an operator-only sandbox test, not evidence that a disabled
connection can be used by a native caller. It uses a protected real administrator session and
the existing encrypted Entra credential under the narrowly approved QA context. Native browser
actions continue to enforce enabled observation and the shared TicketSyncPolicy.

Positive native run rendering is synthetic. A real run associated with the authorized parent
has not been qualified; run 3014 has no Work Item association. No remote link, file, branch,
pipeline definition or Work Item was modified in this increment. No raw logs/artifacts downloaded.

## Docker runtime matrix

All four exact-v1 cells passed on attempt 02 using official pinned GLPI 12.0.3/PHP 8.5.14:

| Engine | Location | Result |
|---|---|---|
| MySQL 8.4.13 | plugins | PASS |
| MySQL 8.4.13 | marketplace | PASS |
| MariaDB 10.11.20 | plugins | PASS |
| MariaDB 10.11.20 | marketplace | PASS |

Each included native lifecycle, installation/disable preservation/local uninstall/reinstall,
outbox/association/authorization, observations, ticket locks, key rotation/restoration,
rich text, linked delivery, populated Twig, execution-state and browser probes plus exact
installed-file verification. These cells include the original 85 associated-run cases;
the final four additional pipeline/run mismatch assertions passed separately on all three
portable PHP versions and the native VM. All dedicated containers and volumes were removed.
No VM database/key or Azure credential was copied into a container.

## Preserved failures and corrections

- The first unprivileged installed-byte comparison could not traverse the existing private
  www-data plugin directory. The root read-only verification passed; no verifier was weakened.
- A native probe initially could not traverse the operator's private home; another preparation
  attempt lacked bootstrap.php. Probes were installed in a root-owned/www-data-readable private
  `/var/tmp` directory instead of opening the home directory.
- Initial populated rendering used stale Twig cache. A first command used an invalid cache
  namespace; the verified GLPI 12 `cache:clear` command cleared both lab/clone contexts. Final
  installed rendering passed without template fallback or assertion suppression.
- Docker attempt 01 lacked a native fixture in the copied operator source. The full reviewed
  test/tool bundle was transferred; all four attempt-02 cells passed. Cleanup ran on failure.
- The first live alignment assertion sampled the two controls in separate frames during
  responsive layout transitions. The final test polls both bounding rectangles in one browser
  evaluation and retains the same one-pixel tolerance; it passed at all three widths.
- A local candidate-equality diagnostic had an extra closing parenthesis; its corrected
  command passed. A trailing documentation blank line was corrected in v2 with identical runtime.
- The first SBOM validation used an unavailable `referencing` module. The installed jsonschema
  resolver validated against the already pinned local official schemas, with external retrieval
  denied. The original failure and successful attempt 02 remain separate.

## Evidence and final state

Private VM logs under `/home/ubuntu/devopsbridge-lab/evidence/`:

- `linked-pipeline-v1-native-analysis.log`
- `linked-pipeline-v1-native-render-attempt-{01,03,04,05}.log`
- `linked-pipeline-v1-cache-clear.log`, `linked-pipeline-v1-cache-clear-attempt-02.log`
- `linked-pipeline-v1-browser-attempt-01.log`, `linked-pipeline-v1-live-attempt-{01,02}.log`
- `linked-pipeline-v1-container-{mysql,mariadb}-{plugins,marketplace}-attempt-02.log`
- `linked-pipeline-v1-container-mysql-plugins-attempt-01.log`
- `linked-pipeline-v2-final-installed-exact.log`, `linked-pipeline-v2-native-final.log`
- `linked-pipeline-v2-browser-final.log`, `linked-pipeline-v2-real-denial.log`
- `linked-pipeline-v2-preservation-final.log`, `linked-pipeline-v2-sbom.log`, `linked-pipeline-v2-sbom-attempt-02.log`

Main GLPI remains on its existing database; only plugin candidate files changed. No GLPI core
files or accounts were modified. Connection 15 remains active with transfer/sync disabled;
connection 16 is inactive with transfer/sync disabled and its original credential preserved.
Native browser preferences were restored. Screenshots stayed private in the lab.
