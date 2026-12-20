# Renew authorization for saved work

Schema 0.1.7 increment qualified against the exact candidate recorded in
[AUTHORIZATION_RENEWAL_QA.md](https://github.com/kenllyacosta/glpi-devopsbridge/blob/main/AUTHORIZATION_RENEWAL_QA.md). Stable release remains HOLD.

Changing credentials or provider metadata holds operations approved under the earlier
configuration. Do not create another parent to recover them. The original technician
can choose **Review pending authorization** on an incomplete operation, preview its
known IDs and exact remaining approved fields, then explicitly renew authorization
for the current connection. Native ticket READ/UPDATE and VIEW/CREATE, the original
actor, exact entity, active connection, fresh metadata and transfer permission are required.

Renewal changes only the effective authorization fingerprint/revision and its audit.
The original actor, original fingerprint, intent hash, encrypted fields, correlations,
states, attempts, fences and known remote IDs remain intact. It submits no Work Item
POST/PATCH. Processing a ready node, retrying a definitely rejected node and reconciling
an uncertain result remain separate explicit actions. An uncertain POST is never rearmed.

The preview is bound to the current session/actor/scope, operation, authorization revision,
guard version, complete node snapshot and ten-minute expiry. Confirmation rereads a known
parent using a GET-only capability in the canonical project. Another origin, entity,
parent/root/type, unknown historical origin, completed operation, changed preview or active
lease blocks renewal. Concurrent reviews use the existing ticket guard and authorization
revision CAS; immediate audit failure rolls back both. Refresh after success uses GET.

The migration initializes the effective fingerprint only where it was absent, from the
original saved approval. Repeated installation must never overwrite a renewed approval.
Credential changes still require current provider permissions and metadata import. A lab
credential-envelope rewrap is not evidence of actual PAT revocation or Entra rotation.
Actor reassignment, edited rejected payloads and cancellation require separate controls.
