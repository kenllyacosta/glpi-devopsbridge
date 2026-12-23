# Preview cancellation and saved-draft submission regression

Date: 2026-12-22. Source: unversioned workspace on `feat/dashboard-marketplace`.
Scope: focused JavaScript correction; no schema, provider, permission or credential changes.

## Causes and correction

The previous handler set the ticket root inert after `requestSubmit()`. A cancelled
submission left the form unusable. When a draft was already saved, the asynchronous
flush could resolve in the same submit dispatch, during which the browser suppresses
a nested submission. The guarded resubmit now starts in a later task; all cancellation,
validation and error paths release inert/busy flags and reset editing/navigation state.
The initial intercepted event does not reach delegated submit-once handlers; the final
native submission retains browser and GLPI validation. No `form.submit()` bypass exists.

Private draft save/discard requests have a 20-second deadline covering response-body
parsing. Timeouts preserve authored fields. Azure operation requests have no new timeout
or retry behavior. Existing uncertain-outcome reconciliation remains unchanged.

## Candidate

- Archive: `dist/preview-unlock-v9/glpi-devopsbridge-1.0.1-dev.tar.gz`
- SHA-256: `fbbfee3bca45f90a79102cb4513b453eca6ec4ae7c082c061432f5e2b055c73e`
- Runtime manifest SHA-256: `462276328e11b428b2e4affd9596b19c258359eb30a02b10a61357eca7991e07`
- Earlier v7/v8 archives are historical and immutable. Their results do not qualify v9.

## Evidence

- PASS: `node --check public/js/ticket-flow.js`.
- PASS: 10 package reproducibility, allowlist, corruption and installed-byte verifier tests.
- PASS: `php tests/run.php`, 40 offline checks (PHP 8.3.38).
- PASS: native GLPI 12.0.3 / PHP 8.5.14 / MariaDB 10.11.20, both `plugins`
  and `marketplace`: 9/9 browser cases per location; fresh/repeat installation,
  interrupted upgrade recovery, deactivate/reactivate, uninstall/reinstall, native
  authorization/outbox/rotation/draft-encryption/TTL checks and 198 exact installed files.
  Evidence: VM `evidence/preview-unlock-v9-{plugins,marketplace}.log`; disposable
  evidence folders `container-mariadb-plugins-g73fuBMx` and
  `container-mariadb-marketplace-eYEZJvPU` under source `.qa-tmp`.
- PASS: authorized VM GLPI 12.0.3 / PHP 8.3.6 / MariaDB 10.11 deployment; previous
  runtime retained at `/home/ubuntu/devopsbridge-lab/preview-runtime-before-v9`.
  All 198 installed files independently verified again after the browser smoke.
- PASS: genuine native browser login and Preview with synthetic local ticket 18,
  connection 15, cancelled-submit recovery, subsequent private save, actual review
  generation, zero processing-step requests, own draft cleanup and logout.
  `evidence/preview-unlock-v9-live-run2.log`: 1/1 PASS. No Azure Work Items created.
- MySQL matrix, new real Azure creation and GitHub Actions: NOT RUN for this focused
  frontend fix. Historical full-matrix and real-Azure evidence remains in `TICKET_UX_QA.md`.

## Preserved failures

The first v8 run passed 8/9 browser cases, including timeout recovery, but the final
unchanged-draft Preview was ignored. A diagnostic repeat confirmed valid native fields
with no prior submitted marker and reproduced the failure. These runs are retained under
VM `.qa-tmp/container-mariadb-plugins-NB26rySV/evidence` and
`.qa-tmp/container-mariadb-plugins-8UUK5RqM/evidence`. This led to the later-task resubmit
correction in v9. The first v9 launch was rejected safely because the preceding disposable
containers were still being cleaned up; the next launch followed confirmed cleanup.

The first live smoke passed Preview and editing, but its final cleanup assertion read
the reloaded POST response and still saw the authored values. This was not a Preview
freeze. The revised cleanup waits for that navigation and verifies a fresh GET after
discarding the synthetic draft. The original failing log remains in
`evidence/preview-unlock-v9-live.log`. Discard on a POST page can retain the submitted
values in that response; a fresh GET resets the form. This separate UX issue is not
claimed fixed by the Preview correction.

No stable promotion, publication, production modification or Marketplace approval is implied.
