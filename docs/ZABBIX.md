# Optional Zabbix maintenance

Status: explicitly deferred beyond 1.0 by the owner on 2026-12-21. No Zabbix requests,
endpoint, schema, credential or dependency are shipped. The design below is future work.

Flow: revalidate the approved GLPI change and deployment → resolve only explicitly authorized
hosts → create a bounded maintenance with data collection enabled → run the authorized
pipeline → evaluate agreed health signals → end or let maintenance expire → record evidence.
The plugin does not itself initiate deployments in the current design.

Connection credentials, API compatibility and permission scope are independently configured.
No Zabbix installation must be required for core Boards/Pipelines features. Failure to create
required maintenance blocks the configured deployment path; cleanup failure creates an alert
and evidence while the bounded window still expires. Never create unbounded suppression.

Host resolution requires an explicit reviewed mapping, not a broad name wildcard. Preserve
metric collection, use the smallest host/alert scope and never alter Wazuh. Do not duplicate
existing Zabbix/Wazuh incident integrations with GLPI.
