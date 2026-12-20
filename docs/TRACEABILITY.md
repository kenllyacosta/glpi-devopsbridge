# Requirements → implementation → tests → evidence

Source requirement IDs refer to sections 1–22 of the project specification.
`DESIGN` means documented, not implemented; `PARTIAL` never means accepted.

| Requirement | Stories | Implementation / design | Required verification | Current evidence/status |
|---|---|---|---|---|
| R01 identity/license/i18n | US01, US18 | setup.php, composer.json, LICENSE, locales | catalog confirmation; language rendering | PARTIAL; name provisional |
| R02 mandatory analysis | US01 | RESEARCH.md, pinned ignored sources | source API review, competition/catalog confirmation | PARTIAL; findings recorded |
| R03 source-of-truth boundaries | US10, US14 | ARCHITECTURE ADR-002 | no auto-close; authority conflicts | DESIGN |
| R04 modular contracts | US01, US04 | src/Contract, src/Provider/Azure | unit contract tests | PARTIAL |
| R05 multiple connections/discovery | US03–05 | read-only CLI project POC; CONFIGURATION.md | live auth, all metadata/process types, scoped CRUD | PARTIAL; live NOT RUN |
| R06 ticket → parent/Tasks | US06–08 | WorkItemPreview.php; ADR-003/004 | preview edit, remote hierarchy, partial retry/concurrency | 40 logic checks cover preview/settings subset; no live creation |
| R06.4 hierarchy | US07 | official Hierarchy-Reverse preview | expanded relations GET and Boards UI | preview PASS; remote NOT RUN |
| R06.5 process compatibility | US05, US06 | ADR-004 | Agile/Scrum/CMMI/Basic/custom | DESIGN |
| R06.6 idempotency | US07, US08 | ADR-003 | timeout after commit, crashes, lease expiry, parallel clicks | DESIGN; deterministic preview is not idempotency proof |
| R07 synchronization | US10 | ADR-002, CONFIGURATION.md | conflicts, private comments, loop prevention | DESIGN |
| R08 webhooks/automatic actions | US11, US12 | WEBHOOKS.md | forged/duplicate/replay/order/rate and offline polling | DESIGN |
| R09 Repos/Pipelines | US13 | AZURE_DEVOPS.md | native links, artifact privacy | DESIGN |
| R10 change approvals | US14, US15 | PIPELINES.md | fail-closed gate, revocation/window/run binding | DESIGN; no executable gate supplied |
| R11 optional Zabbix | US16 | ZABBIX.md | narrow maintenance + collection + expiry | DESIGN |
| R12 dashboard | US17 | BACKLOG.md, authority schema | KPI calculation, scoped count negatives | DESIGN |
| R13 security/privacy | US03, US04, US18 | guarded config, token adapter, fixed origin POC, security policies | authorization/IDOR/CSRF/XSS/SSRF/retention/rotation | Native config deny/CSRF/invalid-input and baseline scans PASS; full feature matrix pending |
| R14 native UX | US06, US18 | ConfigTab.php, native fields/Twig, icon, screenshots | native render, dark/light/a11y/mobile | Native config themes/languages/alignment/keyboard PASS; full accessibility review pending |
| R15 lifecycle/storage | US02 | native Config marker/defaults; ADR planned tables | install/upgrade/disable/uninstall, backup restore | VM lifecycle PASS; exact database snapshot restore PASS; future migrations/application recovery pending |
| R16 catalog/package | US19 | devopsbridge.xml draft, MARKETPLACE.md | official parser/review, URLs, package/checksum | HOLD |
| R17 QA | US18 | logic/adapter/prerequisite/package/native probes, Playwright, TESTING.md | full unit/integration/E2E/security matrix | Implemented scaffold VM checks PASS; provider/full product matrix pending |
| R18 CI/CD | US18, US19 | .github/workflows/ci.yml | GitHub CI execution; artifacts/SBOM | PARTIAL; workflow NOT RUN |
| R19 documentation | All | root policies + docs/ + docs/es/ | installation rehearsal; editorial review | Initial docs present; future features explicitly planned |
| R20 planning | US01 | BACKLOG.md, this matrix | scope/dependency review | Initial planning complete |
| R21 stable acceptance | US20 | RELEASE_CHECKLIST.md, VM_QA_REPORT.md | all mandatory gates PASS, GO decision | HOLD |
| R22 first iteration | US01–08 | scaffold + research + native VM + POC preview | live lifecycle/connectivity/create | Native scaffold PASS; Azure connection/create still NOT RUN |

Evidence must identify source revision, tool version, environment, command, timestamp,
redacted result and artifact location. No simulated tests may be labeled integration PASS.

NexTool-derived deltas US21–26 are traced in BACKLOG.md and COMPARISON_NEXTTOOL.md.
FieldRuleEngine/RoutingResolver and the synthetic CLI have 46 local policy checks;
native wiring, live validation, shared links, polling/API and catalog CRUD remain open.
