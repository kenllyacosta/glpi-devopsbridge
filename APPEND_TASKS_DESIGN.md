# Subsequent Tasks on an existing parent

Status: implementation candidate in progress after the qualified schema 0.1.5 associations.
Do not treat this document as feature acceptance.

- Preserve the original creation and every known parent/child ID. An append batch has
  no parent POST. Sequence zero is a completed immutable reference to the verified root;
  each child has its own approved fields/correlation, retry budget and real reverse hierarchy.
- Generalize existing operations with kind/root/approval identity. Replace the original
  ticket/connection unique key only after installing/backfilling a nullable create-only
  guard and its replacement unique key. Original creations retain `create`; append uses
  NULL. A separate scoped unique approval key resolves repeated confirmations locally.
  Native Migration addField/addKey/dropKey APIs were inspected; add/fill/new uniqueness
  precede removal of the old constraint. Business backfill uses native query builders.
- Creation guards still prohibit another original parent. Append claims/sends instead
  require an authorized actor-owned immutable batch and the same currently linked root.
  Every mutating step CAS-locks the ticket guard before node changes. Unlink must inspect
  all dependent batches under that same guard, not only the original creation operation.
- Enqueue is atomic with audit and guard fencing. A pending/in-flight/uncertain previous
  batch blocks a new indistinguishable approval. A repeated approval key returns only
  the same actor/scope/intent/root operation. A different approval cannot overwrite it.
- Use native ticket READ/UPDATE and VIEW/CREATE plus active exact-entity connection,
  current metadata, explicit transfer policy and fresh actor/configuration binding.
  LINK-only permission must never grant child creation. Batch ownership is independent
  of the original parent's creator but cannot take over their approved pending work.
- Read the canonical existing parent/type/project before approving/creating children.
  The parent is not required to carry the new batch's correlation tag. Child correlation
  and parent read-back verification remain mandatory. A changed root/type/configuration
  holds the batch. Timeout after a child POST stays uncertain; never repeat blindly.
- Provide editable child-only rows, add/remove Tasks, optional literal templates, an
  exact preview and explicit approval. Bind server approval to scope/kind/root/version
  and expiry. Client IDs/mode do not grant authority. Successful writes use PRG.
- Preserve linked root ownership, private ticket content, native entity/RBAC/CSRF, bounded
  payloads and no-auto-close behavior. Never mutate or delete the existing parent.
- Required evidence includes offline child-only approval/parent-reference tests, native
  migration/unique-key preservation and independent repeated approvals, unlink/send
  races across batches, partial child failures, roles/entities/CSRF/preview/mobile and
  live sandbox children attached to the unchanged parent through the exact final artifact.

Azure may increment a parent's revision when its native child hierarchy changes. The
plugin must never submit a new parent POST/PATCH or add a new batch tag to that parent;
do not mistake the provider's hierarchy bookkeeping for a duplicate parent creation.
