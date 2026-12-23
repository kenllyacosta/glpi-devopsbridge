# Read-only delivery provider capabilities

Status: partial US13 implementation. The ticket integration exposes a manual **Linked
Pull Requests** view through `front/delivery.php`. Pipeline runs remain provider-only.
No delivery persistence, automatic action or webhook is registered. These capabilities
are not deployment approval gates. Stable remains HOLD; live populated-PR acceptance,
complete delivery evidence and the remaining native qualification matrix remain open.

The view requires native ticket visibility. A refresh additionally requires native ticket
update, the independent SYNC right, an active synchronization-enabled connection, current
imported metadata and a valid canonical parent association. GET never accesses Azure.
POST uses native GLPI Origin/Fetch Metadata protection, 16 KiB input and ten actions per
session/minute limits. It accepts ticket/connection IDs and an action, never arbitrary
project, repository, PR or Work Item IDs. No remote or ticket mutation is performed.

`LinkedPullRequests` verifies the project, reads the associated story and follows at most
eight recognized native PR references through the fixed-origin repository reader. Fresh
native authorization surrounds every GET, including association version/owner checks;
the story revision/reference set is reread before returning. The actor/scope/fingerprint
and association are checked again before rendering. Revocation, scope drift, provider
failure or a changed story discards the entire response. This is a bounded observation,
not an atomic snapshot across independently changing Azure PRs. Results stay in the
current response only, use Twig escaping and a no-store response, and are not cached.

`NativeExecutionState` freshly reads the native plugin state and global execution mode,
rejecting disabled/suspended/unknown states even when the request's native caches are
stale. The native default absent mode is accepted; replica reads are rejected. This is
a current-state fence for manual reads only. It does not replace the historical epochs,
retained witnesses and concurrency controls required before field mutations.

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

Tests in `tests/delivery-readers.php` and `tests/linked-delivery.php` use synthetic data only and are included in Composer
QA. They cover scope mismatches, invalid identifiers/response shapes, state/timestamp
consistency, missing metadata, minimization, exact GET paths/authentication/budgets and
bounded artifact parsing. They do not substitute for real Azure permissions, native
entity/role tests, linked Work Item discovery or final UI acceptance.

Remaining US13 work: live sandbox fixtures and complete native qualification, pipeline views,
branches/commits, build/test/release/deployment evidence, retained audit/retention policy,
safe browser links, accessibility and entity isolation E2E. A successful pipeline result
does not establish approval, production health, GLPI ticket resolution or change closure.

## Associated pipeline run view

The native ticket delivery page also accepts a pipeline ID and run ID. This is a GET-only
observation, protected by the same ticket, synchronization, entity, connection and reviewed
project policy as PR observations. Before requesting run metadata, the reader verifies the
project GUID/name, the parent Work Item's project/type/revision and the build's associated
Work Items. The parent must appear in that list; an unrelated run is rejected without
reading or displaying its summary. Association lists are limited to 200 entries, with a
201-entry sentinel request. Large, malformed or duplicate lists fail closed.

Authorization is renewed around each remote operation. Associations and the story revision
are read again before returning the report. This detects observed changes; it is not an
atomic transaction across Azure requests. The result is interactive and not persisted.
Only allowlisted run metadata is displayed, with an internally constructed HTTPS link;
variables, YAML, resource contents, provider URLs, logs and artifacts are excluded.

This view does not queue pipelines, approve deployments, discover all related runs or
qualify Classic Releases. A pipeline succeeding is not a GLPI change approval and never
closes a ticket. Positive native rendering uses synthetic data until a real associated
run is qualified. The existing QA run 3014 has no Work Item association and is a negative
integration fixture, not evidence of a positive linked-run observation.

API sources checked 2026-12-21:
[Build Work Item references](https://learn.microsoft.com/en-us/rest/api/azure/devops/build/builds/get-build-work-items-refs?view=azure-devops-rest-7.1)
and [Pipeline run](https://learn.microsoft.com/en-us/rest/api/azure/devops/pipelines/runs/get?view=azure-devops-rest-7.1).
