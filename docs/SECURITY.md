# Security design and verification

The current build is a development scaffold. The following controls are mandatory before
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
address policy have offline negative tests; live TLS/redirect/oversize fault injection is
still required for stable acceptance. Additional hosts require individual review.

Audit records contain actor/source, entity/connection, action, correlation, result, timestamps
and redacted field references. Do not log bearer/PAT headers, client secrets, raw webhook bodies,
full ticket descriptions or pipeline logs. Generic POC failures deliberately omit exception bodies.

OWASP verification covers access control, configuration, dependency integrity, injection,
authentication, sensitive data, design flaws, monitoring, SSRF and error handling. Add explicit
path traversal, pagination/count leakage and mass-assignment tests. Attachments are excluded.

No external telemetry or proprietary developer backend is permitted. Security disclosure is
governed by the root SECURITY.md. High/critical unresolved findings block 1.0.

Large ticket/template POST forms place a completeness marker after editable fields. If
PHP truncates ordinary browser input (for example at max_input_vars), a missing marker
rejects the request before draft approval or persistence. This is a completeness check,
not a signature, authentication factor or CSRF token; a malicious client can construct
its own request. Native CSRF, authorization, scope and domain validation still apply.
Incomplete inputs are never represented as the complete approved transfer. Operators
can reduce the number of Tasks and submit the full form again. Body/draft limits and
bounded Task/field counts continue to apply independently.
