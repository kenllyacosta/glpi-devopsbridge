# Project process discovery and action rights

Increment: schema 0.1.2, version 0.1.0-dev. This is partial 0.1/0.2 roadmap work,
not a stable-release qualification.

The authenticated Azure sandbox read confirmed User Story and Task support. The real type
field collections contain 65 and 64 entries respectively. Some derived System.AreaLevelN/
System.IterationLevelN fields are absent from global field definitions. The importer retains
them as unknown and non-writable by plugin policy; it does not invent a provider type or a
read-only flag. Required/default/allowed-value information comes from the expanded type
field API. Conditional rules still require Azure validateOnly before any eventual write.

Verified API paths (7.1): project GET; WIT workitemtypes; WIT fields;
workitemtypes/{type}/fields?$expand=All; workitemtypes/{type}/states. Each request uses
the shared bounded, verified-TLS, DNS-pinned transport. Bodies and credentials are not logged.
Collection sizes, record shape, reference names and scalar value budgets are validated.

The next routing-catalog increment also imports project teams using the documented
`$top`/`$skip` API, plus complete bounded Area and Iteration classification trees. Calls
are built from the verified project GUID on the fixed Azure origin; returned URLs,
identity objects and descriptions are discarded. Team pagination is limited to 1,000
records; classification imports reject missing children, excessive depth, duplicate IDs
or paths and trees exceeding 1,024 nodes. Work Item paths are assembled from validated
node names, excluding the classification-only Area/Iteration structural segment.
No incomplete tree is represented as a complete catalog. Administrators can consult
these routing facts alongside process metadata; existing connection defaults are never
silently changed. This increment does not yet configure routing rules, discover assignable
identities or list all organization projects. Those retain their separate acceptance gates.

Routing facts participate in the metadata snapshot, so a changed import requires fresh
review rather than retaining a previous approval under different process facts. Failed
discovery does not replace the previous cache. Native and live qualification must identify
the exact routing-catalog artifact; the earlier process-only evidence is not inherited.

Connection metadata is cached using native DB APIs, with identity/credential/type fingerprint
and one-hour expiry. Discovery saves with compare-and-swap identity predicates and rechecks
the current connection. The cache is not an authorization grant. Rendering checks current
entity and view/catalog permission; connection administration additionally requires native
Config UPDATE and the plugin configure permission. Generic ConnectionRecord access uses
the same configure gate. Deletion/purge remain unavailable until a reviewed relationship-aware
deletion flow is implemented.

Eight native profile rights distinguish viewing, creation, linking, unlinking, synchronization,
configuration, catalog management and history. Migration initially grants them only to
profiles already permitted to update native configuration; others default to denied. Repeated
installation preserves explicit grants/revocations. Config permission remains required for
global settings and connections. Rights do not expose missing feature endpoints.

Migration uses native helpers to add metadata/type/transfer columns and rights. Fresh table
creation remains static native-example-style schema DDL. Table-existence checks bypass stale
schema caches, which matters for uninstall/reinstall in one PHP process. Business data uses
CommonDBTM/native DB operations. Uninstall drops only plugin connections/configuration/rights
and never invokes Azure APIs. Deactivation preserves all of them.

The isolated lifecycle harness uses verified GLPI_CONFIG_DIR/GLPI_VAR_DIR overrides and an
explicit, separate devopsbridge_* database binding. It refuses devopsbridge_lab. The native
testing environment was unsuitable for an official release archive because it references
development controllers omitted from the archive; that failed attempt is retained. Qualification
therefore uses the normal runtime kernel with isolated paths/database, not fabricated test
controllers or changes to GLPI core.

Native browser and isolated lifecycle evidence remains private in the authorized VM. Ticket
preview, durable creation, sync, provider catalog expansion and the rest of the product roadmap
remain open. The existing transfer flag defaults to denied; discovery sends no ticket payloads.
