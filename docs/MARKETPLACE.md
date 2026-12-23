# Catalog and Marketplace readiness matrix

Checked 2026-12-19 against the [developer tutorial](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/tutorial.html),
[example metadata](https://github.com/pluginsGLPI/example/blob/main/example.xml) and
[catalog](https://plugins.glpi-project.org/). Recheck requirements immediately before submission.
Catalog listing does not imply Marketplace acceptance. No submission has been made.
Scope revised by the owner on 2026-12-21: [V1_SCOPE.md](V1_SCOPE.md). Zabbix and the
unfinished automation/deployment modules are deferred, not advertised as available.
Rechecked the current developer tutorial on 2026-12-20. Exact-name catalog search returned
no indexed match, but direct catalog access failed through the research tool; this does not
confirm name availability. Maintainer/name confirmation remains pending.

| Gate | Origin | Evidence | State / action |
|---|---|---|---|
| Unique technical key and public identity | Catalog/name rules | devopsbridge proposed | PENDING maintainer/name confirmation |
| Public open-source repository and license | Official tutorial | GPL-3.0-or-later; standard LICENSE; kenllyacosta/glpi-devopsbridge exists privately | PARTIAL; public visibility deferred until authorized stable publication gates pass |
| setup.php, hook.php, native namespace | Developer API | native GLPI 12.0.3 lifecycle/probes | PASS for tested development scaffold |
| GLPI constraints and prerequisites | Developer API | Only GLPI 12.0.3; PHP 8.3–8.5 | Exact patch declaration; additional patches require qualification before widening |
| Raw publicly reachable XML | Catalog | devopsbridge.xml draft | BLOCKED public URLs absent |
| XML root/name/key/description/authors | Pinned official parser | English/Spanish/French descriptions, complete required tags | Structural validation PASS; no remote catalog submission |
| Version/compatibility entries | Official parser and core max-exclusive check | Prepared 1.0.0 proposal; >=12.0.3 <12.0.4 | Structure/current-runtime agreement PASS; final stable version and published download pending |
| homepage/download/issues/readme links | Official parser/example | Owner's repository and proposed release URL | HTTPS shape PASS; repository remains private, public reachability unqualified |
| License/languages | Example structure | GPL-3.0-or-later, PO/MO catalogs, native Spanish/French rendering | Baseline PASS; public metadata still pending |
| Logo and screenshots | Tutorial/example | original SVG mark, native icon and synthetic desktop/mobile/dark screenshots | Native capture/review PASS; final public URLs pending |
| Single technical archive root | Catalog install convention | allowlisted devopsbridge/ archive | Packaging and native installation PASS |
| Stable public download, dependency completeness | Marketplace | no archive published | BLOCKED |
| Marketplace team review/contact | Official tutorial | no approval received | BLOCKED after catalog readiness |
| Reproducible archive + SHA-256 | Product requirement | tools/package.mjs, ten packaging tests | Local tests PASS; native final-artifact acceptance tracked separately |
| SBOM and dependency/secret scans | Product QA | CycloneDX 1.6 official schema, lock/audits, Gitleaks CLI | Tested baseline PASS; source review complete; final package report governs release qualification |
| Security/RBAC/Twig/DB compliance | Product + developer guidance | native Config UPDATE, guarded front, Twig/native Config APIs | Native config authorization/CSRF PASS; 14-unit source review complete; exact-package functional acceptance remains separate |
| Support/security/changelog/install guides | Product requirement | initial documents | Contact approved: seguridad@aslan.com.do; exact-package rehearsal tracked separately |
| Quality screenshots with synthetic data | Product requirement | screenshots/ and VM_QA_REPORT.md | Captured/reviewed native UI; no customer data |

Do not treat requested XML fields as permission to invent new schema elements. Use the
current catalog parser and accepted example when finalizing versioned download URLs and
metadata. Use the accepted state matching the final approved release maturity; a structurally accepted
state does not mean the catalog has approved this plugin.

## Official parser qualification — 2026-12-21

Inspected `glpi-project/plugins` revision `7efb0608eb2372a70417a4a66950b0098de8b4b0`,
including `ValidableXMLPluginDescription`, `BackgroundTasks` and the official example XML.
The prepared version 1.0.0 proposal uses `state=stable`. Required fields include homepage,
download and multilingual tags; versions support num, compatibility and download_url.
The repository is represented by the accepted homepage URL, not an invented XML extension.

The unmodified upstream parser and its two exception classes ran in a read-only Docker
sandbox without network, credentials or host writable mounts. The process used an empty
allowlisted environment, unprivileged UID, dropped capabilities, CPU/memory/PID limits,
private bounded tmpfs and PHP execution/file-access limits. No backend dependencies installed.
All 21 structural/required-field/version/URL-shape/example/negative checks passed. Own input
guards reject DTD/entity declarations. Evidence: private lab
`dashboard-catalog-parser-attempt-01.log`; harness: `tests/catalog-structure.php` (not shipped).

This proves compatibility with that parser revision, not acceptance by the live service.
Name reservation, publicly reachable XML/assets/downloads, final publication metadata and
external Marketplace approval remain separate unqualified steps. The development XML is
excluded from plugin archives; its proposed URLs are not assertions of existing public assets.

Release archive target: `glpi-devopsbridge-1.0.0.tar.gz`, containing exactly one root
`devopsbridge`. Exclude .git, .research, .tools, credentials, caches and lab data.
Include runtime dependencies if required; development tooling must not be exposed as endpoints.
No stable release is generated or published automatically.

Rechecked official developer guidance on 2026-12-21. Direct catalog access remained unavailable
through the research tool, so indexed absence is not treated as name/key reservation. No
maintainer message or catalog submission was sent. Public repository visibility and stable
asset URLs must be established through the explicitly authorized release process, not invented.
