# Azure DevOps connector

Target Azure DevOps Services, not Azure DevOps Server. Use endpoint-specific stable API
versions; the project metadata connectivity POC uses 7.1. Follow the [REST reference](https://learn.microsoft.com/en-us/rest/api/azure/devops/).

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

## Story and child creation (planned live implementation)

1. Check rights/entity/privacy, metadata and approved preview. Persist durable intent.
2. POST `/{project}/_apis/wit/workitems/$User%20Story?api-version=7.1` using
   `Content-Type: application/json-patch+json`. Type comes from validated configuration.
3. Persist the returned story ID and revision before creating any child.
4. Each child POST includes `/relations/-` with `rel=System.LinkTypes.Hierarchy-Reverse`
   and the canonical parent work-item API URL. `WorkItemPreview` builds this structure.
5. GET the child with `$expand=relations` and verify project/parent. Record verified outcome.
6. On partial failure preserve all successes. On timeout after send reconcile correlation;
   never issue an automatic second parent POST.

Preview fields must be a subset of discovered writable reference names. The current preview
builder validates reference/value shape and title length; it does not implement required-field
discovery, HTML sanitization, privacy classification or remote validation. It must not be exposed
as a production create endpoint without those application services.

Repositories, pull requests, pipelines/builds, tests, releases and deployment evidence will
be linked through native Azure work-item relationships. Keep only scoped metadata and links;
do not fetch raw logs or artifacts automatically. Enforce independent read permissions.
