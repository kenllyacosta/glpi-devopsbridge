# Required fields and browser cache follow-up

Date: 2026-12-22. Unversioned workspace on `feat/dashboard-marketplace`.

The reported all-fields-needed freeze did not reproduce against freshly loaded v9:
two genuine-browser cases passed in the authorized lab, including empty title,
empty rich description, editing after validation and Preview with optional fields
left empty. `evidence/required-fields-v9-live.log` preserves that result. The user's
browser cache was not inspected; stale JavaScript is a possible cause, not a proven
diagnosis of that particular browser.

GLPI 12.0.3 `PluginExtension` passes hook asset paths to `FrontEndAssetsExtension`,
which appends the plugin version cache key, using `&` if the path already has a query.
Repeated development builds share `1.0.1-dev`, so the ticket script previously retained
the same URL. The hook now adds a SHA-256 content revision. Updated script bytes
therefore produce a different URL without weakening native field validation.
No provider, RBAC, entity, credential, schema or remote retry behavior changed.

## Candidate and checks

- Archive: `dist/required-fields-v10/glpi-devopsbridge-1.0.1-dev.tar.gz`
- SHA-256: `3c131571fdc0468a0db445b1b0955380e9eb1db670bb80a8da4e9c810660b62d`
- Runtime manifest SHA-256: `a8896577ef84a315355bca7d3d495e03039c08e45e82ac12431ae4762436f80a`
- PASS: setup syntax PHP 8.3.38, 8.4.29 and 8.5.14; PHP_CodeSniffer setup.php.
- PASS: 26 unique offline suites and 10 package reproducibility/integrity tests.
- PASS: GLPI 12.0.3 / PHP 8.5.14 / MariaDB 10.11.20, both `plugins` and
  `marketplace`, 10/10 browser cases each, lifecycle/install/upgrade/uninstall,
  native authorization/outbox, key rotation, encrypted drafts/TTL and exact 198-file
  distribution verification. VM logs: `evidence/required-fields-v10-{plugins,marketplace}.log`.
  Disposable evidence folders: `container-mariadb-plugins-nzqCApx8` and
  `container-mariadb-marketplace-NVpwapBL` under source `.qa-tmp`.
- PASS: deployed the exact archive to authorized VM GLPI 12.0.3 / PHP 8.3.6 /
  MariaDB 10.11; all 198 installed files reverified after browser tests. Backup:
  `/home/ubuntu/devopsbridge-lab/preview-runtime-before-v10`.
- PASS: 2/2 genuine-browser cases on synthetic local ticket 18, existing connection
  15; native-required title and rich-text description validation on both parent and
  Task, editing after errors, Preview with optional fields empty, script revision
  equals fetched content digest, cancelled-submit recovery, cleanup and logout.
  Log: `evidence/required-fields-v10-live.log`. No Azure Work Items created.

The new browser case verifies missing native-required and rich-text-required fields
leave controls editable, then generates Preview with optional estimate/tags empty.
It fetches the script through GLPI and checks its digest matches the URL revision.
Earlier cancelled-submit/timeout/unchanged-draft regressions remain in the suite.
All new tests use synthetic local tickets and stop at Preview, without Azure creation.

No MySQL rerun, new live Azure create, GitHub Actions, stable promotion or publication
is claimed for this focused hook change. Prior evidence remains historical.
