# Local field-rule and routing preflight

Status: implemented domain services and synthetic CLI, not a ticket/action endpoint.
No remote operation is authorized by a local success result.

## Field rules

Each rule has `field`, `source` (`fixed` or `template`), `value`, `on_empty` and optionally
`default`. Missing/blank/null means empty; zero and false do not. Policies:

| Policy | Behavior |
|---|---|
| block | Report missing_value and block preview |
| omit | Leave the field out; client-required metadata can still block |
| empty | Send a local empty-string preview; required/type/list constraints still apply |
| default | Use the explicit configured literal; never bypass privacy/schema checks |

Normalized FieldDefinition metadata carries a reference name, primitive kind, required-on-
create flag, writability and allowed scalar values. Provider import must normalize actual
project/type metadata; this is an internal contract, not an invented Azure response schema.
The local metadata snapshot ID must match the reviewed rule configuration. It is an internal
cache identity, not a presumed Azure revision header. Remote conditional rules still need
validateOnly. Never bypass Azure process rules.

Limits are local resource policy: 128 rules, 2,048 normalized fields, 64 variable occurrences
per template, 8 KiB templates, 64 KiB values and 256 KiB serialized fields. Exceeding a limit
blocks rather than truncates. Templates are plain-text substitution. A future native preview
must use Twig escaping; HTML fields need a separately verified native sanitization adapter.

## Routing

RoutingTarget binds an exact entity/connection/project and optional team, paths/customer.
Connections default inactive. RoutingResolver receives verified leaf-to-root ancestry and
current native grants, chooses the nearest unique route and blocks ambiguous/unauthorized
destinations. A triage destination must be explicitly configured and produces a warning.
Customer mapping is mandatory only for entities whose policy requires it.

Native integration must recompute actor/ticket access, ancestry, grants, active connection,
project metadata and privacy policy immediately before preview and again before queued
execution. Do not trust these values from an HTTP request, imported file or stale fixture.

## Example

```sh
php tests/preflight.php
php tools/simulate-preview.php
```

The example uses fictitious identifiers and composes an Azure JSON Patch preview without
HTTP, live GLPI records, credentials or Work Item creation. `preview_ready` means only that
the local checks passed. `requires_remote_validation` remains true. Queue approval,
correlation/idempotency and provider validation are separate mandatory stages.
