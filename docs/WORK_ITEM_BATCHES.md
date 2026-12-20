# Add Tasks to an existing parent

Schema 0.1.6 increment qualified against the exact candidate recorded in
[APPEND_TASKS_QA.md](https://github.com/kenllyacosta/glpi-devopsbridge/blob/main/APPEND_TASKS_QA.md): native lifecycle, browser and live Azure
hierarchy checks passed. Stable release remains HOLD for the remaining product gates.

With native ticket READ/UPDATE, VIEW/CREATE, a current active exact-entity connection and
an explicitly enabled content-transfer policy, open the ticket's DevOps Bridge connection
and choose **Add Tasks to linked Work Item**. The parent must already be verified and
locally linked. Earlier incomplete/uncertain operations must be resolved first. LINK-only
permission does not authorize child creation; configuration/catalog rights are not required.

Write the Tasks, optionally append a matching literal template, edit/remove rows and
review the exact child fields and existing parent ID. The preview retains no copied ticket
body or attachments. Confirm transfer explicitly. Approval binds actor/entity/ticket/
connection/project, metadata/configuration fingerprint, batch kind, root/version and expiry.
Confirmation reads the parent again and rejects a changed revision/type/association.

The queued operation contains a completed parent reference followed by up to fifty child
intents. The parent reference has no outgoing fields and is never claimed for creation.
Process one child at a time. Every child keeps its own encrypted approved fields, correlation,
attempt/lease/fence and real Hierarchy-Reverse relationship. The processor verifies the
parent type before child validation and again before completion; it does not require the
existing parent to carry a new correlation tag. Known IDs survive partial failures and
uncertain results require read-only reconciliation before any retry.

No parent POST/PATCH, parent tag change or remote deletion is submitted. Azure itself may
increment the parent's revision when adding native child relations. Original parent fields,
earlier children and local field ownership remain intact. The GLPI ticket is never closed
by the batch. A completed batch permits another explicitly approved actor-owned batch.
An incomplete batch blocks a new approval; a repeated approval key resolves only to its
original immutable actor/scope/root/intent. Refresh after a successful mutation is GET.

## Installation and persistence

The additive native Migration installs kind/root/approval columns and a nullable creation
guard. All legacy operations receive `create`; the replacement scoped unique creation and
approval keys are installed before the older ticket/connection-only key is removed.
Original creation still has exactly one guard; append operations use NULL and an independent
approval identity. Migration preserves encrypted nodes, known IDs/correlations and history;
repeating it must preserve the records. Quiesce old plugin requests before updating.

The ticket guard serializes new approvals, claims, sending and local unlink across every
actor-owned batch. Unlink checks all in-flight/uncertain batches, including those without
an original creation operation. Ready/rejected children are held after unlink. Relinking
does not replace their immutable parent; a different root cannot receive the old tasks.
Failed immediate audit rolls back the new batch, nodes and association fence atomically.

## QA

`tests/native-work-store.php` is destructive only in its explicitly bound disposable
database: it reconstructs the two emptied legacy work tables to test the real upgrade,
then checks original uniqueness, concurrent append approvals, ownership, encrypted payloads,
audit rollback, partial failures, known-ID reconciliation and unlink/relink holds.
`tests/e2e/append-tasks.spec.mjs` requires a separate live-write opt-in and the authorized
synthetic ticket/parent. Its private approval marker forbids accidentally rerunning a
stateful test after confirmation. Review the recorded operation and reconcile its pending
nodes instead. No test automatically deletes remote evidence.
