# Local integration dashboard

Open **Integration dashboard** from the ticket integration or plugin configuration.
Choose one active-session entity, one connection and a UTC ticket-creation date
range. The default period is seven days. The dashboard makes no Azure/monitoring requests,
acquires no provider credentials and changes no ticket or Work Item.

Recorded project GUIDs are derived only from readable tickets' saved guards and operations.
Select one GUID or all recorded projects of the connection. Its current configured project
name is informational and cannot relabel historical identities after reconfiguration.
An unknown GUID is rejected rather than accepted as an arbitrary cross-project filter.

Native ticket READ and plugin VIEW are required. Rights, profile and entity membership are
refreshed; inaccessible tickets are excluded before aggregation and access is rechecked
before display. A source moved/deleted during the read rejects the result. Filters cannot
grant access to another entity or connection. Responses are private/no-store.
GLPI's native `Ticket::getCriteriaFromProfile()` is applied before the candidate limit,
with DISTINCT ticket IDs to eliminate actor-join duplicates. Each candidate still receives
the native per-ticket check. Profiles without a qualifying visibility condition and without
READALL receive an empty cohort, not an unrestricted table scan.

The interactive cohort is bounded to 200 candidate tickets, 100 connections and 200 creation
nodes per ticket/connection. A larger query is rejected rather than presented as a complete
total; shorten the period. This initial dashboard is intended for operational bounded views,
not an unbounded reporting export. An entity change can require reselecting its connection.
The route permits twenty requests per minute per authenticated session, then returns 429
and Retry-After. This supplements query budgets; it is not a global per-account quota.

| Indicator | Definition |
|---|---|
| Visible tickets | Nondeleted readable tickets created in the selected UTC period/entity |
| Linked tickets | Visible tickets with a current linked guard for this connection |
| Unlinked open tickets | Visible tickets without that link and outside native solved/closed statuses; not an automatic escalation recommendation |
| Observed open/completed parents and Tasks | Latest readable retained observations; completion follows their retained reviewed process categories, including configured equivalent parent types |
| Parents without usable observations | Linked canonical parents with absent/unreadable retained observations; state and child counts remain unknown |
| Pending operations | Persisted creation/append nodes not completed, scoped to visible tickets and connection |
| Operations requiring review | Blocked or uncertain creation/append nodes; not a fabricated history of all synchronization failures |
| Mean time to integration intent | Elapsed seconds from ticket creation to current guard's original creation for linked tickets; this is not remote Work Item creation latency |
| Mean time to ticket resolution | Elapsed seconds from ticket creation to native solvedate for currently solved/closed readable tickets; missing/invalid durations excluded |
| Oldest included observation | Oldest timestamp among the included latest canonical-parent observations, to expose stale evidence |
| Connection configuration | Saved active/inactive setting, not a live connection or service-health test |

Shared parent hierarchies count once. Ticket totals still count each readable ticket.
Empty duration samples return unavailable, not zero. Zero observed Work Items must be read
together with the unknown-parent indicator. Counts are optimistic local observations, not
an atomic cross-system snapshot. Ticket descriptions, people, comments, secrets and private
attachments do not enter the aggregate. No ticket closes because of a completed parent.

Deployment successes/failures, executed-change evidence, scheduled synchronization and Zabbix
are deferred under [V1_SCOPE.md](V1_SCOPE.md); their unavailable metrics are explicitly stated.
