set -eu
php -v
for file in *.php *.inc tests/*.php; do
  php -l "$file" >/dev/null
done
php -S 127.0.0.1:18761 tests/run.php >/dev/null 2>&1 &
stub=$!
trap 'kill "$stub"' EXIT
php -d error_reporting=-1 tests/run.php
