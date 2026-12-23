# Administrative connection increment

Scope: US03/US04/US05, partial implementation, development version 0.1.0-dev.
Schema revision: 0.1.1. Stable status remains HOLD.

Native Config rights and exact entity scope guard the new administration page and model.
Form values are allowlisted; identity changes require credential replacement. Secrets use
GLPIKey and the verified SECURED_FIELDS hook; no secret history is enabled. A missing
key fails closed. Reauthentication uses the inspected GLPI 12 ReAuthManager.

New table `glpi_plugin_devopsbridge_connectionrecords` is created idempotently by
native-example-style static schema DDL, with GLPI charset/collation/key sign helpers.
Business reads/writes use CommonDBTM. Uninstall drops only the plugin table through
Migration; deactivation preserves it and never contacts Azure. Backup before uninstall.

Entra service principals use the documented client-credentials token endpoint and
Azure DevOps scope `https://app.vssps.visualstudio.com/.default`; tokens are reused only
within the request and never persisted. PAT is explicit fallback. Certificate/federated
credential acquisition is not implemented. Official protocol references:

- https://learn.microsoft.com/en-us/entra/identity-platform/v2-oauth2-client-creds-grant-flow
- https://learn.microsoft.com/en-us/azure/devops/integrate/get-started/authentication/service-principal-managed-identity

The transport permits only fixed Microsoft HTTPS origins, pins public IPv4 DNS answers,
disables redirects/proxies and applies configurable HTTP budgets. Live fault-injection,
global quotas, audit persistence, canonical project IDs, metadata discovery, granular
plugin permissions and real Azure authorization remain acceptance gates.

Use a dedicated synthetic Azure DevOps organization/project; never configure customer production data for these tests.
Entra tenant/client identifiers and secure credential provisioning are pending. No actual
ticket payload or synthetic test credential is sent remotely by UI qualification.

Publication authorization was given for a future qualified stable release under GitHub
account `kenllyacosta`. The connected account was verified; a repository search found no
matching `glpi-devopsbridge` repository. No release is authorized by a green subset of
tests while the mandatory 1.0 scope remains incomplete.
