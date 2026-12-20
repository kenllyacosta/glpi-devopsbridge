# Container compatibility increment — PASS; stable remains HOLD

2026-12-20. Docker 29.1.3 / Compose 2.40.3 are now installed on the authorized VM.
Traditional VM qualification remains independent. The four native CI matrix scenarios
passed at 0077c93 / run 50659818353 and again at 9bf3321 / run 50660070595. All four local
scenarios also passed. No stable acceptance is implied. See docs/CONTAINER_QA.md for the harness.

Official sources inspected:

- https://github.com/glpi-project/docker-images
- https://raw.githubusercontent.com/glpi-project/docker-images/main/README.md
- https://raw.githubusercontent.com/glpi-project/docker-images/main/glpi/Dockerfile
- https://raw.githubusercontent.com/glpi-project/docker-images/main/glpi/files/opt/glpi/entrypoint.sh

Anonymous Docker Registry API queries resolved these immutable image references:

| Image | Manifest/index digest |
|---|---|
| glpi/glpi:12.0.3 | `sha256:6fe8f06ff17efa166040753f7f0024d7a4368a68b271f97954aff7edc1b42553` |
| mysql:8.4 | `sha256:2eefa37102820b382a2655dd5f0d3c237dc9e7101881cf8606f0552b134676ac` |
| mariadb:10.11 | `sha256:c337adf7a93246ddfda55015e45c8c7a0c7cb04674e4fcde7f8c471dd4f1cf71` |

The actual linux/amd64 GLPI image config reports PHP_VERSION=8.5.14,
GLPI_CONFIG_DIR=/var/glpi/config, GLPI_VAR_DIR=/var/glpi/files,
GLPI_MARKETPLACE_DIR=/var/glpi/marketplace and GLPI_INSTALL_MODE=DOCKER.
Official image code is at /var/www/glpi; the default account is www-data.
Its entrypoint initializes volumes, forwards logs, waits for DB and handles installation.
Use explicit GLPI_SKIP_AUTOINSTALL/GLPI_SKIP_AUTOUPDATE=true and
GLPI_CRONTAB_ENABLED=0 for controlled QA, then native CLI installation with no telemetry.

Observed image database versions: MySQL 8.4.13 and MariaDB 10.11.20-MariaDB-ubu2204.
Every CI cell passed lifecycle, encrypted template preservation, 46 native outbox checks,
one native browser case and exact verification of 118 installed files. The local initial
run uses the qualified a641faf archive (117 files), whose runtime is identical to this
CI candidate; archive hashes must be reported separately, not conflated.

Retained failures: initial shell array-quoting error; inactive-plugin probe tried to load a
disabled plugin class (fixed with verified literal table/native DB query); VM private umask
made copied code/probes unreadable by www-data (fixed with explicit code permissions).
No product runtime change was needed for these harness corrections. No Azure credentials
or VM database/key copies enter these isolated containers. Projects/volumes are cleaned up.

## Exact-artifact identities

CI 9bf3321 artifact 17379537390 ZIP SHA-256:
`7088f0f0dc48e89290300044bc8e912cab50a8bb4cc29360ee45d48e2f5c3eac`.
Candidate archive SHA-256:
`0f5903900c0cc9560216ad07a8c9ab368598290837a8ba82d84170a302b11438`.
Runtime manifest SHA-256:
`06056ee83c3527a333299afa7af379abc38b7f4130354b9b0b61a62cc1f335a5`.
Independent Windows rebuild matches. The same archive was installed through native
deactivate/install/activate on the traditional VM, with exact 118-file verification PASS.
An additional local MySQL/Marketplace run of this exact archive passed lifecycle,
46 native outbox checks, the native browser case and exact 118-file verification.
Evidence: container-exact-9bf-mysql-marketplace-attempt-01.log.

The initial four local matrix cells used a641faf archive SHA-256
`7c162e24a751386d043e96233be1549be893d05f4dc76d863e8f2bebd83c908c`,
117 files, with the identical runtime manifest above. This difference is one added QA
documentation file, not a runtime difference. These archive identities are not conflated.

Local evidence: container-local-mariadb-plugins-attempt-04.log;
container-local-mariadb-marketplace-attempt-01.log;
container-local-mysql-plugins-attempt-01.log;
container-local-mysql-marketplace-attempt-01.log. Each records exit 0 and its private
.qa-tmp/container-*/evidence directory, native versions, lifecycle, outbox, browser and
exact-file verification. Failed attempts 01–03 and CI runs are retained.
Traditional exact verification: container-ci-9bf3321-traditional-installed-exact.log.

Scope: GLPI 12.0.3, PHP 8.5.14, MySQL 8.4.13 and MariaDB 10.11.20 in Docker; the separate
traditional VM uses PHP 8.3 / MariaDB 10.11.14. This does not claim qualification of every
GLPI 12/PHP/database patch or of the remaining feature roadmap. Stable remains HOLD.
