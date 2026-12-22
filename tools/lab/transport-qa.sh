#!/usr/bin/env bash
# SPDX-License-Identifier: GPL-3.0-or-later
# Actual transport against isolated local TLS; no Microsoft traffic or real secrets.
set -euo pipefail
[[ "${DEVOPSBRIDGE_DISPOSABLE_LAB:-}" == YES ]] || exit 2
root="$(cd -- "$(dirname -- "${BASH_SOURCE[0]}")/../.." && pwd -P)"
[[ "$root" == /home/ubuntu/devopsbridge-lab/source ]] || exit 2
image='glpi/glpi@sha256:6fe8f06ff17efa166040753f7f0024d7a4368a68b271f97954aff7edc1b42553'
name='devopsbridge-isolated-transport-qa'
sudo -n docker image inspect "$image" >/dev/null
[[ -z "$(sudo -n docker ps -aq --filter "name=^/$name$")" ]] || exit 2
umask 077
mkdir -p "$root/.qa-tmp"
private="$(mktemp -d "$root/.qa-tmp/transport-XXXXXXXX")"
openssl req -x509 -newkey rsa:2048 -nodes -days 1 -subj '/CN=DevOps Bridge disposable QA CA' \
  -keyout "$private/ca.key" -out "$private/ca.pem" >/dev/null 2>&1
openssl req -newkey rsa:2048 -nodes -subj '/CN=dev.azure.com' \
  -keyout "$private/server.key" -out "$private/server.csr" >/dev/null 2>&1
printf 'subjectAltName=DNS:dev.azure.com\nextendedKeyUsage=serverAuth\n' > "$private/extensions"
openssl x509 -req -in "$private/server.csr" -CA "$private/ca.pem" -CAkey "$private/ca.key" \
  -CAcreateserial -days 1 -extfile "$private/extensions" -out "$private/server.pem" >/dev/null 2>&1
mkdir "$private/fixture" "$private/empty-app-data"
cp "$private/ca.pem" "$private/server.pem" "$private/server.key" "$private/fixture/"
chmod 755 "$private/fixture"
chmod 555 "$private/empty-app-data"
chmod 644 "$private/fixture/"*
mkdir -p "$private/source/src" "$private/source/tests" "$private/source/tools"
cp -R "$root/src/." "$private/source/src/"
cp "$root/tests/secure-transport-loopback.php" "$root/tests/transport-tls-server.php" "$private/source/tests/"
cp "$root/tools/bootstrap.php" "$private/source/tools/"
find "$private/source" -type d -exec chmod 755 {} +
find "$private/source" -type f -exec chmod 644 {} +
container=''
cleanup() {
  status=$?
  trap - EXIT
  if [[ -n "$container" ]]; then sudo -n docker rm -fv "$container" >/dev/null; fi
  exit "$status"
}
trap cleanup EXIT
container="$(sudo -n docker run -d --name "$name" --network none --read-only --ipc none --user 65534:65534 \
  --cap-drop ALL --security-opt no-new-privileges --cpus 1 --memory 128m --memory-swap 128m \
  --pids-limit 32 --ulimit nofile=64:64 --ulimit fsize=1048576:1048576 \
  --sysctl net.ipv4.ip_unprivileged_port_start=0 --tmpfs /scratch:rw,noexec,nosuid,nodev,size=16m,mode=1777 \
  --add-host dev.azure.com:8.8.8.8 --add-host login.microsoftonline.com:8.8.8.8 \
  --mount "type=bind,src=$private/source,dst=/source,readonly" \
  --mount "type=bind,src=$private/fixture,dst=/fixture,readonly" \
  --mount "type=bind,src=$private/empty-app-data,dst=/var/glpi,readonly" \
  --entrypoint /usr/bin/env "$image" -i PATH=/usr/local/bin:/usr/bin:/bin HOME=/scratch TMPDIR=/scratch \
  DEVOPSBRIDGE_ISOLATED_TRANSPORT=YES sh -c \
  'set -eu; sleep 3; php -d memory_limit=32M /source/tests/transport-tls-server.php & responder=$!; trap "kill $responder 2>/dev/null || true" EXIT; sleep 1; php -d memory_limit=32M -d curl.cainfo=/fixture/ca.pem /source/tests/secure-transport-loopback.php; test ! -e /scratch/redirect-followed; php -d memory_limit=32M -d curl.cainfo=/etc/ssl/certs/ca-certificates.crt /source/tests/secure-transport-loopback.php untrusted; echo "PASS: redirect target never requested; empty environment, read-only source and isolated loopback only."')"
pid="$(sudo -n docker inspect --format '{{.State.Pid}}' "$container")"
sudo -n nsenter -t "$pid" -n ip addr add 8.8.8.8/32 dev lo
[[ -z "$(sudo -n nsenter -t "$pid" -n ip route show default)" ]] || exit 2
status="$(timeout 40 sudo -n docker wait "$container")"
sudo -n docker logs "$container"
[[ "$status" == 0 ]] || exit 1
echo 'PASS: actual production SecureTransport isolated TLS fault qualification; no runtime policy override.'
