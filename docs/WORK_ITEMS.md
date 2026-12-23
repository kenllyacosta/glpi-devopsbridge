# Ticket work-item creation — development increment

Every new parent and Task requires an explicitly authored `System.Description`, even when the Azure process marks it optional. Native approval and Azure validation/creation reject missing, whitespace-only or empty-HTML descriptions. Templates may remain incomplete until the technician reviews and completes them before approval. Previously approved payloads are immutable; a blocked historical payload must be reviewed rather than silently filled.

This implements the initial User Story → Tasks flow. It is not the complete 0.2 or 1.0
acceptance decision. Version 1.0.0 qualification is governed by its exact-package acceptance report.

Discovered HTML fields use GLPI's bundled rich text editor. Description and acceptance
criteria support emphasis, lists, headings, tables and permitted absolute links. Review
the sanitized formatted preview before approving. Images, file uploads, embedded media,
active content, resource styles and relative links are excluded from transfer. Plain-text
fields retain plain-text controls. HTML descriptions use native required markers and
server validation so adding/removing draft Tasks remains possible before all fields are
complete. Previously approved content is never silently sanitized during sending: any
noncanonical HTML requires a fresh review.

## Administrator preparation

Create an entity-scoped connection, save credentials, activate it and test connectivity.
Choose the parent/child types explicitly and import provider metadata. No equivalent
parent type is silently substituted. Enable **Allow approved ticket data transfers** only
after the organization's transfer policy permits it. It defaults to No.

Grant the native profile's **View ticket integration** and **Create work items** rights.
Creation additionally requires native read/update access to the ticket. A technician
does not need configuration rights to use an already approved connection. Configuration
and catalog changes retain their separate administrative checks and reauthentication.

## Technician workflow

1. Open the ticket's **DevOps Bridge** tab and select a connection in the same entity.
2. Write the parent title and approved information. Ticket content, identities and
   attachments are not copied automatically. Available fields come from imported metadata.
3. Add, edit or remove Tasks. The plugin does not invent roles, acceptance criteria or tasks.
4. Select **Preview** and review every outgoing field, including correlation tags.
   Children will use the verified parent's ID with Hierarchy-Reverse after it is created.
5. Approve the exact transfer and save the operation. This step performs no remote create.
6. Use **Process next item** for the parent and then the children. Each node is validated
   with Azure's validateOnly API, created and read back to verify its identity/relationship.
7. If the outcome is uncertain, use **Reconcile uncertain result**. A zero or ambiguous
   correlation match remains on hold. It is never interpreted as permission to create again.

Azure may apply process defaults/conditional rules. AreaId/IterationId are internally
resolved from the selected paths/provider defaults and are not manually transmitted.
Discovery alone cannot evaluate every rule; validateOnly remains authoritative. Reserved
server fields cannot be submitted through the form or gateway. No bypassRules is used.

## Durable safety and scope

Schema 0.1.3 adds `workoperations` and `worknodes` tables using native charset/key-sign
defaults. Runtime business queries use DBmysql's query builders. No network request is
made inside a database transaction. A unique ticket/connection constraint prevents a
second parent intent. Duplicate approved submissions return the same operation; changing
an existing immutable intent requires review and cannot overwrite it.

Approved node payloads use GLPIKey encryption and register with native key rotation.
Approval drafts in the native PHP session are also encrypted, limited to two and expire
after ten minutes. They are bound to actor, entity, ticket, connection and process snapshot.
Neither credential headers nor provider response bodies are logged.
Expired approvals cannot be used; encrypted session files follow native GLPI session
retention until cleanup. Durable outbox retention and organization-wide quotas are still
stable-release gates. Interactive POSTs are limited to twenty per minute per session.

Workers claim nodes using atomic state/fence/owner conditions. Expired pre-send validation
may be reclaimed. Expired sending becomes uncertain. Known IDs are retained before
verification or children; verification/reconciliation never repeats a create. Only a
verified parent unlocks its children. A stale worker cannot persist transitions after its
lease has expired or been replaced. Twenty claim attempts require further operator review.

Interactive actions revalidate the actual native session, user validity, profile assignment,
entity grants, groups, ticket permissions, transfer flag and connection/process identity.
Revocation during a remote request does not prevent recording its result: bookkeeping
does not authorize another send. Simplified-interface users do not see the tab.

## Current limitations and remaining acceptance

Definitely rejected nodes have a separately confirmed retry action. It re-arms the same
encrypted fields and correlation under fresh ticket/actor/connection authorization, with
native atomic history and a new fencing generation. It makes no remote call. The operator
then processes the node again, including remote validateOnly. Backoff and the twenty-claim
budget remain enforced. Successful parents/children are unchanged. An uncertain outcome,
known remote ID, unclassified failure or active lease can never use this action. Changing
approved content or credential/process identity still requires a future reviewed workflow.

- Processing is one explicitly requested node at a time; unattended cron is not implemented.
- Existing-item linking/unlinking, adding Tasks to an existing approved operation and
  editing/reapproving blocked immutable intent remain pending. Literal reusable templates
  are available and qualified separately; see TASK_TEMPLATES.md.
- Credential/process identity changes hold existing operations. An explicit, audited
  reapproval/recovery workflow is still required before declaring stable rotation/recovery.
- Metadata expires after one hour. An administrator must refresh it before further sends.
- All process types, conditional/custom fields, identities and live Entra qualification
  are not yet covered by the sandbox demonstration.
- Bidirectional state synchronization, comments, hooks, repos/pipelines, change gates,
  optional Zabbix and dashboard modules are still separate roadmap work.
- REST has verified child relations. The separate Azure Boards visual acceptance remains open.

No ticket is closed automatically. No remote work item is deleted on uninstall. Local
uninstall removes plugin-owned connection/outbox tables, so back up before uninstalling.
