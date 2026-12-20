# Compatibility research — 2026-12-19

## Reproducible source inspection

The workspace was initially empty, with no repository metadata or applicable AGENTS.md
in the workspace or inspected parent directories. No existing code was overwritten.
Public source clones are ignored under `.research/` and excluded from distribution.

| Source | Inspected revision | Findings |
|---|---|---|
| [GLPI 12.0.0](https://github.com/glpi-project/glpi/tree/12.0.0) | `cd812fbc82eaa8d0356d0fb650842069c1c18f4e` | Baseline target, not a claim that all later 12.x patches pass |
| [Official example](https://github.com/pluginsGLPI/example) | `20758a44a4cf0eeeca1150933f2a010d4d1686c6` | Lifecycle functions, namespace, typed properties, Config tab, XML example |

The example's main branch and XML may describe different compatibility ranges. Its XML
is a structural example, not authority for our tested versions.

Follow-up VM baseline: the official latest-release endpoint identified 12.0.3 as the
current security release. The VM uses its official archive, pinned to SHA-256
`7be43a9b472db86506975ccef278e8f1f8164c556b399e057184dae9fdedce02`.
The plugin now rejects cores older than 12.0.3 instead of declaring support for the
unqualified/unpatched original 12.0.0 baseline. Later 12.0 patches still require qualification.

## Runtime and APIs

Core `composer.json` requires 64-bit PHP >=8.3. `src/autoload/constants.php` sets
`GLPI_MIN_PHP=8.3`, `GLPI_MAX_PHP=8.5`. Target CI: 8.3, 8.4, 8.5.
`src/Glpi/System/Requirement/DbEngine.php` checks MariaDB >=10.11 or MySQL >=8.0.
The [GLPI 12 release announcement](https://www.glpi-project.org/en/glpi-12-release/)
corroborates these minima. The generic installation guide still lists older versions;
the pinned source takes precedence for this target. PostgreSQL/SQLite are not supported.

| Concern | Source/API inspected | Decision |
|---|---|---|
| Registration | `Plugin::registerClass`, `src/Plugin.php` | Register native Config tab; later Ticket/Change tabs |
| Lifecycle | example `setup.php`, `hook.php` | Native install/uninstall; disable never deletes data |
| Config | `Config::setConfigurationValues`, `deleteConfigurationValues` | Schema marker only; connection secrets never in plain config |
| Permissions | `Session::haveRight`, CommonDBTM checks | Config UPDATE for scaffold; dedicated rights and entity checks before CRUD |
| Templates | `Glpi\Application\View\TemplateRenderer::display` | Twig namespace `@devopsbridge` |
| Secrets | `GLPIKey::encrypt/decrypt`, `get()` | Native integration planned; fail closed on missing key; no custom cipher |
| Rotation | `GLPIKey.php`, `Hooks::SECURED_FIELDS` / `Hooks::SECURED_CONFIGS` | Register encrypted columns/config keys with native rotation before persistence ships |
| Persistence | CommonDBTM, DBmysql request/insert/update/delete, Migration | Native data APIs; DDL only in versioned migrations |
| Scheduling | example `CronTask::Register` | Native automatic action worker planned |
| CSRF | `Glpi/Kernel/Listener/ControllerListener/CheckCsrfListener.php` | GLPI 12 checks Sec-Fetch-Site/Origin; never bypass listener |

`GLPIKey::encrypt` may return an empty string if the key cannot be read; a failed decrypt
may return the input ciphertext. Secret adapters must detect key availability and invalid
results instead of forwarding ciphertext as credentials. Persistence is not implemented.

## Breaking changes reviewed

GLPI 12 removes token-based CSRF enforcement and legacy `_glpi_csrf_token` /
`X-Glpi-Csrf-Token` usage. Reinspection of pinned `Session.php` on 2026-12-20 confirms
the old token methods remain deprecated no-ops; they must not be used or expected by
tests. `CheckCsrfListener` uses protected Fetch Metadata headers, with Origin/Host fallback.
Core changes also affect CommonGLPI/CommonDBTM parameter types and class property types.
`users_id_validate` is replaced by `items_id_target`/`itemtype_target` in native validation.
The `bypass_rights` and `expose_private` timeline options are removed. Several DB utility
methods now have strict types; tree helpers and slave DB helpers are deprecated.
No GLPI 10/11 compatibility is promised. Change approval integration must inspect the
GLPI 12 validation model rather than trusting an old field or status number.

## Azure DevOps Services

Use [REST 7.1](https://learn.microsoft.com/en-us/rest/api/azure/devops/), pinned per endpoint.
Do not assume every endpoint shares a stable version; identities/comments may require
separate API versions. Test those explicitly before implementation.

- [Entra application identities](https://learn.microsoft.com/en-us/azure/devops/integrate/get-started/authentication/service-principal-managed-identity): prioritize managed identity or service principal with federation/certificate where possible. The identity needs explicit Azure DevOps organization/project membership and permissions. An app registration alone grants no Boards rights.
- [Create Work Item](https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/work-items/create?view=azure-devops-rest-7.1): POST JSON Patch, `application/json-patch+json`; use validateOnly before approved writes. Never bypass rules.
- [WIT resources](https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/): discover project types, fields, states and classification trees. A fields list alone does not describe every conditional process rule; validateOnly is required.
- [Relation types](https://learn.microsoft.com/en-us/rest/api/azure/devops/wit/work-item-relation-types/list?view=azure-devops-rest-7.1): parent relation on a Task is `System.LinkTypes.Hierarchy-Reverse`; verify with expanded relations after creation.
- [Service Hooks](https://learn.microsoft.com/en-us/azure/devops/service-hooks/) and [webhooks](https://learn.microsoft.com/en-us/azure/devops/service-hooks/services/webhooks): use supported HTTPS authentication; no undocumented HMAC signature is assumed. Full retry/event/authentication qualification remains pending.

## Name, competition and license

Searches for `devopsbridge GLPI`, `GLPI Azure DevOps plugin` and catalog Azure DevOps
results found no confirmed exact-name collision. Search absence is not availability
or reservation. [The catalog](https://plugins.glpi-project.org/) needs direct maintainer
confirmation before identity is finalized. A comparative feature review remains open;
generic GLPI REST clients are not proof of a native equivalent plugin.

GLPI's pinned Composer license is GPL-3.0-or-later, compatible with using the same
license for original plugin code. The example is GPL-2.0-or-later; its later-version
option permits compatible reuse, but no example implementation was copied into this
plugin. LICENSE contains the standard GPL v3 text. Dependency licenses and notices
must be re-audited for each package. Azure API use does not imply redistributing Azure code.

## Catalog/Marketplace

[Official developer tutorial](https://glpi-developer-documentation.readthedocs.io/en/master/plugins/tutorial.html)
and example XML were inspected. Catalog registration and Marketplace review are distinct.
Public raw XML, download URLs, composer-style compatibility constraints and one technical
root directory are required. Marketplace contact/review is required after listing.
There is no evidence of approval. See MARKETPLACE.md for the evidence matrix and gaps.
