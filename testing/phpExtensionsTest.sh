#!/bin/bash
# Tests scripts/utilities/check-php-extensions.sh against stand-in php-fpm
# binaries, so it needs no PHP-FPM.
set -uo pipefail
CHECK="$( cd "$( dirname "${BASH_SOURCE[0]}" )/../" && pwd )/scripts/utilities/check-php-extensions.sh"
TMP="$(mktemp -d)"
trap 'rm -rf "${TMP}"' EXIT
fails=0

# expect <label> <exit code> <text the output must hold> <modules...>
expect() {
  local label="$1" want="$2" text="$3" out rc
  shift 3
  { echo '#!/bin/bash'; printf 'echo %s\n' "$@"; } > "${TMP}/php-fpm8.3"
  chmod +x "${TMP}/php-fpm8.3"
  out="$(PHP_FPM_BIN="${TMP}/php-fpm8.3" bash "${CHECK}")"; rc=$?
  if [[ ${rc} -eq ${want} && "${out}" == *"${text}"* ]]; then
    echo "PASS: ${label}"
  else
    echo "FAIL: ${label} (exit ${rc}, wanted ${want}): ${out}"
    fails=$((fails + 1))
  fi
}

expect "all loaded" 0 "all required extensions are loaded" \
  curl gd mbstring dom SimpleXML xmlreader xmlwriter zip
expect "curl missing" 1 "sudo apt-get install -y php8.3-curl && sudo systemctl restart php8.3-fpm" \
  gd mbstring dom SimpleXML xmlreader xmlwriter zip
expect "one package named once" 1 "install -y php8.3-xml &&" \
  curl gd mbstring zip
expect "a similar name does not count" 1 "php8.3-curl" \
  curlish gd mbstring dom SimpleXML xmlreader xmlwriter zip

PHP_FPM_BIN="${TMP}/none" bash "${CHECK}" > /dev/null; rc=$?
if [[ ${rc} -eq 2 ]]; then echo "PASS: no PHP-FPM exits 2"; else echo "FAIL: no PHP-FPM exits ${rc}"; fails=$((fails + 1)); fi

exit $(( fails > 0 ))
