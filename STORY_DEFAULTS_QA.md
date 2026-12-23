# Ticket-to-story initial values — 2026-12-22

New parent drafts use the authorized ticket's `name` as `System.Title` and its
original `content` as `System.Description`. The technician can edit both before
preview and approval. The existing native authorization and transfer-consent
checks execute before the ticket data is projected into the form.

Only an empty initial parent draft receives suggestions. Submitted values,
including an intentionally emptied description, remain unchanged when adding or
removing Tasks. Task-only append drafts receive no ticket-title/description copy.
No acceptance criteria, roles, requirements, followups or attachments are inferred.

Description formatting uses the existing native HTML safety policy, excluding
embedded images/files and unsafe markup. Oversized/invalid content requires a
technician-authored summary rather than silent truncation. Only writable fields
present in the discovered Work Item type receive suggestions.

## Installed artifact

Local unpublished version: `1.0.1-dev`, candidate `story-defaults-1-0-1-dev-v3`.

Archive SHA-256:
`aa3912019d38c0c4df8b7f91ccef6cb1473d6f22bbbff9a6557a026a6ab0180f`

Independent Linux and Windows builds produced identical archives. Both the
isolated container and authorized VM had exactly 191 files matching the archive.
This candidate supersedes the installed v2 metadata-fix artifact, retaining its
automatic metadata maintenance. Previous archives were not overwritten.

## Results

- All 25 offline suites passed on PHP 8.3, 8.4 and 8.5.
- Native GLPI adapter analysis, domain PHPStan, PHP_CodeSniffer and secret scan:
  PASS; no style errors/warnings or detected secrets.
- Forty-six native HTML/default checks passed, including safe rich formatting,
  exact title initialization, preserving edits, empty descriptions, Task append,
  read-only fields and oversized source content.
- Isolated MariaDB/plugins installation/lifecycle/persistence/security regression
  harness: PASS. Four browser tests passed, including exact parent title, rich
  description, preserving edits after Add task and blank independent Task fields.
- Authorized VM: a real GLPI login opened ticket 2 with active connection 15 and
  verified that both editable fields matched the ticket's source data. Expected
  values stayed in a private local QA file, removed after the test.
- No Azure Work Items were created by these checks. Existing consent and
  connection settings were retained. The user had enabled transfer consent before
  the final VM verification.

Private VM evidence:

- `/home/ubuntu/devopsbridge-lab/evidence/story-defaults-container-v3.log`
- `/home/ubuntu/devopsbridge-lab/evidence/story-defaults-install-v3.log`
- `/home/ubuntu/devopsbridge-lab/evidence/story-defaults-browser-v3.log`

The previous runtime is retained privately at
`/home/ubuntu/devopsbridge-lab/story-defaults-runtime-before-v3`.
English and Spanish user guides document the initial values and their limits.

This focused patch qualification does not claim a new four-cell release matrix
or Marketplace approval. No GitHub Actions or publication were performed.
