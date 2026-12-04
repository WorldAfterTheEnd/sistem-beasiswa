#!/usr/bin/env sh
set -eu
mkdir -p build
zip -qr build/pengajuan-beasiswa.zip src configs scripts docs .github composer.json composer.lock .env.example README.md CHANGELOG.md
