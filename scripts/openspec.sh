#!/bin/sh
# OpenSpec con la versión fijada y sin instalar Node. Uso: scripts/openspec.sh validate --all --strict
set -eu

cd "$(dirname "$0")/.."

exec docker run --rm \
    -v "$PWD:/app" -w /app \
    -v holdby-npm:/root/.npm \
    -e OPENSPEC_TELEMETRY=0 -e NO_UPDATE_NOTIFIER=1 \
    node:24-slim npx --yes @fission-ai/openspec@2.4.2 "$@"
