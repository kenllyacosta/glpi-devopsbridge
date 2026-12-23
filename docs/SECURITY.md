# Security design and verification

Version 1.0.0 is subject to exact-package acceptance before distribution. The following controls are mandatory before
shipping their corresponding capabilities; a design statement is not an audit result.

| Boundary | Required control | Verification |
|---|---|---|
| UI → application | Native GLPI authentication/RBAC, source object checks, explicit entity grant, POST for mutations | denied profiles, IDOR, sibling entities, revoked access |
| Browser → GLPI | Native GLPI 12 CSRF listener; no legacy token helpers or bypass | cross-origin POST and normal same-origin flows |
| Input → output | Validation, bounded strings/arrays, Twig autoescape, native HTML sanitizer for approved rich text | reflected/stored XSS in title/description/error/provider values |
| Data → SQL | Native DB APIs/bound values, static identifiers | injection payloads and query-scope tests |
| Plugin → Azure | Fixed service origins, HTTPS verification, no redirects, network egress controls, size/time budgets | local/metadata URL injection, redirects, certificate failure, oversized response |
| Credentials → storage | GLPIKey adapter, native rotation integration, no plaintext logs or UI redisplay | missing/wrong key, backup restore, rotation and revocation |
| Ingress → worker | Per-connection auth, schema/scope/rate/size checks, inbox dedup, source revisions | forged events, replay, out-of-order, flood |
| Worker → mutation | Approved immutable payload, durable intent, leases, correlation reconciliation | crash/timeout/concurrent request fault injection |
| Pipeline → gate | Least privilege identity, run/environment binding, fresh validation | default deny, revocation, window boundary and replay |
| Data → retention | Policy-bound minimized logs/history with purge | expiry, legal hold where configured, restore behavior |

The read-only client accepts only dev.azure.com and token acquisition only
login.microsoftonline.com. The transport disables proxies/redirects, validates TLS, bounds
time/response size and pins a validated public IPv4 DNS address to the TLS connection.
Private, reserved, multicast, shared-address and link-local addresses are rejected.
IPv6-only networks and corporate proxies are currently unsupported. Host validation and
address policy have offline negative tests. The actual transport also passed isolated local
TLS/hostname/redirect/header/body/deadline/JSON fault fixtures without production policy
overrides. This does not certify a deployed proxy or certificate infrastructure. Additional
hosts require individual review.

Audit records contain actor/source, entity/connection, action, correlation, result, timestamps
and redacted field references. Do not log bearer/PAT headers, client secrets, raw webhook bodies,
full ticket descriptions or pipeline logs. Generic POC failures deliberately omit exception bodies.

OWASP verification covers access control, configuration, dependency integrity, injection,
authentication, sensitive data, design flaws, monitoring, SSRF and error handling. Add explicit
path traversal, pagination/count leakage and mass-assignment tests. Attachments are excluded.

No external telemetry or proprietary developer backend is permitted. Security disclosure is
governed by the root SECURITY.md. High/critical unresolved findings block 1.0.

GLPI 12's native CheckStartupErrorsListener and StartupErrors/InputTruncationReason reject
PHP-truncated requests before plugin controllers, including max_input_vars and post_max_size.
The plugin relies on this verified native mechanism rather than a redundant hidden marker.
The E2E regression submits more than 1,100 fields, expects the native rejection, checks
unchanged template name/version, then performs a complete valid edit. Body/draft limits,
native CSRF, scoped authorization and bounded Task/field counts remain independent controls.

## Source review and contact

Connection PATs and Entra client secrets are encrypted at rest using GLPIKey and registered
with the native secured-fields rotation hook. Editing does not return the stored secret.
Organization/project names, entity IDs, tenant/client IDs and routing settings are ordinary
configuration, not encrypted secrets. Protect the GLPI encryption key separately from database
backups, restrict filesystem/database access, and use HTTPS for administrative sessions.
Encryption at rest does not protect a compromised application with access to the key.

The transfer preparation panel reads only an authorized ticket and a connection scoped to
its exact entity. It returns fixed checks and guidance, never credentials or another entity's
connection names. It neither authorizes transfer nor tests remote write access; server-side
TicketWorkPolicy revalidation and explicit approval remain required.

A standard-profile, multi-reviewer source audit of runtime e7cd798 closed 14 coverage units
with no surviving confirmed or needs-validation vulnerability candidates. Structured evidence
is maintained separately from functional QA; this is not a zero-defect or deployment guarantee.
Report privately to seguridad@aslan.com.do. Version-only candidate promotion requires exact
package acceptance and preserves the audit's source/runtime limits.
