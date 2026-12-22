# Revised stable scope — owner decision 2026-12-21

The owner narrowed 1.0 to the existing implemented functionality, the integration dashboard
and technical catalog/Marketplace preparation. Zabbix is explicitly deferred. This supersedes
the original commitment table in BACKLOG.md and the older STABLE_READINESS_20261221.md.
Historical reports retain their original decisions, not rewritten acceptance results.

In scope: scoped Azure connections and discovery, Entra/PAT authentication, native ticket
previews and approved parent/child creation, templates, existing/shared links, subsequent
Tasks, durable creation/recovery controls, manual retained hierarchy observations, bounded
PR/run reads and the local dashboard. Final QA must qualify the exact distributed runtime.

Deferred: Zabbix, bidirectional field/comment synchronization, Service Hooks, scheduled
polling, complete code/delivery ingestion, pipeline deployment approval gates, native
rule/routing administration and catalog import/export/API extensions. These are future
enhancements, not 1.0 functional blockers. No Zabbix endpoint, schema, credential or dependency
is shipped. Existing monitoring/Wazuh integrations are unchanged.

The dashboard uses locally retained facts with documented timestamps and definitions,
entity/project/period filters and native ticket permissions. Missing observations and
unimplemented deployment/change metrics are unavailable, never inferred as success or zero.

Security, isolation, translations, native UX, lifecycle, backup/restore, reproducible
distribution, dependency/secret checks and honest exact-artifact evidence remain mandatory.
Technical readiness and external Marketplace approval are separate decisions. No external
approval, public listing or stable download may be claimed before it actually exists.
