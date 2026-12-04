#!/usr/bin/env sh
set -eu
composer install --no-interaction --prefer-dist --no-progress
composer lint
composer test
