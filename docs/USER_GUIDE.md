# User guide — DevOps Bridge

Escalate a GLPI ticket by creating a User Story alone, a User Story with real child Tasks,
or linking an existing story. This guide describes the current native controls, not separate
hypothetical Create Story/Create with Tasks buttons. Release qualification is governed by the
repository acceptance report; Marketplace approval is not implied.

## Prerequisites

The ticket tab displays the ticket entity and lists only its active connections. Connections
in the root, parent or other entities are not inherited, even if visible in the integration
dashboard. If the list is empty, ask an administrator to create an authorized connection in
the ticket entity. Keep existing connections with linked operations in their original entity.

After opening a connection, **Transfer preparation** lists ticket/creation permissions,
connection activation, transfer consent, current metadata and configured work item types.
Each unmet requirement includes a corrective action. These local checks do not prove Azure
write access and do not approve or send anything. Draft saving, preview, explicit approval
and creation remain separate steps; inspect saved results before resuming an interrupted send.

An administrator must activate the plugin and create an active connection in the ticket's
exact entity. Save it, test it and use **Import from Azure DevOps**. Enable **Allow approved
ticket data transfers** before creation. A successful connection test reads project identity;
it does not enable transfers or prove write permission. Metadata expires after one hour.

Prefer an authorized Entra service principal; limited PAT is an explicit alternative. Put
secrets only in protected configuration. See CONFIGURATION.md and AZURE_DEVOPS.md for Azure
project, area, Work Item and correlation-tag permissions. A technician needs the central
interface, native ticket READ/UPDATE, entity access and plugin VIEW/CREATE. Catalog management,
link/unlink, history, configuration and synchronization have separate rights.

The process must provide the configured parent/child types. If User Story is unavailable,
an administrator explicitly chooses a compatible equivalent; no silent Bug/Issue/PBI fallback.

## Prepare, review and create

1. Open the ticket's **DevOps Bridge** tab, choose a connection and **Open connection**.
2. Check the destination summary: organization, project, team and area/iteration defaults.
3. A new parent draft suggests the ticket title and safe rich description. Edit both as needed.
   **State** defaults to **New** for the story and Tasks when the process supports it. Other
   processes require an explicitly selected valid state. Existing edits are retained.
4. Complete fields marked with an asterisk. Inline errors identify missing, invalid or
   disallowed values. **Area Path** and **Iteration Path** offer imported suggestions and
   allow manual text in the connection and Work Item forms; Azure validates the paths.
5. For a story **without Tasks**, leave only the parent block. For a story **with Tasks**,
   choose **Add task**, or select a template and **Append template Tasks**. Review each child's
   own title, Description and available fields; remove unwanted rows. Maximum: 50 Tasks.
6. Choose **Preview**. Review each exact outgoing field and the real parent/child hierarchy.
   Editing after preview requires another preview before approval.
7. Check the explicit transfer approval and choose **Create approved Work Items** once.
   Approved intent is stored durably, then one authorized asynchronous request processes each
   item, parent first. The page stays responsive and shows completed counts, errors and links.
8. Keep the page open while processing. **Pause after current item** stops before the next
   item. If you close it, saved work is preserved; return and use **Continue creation**.
   Processing needs a valid authorized session; it does not run as an impersonated cron user.

An uncertain outcome stops automatic processing. Use **Reconcile uncertain result**, not
another creation. Rejected items require their existing explicit retry confirmation.
Partial child failures preserve the created parent and completed children. Once all items
are verified, use their Azure links or **Add Tasks to linked Work Item**.

**Creation completed** means integration creation/verification finished. It does not mean
that development finished the Azure Work Items, or that the GLPI ticket should close.

## Private drafts

Edits are autosaved to encrypted server storage; **Save draft** forces a save. The status
must show success before leaving. Drafts are private to the user, ticket, entity, connection
and create/append mode, and survive reloads and closing a tab. They are not stored in browser
local storage. Switching connections saves the current draft and opens the other context.
Unsaved changes trigger the browser's leave warning; a failed save blocks a connection switch.

A conflicting tab receives a warning instead of overwriting newer data, including after
another tab discards and recreates a draft. **Discard draft** requires confirmation.
Drafts expire after seven days; the metadata automatic action purges expired drafts. Storage
is limited to ten drafts per user with a global admission guard. Disabling the plugin does
not delete drafts. Destination/process changes require a fresh review; approval is never
restored from a private draft. Secrets and unapproved customer data must be removed before
approving transfer. Embedded images/files are excluded.

## Add Tasks later

Open the ticket's connection and choose **Add Tasks to linked Work Item** after previous
batches finish. Prepare Tasks, preview their existing parent, and approve once as above.
Only children are created; the parent is not recreated or overwritten. A concurrent parent
or association change requires another review. Missing action: check CREATE/UPDATE, transfer
consent, fresh metadata, active association and previous-batch completion.

Without JavaScript, the native manual **Process next item** controls remain available;
autosave and asynchronous batch processing require JavaScript.

## Link an existing story

Open **Work Item associations**, select the connection and numeric remote ID, preview its
project/type/title/state, then confirm **Link existing Work Item**. This needs VIEW/LINK plus native
ticket READ/UPDATE; it reads Azure without sending ticket content or requiring content-
transfer consent. Same-entity tickets may share a parent. **Unlink Work Item** requires its
own right/confirmation; it removes only the active local association, retaining remote items
and audit evidence. In-flight/uncertain creation prevents unlinking.

## Observe progress, history and dashboard

**Azure Work Item status** displays the last retained snapshot. Fresh refresh requires SYNC,
ticket UPDATE, an active synchronization-enabled connection and current imported metadata.
Use **Refresh Work Item status** to read the actual parent/children. The timestamp is
an observation time; errors retain the previous snapshot. Refresh is manual, with no inbound
comments, bidirectional field changes or ticket closure. Process completion categories drive
progress; absent estimates remain unavailable.

Open **Integration dashboard** from the ticket or configuration. Filter exact entity,
connection, recorded project GUID and UTC ticket-creation dates. Only readable tickets count;
shared parents count once. Missing facts remain unknown/unavailable. Opening it makes no
provider requests. An active setting is not a live connectivity result.

**Linked Pull Requests** performs bounded reads of the parent's native PR links. Pipeline run
summaries require Azure to confirm the run references this authorized parent/project. No
pipelines are started; no code, logs or artifacts are downloaded. History requires its own right.

## Recovery and troubleshooting

| Symptom | Action |
|---|---|
| Tab absent | Check central interface, plugin activation, VIEW and native ticket/entity access. |
| Connection absent | It must be active in the ticket's exact entity. |
| Connected but cannot create | Check transfer consent, fresh metadata, configured types and GLPI/Azure write rights. |
| Missing field | Reimport the actual process catalog; only supported writable fields are rendered. |
| Empty Description | Author real content for parent and every child, plus all project-required fields. |
| Expired preview | Generate another; authorization expires after ten minutes and binds the same actor/destination. |
| Parent exists but a child failed | Preserve the operation and parent rather than creating another story. |
| Uncertain result | Use **Reconcile uncertain result**; a lost response may already have committed remotely. |
| Definite recoverable rejection | Correct the external cause, confirm **Retry rejected item**, then process the same approved fields; honor retry delay/limits. |
| Credentials/process changed | Original author uses **Review pending authorization** and **Renew authorization**; renewal creates nothing. |
| Approved fields need correction | Approved intent is immutable; retry does not edit it. Request administrative review without direct DB edits or duplicate creation. |

The rich editor supports allowed formatting, lists, tables and links; active content, images,
attachments and embedded media are excluded. Never transfer credentials/private keys,
financial or sensitive personal data, or private attachments. Use HTTPS for real deployments.

Zabbix, Service Hooks, scheduled polling, bidirectional synchronization and deployment gates
are deferred. See TROUBLESHOOTING.md, BACKUP_RESTORE.md and PRIVACY.md.

## Automatic metadata refresh

**Save draft** only stores the private draft; it does not create Azure Tasks.
**Add task** adds another editable row and does not send anything either.
For an already linked story, open **Add Tasks to linked Work Item**, complete the
Task title, Description and other required fields, then select **Preview**. Review
the parent and fields, approve the transfer and select **Create approved Work Items**.
Processing starts after confirmation while the page remains open. An existing Task
row is enough; Add task is only needed for another row. Optional fields may stay empty.

Active connections maintain their catalog through the native RefreshMetadata automatic action.
Administrators must ensure it runs every 15 minutes. This does not grant transfer consent:
enable **Allow approved ticket data transfers** separately when authorized. If refresh fails
and the catalog expires, check the automatic action or import metadata manually.

A new User Story draft copies the ticket title into Title and its original description
into Description. Both remain editable. Supported rich formatting is preserved;
embedded images/files and unsafe HTML are excluded. Existing edits are never replaced
when adding Tasks. Tasks do not inherit the ticket description. Content exceeding
the editor safety limit requires a technician-authored summary.
