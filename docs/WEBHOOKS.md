# Webhooks and scheduled synchronization

Status: design only; no public receiver is shipped. Do not configure a Service Hook URL
for this scaffold. Consult [Microsoft's Service Hooks documentation](https://learn.microsoft.com/en-us/azure/devops/service-hooks/).

Use supported HTTPS endpoint authentication with a separately rotated per-connection secret
and document proxy/TLS requirements. Do not assume Azure supplies HMAC signatures or a
particular undocumented header. Source IP filtering can supplement authentication but cannot
identify an entity or project by itself. Confirm payload minimization and all supported event
schemas against actual subscriptions before enabling them.

Receiver pipeline: authenticate → enforce body/content-type/rate/depth limits → validate
schema → verify configured connection/project → deduplicate durable event ID → enqueue →
acknowledge. Recheck permission/scope in worker. Do not process remote writes inline.
Deduplication keys include connection and provider event ID. Store latest source revision;
ignore stale updates or retrieve current source state to reconcile out-of-order deliveries.
Apply bounded replay windows and retention without assuming clocks or event order are perfect.

Planned events: supported work-item create/update/state/assignment/comment events, PRs,
builds and available pipeline/deployment events. Availability varies by event/resource/API;
comments are enabled only after verification. Unknown events are rejected or quarantined,
never interpreted as an instruction to update a ticket.

Instances without public ingress use GLPI automatic actions and cursor-based polling with
overlap, deduplication, paging and reconciliation. Scheduling must enforce bounded work,
connection isolation and backoff. Polling remains a recovery path even when hooks are enabled.
