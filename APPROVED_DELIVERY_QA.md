# Approved branch, pipeline and Assigned To qualification — 2026-12-21

Result: **PASS for this QA scope**. Stable 1.0 remains HOLD for the previously documented
functional/security/catalog gates. No GitHub Actions, GitHub push, release or visibility
change was performed. Product runtime remains the exact previously qualified 179-file
candidate; all changes in this increment are separate test tooling, fixtures and evidence.

## Owner authorization and identity

The owner supplied the exact Azure account and explicitly approved branch
`devopsbridge-qa/20261221-01` with only the proposed YAML, without modifying main.
The documented Identities API resolved one active User matching that account, displayed
as **Kenlly Acosta HTM**, ID `d36545e2-e0b7-4195-8684-76e245722721`. Identity diagnostics
did not expose unrelated candidates. The existing encrypted Entra service-principal
credential was used; no PAT, secret, permission or access-level change was required.

## Exact Azure changes and read-back

- Organization/project: `kacosta / Aslan-Backlog-Central`.
- Existing repository: `Aslan-Backlog-Central`, ID `bcd8ef24-9886-44c4-b30b-8275e659b3e2`.
- New branch: `refs/heads/devopsbridge-qa/20261221-01`.
- Only new file: `/devopsbridge-qa/azure-pipelines.yml`.
- Approved YAML SHA-256: `6799f279f38fb0467b72a169c071b56ba91723c0072a55222315129badff8fd5`.
- QA commit: `77b166433717a13b719657b2cbdd145286c42ab93`.
- Main before/after: **`3cbc2ca018df87aa0b0bec2332dd93fccda76e817`**, unchanged.
- Repository default branch remains `refs/heads/main`.
- Pipeline **112**, `DevOpsBridge-QA-20261221-01`, folder `DevOps Bridge QA`.
- Exactly one actual run: **3014**, state `completed`, result **`succeeded`**.

Before branch creation, the harness checked existing repository pipeline triggers and
refused triggered definitions. Branch creation used the all-zero expected old ref, so
an existing ref could not be overwritten. The push updated only the new branch using
the recorded base revision. GET commit changes and exact file-content hashing confirmed
the single authorized YAML; directory entries were treated separately from files.

The pipeline runs one zero-minute Microsoft Delay@1 task on `pool: server`, with a
five-minute timeout and CI/PR triggers disabled. No agent, checkout, script, deployment,
service connection, variable group or secret is used. The default definition queue is
the discovered Azure Pipelines queue; the job itself is agentless. No other repositories,
production/self-hosted pools, raw logs or artifacts were used or downloaded.

This is a synthetic integration pipeline, not execution of the plugin's offline unit
suite in Azure or qualification of production deployment/change approval gates.

## Real creation with the approved assignee

- New synthetic GLPI ticket **15**, connection **16**, persisted operation **18**.
- User Story **2357**, real child Task **2358** through `System.LinkTypes.Hierarchy-Reverse`.
- Both Assigned To fields read back to the exact approved identity ID.
- Both Description fields remained nonempty with reviewed strong/list formatting.
- Native UI completed all **18 additional authored fields**, with none unavailable:
  descriptions, Area/Iteration, tags, priorities and assignees for both items; parent
  acceptance criteria and Story Points; Task Activity, Original Estimate, Remaining Work
  and Completed Work. Independent Azure GETs verified all those values.
- Parallel confirmation returned one 302 and one 400; parallel processing completed
  exactly two nodes. Independent correlation queries returned exactly one ID per item.
- The GLPI ticket's original status remained unchanged.

Browser E2E used the actual native editable preview and approval flow, current installed
rich-text controls and native Origin/Fetch Metadata protection. It also checked missing
Description rejection, edited/removed Tasks, rich preview formatting, responsive alignment
and the completed native operation. No real customer content or attachments were copied.

## Evidence and safeguards

Protected private operation intents record scope, body hash, timestamp, returned IDs and
state before/after remote writes, under an exclusive process lock. Uncertain or partially
validated responses are held for reconciliation instead of blindly repeating a POST.
The test ledger now explicitly flushes/fsyncs local records; a native private persistence
check passed. These operator-only safeguards are not a production generic pipeline writer.

The first queue request, which included an optional correlation variable, returned HTTP
400 and is retained as rejected. A GET confirmed zero runs. A non-executing preview of
the minimal body passed, then one separately recorded minimal queue request created 3014.
No exact server-side rejection reason is inferred from that observation. A final run-list
GET confirmed exactly one run, and the installed PipelineReader independently read success.

The final GET-only proof passed **35 checks** across all authored fields, identity,
hierarchy, unique correlations, one successful run, default branch/refs and local cleanup.
The endpoint/exact-branch/YAML boundary suite passed **21 checks on PHP 8.3/8.4/8.5**.
PHP syntax, current-source secret scanning and exact product-candidate equality were
checked separately. No GLPI screenshots or credentials were exported.

Private VM evidence under `/home/ubuntu/devopsbridge-lab/evidence/`:

- `approved-email-identity-attempt-01.log`
- `approved-pipeline-create-attempt-01.log` (retained HTTP 400 at queue stage)
- `approved-pipeline-minimal-run-attempt-01.log`
- `approved-pipeline-poll-attempt-01.log`
- `approved-assignment-prepare-attempt-01.log`
- `approved-assignment-browser-attempt-01.log`
- `approved-assignment-independent-verify-attempt-01.log`
- `approved-assignment-cleanup-attempt-01.log`
- `approved-assigned-pipeline-final-readback.log`

## Cleanup and remaining scope

Connection 16 returned to inactive with transfer/sync disabled. Its encrypted credential
hash and the complete original connection-15 record hash matched the saved baseline.
The original native administrator remains active. The pipeline, QA branch, story and Task
remain available for inspection; no deletion or merge was performed.

Pipeline run reads remain provider-only; native pipeline UI, complete delivery evidence,
populated real PR integration, bidirectional/scheduled synchronization, Service Hooks,
change approval gates, optional Zabbix, dashboard and full stable acceptance remain open.
The successful tests do not promote the development candidate to 1.0 or Marketplace approval.
