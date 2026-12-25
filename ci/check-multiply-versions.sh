#!/usr/bin/env bash

WORKING_DIR="$(dirname "$(dirname "$(realpath "$0")")")"
cd "${WORKING_DIR}" || exit $?

for doctrine_dbal_ver in '3.6.*' '^3.0' '4.0.*' '^4.0 <4.3' '^4.0'; do
  for doctrine_persistence in '3.1.*' '^3.1' '^4.0'; do
    for symfony_version in '^6.4' '^7.4' '8.0.*' '8.1.*' '8.2.*' '^8.0'; do
      composer install &&
      composer update \
        --with "doctrine/dbal:${doctrine_dbal_ver}" \
        --with "doctrine/persistence:${doctrine_persistence}" \
        --with "symfony/config:${symfony_version}" \
        --with "symfony/console:${symfony_version}" \
        --with "symfony/dependency-injection:${symfony_version}" \
        --with "symfony/http-kernel:${symfony_version}" \
        --with-all-dependencies &&
      composer run checks || exit $?
    done
  done
done
