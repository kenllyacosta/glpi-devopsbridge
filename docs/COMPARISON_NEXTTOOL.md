# NexTool Azure DevOps comparison and adopted improvements

Patch 1.0.1 adds first-party guidance for exact-entity connection selection and local transfer
readiness (permissions, activation, consent, metadata and configured types). This is verified
against our own implementation; it is not an audited comparison with the vendor's behavior.

Baseline: 2026-12-19. Sources: the user-provided Richard Loureiro article dated
2026-12-18, its [official publication](https://nextoolsolutions.com/en/blog/integracao-glpi-azure-devops-card-chamado),
and the [official module page](https://nextoolsolutions.com/en/plugins-glpi/azure-devops).
These describe vendor capabilities; we did not install, benchmark, audit or inspect
licensed module source. No NexTool code, screenshots or branding were copied.

NexTool publicly describes a working ticket-to-card workflow. DevOps Bridge is an early
development scaffold. A broader roadmap is not evidence of feature parity or superiority.
The comparison below separates implemented code from planned native features.

| Capability described by NexTool | DevOps Bridge baseline | Adoption / status |
|---|---|---|
| Classification routes work to squads/areas/iterations | Team/path configuration planned | **Implemented local resolver**: most-specific verified ancestry, exact entity/project grants, inactive/ambiguous destinations blocked; native catalogs/UI pending |
| Fixed/template field rules and missing-value choices | Basic JSON Patch preview only | **Implemented local engine**: fixed values, approved variables, block/omit/empty/default, required/type/list checks and value provenance |
| Ticket simulation and process/configuration checks | Editable preview and discovery planned | **Implemented synthetic CLI composition**; actual ticket selection, live import and validateOnly checks remain pending |
| Customer/project selection by entity | Entity-granted connections planned | **Implemented routing policy checks**; customer required only when configured, preserving internal-IT use; persistence/UI pending |
| One card per ticket and retry protection | Durable intent/reconciliation design | **Implemented native outbox**: one original creation per connection/ticket, fenced claims, correlation/reconciliation, explicit rejected-node retry and atomic create/link guard; full reapproval remains pending |
| Several tickets can share an existing card | Not explicit in original design | **Implemented and qualified association increment**: canonical same-entity roots, explicit field owner, LINK/UNLINK rights, preview, audited local unlink; field sync/owner reassignment remain pending |
| Periodic state refresh without public ingress | Native scheduled sync already planned | Make polling a first-class setup choice; proposed 5–60 minute interval, default 15; hooks remain optional |
| Private completion notice | Private imported comments already required | Add explicit completion-notice preference using discovered terminal states; never close the ticket automatically |
| Separate action rights and simplified-interface exclusion | Native rights now separate view/create/link/unlink/sync/configuration/catalog/history | UI actions enforce ticket/entity/action rights; native API parity and full simplified-interface review remain pending |
| API actions and catalog import/export with simulation | No operational API exposed yet | Adopt staged schema-validated imports/exports with dry-run and no secrets; use verified GLPI 12 APIs, not copied GLPI 11 routes |

## Changes delivered in this increment

`src/Mapping/` implements normalized field definitions and a local rule simulator.
Templates support only `{{ variable.name }}`; no Twig/PHP evaluation, expressions,
recursive expansion or attachment access. Variable access defaults to deny. Known
credential-variable names are blocked even when listed. This is an additional guard,
not a claim of complete secret/content classification: native callers must supply only
policy-approved values and retain the human transfer preview/approval step.

Missing any referenced value applies the configured policy to the whole field, avoiding
misleading partial titles. Zero and false remain values. Exact numeric/boolean variable
expressions preserve types; string fields use text. Duplicate/unknown/read-only fields,
stale local metadata snapshots, invalid types and disallowed values block local validation.
Computed read-only fields are not fabricated. Results always say remote validation is
still required; conditional process rules need Azure validateOnly before any send.

`src/Routing/` implements nearest explicit classification routing and a visible opt-in
triage result. It never silently selects another entity/project or skips an inactive
selected destination. Missing required customer mapping blocks the decision. Entity zero
is not a universal grant. The native caller must derive ancestry and current grants on
the server from GLPI rights; the simulator's fixture grants are not real authorization.

Run `php tools/simulate-preview.php` from the development checkout to combine routing,
field rules and the existing JSON Patch builder using `examples/preflight.json`. It
reads only a fixed synthetic fixture and makes no network request. This tool/examples
are excluded from install archives. These engines are not yet connected to ticket tabs,
configuration CRUD or a live Azure connection. There are no placeholder action buttons.

## Controls retained and differences not copied wholesale

- Keep User Story → real child Tasks with Hierarchy-Reverse and partial-failure recovery.
  A generic card workflow cannot replace the mandatory parent/child requirement.
- Keep Entra application identities as the preferred authentication design. Vendor public
  token wording does not establish whether other authentication methods are supported.
- Keep per-field authority, privacy review, explicit entity grants and no automatic ticket
  closure. Sharing one remote item must not redistribute private comments between tickets.
- Keep optional hooks plus polling recovery. Internet exposure is not inherently required
  for every middleware design; it depends on deployment and integration direction.
- Keep GLPI 12.0.3+ as the current qualified baseline. Do not claim GLPI 11 compatibility
  because a competitor supports it. API version and source contracts need separate verification.
- Stay standalone, generic and GPL-3.0-or-later; no dependency on a vendor hub, license
  service, Fields plugin or external workflow engine is introduced.

See [the delta backlog](BACKLOG.md#nextool-comparison-delta) for native delivery work and
acceptance criteria. Existing native VM evidence remains tied to its recorded runtime
manifest; the added engines require their own subsequent candidate qualification.
