# Administrative connections: qualification record

Date: 2026-12-20. Version: 0.1.0-dev. Schema: 0.1.1.
Decision: **HOLD for stable release and Marketplace publication**.

## Delivered

The native configuration now links to an administrative connection form. It supports
multiple connections, each scoped to one accessible entity, with organization/project,
optional team/area/iteration, active flag, Entra service-principal authentication and
explicit PAT fallback. Credentials use native GLPIKey encryption and SECURED_FIELDS
registration. Blank edits preserve a credential only for an unchanged identity.

The connection test performs a bounded project read. It does not create Work Items,
import metadata or prove write permission. Entra token acquisition and project reads
share fixed Microsoft HTTPS origins, verified TLS, disabled redirects/proxies and
public IPv4 DNS pinning. Native reauthentication, Config UPDATE rights, central-interface
checks and entity scope guard the form. Ticket data transfer remains disabled.

## Exact candidate

`dist/connections-final/glpi-devopsbridge-0.1.0-dev.tar.gz`

Archive SHA-256:
`e5364f644ca83e02f8a9ca72b0668106eab13d49ecb7d61f09a2369c689b4389`

Runtime manifest SHA-256:
`d3b3f4f73b587cb3f7b2ff18dea8f903f00c9b03b5518f2020ba9dabf076ddc2`

Independent Windows/Linux builds produced identical archive bytes. Final packaged
documentation changed after UI qualification; runtime manifest bytes are identical to
the `connections-verified` candidate that passed all nine native browser cases. The
final archive was then extracted and activated in the VM, with installed checksums and
native state verification. No published assets were overwritten.

## Observed results

| Check | Result |
|---|---|
| PHP assertions: logic 40, isolated adapter 11, prerequisites 6, preflight 46, connection/auth/HTTP 56 | 159 PASS on Windows and VM |
| Domain PHPStan level 6 / PSR-12 | PASS |
| Adapter analysis against installed GLPI 12.0.3 | PASS |
| Packaging negative/reproducibility tests | 8 PASS |
| Native Playwright cases | 9 PASS |
| Native encrypted synthetic credential/blank edit/rotation registration probe | PASS, 6 synthetic records |
| Additive table installation, repeated install and deactivate/reactivate | PASS |
| Installed runtime inventory / cross-platform candidate equality | PASS |
| CycloneDX 1.6 official schema validation | PASS |
| Composer audit in VM | No advisories reported for locked dependencies |
| Gitleaks current source scan | No leaks reported |
| Live Azure authentication, discovery and Work Item creation | NOT RUN |
| New schema uninstall in separate disposable DB, full key rotation/recovery, Docker/MySQL/PHP matrix | NOT RUN |
| GitHub Actions execution / Marketplace acceptance | NOT RUN |

The nine browser cases cover anonymous/configuration authorization, valid/invalid global
settings and forged writes, mobile layout, technician access denial, themes/catalogs,
connection creation/editing without secret redisplay, identity change rejection, inactive
test rejection and sibling-entity administrator read/write isolation. They do not prove
product-wide accessibility or the complete security acceptance matrix.

Evidence is retained privately on the authorized VM under
`/home/ubuntu/devopsbridge-lab/evidence/`: `connections-final-qa.log`,
`connections-e2e-attempt-06.log`, `connections-encryption-final.log`,
`connections-installed-manifest.log`, `connections-audit.log` and
`connections-gitleaks.log`. Failed attempts remain separate: selector ambiguity,
responsive-layout timing and incorrectly prepared native profile/entity fixtures were
corrected before the passing run. Additional IP-boundary tests exposed and corrected
acceptance of documentation/benchmark ranges. The original VM report describes an older
runtime and does not qualify this schema's uninstall behavior.

The temporary technician and scoped-administrator QA accounts were disabled after testing.
The previously disabled installation defaults remain disabled; the human administrator
was not changed. QA password environment variables were unset. The installed lab remains
available at `http://192.168.160.143:8088/`; use only synthetic credentials on HTTP.

## Roadmap and release dependency

US03/US04/US05 have advanced but are not accepted in full. Live Entra authentication
requires the tenant/client identifiers, secure credential provisioning and an application
identity added to `kacosta/Aslan-Backlog-Central`. Process discovery, canonical project
binding, granular plugin rights, audit persistence and broader quotas remain open.
The remaining 0.2–1.0 roadmap has not been completed by this increment.

GitHub was connected and authenticated as `kenllyacosta`; no matching
`glpi-devopsbridge` repository was found by the repository search. The user has authorized
publishing the future stable release after completing the roadmap and quality gates.
No repository, source push, tag or release was published during this increment.

This review record is outside the runtime package allowlist and does not change the
qualified archive hash. See [configuration](docs/CONFIGURATION.md),
[implementation decisions](docs/CONNECTION_INCREMENT.md) and the
[release checklist](docs/RELEASE_CHECKLIST.md).
