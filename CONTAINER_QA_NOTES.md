# Container qualification preparation — NOT RUN

Research only, 2026-12-20. No Docker daemon is installed on the authorized VM yet.
No container acceptance is claimed. Native VM qualification remains independent.
The harness is now implemented in tools/lab/container-qa.sh, compose.qa.yml and the CI
matrix; see docs/CONTAINER_QA.md. Actual execution remains pending.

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

Next: qualify both DB engines and both plugin locations using the same candidate bytes.
Update QA-only native probe guards for the explicit disposable container database/root;
do not add Docker paths to plugin application logic. Run native fresh/repeat/disable/
uninstall/reinstall, encrypted outbox and native UI/asset checks. Bind HTTP to loopback
only and never publish a DB port. Verify installed code copied back from the container
against the entire candidate archive with tools/verify-installed.py.
No Azure credentials or VM database/key copies are needed in these isolated containers.
