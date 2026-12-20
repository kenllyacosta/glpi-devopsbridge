# Catalog and Marketplace readiness matrix

Checked 2026-12-19 against the [developer tutorial](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/tutorial.html),
[example metadata](https://github.com/pluginsGLPI/example/blob/main/example.xml) and
[catalog](https://plugins.glpi-project.org/). Recheck requirements immediately before submission.
Catalog listing does not imply Marketplace acceptance. No submission has been made.
Rechecked the current developer tutorial on 2026-12-20. Exact-name catalog search returned
no indexed match, but direct catalog access failed through the research tool; this does not
confirm name availability. Maintainer/name confirmation remains pending.

| Gate | Origin | Evidence | State / action |
|---|---|---|---|
| Unique technical key and public identity | Catalog/name rules | devopsbridge proposed | PENDING maintainer/name confirmation |
| Public open-source repository and license | Official tutorial | GPL-3.0-or-later; standard LICENSE; kenllyacosta/glpi-devopsbridge exists privately | PARTIAL; public visibility deferred until authorized stable publication gates pass |
| setup.php, hook.php, native namespace | Developer API | native GLPI 12.0.3 lifecycle/probes | PASS for tested development scaffold |
| GLPI constraints and prerequisites | Developer API | 12.0.3 ≤ GLPI <12.0.99; PHP 8.3–8.5 | Native VM baseline 12.0.3; broader runtime matrix pending |
| Raw publicly reachable XML | Catalog | devopsbridge.xml draft | BLOCKED public URLs absent |
| XML root/name/key/description/authors | Example structure | English/Spanish/French short text | PARTIAL; official parser not exercised |
| Version/compatibility entries | Tutorial, composer constraint syntax | versions intentionally empty | BLOCKED no validated release |
| homepage/download/issues/readme links | Example structure | none invented | BLOCKED set authorized final URLs |
| License/languages | Example structure | GPL-3.0-or-later, PO/MO catalogs, native Spanish/French rendering | Baseline PASS; public metadata still pending |
| Logo and screenshots | Tutorial/example | original SVG mark, native icon and synthetic desktop/mobile/dark screenshots | Native capture/review PASS; final public URLs pending |
| Single technical archive root | Catalog install convention | allowlisted devopsbridge/ archive | Packaging and native installation PASS |
| Stable public download, dependency completeness | Marketplace | no archive published | BLOCKED |
| Marketplace team review/contact | Official tutorial | no approval received | BLOCKED after catalog readiness |
| Reproducible archive + SHA-256 | Product requirement | tools/package.mjs, seven packaging tests | Local tests PASS; native final-artifact acceptance tracked separately |
| SBOM and dependency/secret scans | Product QA | CycloneDX 1.6 official schema, lock/audits, Gitleaks CLI | Tested baseline PASS; full release review still required |
| Security/RBAC/Twig/DB compliance | Product + developer guidance | native Config UPDATE, guarded front, Twig/native Config APIs | Native config authorization/CSRF PASS; full product audit pending |
| Support/security/changelog/install guides | Product requirement | initial documents | PARTIAL public contacts and release rehearsal |
| Quality screenshots with synthetic data | Product requirement | screenshots/ and VM_QA_REPORT.md | Captured/reviewed native UI; no customer data |

Do not treat requested XML fields as permission to invent new schema elements. Use the
current catalog parser and accepted example when finalizing versioned download URLs and
metadata. `state=development` is a local draft marker, not an assertion that the catalog
accepts that value. Validate accepted state values before submission.

Release archive target: `glpi-devopsbridge-1.0.0.tar.gz`, containing exactly one root
`devopsbridge`. Exclude .git, .research, .tools, credentials, caches and lab data.
Include runtime dependencies if required; development tooling must not be exposed as endpoints.
No stable release is generated or published automatically.
