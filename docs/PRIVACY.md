# Privacy and data transfer

Entity administrators must explicitly authorize each connection, destination project and field
transfer policy. Default deny applies to ticket content, customer references, URLs and comments.
Preview shows exactly what is sent; approval records the actor and policy/configuration version.
Revalidate policy before execution and after changes. Queue approval does not override revocation.

Never automatically synchronize credentials, PFX/private keys, financial information, sensitive
personal data or private attachments. Do not use keyword filtering as proof that content is safe.
Use allowlisted fields, explicit review and minimum necessary content. An authorized title may
still require redaction. Customer identity, original ticket URL and ID are optional by policy.

Comment import is deferred; no comments are automatically imported. Future imported comments must be private by default. Respect both source read rights and local
entity visibility. Do not export private timeline material through summaries, logs or dashboard counts.

Define retention periods for the deployment before enabling transfers. This version has no
automatic plugin-history purge or runtime event inbox. Native GLPI log retention and protected
backup retention remain administrator policies. Plugin operation/observation history is retained
until an authorized local removal workflow or plugin uninstall; unlinking alone preserves audit
history. Do not promise automatic expiry or delete uncertain creation evidence needed for
reconciliation. An organization requiring automatic per-record expiry must keep transfers
disabled until a reviewed purge capability is available.
Avoid storing raw payloads when IDs/revisions suffice. Redacted diagnostics should have bounded
retention. Deletion of local links does not delete remote records; document the organization's
independent remote retention obligations. No external telemetry is collected by this plugin.

Automated testing uses synthetic data only. Screenshots and release examples must not contain
real customer names, organization identifiers, project secrets or production URLs.

## Private editable drafts

Ticket drafts are encrypted at rest, private to the current authorized user and exact source/
destination scope, limited to ten per user and subject to a global admission guard. Drafts
expire after seven days and are purged by the native metadata action while the plugin is active.
This retention applies to editable drafts only; immutable operation/audit retention is unchanged.
There is no browser local-storage copy. Draft saving never authorizes outbound transfers.
