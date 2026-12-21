# Entra write, field completeness and recovery qualification

Stable release decision: HOLD. This report distinguishes actual Azure operations,
native database/browser tests and explicitly injected faults.

## Authorized scope

Disposable GLPI 12.0.3 VM, PHP 8.3.6, MariaDB 10.11.14 and the operator's isolated
Azure DevOps project. Basic and project Contributor membership for the existing
application were independently verified by readback. No access grants or licenses
were changed by this test run. Existing production systems were not used.

The original Entra connection remains unchanged. Dedicated encrypted QA connections
isolate transfer-policy changes and credential-negative tests. Synthetic ticket bodies
contain no customer information. Test records and remote Work Items are retained as
evidence; cleanup must never delete remote items implicitly.

## Completed creation and fault stages

The first native batch created parent **2348** and Tasks **2349, 2350**. An injected
pre-send 403 blocked one child while preserving the verified parent. Explicit retry
rearmed only that rejected child. A wrapper then discarded the response after a real
successful child create, leaving its local ID unknown and its state uncertain.

The first orchestration incorrectly expected unrelated ready siblings to stop. The
processor legitimately completed the remaining independent Task, so that QA assertion
failed. No runtime change was made to satisfy the incorrect assertion. Read-only
reconciliation recovered Task 2349 by correlation, with **27 native checks PASS and
zero create calls** in the recovery mode. Independent reads verified one matching
item per correlation and real Hierarchy-Reverse parent relations for both Tasks.
The original operation/parent remained intact and changed approved intent was rejected.

Those three items predate the operator's explicit Description requirement and are
not claimed as evidence of that newer requirement.

## Description and supported fields

Runtime source `47343386a210b54017fa790ec3dbfab51c1b94ce` passed 20 combined CI
checks (push 50714596328, PR 50714665335). The Windows and CI archive matched:
`3ad1b686c9017690a5c78787068c021e256618c12779def0f6c058916686e81a`.
Runtime manifest:
`26fd3c0e29dd962f672e0cf02a4c8fcc37e6c03c7a6b07729936684c8cefa4e9`.
Whole-directory installation/activation passed and all 163 installed files matched.

Native forms created User Story **2351** and child Task **2352** from synthetic ticket
12, operation 15. The preview was edited, a draft Task removed, and missing Description
was rejected by a forged preview request. Two simultaneous confirmations produced
302/400 and one saved operation. Concurrent processing requests completed one hierarchy.

Description was explicitly authored for both items. Sixteen additional field entries
were completed across the pair, with no requested supported field unavailable:
Area Path, Iteration Path, tags and priority on both items; acceptance criteria and
Story Points on the parent; Activity, Original Estimate, Remaining Work and Completed
Work on the Task. **35 independent native/API readback checks PASS**, including exact
field values, unique correlations, real parent relation and an open GLPI ticket.
Assignment awaits an explicitly authorized assignable test identity.

The first browser attempt used an input selector for GLPI's read-only ticket title.
It failed before any Work Item creation. The corrected native-title selector passed;
that initial failure and screenshot remain private VM evidence.

## Credential and revocation tests

Twelve native checks passed for local QA connection revocation and a real Entra
invalid-client-secret rejection. The invalid credential connection was deactivated.
The original connection's credential and policy were preserved.

The operator separately authorized one temporary application secret. Its creation
succeeded, but a PowerShell JSON DateTime conversion error stopped the orchestrator
before delivery to GLPI. The finally block removed exactly that new key; independent
Graph readback confirmed its absence. The original connection still authenticated.
The failure was reproduced using synthetic data, corrected with typed DateTime
handling, and the complete orchestration passed with mocked Graph/SSH calls.

After explicit approval for a second and final temporary secret, native GLPI
authentication succeeded, the new key was revoked, and fresh token acquisition was
rejected. Positive authentication and post-revocation rejection each required four
bounded attempts, demonstrating provider propagation rather than immediate invalidation.
The original credential inventory was verified unchanged. Both temporary keys were
revoked; no third secret was created. The temporary connection was deactivated.

Secrets travelled only through memory, SSH and a private FIFO, then encrypted native
GLPI storage. No secret values or tokens were printed or written to evidence. Status
files contained only identifiers/results. FIFO resources were removed after retaining
private numeric evidence. This qualifies rejection of fresh token acquisition; it does
not claim immediate invalidation of access tokens already issued by Entra.

## Native concurrency and remaining rich-text increment

The exact Description candidate passed **150 native outbox/association/batch/authorization
checks** in the VM's explicitly isolated clone, including independent process contention.
The main database was not used for destructive fixtures. A coordinated private clone
database/key backup was taken first.

The subsequent requested rich text increment has 895 offline checks, domain PHPStan
and coding style PASS. Four native-library development smoke vectors pass, including
format preservation, canonicality and unsafe-content/media removal. Those smoke checks
do not qualify a new installed artifact. Exact rich-text CI/installation, the complete
native HTML matrix, formatted preview/Azure readback and final RBAC/entity/browser
checks remain pending for this increment. Full OWASP/accessibility and broader roadmap
acceptance remain open. No 1.0.0 release or Marketplace approval is asserted.
