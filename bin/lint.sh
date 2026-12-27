#!/bin/sh
set -eu
php -v
find app public bin tests modules -name '*.php' -type f -exec php -l {} \;
php tests/unit.php
php tests/integration.php
