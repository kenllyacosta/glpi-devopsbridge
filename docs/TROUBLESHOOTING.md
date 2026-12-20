# Troubleshooting

| Symptom | Check |
|---|---|
| Plugin missing | Exact lowercase devopsbridge folder, setup.php/hook.php, supported GLPI 12, file readability |
| Prerequisite rejected | 64-bit GLPI-compatible PHP 8.3–8.5, curl/mbstring, GLPI requirement checks |
| Tab absent | Config UPDATE right, enabled plugin, native namespace/class loading |
| Only development message shown | Expected: connection CRUD and ticket actions are not implemented yet |
| CLI connection fails | Environment values, valid Azure audience token, identity organization membership, project access, DNS/TLS/egress |
| HTTP 401/403 in future diagnostics | Expired token, wrong audience, revoked identity, insufficient project rights; never print token to diagnose |
| Story type not available | Discover process and explicitly configure an equivalent; never silently substitute Issue/Bug/PBI |
| Some Tasks fail | Preserve parent and successful children; inspect individual results; reconcile uncertain writes before retry |
| Cross-origin request denied | Preserve GLPI 12 native Origin/Sec-Fetch protection; correct proxy/browser origin configuration |
| Docker CLI exists but tests cannot run | Verify Docker engine availability; CLI installation alone is insufficient |

Use redacted correlation IDs and synthetic reproduction when reporting problems. Never
attach raw Authorization headers, credential dumps, customer tickets or pipeline logs.
