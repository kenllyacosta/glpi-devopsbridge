# Privacy and data transfer

Entity administrators must explicitly authorize each connection, destination project and field
transfer policy. Default deny applies to ticket content, customer references, URLs and comments.
Preview shows exactly what is sent; approval records the actor and policy/configuration version.
Revalidate policy before execution and after changes. Queue approval does not override revocation.

Never automatically synchronize credentials, PFX/private keys, financial information, sensitive
personal data or private attachments. Do not use keyword filtering as proof that content is safe.
Use allowlisted fields, explicit review and minimum necessary content. An authorized title may
still require redaction. Customer identity, original ticket URL and ID are optional by policy.

Imported comments are private in GLPI by default. Respect both source read rights and local
entity visibility. Do not export private timeline material through summaries, logs or dashboard counts.

Retention periods must be configurable for event payloads, operations, audit history and caches.
Avoid storing raw payloads when IDs/revisions suffice. Redacted diagnostics should have bounded
retention. Deletion of local links does not delete remote records; document the organization's
independent remote retention obligations. No external telemetry is collected by this plugin.

Automated testing uses synthetic data only. Screenshots and release examples must not contain
real customer names, organization identifiers, project secrets or production URLs.
