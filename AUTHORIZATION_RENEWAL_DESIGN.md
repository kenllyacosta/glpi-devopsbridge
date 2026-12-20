# Renew authorization without replacing approved work

Status: implemented and qualified as schema 0.1.7; see
[AUTHORIZATION_RENEWAL_QA.md](AUTHORIZATION_RENEWAL_QA.md). Stable release remains HOLD.

Credential/configuration changes intentionally hold an existing operation whose frozen
connection fingerprint differs. A stable recovery path must preserve known IDs and
correlations rather than create another story or silently overwrite the original approval.

- Keep original actor, original connection fingerprint, original intent hash and approved
  encrypted payloads immutable. Add a latest approved authorization fingerprint/revision,
  reviewer and review time. Initially it equals the original fingerprint. No actor handover
  or rejected-payload editing is implicitly granted by credential renewal.
- Split immutable operation identity criteria (entity/connection/ticket/actor/project)
  from the effective authorization fingerprint. Every claim/send requires fresh native
  VIEW/CREATE plus ticket READ/UPDATE, current connection/metadata/transfer permission and
  the latest explicitly approved fingerprint. Outcome bookkeeping may record an in-flight
  result through its original immutable identity and lease/fence even after revocation;
  it never grants another remote send.
- The current original actor must preview the saved completed IDs and exact remaining
  approved fields. Bind the server approval to operation, actor, current destination and
  fingerprint, authorization revision, guard version and expiry. Validate immutable guard
  organization/project/entity and frozen node types against current configuration, and
  read a known parent through the authorized canonical project. Unknown historical origin
  (`review` guard) remains held; never guess it from an opaque fingerprint.
- Confirm through the same native guard CAS and authorization-revision CAS, with immediate
  minimal audit. Reject unexpired validating/sending/verifying/reconciling leases. Do not
  change node payloads, correlations, attempts, states, known IDs or completed references.
  A repeated/stale confirmation cannot overwrite another review.
- Renewal itself submits no Work Item POST/PATCH. Ready nodes still need an explicit
  process action, definite rejections still need the existing explicit retry action,
  and uncertain nodes still require read-only reconciliation. Zero/ambiguous correlation
  matches never authorize a repeat POST. Expired sending stays uncertain.
- Parent/root replacement, editing definitely rejected unsent payloads, cancellation and
  actor reassignment need separate audited designs/approvals. No known or uncertain item
  may be silently re-armed or moved to another root. Field ownership remains unchanged.
- Native tests must cover original-vs-effective fingerprints, concurrent/stale reviews,
  audit rollback, active leases, revocation/entity/origin/type changes, completed/known-ID
  preservation and subsequent bounded processing/reconciliation. Reproduce a credential
  envelope rewrap only inside the authorized lab (no secret export), then qualify current
  metadata import, old-scope hold and explicit renewal through the real browser. Describe
  that evidence accurately; it does not substitute for live PAT revocation/Entra rotation.

Application backup/restore must quiesce outbound processing and reconcile the post-backup
window before enabling new creation. A database snapshot alone cannot attest the absence
of later remote commits; do not claim unconditional exactly-once recovery after data loss.
