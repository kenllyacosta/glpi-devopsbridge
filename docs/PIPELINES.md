# Change approval and pipeline gates

Status: design only. There is no approval endpoint or working gate integration yet.
Do not use the plugin to authorize production deployment in this build.

The native GLPI change and validation records remain authoritative. A future gate must
authenticate a narrowly authorized deployment identity, bind the requested change to the
exact connection/project, pipeline/run, release version and environment, and check current
approval, authorized maintenance window, cancellation and revocation. Time checks use UTC
with an explicit configured display timezone. A change status label alone is insufficient.

Fail closed when GLPI is unreachable, approval is missing/stale, scope mismatches or the
response is invalid. A previously cached approval cannot authorize a new run. Use short-lived
run-bound authorization and revalidate immediately before production execution, including
revocations after initial checks. Audit the request, decision and deployment result with no secrets.
Concurrent revocation/deployment requires an explicit documented authorization boundary.

Implementation deliverables in US15:

| Consumer | Required example and evidence |
|---|---|
| Azure Pipelines YAML | Authenticated gate job/deployment check, protected environment, failure prevents deployment stage |
| Azure Pipelines Classic | Pre-deployment gate/check setup and documented timeout/failure behavior |
| PowerShell | Strict response validation, nonzero exit on deny/unavailable, no token echo |
| Bash | TLS validation, bounded request, strict JSON validation, nonzero exit on deny/unavailable |

Executable examples will be supplied with the actual tested endpoint contract, not an
invented URL returning an unverified approval boolean. Required tests: wrong change,
wrong entity/environment/run, rejected/revoked/cancelled approval, expired/future window,
unavailable service, malformed response and replay. Automatic rollback is outside scope.
