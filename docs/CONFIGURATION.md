# Configuration model

The administrative tab saves bounded global HTTP defaults using native GLPI Config:
connection timeout (1–30 seconds), request timeout (5–120 seconds, at least connection
timeout) and response limit (64–4096 KiB). Unknown fields and credentials are not accepted.
These defaults also bound connection tests and Entra token acquisition.
The standalone CLI POC accepts a process-environment token and never saves it.

## Administrative connections (development)

Open **Manage Azure DevOps connections** in the plugin configuration. Central-interface
users with native Config UPDATE and the plugin Configure connections right may create and edit connections in their accessible
entities. Native GLPI reauthentication and cross-origin protections apply. Each connection
belongs to exactly one entity; root entity zero is not a wildcard. Recursive grants remain
pending. Native profiles expose separate view/create/link/unlink/synchronize/configure/
catalog/history permissions. Unimplemented actions remain unavailable even when their
right is granted. Deactivate a connection to prevent its test action.

Set name, organization slug (not URL), project, optional team/area/iteration, entity and
authentication. Entra ID is the default: provide tenant GUID, client GUID and the service
principal client secret. Explicit PAT fallback clears tenant/client identifiers. Entra
application identities must be added to Azure DevOps with the required project permissions.
Federated identity and certificate-based credentials remain future extensions.

Use these sources for the five connection values:

| GLPI field | Source |
|---|---|
| Azure DevOps organization | The organization segment in `https://dev.azure.com/{organization}` |
| Azure DevOps project | The project name or canonical project GUID in Azure DevOps |
| Tenant ID | Directory (tenant) ID of the Entra application |
| Client ID | Application (client) ID of the Entra application |
| Client secret | The secret **value** entered only into GLPI's protected credential field |

The application display name belongs to Entra. Organization/project routing belongs to
Azure DevOps. The native form exposes keyboard-focusable help for both routing fields.
See [Azure application access](AZURE_DEVOPS.md#entra-application-access) before testing.

The authentication selector updates the credential label immediately: PAT uses
**Personal access token (PAT)** and disables the irrelevant tenant/client fields;
Entra uses **Client secret** and requires both identifiers. Switching methods clears
an unsaved credential to avoid submitting it to the wrong provider endpoint. Saved
secrets are never displayed. Without JavaScript the credential field remains editable
and server-side validation still applies. The credential has no unsupported Clear control.

## Discover the project process

Save an active connection, then use **Import from Azure DevOps** with the plugin Manage
provider catalogs right. Discovery reads the project identity, work-item types, global field
definitions, configured type constraints and states. It does not create Work Items. The
cache expires after one hour and is invalidated by connection identity, credential or type
changes. Unknown derived fields remain visible but cannot be written by the plugin.
Structured identity values are not flattened into an invented assignable-user list.

Parent and child types default to User Story and Task. If absent or disabled, creation must
remain blocked until an administrator explicitly configures supported types. Discovery never
silently substitutes Bug, Issue or Product Backlog Item. The Allow approved ticket data
transfers flag defaults to No and is independent of read-only discovery. Enabling it does not
enable an unimplemented write feature or waive per-ticket preview and approval requirements.

Connection tests reject unsaved settings/credentials and inactive connections locally, with
specific messages. Save first; the test never silently saves newly entered secrets.

## Credentials and remaining configuration

Secrets are encrypted using GLPIKey and registered in SECURED_FIELDS for native key
rotation. The old value is never rendered. Leave the field blank to preserve it only when
entity, organization, project and authentication identity are unchanged. Changing any of
those requires a new secret. Unavailable encryption keys block saving and testing.
Back up the GLPI key with the database; database-only recovery cannot recover credentials.

Save before testing. **Test connection** reads project identity; it does not create remote
items, validate write access or import process metadata. It requires an active connection.
Failures expose a generic message. Tests are limited to one attempt per browser session
per ten seconds. Limits are session-local; they are not durable organization-wide quotas.
Apply GLPI/reverse-proxy rate policy appropriate to authorized users and provider capacity.

Use HTTPS for real credentials. The private HTTP lab is for synthetic form tests only;
configure a trusted TLS endpoint or securely provision lab credentials through SSH before
live-service qualification. Never paste credentials into issues, chat or screenshots.

Connections currently store project names/IDs as explicitly entered; discovery caches the
canonical project ID, which the write gateway and durable operation verify/use. Dedicated
connection identity lifecycle, multiple-entity grants and sync policy remain pending.
Per-ticket transfer approvals are implemented for the initial create flow; see WORK_ITEMS.md.
Project names can change; persist canonical IDs after discovery. Never accept an arbitrary
base URL as the organization. Connections are denied to all entities until explicitly granted.

Configure field/state/priority mappings per project and work-item type, with a field authority
policy and identity resolution. No process-wide fixed states or required fields are assumed.
User Story is the preferred parent; an unavailable type requires an explicit equivalent choice.
Title formatting may use a validated ticket reference and title; it must not expose ticket
existence or URLs when the entity transfer policy forbids it.

Task templates will support defect correction, new functionality, integrations, maintenance,
infrastructure changes and security improvements. Selectors include category, request type,
entity and project. Templates are suggestions: users can add, edit or remove every child
before approval. Estimates/activity fields appear only when supported by project metadata.

Sync policy must specify allowed fields, directions, authority, comments opt-in, schedule,
conflict handling, retry budget, retention and privacy rules. Defaults: no data transfer,
no public imported comments, no ticket auto-close and no attachment transfer.

Production auth settings will prioritize Entra, support rotation without revealing old values,
and offer explicit limited PAT fallback. A successful connectivity check is not sufficient
proof of create/update permissions. Test each configured capability independently.


### Automatic metadata maintenance

Active connections refresh their read-only project catalog through the native GLPI
`RefreshMetadata` automatic action (15-minute interval, renewal after 45 minutes,
one-hour validity). Saving an active connection also attempts discovery when needed
and when the administrator has the Catalog right. Transfer consent is independent:
set **Allow approved ticket data transfers** to **Yes** only after entity authorization.
Neither activation nor catalog discovery enables ticket transfers.

Check Setup > Automatic actions > RefreshMetadata for execution and sanitized errors.
Internal mode depends on GLPI visits; use GLPI's documented CLI scheduler for idle
instances. An administrator can choose CLI mode and run the named action through
`php /path/to/glpi/front/cron.php RefreshMetadata`. Do not run this command as root.
The action refreshes at most three connections per execution, with a shared 60-second
network budget. Larger installations should shorten the native schedule or stagger
connections and monitor expiry. Failures keep the last catalog without extending its
validity; new operations remain blocked once it expires. No Work Items are created
or synchronized by this action. Disabling a connection stops its refresh.
