# User guide

Administrators can configure entity-scoped connections, encrypted Entra/PAT credentials,
HTTP limits, explicit work-item types, metadata imports and transfer permission. Native
profiles separate configuration, catalog, view and creation rights.

The ticket tab now supports an editable parent/Tasks draft, exact preview, explicit
approval and sequential, verified remote creation. See [the current workflow and safety
limits](WORK_ITEMS.md). This development build remains HOLD for production/publication.

Existing-story preview/link and confirmed local unlink are available through **Work Item
associations**. They have separate LINK/UNLINK rights, support same-entity shared roots,
retain the original field owner and send no ticket content. See [association behavior and
limits](WORK_ITEM_LINKS.md). The child-only batch implementation candidate is described in
[WORK_ITEM_BATCHES.md](WORK_ITEM_BATCHES.md); its completed-editor VM/live qualification
must pass before it is considered accepted.

Full target workflow (items beyond WORK_ITEMS.md remain planned):

1. Open an authorized ticket → DevOps Bridge and select an active entity-authorized connection.
2. Choose Create User Story, Create with Tasks, or link an existing story after scoped validation.
3. Review title, description, acceptance criteria, priority, supported estimates, assignment,
   paths and tags. Write and approve the requirements yourself.
4. Select a template if useful; add/edit/remove child Tasks and review all outgoing content.
5. Confirm the exact preview. The worker creates the story first, then each child with a real
   parent relation. The status view shows individual outcomes and pending errors.
6. Retry only eligible pending Tasks. An uncertain operation requires reconciliation.
7. Consult IDs, links, child progress, last sync and history. Unlinking removes only the local
   relationship. It does not delete a remote story or close the GLPI ticket.

Availability depends on RBAC, entity scope and privacy policy. Permission errors must not
reveal another entity's tickets or connection details. Comments are not imported in this
version. Future comment import requires a separate reviewed privacy policy.

## Linked Pull Requests

Open **Linked Pull Requests** from the ticket integration. Select the connection, then
use **Read linked Pull Requests**. Refreshing requires ticket update and synchronization
rights, an active synchronization-enabled connection with freshly imported metadata and a
linked parent Work Item. Only native PR links on that parent are consulted, up to eight.
The current response shows IDs, titles, states and draft flags. No code, logs, artifacts,
comments or attachments are imported. A failed or changed association discards the result;
refresh after reviewing the cause. No Work Item, pipeline or GLPI ticket is changed.

## Pipeline run summaries

The delivery page also accepts a pipeline ID and run ID. A summary is returned only after
Azure confirms that the run references this authorized parent Work Item in the same project.
An unrelated run is rejected before its summary is requested. No pipeline is started.

## Integration dashboard

Open **Integration dashboard** from the ticket or configuration. Choose the exact entity,
connection and UTC ticket-creation period. **Recorded project GUID** filters locally recorded
project identities, including earlier projects of a reconfigured connection. The connection's
project setting is shown separately; it does not rename historical project identities.

The cards contain only tickets you can read. Parent/Task counts use saved observations and
reviewed process completion categories. Shared parents count once. Missing observations and
duration samples remain unknown/unavailable. **Active** describes configuration, not live
connectivity. Deployment/change metrics and Zabbix are unavailable. Opening the page makes
no external requests and changes no objects. See [metric definitions](DASHBOARD.md).
