# DevOps Bridge 1.0.0 — release notes draft

Publication is pending the final acceptance/publication decision; this is not an existing
public release announcement. See RELEASE_ACCEPTANCE_1_0_0.md for exact evidence and limits.

Included: entity-scoped Azure connections with Entra ID and PAT fallback; discovered process
fields; approved editable rich-text parent/Task creation; real hierarchy; reusable templates;
existing/shared links; child-only batches; durable intent, controlled retries/reconciliation;
manual retained progress; bounded associated PR/run summaries; scoped local dashboard.

Security: native GLPI rights/entity/ticket checks and CSRF; native secret encryption/rotation;
fixed Microsoft TLS destinations, public DNS pinning, no redirects; reviewed rich HTML and
bounded payloads; no automatic ticket closure, attachment transfer or public comment import.

Compatibility: GLPI12.0.3 only. PHP8.3-8.5 offline coverage; native VM PHP8.3 and Docker PHP8.5.
Native database qualification uses MySQL8.4 and MariaDB10.11, plugins and marketplace layouts.
English/Spanish/French, native light/dark themes and responsive controls.

Deferred: Zabbix, bidirectional fields/comments, hooks/polling, full delivery ingestion,
deployment approval gates and native routing/import-export/API administration. Pipeline logs
and artifacts are never automatically downloaded. Missing observations remain unknown.

Install the single devopsbridge root from the verified archive after a coordinated GLPI
DB/configuration/key backup. No runtime Composer dependencies need installing. Upgrade and
recovery must preserve remote correlations; never blindly replay restored uncertain work.

Proposed asset: glpi-devopsbridge-1.0.0.tar.gz
SHA-256: 984ff54b79e886c9a51e63d212a0154c29b3b4522576c1fe970193829357bc91
Companions: SHA256SUMS, RUNTIME-SHA256SUMS, sbom.cdx.json (CycloneDX1.6).
Support via the repository issues after publication; private security: seguridad@aslan.com.do.
Catalog/Marketplace approval is a separate external decision and is not implied.
