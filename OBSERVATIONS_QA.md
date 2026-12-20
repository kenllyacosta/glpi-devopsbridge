# Manual Work Item observation qualification

Bounded experimental manual observation runtime: **PASS** for the exact tested archive.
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
- Although the first geometry check passed, visual inspection of the Spanish dark mobile
  screenshot found excessively narrow, broken title lines and low-contrast table captions.
  The follow-up uses native nowrap/responsive-table and muted-caption classes. This runtime
  change invalidates the earlier runtime's visual acceptance; the corrected exact archive,
  layout and affected regressions must pass again before qualification is closed.

## Remaining acceptance

The actual tracked sync-only role is profile/user 11, assigned synthetic ticket 10.
Its VIEW/SYNC grants do not include CREATE/LINK/UNLINK/HISTORY/configuration/catalog.
An original queue digest was saved privately before HTTP observations.

HTTP source `c34f29d`, SHA-256
`d6f54d7caa38582fcedc3da325d340a69d834d5535a454f75f74a7a40525873a`:
`observation-http-attempt-02.log`, **PASS**, one scenario / 13.5 seconds. It verifies:

- SYNC-only reference technician refreshes existing parent 2338 and exactly its five
  real children 2339/2340/2345/2346/2347; no CREATE or configuration grant.
- Native cross-site/same-site/invalid Fetch Metadata and foreign-Origin fallback rejection.
- Foreign-entity reads/writes denied; VIEW-only creator reads the same authorized cache
  but cannot refresh through a native same-origin request.
- Creation queue completion is not remote Task completion (observed 0 / 5).
- GET reload retains the same observation; HISTORY remains hidden without its right.
- Desktop/mobile screenshots and no page overflow; original sync/transfer flags restored.

`observation-independent-attempt-01.log`: **PASS**, 40 independent native/GET-only Azure
checks, all 154 installed files reverified. It checks the original queue digest, dedicated
profile rights, encrypted retained cache, source ownership, actual parent/child revisions,
real relations, open tickets, restored configuration and authorized default-account state.

`observation-layout-attempt-01.log`: **PASS**, one scenario / 4.2 seconds, source `d6b6872`,
script SHA-256 `fabdc906c381813c5a5bbfc043b2b5befb3d6d9c28268204c2e76b4e097228cc`.
Spanish dark and French light headings, aligned native value columns, responsive table,
390px viewport, dropdown width above 200px and bounds within viewport. Four screenshots
are retained privately. This is geometry/translation acceptance, not a full accessibility audit.

`observation-regression-attempt-01.log`: **PASS**, 16 existing browser scenarios / 39.5
seconds covering configuration, PAT controls, separate rights, entities, native PHP input
truncation, templates, original hierarchy and existing-parent draft alignment.
No live-creation scenario was selected. No existing stateful create/renewal case was rerun.

`observation-cross-increment-regression.log`: **PASS**, 27 existing associations + 35
appended-child + 24 renewal + 40 observation independent native/live read checks (126 total).
No remote mutation is performed by these probes; original approvals/queue remain unchanged.

Final documented archive reinstallation: **PASS**, recorded below. The 16 original browser
regressions passed before the local caption-only changes; both affected observation UI
scenarios and all 126 cross-increment reads passed on the final runtime. No unrelated
feature requalification or full product acceptance is inferred from this increment.
Live Entra ID and broad Azure process compatibility remain separate unresolved gates.

No remote Work Item writes, automatic ticket closure, provider comments, identity transfer,
Service Hooks or scheduled jobs are introduced by this increment. Marketplace approval
and stable release publication are not claimed.

## Corrected visual runtime

Source `fc6772ed4aaf070fed660856456d9d0e7ad1cc6b`, push CI 50686244833 and PR CI
50686360680: all twenty jobs PASS. The independent clean Windows build matches:

- Archive `c6afdab5a5752185077bb7a925318f621015e413258ba82032dd07a49761f64a`.
- Runtime manifest `47241bc6de1422b8ee3ae19c06852465e977854ea0e4368d0bdf8944366118f1`.
- Candidate artifact 17390670871 ZIP
  `2f569520e52a52a22d04129886e745c6cfa00d8703d30d2ebcb92318e7116c27`.
- Separate QA artifact 17389494888 ZIP
  `74d7d03399c680465d7c1351781bb60028e7fd9e6cbddcda8ec95af211f3b14f`.

`observation-fc6772e-upgrade-attempt-01.log`: PASS, coordinated private backup, whole
directory replacement, native reinstall/activation and all 154 installed files exact.
`observation-fc6772e-http-layout-attempt-01.log`: PASS, both HTTP and corrected translated
layout scenarios / 16.4 seconds. The updated layout additionally requires internal table
overflow, a nowrap title cell below 70px height and native muted caption classes.
`observation-fc6772e-native-evidence.log`: PASS, all 126 cross-increment native/live
read-only checks, 44 isolated native observation checks and exact 154-file verification
repeated after installing the corrected visual runtime.

Exporting the new screenshot for manual assistant inspection was blocked by automatic
approval review because the image might contain sensitive ticket/user data. The images
remain private on the VM. User approval for reviewing only the synthetic QA captures
has been requested; no alternate image export was attempted. Automated layout acceptance
is PASS; manual inspection of the corrected capture remains BLOCKED pending that decision.

A safer numeric-only DOM color check subsequently measured caption contrast without
exporting any image or ticket/user content: `observation-contrast-metrics-attempt-01.log`.
The `text-muted` captions reach 3.337908303859216:1 in dark mode and 5.023921227238248:1
in light mode. Dark mode **FAILS** the 4.5:1 normal-text threshold in
[WCAG 2.2 SC 1.4.3](https://www.w3.org/WAI/WCAG22/Understanding/contrast-minimum.html).
The follow-up uses GLPI's existing `text-body` class and adds measured contrast assertions
for both captions in both themes. This new runtime still requires exact-archive UI/native
verification; the previous geometry PASS does not override the contrast failure.

## Measured contrast correction

Source `c9c4cd580e24e61bfc78cdc941205872c879909b`, push CI 50688587763 and PR CI
50688591504: all twenty jobs PASS.

- Archive `93ec1461a85bd195bf50c46b0032fefa50effe8b3962c6d11d016185e5b888b9`.
- Runtime manifest `c3b0e0d0c47aca2f392a7f8e448824cf2babf98ed54428426444354c526919c8`.
- Candidate artifact 17391507090 ZIP
  `aa97413e97a412fc025ed30ca47619fa32cf7289317a7d05f8949505b020cbd5`.
- Separate QA artifact 17391342710 ZIP
  `01f869231c89231418b2706c1141a9dbe38653ddffdb342412643e4b3ec68c2d`.

Independent clean Windows build and safe extraction match. The native whole-directory
upgrade passed after a fresh private database/key backup; all 154 installed files match.
Log: `observation-c9c4cd5-upgrade-attempt-01.log`.

`observation-c9c4cd5-http-contrast-attempt-01.log`: both UI scenarios PASS / 17.5 seconds.
Both captions measure 11.01527201444528:1 in dark mode and 14.67911847763172:1 in light
mode, using computed browser colors and alpha composition, without image export.
The unrounded ratios exceed the 4.5:1 assertion. Native alignment, internal horizontal
table scrolling, bounded single-line titles, translations, mobile bounds and separate
action/entity/native-origin controls also PASS. The full product accessibility audit
and optional manual review of the corrected captures remain separate open items.

`observation-c9c4cd5-native-evidence.log`: all 126 cross-increment native/Azure read
checks and exact 154-file verification PASS again. No provider write or creation-case
replay occurs. The documented final archive must be verified separately after doc changes.

## Final documented archive

Source `39f692369d3846effde1045f896dea9d2b28e8e4`, push CI 50690100994 and PR CI
50690105609: all twenty jobs PASS. Runtime manifest remains the qualified
`c3b0e0d0c47aca2f392a7f8e448824cf2babf98ed54428426444354c526919c8`.

- Final archive `c9bdb21db81d9db658e9243197e3a7008fd5317ca080e18874500b6b6d035897`.
- CI artifact 17391614741 ZIP
  `03e85d4e37123d935c44f0a96abdffec4efa30899ceb214b4f678072e88a854c`.

Independent clean Windows build matches the archive exactly. A fresh coordinated private
backup preceded whole-directory replacement and native forced reinstall/activation.
`observation-39f6923-final-archive-attempt-01.log`: all 154 installed files exact and
40 independent native/Azure observation checks PASS after final installation. Runtime
files are byte-identical to the tested c9c4cd5 UI/contrast and 126-read qualification;
only documentation changed. No runtime overlay was used.

The subsequent root-only report/design update is excluded by the package allowlist and
must reproduce this same archive. Capture-export approval remains pending; no corrected
image was exported through an alternate route. Numeric-only geometry/contrast inspection
was used instead. Full accessibility and all later roadmap gates remain open.
