# Azure Boards navigation qualification

Stable decision: **HOLD**. This is a navigation correction, not existing-item linking or
full synchronization.

The ticket previously reused the Work Item REST URL for human navigation. Azure returns a
separate html link. A read-only query of synthetic Work Item 2343 on the authorized project
confirmed the canonical project-GUID route /_workitems/edit/2343. The helper printed only
host/path, never credentials, request headers or the Work Item body. Microsoft reference:
https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/work-items/get-work-item?view=azure-devops-rest-7.1

Connection::workItemWebUrl now builds the fixed HTTPS Azure Boards route from validated
organization/project/positive int32 ID. Ticket links use it with noopener/noreferrer.
REST GET and actual hierarchy-relation endpoints remain unchanged.

- Source: `6fa518140d41900c23924931b895c49aa0a468ca`.
- CI [50661298293](https://github.com/kenllyacosta/glpi-devopsbridge/actions/runs/50661298293): all ten jobs PASS,
  including four database/plugin-location Docker cells, native lifecycle/adapter analysis,
  PHP 8.3–8.5, 438 PHP assertions, ten package/verifier tests, audit/secrets/gettext/SBOM.
- CI artifact 17380267467 ZIP SHA-256:
  `7b3502d090e7b7adac4d1abac059300f78df85f6f5ae349641de2ccc06cb3294`.
- Candidate archive SHA-256: `edcd205956474cd60d224a231414c4a29a4921f1eef94b0f18f5972e25759bb4`.
- Runtime manifest SHA-256: `efe5b10a040b5804f4b083f5810cbcc1637a4f9b559db412bc98dbad8b8a3f09`.
- Independent Windows rebuild matches. A staged whole-directory replacement and native
  deactivate/install/activate succeeded in the traditional GLPI 12.0.3 VM.
- All 118 installed files match the actual CI archive; no extra/missing/changed files or links.

VM browser regression with the new exact href/security-attribute assertion: **9/9 PASS**
in one run, including native configuration, role/entity/CSRF, input limits, existing
hierarchy, mobile and languages/themes. Independent live read-only equality with Azure's
actual html href also PASS for the synthetic story; the native web route matches exactly.
These checks do not claim an authenticated visual
Azure Boards walkthrough; that separate acceptance remains open.

Private evidence: azure-work-item-web-path-probe.log,
web-links-ci-6fa5181-installed-exact.log, web-links-ci-6fa5181-e2e-attempt-01.log.
Live equality evidence: web-links-ci-6fa5181-live-html-equality.log.
No remote Work Items were created or updated for
this correction. Existing schema remains 0.1.4.
