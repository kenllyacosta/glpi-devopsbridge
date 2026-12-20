# Native input limits and exact installed inventory

Stable decision: **HOLD**. This qualifies native framework behavior and distribution QA,
not synchronization or the remaining product roadmap.

## Native control review

GLPI 12's verified `Glpi\Kernel\Listener\RequestListener\CheckStartupErrorsListener`
checks `Glpi\Error\StartupErrors::getTruncationReason()`. Native
`InputTruncationReason` supplies the rejection status/message for max_input_vars,
post_max_size and max_file_uploads. Truncated input never reaches the plugin controller.
Both the pinned source and the actual 12.0.3 VM source were inspected.

An experimental plugin end marker was removed after observing this native rejection.
It would duplicate a framework control and add an unnecessary form contract. The first
E2E run on experimental caf1c1c failed because it expected a plugin-specific message;
GLPI actually returned HTTP 400 and its explicit max_input_vars=1000 message. No native
protection was bypassed. The failed log remains private evidence:
`forms-ci-caf1c1c-truncation-attempt-01.log`.

## Final candidate

- Source `a641fafc80e1847edd6b00346565738b88dcf396`.
- CI [50658233308](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50658233308): all six jobs PASS.
- PHP assertions: 432. Package/installed-verifier tests: 10. PHPStan/PSR-12, dependency
  audit, secret scanning, PHP 8.3–8.5, native lifecycle/outbox and SBOM checks PASS.
- CI artifact 17379102395 ZIP SHA-256:
  `ac132e0cb9a5bcf378f7b4319de16b88fc32db67da61e974a3169e0191c7d5e7`.
- Archive SHA-256: `7c162e24a751386d043e96233be1549be893d05f4dc76d863e8f2bebd83c908c`.
- Runtime manifest SHA-256: `06056ee83c3527a333299afa7af379abc38b7f4130354b9b0b61a62cc1f335a5`.
- Independent Windows build matches the CI archive. Runtime is byte-identical to the
  qualified 6e3d2c4 recovery runtime; only documentation and QA scope changed.
- VM: GLPI 12.0.3 / PHP 8.3 / MariaDB 10.11 / Ubuntu 24.04.

Installed using a staged whole-directory replacement with the previous experimental code
retained outside web/plugin directories. Native deactivation/install/activation succeeded.
The independent Python standard-library verifier compared all **117 installed files**
against the tar archive after activation: PASS, no extra/missing/changed files or links.
Evidence: `native-limits-ci-a641faf-installed-exact.log`.

The verifier is a read-only developer QA tool requiring Python 3.11+, not a plugin runtime
dependency. It never extracts, removes or repairs files. Its package tests reject surplus,
absent and modified files and symbolic directory substitutions. This closes the gap where
checking only listed runtime hashes could overlook stale code left by an overlay update.

Final native input-limit and eight existing browser regression cases: **9/9 PASS** in
one run. The input-limit case submitted more than 1,100 fields, observed native HTTP 400
with the max_input_vars rejection, verified unchanged template name/version, then
completed a legitimate edit advancing the persisted version exactly once. Existing
configuration, role/entity/CSRF, hierarchy, mobile, language and theme regressions PASS.
Evidence: `native-limits-ci-a641faf-e2e-attempt-01.log`, with retained synthetic screenshots.
No Azure work-item creation is needed because the installed runtime matches recovery QA.

No stable release or Marketplace submission is qualified by this report.
