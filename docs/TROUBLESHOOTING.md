# Troubleshooting

| Symptom | Check |
|---|---|
| Plugin missing | Exact lowercase devopsbridge folder, setup.php/hook.php, supported GLPI 12, file readability |
| Prerequisite rejected | 64-bit GLPI-compatible PHP 8.3–8.5, curl/mbstring, GLPI requirement checks |
| Ticket tab absent | Central interface, enabled plugin, plugin View permission and native ticket read access |
| Connection visible in dashboard but absent from ticket | Compare the saved connection entity with the ticket entity. The ticket lists active connections in that exact entity only; parent connections are not inherited. Create an authorized connection in the ticket entity rather than moving the ticket or an existing connection |
| Connection listed but creation unavailable | Open the connection and review Transfer preparation: ticket update/plugin creation permissions, active state, transfer approval setting, current metadata and supported types. These local checks do not prove Azure write permissions |
| Draft saved but no Azure item | Saving a private draft does not send it. Generate Preview, review the exact destination/fields and explicitly approve creation; inspect processing results. Reconcile uncertain outcomes before continuing |
| CLI connection fails | Environment values, valid Azure audience token, identity organization membership, project access, DNS/TLS/egress |
| HTTP 401/403 in diagnostics | Expired token, wrong audience, revoked identity, insufficient project rights; never print token to diagnose |
| Story type not available | Discover process and explicitly configure an equivalent; never silently substitute Issue/Bug/PBI |
| Some Tasks fail | Preserve parent and successful children; inspect individual results; reconcile uncertain writes before retry |
| Cross-origin request denied | Preserve GLPI 12 native Origin/Sec-Fetch protection; correct proxy/browser origin configuration |
| Docker CLI exists but tests cannot run | Verify Docker engine availability; CLI installation alone is insufficient |

Use redacted correlation IDs and synthetic reproduction when reporting problems. Never
attach raw Authorization headers, credential dumps, customer tickets or pipeline logs.
