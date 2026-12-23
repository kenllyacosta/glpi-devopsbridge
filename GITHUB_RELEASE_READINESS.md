# GitHub delivery and release readiness

Historical pre-qualification report. The owner subsequently authorized completion and
publication; `RELEASE_ACCEPTANCE_1_0_0_FINAL.md` records the final exact-package decision.
Statements below retain their original development-stage meaning.

Date: 2026-12-23 UTC. Repository: `kenllyacosta/glpi-devopsbridge` (private).
Owner request: push current changes and validate release capability. Existing stable
publication authorization remains conditional on the stable quality gates.

## Current result

- GO: reviewed changes pushed to `feat/release-readiness-20261223` and opened as
  [draft PR #19](https://github.com/kenllyacosta/glpi-devopsbridge/pull/19).
- HOLD for publishing a stable release of the current development revision.
- Product version remains `1.0.1-dev`; no new stable version or tag is asserted.
- GitHub write/admin access: verified through repository metadata.
- PASS: actual release creation permission verified by creating the unpublished
  [1.0.0 validation draft](https://github.com/kenllyacosta/glpi-devopsbridge/releases/tag/untagged-e1637f65709ce2de455c).
  API readback confirmed draft=true, no assets and no `v1.0.0` Git tag. The draft
  explicitly retains publication HOLD and points to product commit
  `98e9847c63168ac34487b665a6cfd9e1b61c793e` (version `1.0.1-dev`).
- GitHub Actions: not requested or executed; push commits use `[skip ci]`.
  Repository Actions are enabled; this work does not change that setting.
  API verification after push and PR creation returned zero runs for the product SHA.
- Repository rulesets inspection returned HTTP 403 because this private repository's
  plan does not support that feature. It is not evidence of a release permission failure.

## Verification performed before push

- 26 unique offline suites: PASS (PHP 8.3.38).
- PHP_CodeSniffer, domain PHPStan level 6, native GLPI 12.0.3 adapter analysis level 1:
  PASS; Composer validation and locked audit: PASS, no advisories reported.
- JavaScript syntax and 10 package reproducibility/integrity tests: PASS.
- Full selected source snapshot: 396 files, approximately 1.94 MB scanned by Gitleaks
  8.30.0 with default rules and without the workspace QA-path exclusion; no leaks found.
  The initial scan inherited that exclusion and scanned zero bytes; it was not accepted
  as evidence and was replaced by the full scan.
- Latest installed v10: exact 198 files; MariaDB plugins/marketplace, 10 browser cases
  each; genuine VM required-fields/Preview and append Save draft -> Preview: PASS.
  See `REQUIRED_FIELDS_QA.md` and `APPEND_DRAFT_QA.md` for exact artifact identity.
- Historical v7 full four-cell matrix and live Entra creation are retained separately
  in `TICKET_UX_QA.md`; they do not qualify a future stable package automatically.
- Fresh `git archive` export of committed product source `98e9847` built twice with
  identical archive SHA-256 `c9712a4bcb1ad6674aa7a79d22035d342f076fe6dfa52178a169bf3ee9844bf8`.
  Runtime manifest `a8896577ef84a315355bca7d3d495e03039c08e45e82ac12431ae4762436f80a`
  exactly matches installed/tested v10. Updated manuals and Git-normalized documentation
  change archive bytes, so this new archive is not mislabeled as the native-tested v10
  archive or as a qualified stable package. No package asset was uploaded to the draft.

## Stable publication remaining work

1. Freeze the first stable version and build its exact package from committed source.
   No asset from an older 1.0.0 preparation or differently named development candidate
   may be presented as acceptance for the updated stable package.
2. Complete final candidate qualification for the declared matrix, including current
   MySQL locations, full current security/delta review and revision-bound GO/HOLD.
   Recent focused frontend evidence does not replace those stable gates.
3. Attach the qualified single-root archive, SHA-256 manifest, SBOM and matching notes
   to the release draft before promotion; no development archive is a stable asset.
4. Resolve the source/branch review and merge according to the approved workflow.

Public source/download URLs, name/key confirmation and catalog/Marketplace submission
remain separate distribution work. No visibility change or external approval is implied.
A draft used to verify permissions is unpublished and is not a stable GO decision.
