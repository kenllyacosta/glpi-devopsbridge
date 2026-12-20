# Controlled synchronization — next increment

Status: DESIGN, not implemented or accepted. Preserve the original creation/recovery
and existing-root controls. Do not treat a provider GET or an updated snapshot as
bidirectional synchronization acceptance.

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
