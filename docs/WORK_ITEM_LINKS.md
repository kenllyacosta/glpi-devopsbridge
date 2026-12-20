# Existing Work Item associations

Development candidate, schema 0.1.5. Qualification must be recorded against the exact
archive before this feature is accepted. This does not provide synchronization or new
Task batches for an existing parent.

Open a ticket's DevOps Bridge tab and choose **Work Item associations**. Select an
active connection whose current project metadata supports its explicitly configured
parent type. Enter the numeric Work Item ID, preview its ID/type/title/state, then
confirm that it belongs to the ticket and entity. Confirmation re-reads the provider
and rejects a changed revision. No ticket body, attachment, customer variable or comment
is sent. Linking therefore does not require enabling the ticket-content transfer policy.
Project access is granted by the configured connection; Azure itself does not know GLPI
entity boundaries. A previously registered root owned by another entity is denied before
the remote read. Administrators remain responsible for the connection's project access.

The technician needs native ticket READ/UPDATE plus plugin VIEW/LINK. CREATE,
CONFIGURE and CATALOG are separate. The read capability exposes GET only. UI mutations
use native GLPI CSRF protection, bounded request/session quotas and explicit confirmation.
The preview session retains only canonical identity, revision, native scope, version and
expiry; provider title/state are not retained there. Views use Twig escaping.

Multiple tickets may share the canonical root in one entity. A second reference never
transfers field authority or copies comments between tickets. The first owner remains
explicit; unlinking that owner must hold future outbound synchronization until an
authorized owner reassignment is implemented. This candidate has no outbound sync worker.
Owner ticket IDs, private descriptions and arbitrary provider URLs are not displayed.

**Unlink Work Item** removes only the local active association. It requires native ticket
READ/UPDATE and VIEW/UNLINK, a current version and confirmation. It still works when the
connection is inactive, its metadata expired or credentials unavailable. In-flight or
uncertain dependent work blocks unlinking. Successful IDs and operation history remain;
there is no Azure DELETE. A detached original creation cannot resume against another root.

## Persistence and concurrency

`remoteroots` has a global canonical provider/organization/project-GUID/remote-ID unique
key and immutable entity ownership. Its minimized title/state/revision snapshot is
encrypted with GLPIKey and registered for native key rotation. An old outbox did not
retain actual remote title/state, so migration leaves those display fields empty.

`ticketguards` has one connection/ticket reservation and a version. Enqueue reserves it
in the same native transaction as the operation/nodes. Claim and sending acquire the
guard through conditional UPDATE before node transitions. Unlink acquires the same guard
before inspecting dependent states and committing a detached association. Conditional
versions/unique keys serialize competing creation/linking; audit failure rolls back the
whole local mutation. No invented locking API, remote write retry or remote deletion is
used. A unique-key conflict requires a fresh view; it does not replace approved intent.

Schema installation backfills local guards and verified parent IDs without contacting
Azure. It accepts canonical origins only when the original operation fingerprint matches
the connection and stored metadata. Changed or unverifiable origins are held for review;
reinstalling never guesses the previous organization or re-arms a remote POST. Backfill
is idempotent. Back up the database and GLPI key, quiesce plugin requests, deactivate,
replace the entire code directory, install and reactivate. Uninstall removes the new
local tables only; disabling preserves them.

## Required acceptance evidence

Run the 41 offline association invariants and reader capability tests, then native
encrypted storage/audit/rollback, same/cross-entity sharing, independent create/link
contenders, historical migration/idempotency and held-origin cases. Qualify both database
engines and both plugin locations. The VM browser flow must use a LINK/UNLINK-only
technician without CREATE/configuration, verify CSRF/IDOR/stale confirmation, preserve
the transfer flag at zero and check mobile/theme/language alignment. Separate live
Azure GET evidence must confirm the existing parent and unchanged child hierarchy.
