# Controlled synchronization — next increment

Status: domain, GET-only reader, collector, native policy/persistence and UI implemented
as a schema 0.1.8 candidate (138 observation-specific offline checks; 692 total).
Native storage, exact VM runtime, HTTP roles/entities/native-origin protection, independent
sandbox reads and translated theme/mobile alignment passed for manual observations.
The documented exact archive and its identical tested runtime passed VM verification;
see OBSERVATIONS_QA.md. Field synchronization acceptance remains pending.
Preserve the original creation/recovery
and existing-root controls. Do not treat a provider GET or an updated snapshot as
bidirectional synchronization acceptance.

The first native candidate run, GitHub Actions `50683862173` at `d1d790b`,
passed installation, pinned-core adapter analysis and the existing outbox checks, then
failed the corrupt-cache negative test: a JSON decoding exception escaped the expected
review-hold exception boundary. Commit `b801446` normalizes that failure without resetting
or replacing the saved cache. Preserve the original failed run; rerun all affected native
and Docker cells. No candidate from that failed run was deployed to the shared VM.

## Verified references

Reviewed 2026-12-20:
- Microsoft Work Items Update REST 7.1 documents JSON Patch and a revision test at `/rev`:
  https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/work-items/update?view=azure-devops-rest-7.1
- Microsoft Work Items List REST 7.1 documents GET-by-ID batches of at most 200,
  optional selected fields, expanded relations and Fail/Omit error policy:
  https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/work-items/list?view=azure-devops-rest-7.1
- GLPI plugin automatic actions guidance:
  https://glpi-developer-documentation.readthedocs.io/en/latest/plugins/crontasks.html
- Pinned GLPI source: `ITILFollowup::canCreateItem()` checks the parent and its ability
  to add followups. `prepareInputForAdd()` defaults `is_private` to zero and supports
  close/reopen inputs. A plugin adapter must explicitly set `is_private=1`, never pass
  close/reopen/template/pending controls from provider content, and check native rights.
- Native automatic actions use `cronInfo` and `cron<Name>` and registration through
  `CronTask`; review exact signatures/current installed source before implementing.

The authorized VM tested only known synthetic children 2339/2340: selected fields and
expanded relations each work separately, but their combined query returns HTTP 400
(reproduced with sanitized status reporting). The reader therefore uses bounded expanded
GET responses, then allowlists only project/type/title/state and remaining/completed work
before returning. It follows no attachment/identity/response URLs. Private logs preserve
`observation-list-poc-attempt-01`, `observation-list-poc-variants-attempt-02` and
`observation-list-poc-combined-attempt-03`; no Work Item was created/updated for this check.

## Increment boundaries

Ordering must be per Work Item revision: child state can advance without advancing
the parent revision. A same-parent-revision observation may therefore update newer
child snapshots. Reject conflicting content at an identical item revision, never replace
a newer child snapshot with an older one, and bind membership to verified parent relations.
Re-read membership around bounded child reads; omitted/inaccessible/unexpected children
must produce an incomplete observation, never a misleading 100% progress result.
No children means an unavailable child-completion percentage, not vacuous completion.
Use discovered process categories for completion, never fixed names such as Done/Closed.
Missing work estimates remain unknown; do not turn absent Remaining Work into zero.
Queue node `completed` means creation/read-back finished, never that Azure work is complete.
Native policies must also verify the canonical root owner's current ticket entity and
active association before accepting new observations or field synchronization. A moved,
deleted or detached owner requires review; reference links cannot silently take ownership.

1. Interactive inbound observation: separate VIEW/SYNC action rights, native ticket
   READ/UPDATE and exact entity/connection/project/root checks; GET-only provider capability.
   Refresh the owner's minimized encrypted snapshot with monotonic remote revision CAS,
   verify canonical child IDs/types and real hierarchy before accepting child progress.
   Shared reference tickets may view authorized snapshots but cannot acquire field ownership.
   An explicit admin policy controls private completion notices; deduplicate per root/revision/
   ticket/event in the same transaction as the native private followup/audit. Default disabled.
2. Configurable field authority/state/priority/identity maps. Per-field last synchronized
   baselines distinguish local-only, remote-only, unchanged and concurrent changes. Equal
   values need no write; divergent concurrent changes produce a visible conflict rather
   than silently overwriting. Missing/invalid maps block the affected field. Never infer
   a person's identity from an ambiguous display name. Protect shared-root ownership.
3. Explicitly enabled outbound changes with durable patch intent, native actor rights,
   transfer privacy policy and configured authority. Use a revision test; do not bypass
   provider rules or overwrite tags, comments, parent links or unrelated fields. Persist
   known results before read-back; uncertain PATCH results require observation/reconciliation,
   not a blind retry or another parent creation. Independent fields cannot acknowledge an
   unverified baseline. Correlation/revision/baseline controls prevent feedback loops.
4. Native scheduled polling, then webhooks feeding the same ordered/deduplicated observer.
   Do not reuse an interactive browser cookie, saved session or implicit system grants.
   Design a separately configured background authorization policy, fresh account/profile/
   entity revocation checks and bounded worker leases before background native mutations.
   Read-only polling still needs an explicit per-connection grant and current exact scope.

No inbound synchronization may close or solve the ticket automatically; completed Azure
work results in a private informational notice only when configured. GLPI validation
remains authoritative. Native permission, closed-ticket and notification behavior must be
verified in GLPI itself; a plugin right alone cannot authorize a followup or status change.

Do not ingest comments, user profiles, descriptions, private attachments, logs or artifacts
as a side effect of observing status. Their opt-in policies, schema/size/retention controls,
HTML sanitization, private visibility and identity handling need separate acceptance tests.
Do not use remote URLs as HTTP destinations; resolve every ID through the fixed connector.

Required evidence: native lifecycle and exact-artifact UI, entity/role/owner negatives,
stale/out-of-order revisions, partial child reads, conflict/loop cases, duplicate/private
notices, rollback on audit/followup failure, revocation, field mapping/process changes and
real sandbox bidirectional behavior. VM and both container/database layouts must pass.

## Next increment: field reconciliation prerequisites

Reinspection of pinned GLPI 12.0.3 `CommonDBTM::updateInDB()` confirms its update
predicate contains only the item ID; old values feed history, not an optimistic-lock
predicate. `date_mod` alone cannot distinguish two edits in the same second. ObjectLock
is an optional user-editing lock, not proof that native and plugin transactions serialize.
No query-builder FOR UPDATE clause was found in the inspected source.

Before native mutation, prove transaction ordering on both supported database engines.
A candidate uses a native DB builder identity update to acquire a ticket row lock, before
the transaction's first consistent read. This is not an existing GLPI lock API and must
not be used until an independent-process probe proves blocking, fresh reads and no row
changes. Also design a native pre-update revision counter for managed tickets to detect
same-second changes and A→B→A edits. Fresh authorization precedes the transaction and
runs again after ordered guard/revision/ticket locks. No network I/O belongs in that transaction.

The portable decision layer is not an authorization boundary or a native adapter.
It receives explicitly approved directional scalar maps, metadata/policy fingerprints,
current per-side revisions and a last-confirmed baseline. Typed integers/strings/null
must remain distinct. Only state/priority/assignee policy names are accepted; comments
and private content use separate future transfer controls. No inverse map is inferred.

There is one automatic authority per field: GLPI, Azure, or manual review. Missing maps,
initial adoption, policy changes, older/conflicting revisions and divergent target edits
hold for review. Source-only changes can propagate after a confirmed baseline; converged
values need no write. Both-side divergent edits conflict, without timestamp last-writer-wins.
Any target revision advance holds a divergent write, even when its value returned to the
baseline (A-to-B-to-A). Whole-item revisions may include unrelated edits; this conservative
hold requires reviewed rebaselining rather than guessing which change was intentional.
Only the canonical owning ticket may drive field mutations; references retain observation
access. Native adapters must separately prohibit incoming solve/close/reopen, enforce
status matrices/assignment/priority rights and validate fields against current process data.

The decision foundations alone do not qualify field synchronization. Native policy/map
configuration, encrypted persistence, atomic audit, exact editable approvals, revision-tested
PATCH intent/read-back/reconciliation and real sandbox bidirectional tests remain required.
