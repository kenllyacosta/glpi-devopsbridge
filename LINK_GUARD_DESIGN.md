# Existing-story links and subsequent Task batches — design

Status: **ASSOCIATION INCREMENT QUALIFIED**, see EXISTING_LINKS_QA.md for exact artifact,
native/VM/CI evidence and stable HOLD. Creation guards, existing-story links and unlink
are implemented; subsequent Task batches
and rejected-draft edits remain design only. This extends US08/US24 without weakening
the qualified creation/reconciliation invariants. The current operation table alone must
not be treated as an active ticket link: it also represents immutable creation history.

## Records and invariants

| Record | Purpose and invariant |
|---|---|
| Remote root | Canonical provider/organization/project GUID/remote ID, immutable entity ownership, parent type and explicit field-owner ticket. One remote identity cannot silently be shared across entities. |
| Ticket/connection guard | Unique connection/ticket row, entity and canonical root binding, creation-operation reservation, status/version. Serializes linking against story creation even before a remote ID exists. |
| Work batch | Original actor and scope, kind create/append, immutable approved child intent, bounded node claims. A create-only nullable unique guard preserves one creation while permitting later explicitly approved Task batches. |
| Node | Existing encrypted payload/correlation, known ID, attempts, fencing and uncertain state. Successful parents/children are never recreated or erased by linking/unlinking. |

Use native DB query builders for business reads/writes. Use unique keys and conditional
UPDATE/fencing in native transactions rather than inventing a GLPI FOR UPDATE API.
Static schema DDL follows the established native Migration/DBConnection conventions.
All scope fields come from native ticket/connection records and verified provider reads.

## Creation reservation

Creating an approved operation reserves the unique ticket/connection guard in the same
transaction as its immutable nodes. A concurrent existing-story link cannot acquire this
guard. Duplicate approvals resolve to the same operation only when scope and intent agree.
Other actors/intents receive a review conflict; they cannot replace the original approval.

Only successful remote parent verification can attach a canonical remote root to the
reservation. Persist the known ID before that verification. If local association fails
after a remote commit, retain the ID and hold/reconcile; never create a second story.
Fresh authorization and the guard/root binding are checked before each subsequent send.
Bookkeeping may retain an in-flight result after revocation but never authorizes a new send.

## Link an existing story

The technician needs native ticket READ/UPDATE plus VIEW and LINK rights; CREATE or
connection-administration rights must not be required for a read-only link action.
An active exact-entity connection and reviewed current project/type metadata are required.
Read the numeric Work Item ID from the canonical project using a read-only capability.
Verify project, actual parent type and available identity; never silently substitute a Bug.
Do not copy ticket descriptions, attachments, private comments or arbitrary provider links.

Show an explicit preview/confirmation bound to actor, ticket/entity/connection/project,
metadata/configuration identity and expiry. Retain only identity/revision/scope in the
server session, never incoming title/description content. Re-read on confirmation and
require the same revision. Saving a local link is a native audited CAS
transaction acquiring the guard and canonical root. A held/uncertain creation reservation
must be reconciled rather than bypassed by manually linking an arbitrary story.

Several tickets can reference the same root only inside its immutable entity boundary.
Linking another ticket does not transfer field authority or replicate private comments.
Store only authorized minimized display/synchronization data, encrypted where appropriate.
Keep the immutable canonical organization/project for stable web navigation independent
of metadata TTL or later credential rotation.

## Unlink

Require VIEW/UNLINK and native ticket READ/UPDATE, with a confirmed version-bound POST.
This changes only the local active association and writes minimal native history.
It makes no Azure mutation and does not erase creation/operation evidence.
Local deactivation must work without fresh metadata or an active remote connection.

Do not change an association while a dependent send/reconciliation is in flight. Uncertain
results need review/reconciliation. Unsent children remain held; they cannot continue
against a different parent after unlink/relink. A later link to the same verified root may
resume only the original still-authorized approved work. No implicit parent replacement.

If the field-owner ticket is unlinked/deleted, outbound synchronization holds pending an
explicit authorized owner reassignment; do not elect another linked ticket silently.

## Add Tasks and recover rejected drafts

Appending creates a separately approved, actor-owned batch pointing to the verified active
root. There is no parent POST. The existing parent is a verified reference, not a newly
tagged story; it must not be required to carry a new correlation tag. Each child receives
its own durable correlation and real Hierarchy-Reverse relation to the existing root.

The unique create guard must not prohibit additional append batches. Stable server-side
approval/idempotency keys serialize repeated confirmations. An incomplete/uncertain batch
requires review before another indistinguishable batch can be approved. Preserve the
per-batch Task/payload budgets and per-node attempt/backoff limits.

Editing a definitely rejected unsent node requires a new exact preview/approval and native
version/fence/audit transaction. It must preserve known IDs/successful nodes and cannot
re-arm an uncertain or in-flight POST. Do not overwrite the original intent silently.
Cancellation/release of a creation reservation needs its own audited safe state transition;
a timeout or zero correlation matches is never proof that no remote creation occurred.

## Migration and acceptance

Additive versioned migration must preserve old encrypted data and operations. Reserve
guards for existing unresolved creations and backfill verified completed parents only
when the canonical source connection identity is trustworthy. An identity mismatch holds
for review; do not guess an old organization after a connection was repurposed. Re-running
an interrupted migration must be idempotent. Uninstall affects local tables only.

Required proof: independent concurrent create-versus-link contenders; same/cross-entity
shared links; stale versions; role-only LINK/UNLINK without configuration; native CSRF;
connection/type/credential changes; unlink during pending/in-flight work; partial failure;
existing-parent child creation and repeated approval; unchanged successful IDs; no ticket
auto-close; no remote delete. Run on both engines/layouts and traditional VM with exact
candidate/runtime evidence. No story is accepted solely from this design document.
