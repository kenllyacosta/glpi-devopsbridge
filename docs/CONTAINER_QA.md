# Disposable Docker qualification

The four matrix scenarios passed in CI and on the authorized local VM using GLPI 12.0.3 /
PHP 8.5.14 / MySQL 8.4.13 or MariaDB 10.11.20. Exact revisions, candidate hashes, earlier
failures and scope are retained in the repository's CONTAINER_QA_NOTES.md. Traditional VM
qualification remains independent; plugin application code contains no container paths.
These results qualify the current runtime, not the complete stable product.

The QA-only matrix covers MySQL 8.4 / MariaDB 10.11 and installation in native plugins /
Marketplace directories. It uses the official GLPI 12.0.3 image, whose pinned linux/amd64
config reports PHP 8.5.14. Immutable image digests are fixed in the Compose/orchestrator
sources. Sources reviewed: [official repository](https://github.com/glpi-project/docker-images),
[image documentation](https://github.com/glpi-project/docker-images/blob/main/README.md)
and [Dockerfile](https://github.com/glpi-project/docker-images/blob/main/glpi/Dockerfile).

Each run uses a fresh Compose project named devopsbridge-qa-{engine}-{location}. Existing
containers carrying that project label cause an abort. Only the newly created project's
containers, network and volumes are removed at the end. HTTP binds to 127.0.0.1:18088;
the database has no published host port. No VM database, native GLPI key or Azure credential
is imported. Credentials in the Compose file are public synthetic fixtures only.

Auto-install, auto-update and background cron are disabled. The harness invokes native
GLPI CLI installation with telemetry disabled, then tests plugin fresh/repeat install,
disable preservation, uninstall and reinstall. Preservation includes encrypted Task-template
bytes/version. The 46 native outbox checks run against the explicitly bound throwaway
container database. A native browser check covers configuration alignment, CSRF, assets,
PAT controls and catalog navigation. Installed code is copied back and every file/byte
compared with the exact candidate, including absence of stale files.

Prerequisites: Linux, Docker Engine/Compose v2, Node 24, Python 3.12+, npm dependencies
and Playwright Chromium. Python/Docker/Node are QA dependencies, not plugin requirements.

```sh
export DEVOPSBRIDGE_DISPOSABLE_LAB=YES
export DEVOPSBRIDGE_CONTAINER_ENGINE=mysql  # or mariadb
export DEVOPSBRIDGE_PLUGIN_LOCATION=plugins  # or marketplace
export DEVOPSBRIDGE_QA_ARCHIVE=/absolute/path/to/reviewed-candidate.tar.gz
bash tools/lab/container-qa.sh
```

On the authorized VM, DEVOPSBRIDGE_QA_SUDO_DOCKER=YES invokes Docker through sudo without
changing the user's group membership or socket permissions. Evidence is retained beneath
.qa-tmp/container-*/evidence, including failures and prior browser results with provenance.
The CI candidate job now depends on all four scenarios; a failed matrix blocks packaging.
These tests make no Azure requests and do not qualify live Entra, synchronization or deployment gates.
