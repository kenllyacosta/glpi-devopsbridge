# User guide

Current build: administrators can save bounded HTTP defaults in the plugin configuration tab in a disposable GLPI
installation. A CLI operator can test project-read connectivity as described in AZURE_DEVOPS.md.
There are no live ticket actions yet; do not expect this build to create work items.

Planned technician workflow for 0.2:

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
reveal another entity's tickets or connection details. Imported Azure comments remain private
unless an explicitly authorized policy says otherwise.
