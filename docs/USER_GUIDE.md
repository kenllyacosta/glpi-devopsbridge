# User guide — DevOps Bridge 1.0.0

Escalate a GLPI ticket by creating a User Story alone, a User Story with real child Tasks,
or linking an existing story. This guide describes the current native controls, not separate
hypothetical Create Story/Create with Tasks buttons. Release qualification is governed by the
repository acceptance report; Marketplace approval is not implied.

## Prerequisites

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

## Create a User Story without Tasks

1. Open the GLPI ticket and its **DevOps Bridge** tab.
2. Select **Connection**, then **Open connection**.
3. Complete **Parent — User Story**, including **Title**, **Description** and every project-
   required field. Description needs actual text; whitespace or empty markup is rejected.
   Use the native rich editor where supported.
4. Leave only the parent block. The initial form does not require child Tasks. If you already
   added any, use **Remove task** on each child until only the parent remains.
5. Complete applicable available fields: acceptance criteria, priority, Story Points,
   authorized assignee, Area/Iteration Paths and tags. Author requirements yourself; roles,
   criteria and estimates are not invented or copied from private ticket material.
6. Select **Preview** and review exact type, destination and all outgoing fields. To correct
   values, edit the draft and generate a new preview.
7. Check **I approve transferring exactly this information to the selected project**, then
   **Save approved operation**. This stores encrypted intent locally, without creating Azure
   Work Items yet.
8. In **Saved operation**, choose **Process next item**. The plugin validates, creates and
   verifies the parent. Confirm its ID and Azure link; there are no pending children here.

An explicitly authored title such as `[GLPI #1234] Requested adjustment` is optional and subject
to entity privacy policy. Ticket body, requester information and attachments are not copied
automatically. Escalation does not automatically change the native GLPI group/status or close
its ticket.

## Create a User Story with Tasks

1. Open the ticket integration, choose its connection and complete the parent as above.
2. Use **Add task** for each required child. Alternatively select a **Task template** and
   **Append template Tasks**. This appends editable draft rows, not remote Work Items.
3. Review every Task and remove unwanted/duplicate rows. Each requires its own **Title** and
   **Description**. Fill applicable supported assignee, Activity, Original Estimate, Remaining
   Work, Completed Work and Area/Iteration Paths. Complete any missing template descriptions;
   validate units and allowed values against the actual project process.
4. Select **Preview**. Check one parent and exactly the expected children, fields and real
   hierarchy relation. A batch supports at most 50 Tasks.
5. Confirm the transfer checkbox and **Save approved operation**.
6. Select **Process next item** for the parent. After its verified ID appears, repeat for each
   pending child. Each click processes one element. Tasks use the official
   `System.LinkTypes.Hierarchy-Reverse` relation and the actual persisted parent ID.
7. Confirm every ID/link, open the parent in Azure DevOps and inspect its child links/Boards
   hierarchy. The visual presentation depends on the project's process/backlog.

**Completed** in the GLPI creation operation means integration creation/verification completed;
it does not mean development finished the Azure Work Item. A partial child failure preserves
its parent; continue the same saved operation.

## Add Tasks later

For a linked parent with no pending/uncertain previous batch, use **Add Tasks to linked Work
Item**. Author Tasks or apply a template, fill their descriptions, preview the existing
parent ID, approve and process each child. The operation creates children only; it does not
create another parent or rewrite its approved fields. Missing action: check CREATE/UPDATE,
transfer consent, current metadata, active association and previous-batch completion.
A concurrent parent/association change requires a new review.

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
