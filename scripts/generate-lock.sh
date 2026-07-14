#!/usr/bin/env sh
set -eu

if [ -f composer.lock ]; then
    echo "composer.lock already exists."
    exit 0
fi

composer update --no-interaction --prefer-dist --no-progress
composer validate --strict

echo "composer.lock generated. Commit it before opening a pull request or creating a release."
