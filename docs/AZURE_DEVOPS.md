# Azure DevOps connector

Target Azure DevOps Services, not Azure DevOps Server. Use endpoint-specific stable API
versions; the project metadata connectivity POC uses 7.1. Follow the [REST reference](https://learn.microsoft.com/en-us/rest/api/azure/devops/).

## Entra application access

The native connection supports client-credential authentication through the application
registered in Entra. Keep its client secret inside GLPI. The organization and project
fields identify Azure DevOps resources; the tenant/client fields identify the application.

In Azure DevOps **Organization settings → Users → Add users**, search for the enterprise
application's display name and select the authorized test project. See Microsoft's
[organization access instructions](https://learn.microsoft.com/en-us/azure/devops/organizations/accounts/add-organization-users?view=azure-devops).

The application identity must exist in the directory connected to the organization. For
ID-based lookup, use the service principal **Object ID from Enterprise applications**.
The Client ID remains the authentication value in GLPI. See Microsoft's
[application identity guidance](https://learn.microsoft.com/en-us/azure/devops/integrate/get-started/authentication/service-principal-managed-identity?view=azure-devops).

Use a dedicated project security group. Connectivity needs permission to view project
information. Creation additionally needs **View work items in this node** and **Edit
work items in this node** on the approved Area Path. The current correlation mechanism
creates tag definitions and therefore also needs **Basic** access and **Create tag
definition**. Review the applicable access-level licensing before assigning it. See
[Azure Boards permissions](https://learn.microsoft.com/en-us/azure/devops/organizations/security/set-permissions-access-work-tracking?view=azure-devops).

Test the saved active connection, import the process metadata, then use a synthetic ticket
preview with an explicit transfer policy to qualify writes. A successful connection test
alone demonstrates project read access. The test does not establish create, tag or linking
permissions. Keep the PAT alternative as a separately scoped connection.

For diagnosis, distinguish token acquisition from the subsequent project request. A token
success followed by an Azure DevOps 401/403 requires reviewing organization membership,
directory binding, access level and project permissions. Keep tokens, secrets and raw
provider error bodies out of diagnostics.

## Connectivity POC

Supply organization, project, auth mode and token to the process environment, then execute
`php tools/connection-poc.php`. Entra is the default. The token must already have been
acquired for Azure DevOps; this POC does not acquire or refresh it. The identity must be
added to the organization and granted minimum project-read access. PAT use is explicit
and limited to a disposable project. Never reuse a production token for tests.

The request is `GET https://dev.azure.com/{org}/_apis/projects/{project}?api-version=7.1`.
Only success/failure is printed. Response bodies, credentials and project data are not logged.
TLS verification is mandatory, redirects and proxies are disabled, timeouts are bounded,
and a one-MiB response limit is enforced. This is a CLI-only lab tool, not a web endpoint.

## Discovery implementation plan

| Resource | REST area / operation | Validation required |
|---|---|---|
| Projects | Core / Projects List, Get | continuation/paging and canonical ID |
| Teams | Core / Teams List | project scope, membership visibility |
| Types | WIT / Work Item Types List | explicit selected parent and Task types |
| Type fields | WIT / Work Item Types Field List | required flags, allowed values, conditional rules |
| States | WIT / Work Item Type States List | process-specific mapping and category |
| Paths | WIT / Classification Nodes | areas/iterations, depth/paging, team constraints |
| Identities | Graph/identity/team resources as supported | no claim that all organization users are assignable |
| Relation types | WIT / Work Item Relation Types List | Hierarchy-Reverse available and directional |

Project metadata does not grant permission to bypass process rules. Validate proposed items
with create `validateOnly=true` before final approval. Cache by connection/project/type and
invalidate stale previews when configuration or metadata changes.

## Story and child creation

1. Check rights/entity/privacy, metadata and approved preview. Persist durable intent.
2. POST `/{project}/_apis/wit/workitems/$User%20Story?api-version=7.1` using
   `Content-Type: application/json-patch+json`. Type comes from validated configuration.
3. Persist the returned story ID and revision before creating any child.
4. Each child POST includes `/relations/-` with `rel=System.LinkTypes.Hierarchy-Reverse`
   and the canonical parent work-item API URL. `WorkItemPreview` builds this structure.
5. GET the child with `$expand=relations` and verify project/parent. Record verified outcome.
6. On partial failure preserve all successes. On timeout after send reconcile correlation;
   never issue an automatic second parent POST.

The native preview, explicit transfer policy, metadata validation, durable batch processor
and reconciliation flow are documented in [Work items](WORK_ITEMS.md) and
[Work item batches](WORK_ITEM_BATCHES.md). Synthetic live creation has been qualified
with a separate authorized test connection. Entra connectivity and metadata discovery
are separate read-only checks and do not qualify Entra writes. The plugin remains a
development version until all stable acceptance gates pass.

Read-only run/PR provider adapters and native PR artifact parsing are implemented as
isolated capabilities; see [Delivery readers](DELIVERY_READERS.md) for their exact limits.
The ticket integration has a manually refreshed Linked Pull Requests view; pipeline runs
remain provider-only. Delivery acceptance is tracked separately from Work Item creation.

Repositories, pull requests, pipelines/builds, tests, releases and deployment evidence will
be linked through native Azure work-item relationships. Keep only scoped metadata and links;
do not fetch raw logs or artifacts automatically. Enforce independent read permissions.
