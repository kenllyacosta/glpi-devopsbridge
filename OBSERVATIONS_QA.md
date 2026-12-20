# Manual observation qualification — in progress

Stable decision: **HOLD**. Schema 0.1.8 adds manual inbound observation only.
It does not complete the synchronization milestone or qualify a stable release.

## Qualified candidate so far

- Runtime source: `b801446056e4593a8fa8db973da2a976945bc4d0`.
- [CI 50684260011](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50684260011):
  all ten jobs PASS; PHP 8.3–8.5, pinned GLPI 12.0.3 adapter analysis, native lifecycle,
  four MySQL/MariaDB × plugins/marketplace Docker cells, audit/secrets/gettext/package.
- Offline: 692 checks, including 138 observation domain/reader/collector checks.
- Each native environment: 150 existing outbox/association/batch/authorization checks
  and 44 new encrypted observation/revision/scope/audit/concurrency checks.
- Archive: `97a3d78d699e839284efa80236abe33a8e6dbfcc725867928985d3ffa37fa998`.
- Runtime manifest: `a8845925d4a693d9f1c419a3a4c446760a26106f7dd873288baf55b09f854b36`.
- CI artifact 17389367669 ZIP:
  `b8d583e3ff5d1d69cde84d7db8fbefbaf31834a4ffa54b53a51ea41626727174`.
- Independent clean Git-archive Windows build at source-only successor `6007410`
  produces the identical candidate archive and manifest. Separate QA source archives
  never enter the plugin directory.

Traditional VM: GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14, Ubuntu 24.04.5.
Private database and matching GLPI key backup precede migration. Whole-directory
replacement, native forced install/activation and independent www-data verification
PASS for all 154 installed files. Upgrade log:
`observation-b801446-upgrade-attempt-01.log` in the private lab evidence directory.

The separate `devopsbridge_catalog_lifecycle` database passed fresh/repeated installation,
deactivate/reactivate, preservation, uninstall/reinstall and 150 + 44 native checks.
The shared sandbox installation was never uninstalled for these tests.
Log: `observation-native-full-lifecycle-attempt-01.log`.

## Preserved failures

- Initial source `d1d790b`, [CI 50683862173](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50683862173):
  corrupted ciphertext was rejected but JSON decoding escaped the review-hold exception
  boundary. `b801446` normalizes it without erasing/replacing the cache. Full native and
  Docker repetitions PASS. The failed candidate was not deployed to the VM.
- QA extraction attempt rejected the valid root directory `devopsbridge-qa` because a
  preliminary prefix assertion required a trailing slash. Extraction had not occurred.
  The second attempt explicitly validates canonical root components, regular files or
  directories, no symlinks/hardlinks/traversal and budgets before extraction.
- `observation-native-clone-attempt-01.log`: the old disposable clone still had schema
  0.1.7 and correctly rejected an INSERT using `sync_enabled`. Native upgrade precedes
  attempt 02, which PASSes all 44 checks. Complete lifecycle repetition also PASSes.
- `observation-http-attempt-01.log`: the new test incorrectly expected a missing legacy
  CSRF token to reject a same-origin request. Pinned GLPI 12 `CheckCsrfListener` uses
  protected Fetch Metadata/Origin headers; the legacy Session token helpers are deprecated
  no-ops. The request correctly redirected after an authorized observation. The test now
  verifies cross-site, same-site, invalid Fetch Metadata and cross-origin fallback rejection
  and an independent same-origin SYNC-right denial. No legacy token code was added.

## Remaining acceptance

The actual tracked sync-only role is profile/user 11, assigned synthetic ticket 10.
Its VIEW/SYNC grants do not include CREATE/LINK/UNLINK/HISTORY/configuration/catalog.
An original queue digest was saved privately before HTTP observations.

HTTP refresh, native-origin permission negatives, entity isolation, shared-root privacy,
independent Azure hierarchy reads, no-operation-mutation proof, screenshots and native
Spanish/French light/dark/mobile alignment: **NOT RUN** at this report revision.
Final documented archive reinstallation and complete regression: **NOT RUN**.
Live Entra ID and broad Azure process compatibility remain separate unresolved gates.

No remote Work Item writes, automatic ticket closure, provider comments, identity transfer,
Service Hooks or scheduled jobs are introduced by this increment. Marketplace approval
and stable release publication are not claimed.
