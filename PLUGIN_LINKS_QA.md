# Installed plugin links qualification — 2026-12-21

Decision: **HOLD for merge/publication**. Local VM qualification passed; required
GitHub candidate CI has not completed. This increment does not complete the 1.0 roadmap.

## Exact candidate

- Source: `20eddcb96d76461e63ede1216c99b23f6a3b3f2a` (includes preceding `6d8776a` installer fix).
- Version: `0.1.0-dev`; no schema version change.
- Archive SHA-256: `234bedbfa4f7886db6a1d3ca7de0a04cff4c72c73e828ff41876ceeb0896c406`.
- Runtime manifest SHA-256: `77b52a3cd1f919039eb59f29653b137b5dfe4cc56c4e1c6aa64f2cf48ebb5e3b`.
- 168 installed files, independently verified with `tools/verify-installed.py`.
- Windows and Ubuntu builders produced identical archive and manifest bytes.
- Installed from a fresh, validated, single-root archive after database/key backup;
  previous runtime retained outside the web root. No live runtime overlays.

## Results

- GLPI 12.0.3, PHP 8.3.6, MariaDB 10.11.14, traditional Ubuntu VM: native deactivate,
  forced reinstall and activation passed; homepage persisted in native plugin metadata.
- `tests/e2e/plugin-links.spec.mjs`: PASS, 1 test covering classic and installed
  Marketplace listings in English, Spanish and French, light/dark palettes, mobile width,
  four exact destinations and accessible labels, duplicate initialization, Ajax card
  replacement, preservation of catalog-provided links and isolation from other cards.
- `tests/native-plugin-metadata.php`: PASS, 12 checks on the explicitly isolated clone:
  same-version homepage upgrade, repeated install, unchanged other metadata, connections,
  other plugins and native user count. Clone database/key backed up first. No Azure calls.
- 958 offline PHP checks; PHPStan and PHPCS passed; JavaScript syntax passed.
- 10 package tests passed, including reproducibility and extra/missing/modified file rejection.
- Source connection 15 remains active with transfer/sync disabled; QA connections 16–18
  remain inactive with transfer/sync disabled. No credentials were changed or disclosed.

Private VM evidence under `/home/ubuntu/devopsbridge-lab/evidence/`:

- `links-locale-native-ui-attempt-04.log`
- `native-plugin-metadata-attempt-01.log`
- `links-locale-installed-exact.log`

No GLPI screenshots were exported. Browser preferences were restored by the test.

## Preserved failures and corrections

Earlier attempts are retained. Native GLPI only refreshes plugin metadata automatically
when version/directory changes; repeated development-version installs had retained a
NULL homepage. The installer now updates only its own homepage through the native model.
An earlier native opcode-cache reset did not resolve that metadata issue.

The browser fixture initially omitted native sensitive-area password confirmation;
it now performs the real confirmation before changing language. A subsequent multilingual
test exposed actual English-only labels caused by asynchronous core locale loading.
The script now refreshes its own labels after the native locale Ajax response; it makes
no additional requests and preserves official catalog links. Attempt 04 passed.

An installation preflight used an unavailable command namespace and stopped before any
runtime replacement; the actual installed CLI lists `plugin:deactivate/install/activate`,
which were used successfully. A separate SSH clone-backup attempt stopped on unavailable
noninteractive sudo before writing data; the protected backup and test then ran through
the existing authenticated session.

## CI and release limits

GitHub run `50815635882`, source `03231fd`, passed nine jobs including all four
MySQL/MariaDB × plugins/marketplace layout cells. Candidate job `156826746603` never
started. Its annotation reports failed recent payments or an insufficient spending limit
and directs the account owner to Billing & plans. This is not a test failure or a waiver.

The later installer/translation fixes have local evidence only. They remain unpushed
pending owner resolution of Actions billing. Require all current-head CI checks and
artifact-byte comparison before merge. No stable tag, release or visibility change.

The four links target the existing private repository, issues, README and CHANGELOG;
GitHub access is required while it remains private. Active local plugins receive the
supplemental links; inactive plugins cannot execute their JavaScript. The native homepage
metadata persists. Official catalog metadata must supply final distribution links before
catalog submission. No Marketplace approval is claimed.

Bidirectional native writes, scheduled synchronization, Service Hooks, Repos/Pipelines,
change approval gates, optional Zabbix and dashboard acceptance remain separate roadmap
work. This increment must not be presented as stable 1.0 readiness.
