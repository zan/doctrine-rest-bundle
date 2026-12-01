#!/usr/bin/env bash
set -euo pipefail

test_dir=$(mktemp -d /tmp/doctrine-rest-tests.XXXXXX)
trap 'rm -rf -- "$test_dir"' EXIT
tar -C /source --exclude=.git --exclude=vendor --exclude=var --exclude=.phpunit.cache \
    --exclude=composer.lock --exclude=.agents --exclude=.codex --exclude=.aws -cf - . \
    | tar -C "$test_dir" -xf -
cd "$test_dir"

composer validate --strict --no-check-lock
case "${TEST_ORM_VERSION:-2}" in
    2) orm_constraint='^2.14' ;;
    3) orm_constraint='^3.8' ;;
    *) printf 'Unsupported Doctrine ORM version: %s\n' "$TEST_ORM_VERSION" >&2; exit 2 ;;
esac
update_options=(--no-interaction --no-progress --prefer-dist --no-scripts --with "doctrine/orm:$orm_constraint")
if [[ "$TEST_DEPENDENCIES" == lowest ]]; then
    update_options+=(--prefer-lowest --prefer-stable)
fi
composer update "${update_options[@]}"

# Guard against accidentally testing a mixture of component release series.
php docker/tests/verify-symfony.php
php vendor/bin/phpunit "$@"
