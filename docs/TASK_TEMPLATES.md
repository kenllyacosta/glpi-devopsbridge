# Task templates — development increment

Implementation branch: schema 0.1.4, development version 0.1.0-dev. Native qualification
is required before recommending this increment. This does not complete synchronization
or the full 0.3/1.0 roadmap.

## Scope and authoring

Administrators with the plugin **Manage provider catalogs** right can manage templates
without access to connection credentials. Every template belongs to one connection/entity
and its discovered project GUID/child type. Optional category and incident/request filters
restrict where it appears. Native category access and ancestor/recursive scope are checked.
No template crosses entities or silently changes the configured child type.

The native editor uses discovered fields, including required/custom fields, supported
priorities, estimates, activity and assignment. Templates store literal, human-authored
Task fields. They never evaluate template expressions, copy customer/ticket content,
invent acceptance criteria or populate the parent. Supported numeric/picklist values are
validated against metadata; remote validateOnly remains authoritative when creating items.
Microsoft's [field type reference](https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/fields/get?view=azure-devops-rest-7.1#fieldtype)
defines the picklist variants accepted by the draft validator.

Six optional examples cover defects, features, integrations, maintenance, infrastructure
and security. **Add optional example templates** is an explicit administrative action.
Repeating it preserves existing names, edits, versions and activation states. Examples
contain generic Task titles only; estimates, identities and descriptions remain unset.
If a project requires additional values, complete them rather than inventing defaults.

## Using a template

Choose a matching template in the ticket draft and select **Append template Tasks**.
Existing parent fields and manually added Tasks are preserved. Review, edit or remove
the new Tasks before preview/approval. Applying a template creates no remote work item.
Only the final, explicitly approved fields become immutable queued intent.

The draft supports one parent and at most fifty children, with bounded field/payload sizes.
Literal expressions such as `{{ ticket.secret }}` stay literal; no variable is resolved.
Dynamic variable/routing rules remain a separate implementation/acceptance scope.

## Persistence and audit

`glpi_plugin_devopsbridge_tasktemplaterecords` stores selectors, version, last editor and
an encrypted definition. GLPIKey handles encryption and native rotation registration.
Updates compare the submitted/current version in the native DB UPDATE itself. A concurrent
edit is rejected instead of overwriting a newer version.

Create/update/deactivate changes and their version are recorded in native object history
in the same database transaction. Payload values are excluded from audit messages. The
service requires immediate native history insertion; an ambient deferred log queue causes
the operation to fail closed. Selecting a template writes an ID/version-only entry to the
authorized ticket's native history before returning the augmented editable draft.

Deactivation prevents new selections and does not depend on a live provider request or
fresh metadata. Already approved operations retain their immutable literal payload;
connection policy and actor permission revocation continue to control execution.
Generic native model writes are disabled; the catalog service owns authorized mutations.
Uninstall removes the local template table and its object history, retaining native ticket
history and all remote work items. Disable preserves local data.

## Increment acceptance

The exact cc75efc CI archive was installed on GLPI 12.0.3 in the disposable VM. Native
encrypted CRUD/history/version conflicts, repeated installation/uninstallation, role/entity/
CSRF negatives, matching-template selection/editing, mobile/language/theme checks and
real child creation passed. Synthetic ticket 6 produced parent 2338 and children 2339/2340;
expanded REST reads verified actual hierarchy and the ticket remained open. Historical
failures and precise runtime/archive hashes are retained in the repository QA report.
These results do not qualify bidirectional synchronization or the complete 1.0 product.
