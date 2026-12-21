# Read-only delivery provider capabilities

Status: partial US13 implementation. No delivery UI, native route, persistence, automatic
action or webhook is registered. These capabilities are not deployment approval gates.
Stable remains HOLD. Native authorization and live Azure delivery acceptance remain open.

`PipelineReader` implements `PipelineServiceInterface` using the official
[Runs Get 7.1 API](https://learn.microsoft.com/en-us/rest/api/azure/devops/pipelines/runs/get?view=azure-devops-rest-7.1).
It returns only run/pipeline IDs, run name, state/result, UTC timestamps and a reconstructed
API reference. It validates the requested run and pipeline IDs and rejects incomplete or
inconsistent state/time data. An unknown future enumeration fails rather than implying
success. No pipeline is started, cancelled, approved or retried.

`RepositoryReader` implements `RepositoryServiceInterface` using the official
[Pull Requests Get 7.1 API](https://learn.microsoft.com/en-us/rest/api/azure/devops/git/pull-requests/get-pull-request?view=azure-devops-rest-7.1).
Its minimized summary contains PR/repository/project IDs, title, status, draft flag and
a reconstructed API reference. Both repository and project must match the requested scope.
It does not request expanded commits or associated work items. Descriptions, identities,
comments, commit contents and provider-supplied URLs are not retained in its return value.

`ArtifactRelations` parses native Azure work-item `ArtifactLink` PR references, using
the documented [PR artifact identifier](https://learn.microsoft.com/en-us/rest/api/azure/devops/git/pull-requests/create?view=azure-devops-rest-7.1)
and Microsoft's [encoded-separator example](https://learn.microsoft.com/en-us/previous-versions/azure/devops/integrate/previous-apis/git/pull-requests/work-items?view=tfs-2017).
It recognizes literal and percent-encoded slash separators once; nested encoding, query
strings, traversal and noncanonical IDs fail. References outside the authorized project
fail closed, without returning partial results. Duplicate references collapse to a stable
list. Maximum input is 1024 relations and 64 unique PRs. Unsupported artifact types and
ordinary hyperlinks are ignored, never fetched. This is not a general URL resolver.

## Security and integration contract

Future callers must freshly authorize native GLPI actor rights, ticket/entity, connection,
project and relation visibility before creating a reader or presenting data. A GUID is a
scope identifier, not authorization. Never accept a project GUID or arbitrary repository
from an untrusted request as proof of access. Recheck revocation before persisting results.
Titles/names are plain metadata and must be escaped by Twig at any future UI boundary.

Readers use the existing authenticated, bounded, TLS-validating fixed-origin transport.
All requests are single GETs to `dev.azure.com`, scoped by the verified project GUID.
No response URL, `_links` entry, variable, final YAML, resource, artifact or log is followed.
Responses are still received in bounded transport memory before minimization; discarded
fields must not be logged or cached. API references are not claimed as user-facing links.

Tests in `tests/delivery-readers.php` use synthetic data only and are included in Composer
QA. They cover scope mismatches, invalid identifiers/response shapes, state/timestamp
consistency, missing metadata, minimization, exact GET paths/authentication/budgets and
bounded artifact parsing. They do not substitute for real Azure permissions, native
entity/role tests, linked Work Item discovery or final UI acceptance.

Remaining US13 work: native authorized integration and views, live sandbox fixtures,
branches/commits, build/test/release/deployment evidence, retained audit/retention policy,
safe browser links, accessibility and entity isolation E2E. A successful pipeline result
does not establish approval, production health, GLPI ticket resolution or change closure.
