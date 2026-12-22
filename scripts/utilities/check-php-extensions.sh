#!/bin/bash
# check-php-extensions.sh
#
# Checks that PHP-FPM loads every extension HAXiam and HAXcms need. On Ubuntu
# each one is its own package, so a server set up by hand, or moved to a newer
# PHP, can run for a long time without one until the feature that uses it
# fails. Read-only: prints the apt-get command, never installs.
#
#   bash scripts/utilities/check-php-extensions.sh        # the PHP-FPM that is running
#   bash scripts/utilities/check-php-extensions.sh 8.3    # a specific version
#
# It asks PHP-FPM, not the php command: the two load different ini folders.
# Exit code: 0 all loaded, 1 something is missing, 2 no PHP-FPM found.
#
# PHP_FPM_BIN overrides the binary (used by testing/phpExtensionsTest.sh).

# extension as "php-fpm -m" names it : Ubuntu package suffix
REQUIRED="curl:curl gd:gd mbstring:mbstring dom:xml simplexml:xml xmlreader:xml xmlwriter:xml zip:zip"

binaries=""
if [[ -n "${PHP_FPM_BIN:-}" ]]; then
  binaries="${PHP_FPM_BIN}"
elif [[ -n "${1:-}" ]]; then
  binaries="/usr/sbin/php-fpm${1}"
else
  binaries="$(for pid in $(pgrep '^php-fpm' 2>/dev/null); do
    readlink -f "/proc/${pid}/exe" 2>/dev/null
  done | sed 's/ (deleted)$//' | sort -u)"
  if [[ -z "${binaries}" ]]; then
    binaries="$(ls /usr/sbin/php-fpm* 2>/dev/null | sort -V | tail -1)"
  fi
fi

checked=0
failed=0
for fpm in ${binaries}; do
  [[ -x "${fpm}" ]] || continue
  checked=1
  version="${fpm##*php-fpm}"
  modules="$("${fpm}" -m 2>/dev/null)"
  missing=""
  packages=""
  for entry in ${REQUIRED}; do
    extension="${entry%%:*}"
    package="php${version}-${entry#*:}"
    grep -qix "${extension}" <<< "${modules}" && continue
    missing="${missing} ${extension}"
    [[ " ${packages} " == *" ${package} "* ]] || packages="${packages} ${package}"
  done
  if [[ -z "${missing}" ]]; then
    echo "PHP-FPM ${version}: all required extensions are loaded."
  else
    failed=1
    echo "PHP-FPM ${version} is missing:${missing}"
    echo "To add them: sudo apt-get install -y${packages} && sudo systemctl restart php${version}-fpm"
  fi
done

if [[ ${checked} -eq 0 ]]; then
  echo "No PHP-FPM found, so its extensions could not be checked."
  exit 2
fi
exit ${failed}
