# Approved assignment and pipeline QA preflight — 2026-12-21

Historical preflight. The owner subsequently supplied the exact account and approved the
single branch/YAML change. See [completed qualification](APPROVED_DELIVERY_QA.md); original
failures below remain preserved and are not rewritten as successes.

Status: **BLOCKED on exact identity and minimum code-change approval**. No pipeline,
repository, branch, commit or Work Item was created or modified. Product runtime remains
the previously qualified 179-file candidate (`ce4c6d7`, manifest
`9610f658b79ee1d7b359f63392b77f0a6c170c2c7628082a1508fa4681b9d741`).

The owner authorized assignment to Kenlly Acosta and creation of a new QA pipeline in
`kacosta / Aslan-Backlog-Central`. Real tests use the existing encrypted dedicated Entra
connection 16, with a real tracked GLPI administrator session. No secret, PAT, permission,
access level or application credential was created or changed. Session data and lookup
results stay privately on the VM; tokens, provider bodies and unrelated identities are
not exported. Test-only operator scripts are not shipped or registered as endpoints.

## Read-only results

- Canonical project verification passed. Two project teams, two repositories and 15 queue
  metadata entries were discovered. No production/self-hosted agent pool was used.
- Exact approved display name was not found in team membership or in the documented
  Identities API DisplayName/General lookups; each directory query returned zero records.
  No alternative person was selected. A Work Item `validateOnly=true` request using the
  exact approved name returned HTTP 400; no Work Item was created. Request the exact
  Azure account email/identifier before assignment qualification.
- Existing `Aslan-Backlog-Central` repository metadata was checked, first at root and then
  recursively. No YAML files were present. No source/log/artifact contents were downloaded.
- The browser connector failed to initialize twice due a sandbox/runtime setup error;
  no Azure UI state was obtained or mutated. No undocumented Classic API schema was invented.
- Fourteen offline QA-transport boundary checks passed without network calls. The helper
  explicitly rejects repository/source mutations and unapproved identity search values.

## Automatic approval review and minimum proposal

Automatic review rejected a proposed helper that would create a new QA repository, push
its YAML, create a definition and queue a run. Reason: the current authorization covers
the pipeline, not additional persistent repository/code changes. The helper patch was
not applied and none of those operations ran. A separate rejected identity diagnostic
would have broadened a name query and emitted candidate names; it was not applied.
The retained lookup uses only the exact approved full name and count-only diagnostics.

Prepared the smaller [pipeline plan](tests/fixtures/PIPELINE_QA_PLAN.md): one new branch
`devopsbridge-qa/20261221-01`, one `/devopsbridge-qa/azure-pipelines.yml` file in the existing
approved repository, one pipeline and one synthetic run. The default branch and other
repositories remain untouched. The authored YAML contains only an agentless Delay@1 task,
zero-minute delay, five-minute timeout, disabled triggers and no scripts, deployments,
secrets or service connections. YAML and draft definition are ready for owner review.

An asynchronous request asks for the exact account identifier and explicit approval for
that branch/file (or owner-created file). Do not execute dependent writes until answered.
Remote creation must persist intent/correlation and returned IDs, use exclusive operation
locks and reconcile uncertain outcomes before retry. No blind POST retry is authorized.

## Preserved VM evidence

Under `/home/ubuntu/devopsbridge-lab/evidence/`:

- `assigned-pipeline-inventory-attempt-01.log`: initial strict count-field assumption failed;
  corrected to the documented optional count field.
- `assigned-pipeline-inventory-attempt-02.log`: exact team-member lookup could not resolve
  the approved name; independent pipeline inventory was separated rather than fabricated.
- `assigned-pipeline-inventory-attempt-03.log`: bounded inventory passed, zero identity matches.
- `assigned-pipeline-identity-attempt-01.log`, `assigned-pipeline-identity-attempt-02.log`:
  exact DisplayName/General queries returned zero records.
- `assigned-pipeline-preflight-attempt-01.log`: root YAML count zero; validateOnly HTTP 400.
- `assigned-pipeline-repository-full-metadata.log`: recursive YAML metadata count zero.

No GitHub Actions, GitHub push, release, GLPI runtime replacement or public publication
was performed. Stable 1.0 remains HOLD for the previously documented functional gates.
