#!/bin/bash
# check-cache-headers.sh
#
# Checks that Apache serves the HAXcms core with the browser cache headers its
# .htaccess sets, and that nothing in the server config defeats them.
#
# Rule this keeps: built modules (build/es6/...) are cached by browsers for
# 30 days and the magic script (build.js) is revalidated on every load; the
# build ID in build.js is what makes a browser refetch the modules after a
# deploy (haxtheweb/issues#2961). That needs, from the server:
#   - mod_headers enabled, and AllowOverride letting the core .htaccess set
#     headers (the live probe shows both);
#   - real validators: no faked Last-Modified and no stripped ETag, so a
#     revalidation is a cheap 304 instead of a full download.
#   - no server-wide Cache-Control lifetime replacing the core's: a
#     "Header set Cache-Control max-age=..." in a <FilesMatch> block is applied
#     after the core .htaccess, so every build file and build.js would get
#     that lifetime instead of their own.
# ELMS:LN-era Apache tuning (zzz_performance.conf) did all three: it set
# "Last-Modified: Mon, 31 Aug 2009" on every js/css/image file, removed
# ETags, and set a day-long Cache-Control on every js/css file. This script
# finds that kind of rule in any config Apache loads.
#
# Usage (as root):
#   bash scripts/utilities/check-cache-headers.sh [--fix] [--url <core-url>]
#     --fix        comment out Last-Modified overrides and ETag removal, set
#                  "FileETag MTime Size", turn a Cache-Control lifetime from
#                  "Header set" into "Header setifempty" (files that send no
#                  Cache-Control of their own keep that default), keep a
#                  .haxiam-bak of each changed file, run configtest (restoring
#                  the backups if it fails) and reload Apache gracefully.
#     --url URL    also probe the live core, e.g. https://host/cdn/core/
#                  (the URL build.js is served from). Add --host NAME to send
#                  a Host header when probing http://localhost.
#
# Exit codes: 0 all checks passed, 1 a check failed (see output),
# 2 usage error or not root.

if [[ $EUID -ne 0 ]]; then
  echo "check-cache-headers: must run as root." >&2
  exit 2
fi

FIX="no"
URL=""
HOST_HEADER=""
while [[ $# -gt 0 ]]; do
  case "$1" in
    --fix) FIX="yes"; shift ;;
    --url) URL="${2:-}"; shift 2 ;;
    --host) HOST_HEADER="${2:-}"; shift 2 ;;
    -h|--help) sed -n '2,37p' "$0"; exit 0 ;;
    *) echo "check-cache-headers: unknown option $1" >&2; exit 2 ;;
  esac
done

APACHECTL="$(command -v apache2ctl || command -v apachectl || true)"
if [[ -z "${APACHECTL}" ]]; then
  echo "check-cache-headers: apache2ctl / apachectl not found." >&2
  exit 2
fi
if ! command -v python3 >/dev/null 2>&1; then
  echo "check-cache-headers: python3 is required." >&2
  exit 2
fi

failed=0
# config findings --fix can repair, counted apart from the other checks
fixable=0
ok()   { echo "  ok    $1"; }
warn() { echo "  warn  $1"; }
fail() { echo "  FAIL  $1"; failed=1; }

echo "check-cache-headers: Apache config"

# 1. modules
modules="$("${APACHECTL}" -M 2>/dev/null)"
if grep -q "headers_module" <<<"${modules}"; then
  ok "mod_headers is enabled"
else
  fail "mod_headers is not enabled (a2enmod headers): the core .htaccess cannot set cache headers"
fi

# 2. every config file Apache loads
mapfile -t CONF_FILES < <("${APACHECTL}" -t -D DUMP_INCLUDES 2>/dev/null \
  | sed -n 's/^[[:space:]]*([^)]*)[[:space:]]*//p' | grep -v '\.load$' | sort -u)
if [[ ${#CONF_FILES[@]} -eq 0 ]]; then
  fail "could not list Apache's config files (apache2ctl -t -D DUMP_INCLUDES)"
fi

# python3 does the matching: Apache directives are case-insensitive and may
# sit inside any block. Prints "file:line:kind:text" for each finding.
SCAN='
import re, sys
rules = [
  ("last-modified", re.compile(r"^\s*Header\s+(always\s+)?(set|add|append|merge|setifempty)\s+Last-Modified\b", re.I)),
  ("etag-unset", re.compile(r"^\s*Header\s+(always\s+)?unset\s+ETag\b", re.I)),
  ("fileetag-none", re.compile(r"^\s*FileETag\s+None\b", re.I)),
  ("cache-control-set", re.compile(r"^\s*Header\s+(onsuccess\s+)?set\s+Cache-Control\s[^#]*max-age\s*=\s*0*[1-9]", re.I)),
  ("expires-js", re.compile(r"^\s*ExpiresByType\s+(application|text)/(x-)?javascript\s", re.I)),
  ("expires-default", re.compile(r"^\s*ExpiresDefault\s", re.I)),
]
for path in sys.argv[1:]:
    try:
        lines = open(path, encoding="utf-8", errors="replace").read().splitlines()
    except OSError:
        continue
    for n, line in enumerate(lines, 1):
        for kind, rx in rules:
            if rx.search(line):
                print("%s:%d:%s:%s" % (path, n, kind, line.strip()))
'
findings="$(python3 -c "${SCAN}" "${CONF_FILES[@]}")"
expires_on="no"
grep -q "expires_module" <<<"${modules}" && expires_on="yes"
bad_files=()
while IFS=: read -r file line kind text; do
  [[ -z "${file}" ]] && continue
  case "${kind}" in
    last-modified)
      echo "  FAIL  ${file}:${line} fakes Last-Modified (${text}); revalidations can never be a 304"
      fixable=1; bad_files+=("${file}") ;;
    etag-unset|fileetag-none)
      echo "  FAIL  ${file}:${line} removes ETags (${text})"
      fixable=1; bad_files+=("${file}") ;;
    cache-control-set)
      echo "  FAIL  ${file}:${line} sets a Cache-Control lifetime over the core's own (${text}); use setifempty"
      fixable=1; bad_files+=("${file}") ;;
    expires-js|expires-default)
      if [[ "${expires_on}" == "yes" ]]; then
        warn "${file}:${line} ${text} (mod_expires is on; the core .htaccess overrides it for build files and build.js, but other sites on this server get it)"
      fi ;;
  esac
done <<<"${findings}"
if ! grep -qE ':(last-modified|etag-unset|fileetag-none|cache-control-set):' <<<"${findings}"; then
  ok "no Last-Modified overrides, ETag removal or Cache-Control lifetime overrides in ${#CONF_FILES[@]} config file(s)"
fi

# 3. --fix: comment out the offending lines (Cache-Control lifetimes become
#    setifempty instead), keep a backup, configtest, reload
if [[ "${FIX}" == "yes" && ${#bad_files[@]} -gt 0 ]]; then
  echo "check-cache-headers: fixing"
  # edit the real file, not the conf-enabled symlink Apache lists
  mapfile -t bad_files < <(for f in "${bad_files[@]}"; do readlink -f "${f}"; done | sort -u)
  FIXER='
import re, sys
path = sys.argv[1]
src = open(path, encoding="utf-8").read().splitlines(True)
out = []
mark = "# check-cache-headers.sh: disabled, haxtheweb/issues#2961: "
for line in src:
    body = line.rstrip("\n")
    if re.search(r"^\s*Header\s+(always\s+)?(set|add|append|merge|setifempty)\s+Last-Modified\b", body, re.I) \
       or re.search(r"^\s*Header\s+(always\s+)?unset\s+ETag\b", body, re.I):
        indent = re.match(r"^\s*", body).group(0)
        out.append(indent + mark + body.strip() + "\n")
    elif re.search(r"^\s*FileETag\s+None\b", body, re.I):
        indent = re.match(r"^\s*", body).group(0)
        out.append(indent + mark + body.strip() + "\n")
        out.append(indent + "FileETag MTime Size\n")
    elif re.search(r"^\s*Header\s+(onsuccess\s+)?set\s+Cache-Control\s[^#]*max-age\s*=\s*0*[1-9]", body, re.I):
        indent = re.match(r"^\s*", body).group(0)
        out.append(indent + "# check-cache-headers.sh: was \"set\", haxtheweb/issues#2961: " + body.strip() + "\n")
        out.append(re.sub(r"^(\s*Header\s+(?:onsuccess\s+)?)set(\s+Cache-Control\s)", r"\1setifempty\2", body, count=1, flags=re.I) + "\n")
    else:
        out.append(line)
open(path, "w", encoding="utf-8").write("".join(out))
'
  for f in "${bad_files[@]}"; do
    cp -p "${f}" "${f}.haxiam-bak"
    python3 -c "${FIXER}" "${f}"
    echo "  edited ${f} (backup: ${f}.haxiam-bak)"
  done
  if "${APACHECTL}" configtest >/dev/null 2>&1; then
    "${APACHECTL}" -k graceful
    echo "  configtest ok; Apache reloaded gracefully"
    fixable=0
  else
    for f in "${bad_files[@]}"; do cp -p "${f}.haxiam-bak" "${f}"; done
    echo "  FAIL  configtest failed after the edit; restored the backups, nothing changed"
  fi
elif [[ "${FIX}" == "no" && ${#bad_files[@]} -gt 0 ]]; then
  echo "  run again with --fix to repair those lines (backups kept, configtest before reload)"
fi
[[ ${fixable} -eq 1 ]] && failed=1

# 4. live probe of the core
if [[ -n "${URL}" ]]; then
  echo "check-cache-headers: live probe of ${URL}"
  [[ "${URL}" == */ ]] || URL="${URL}/"
  BASE_CURL=(curl --silent --show-error --max-time 10 -o /dev/null)
  [[ -n "${HOST_HEADER}" ]] && BASE_CURL+=(-H "Host: ${HOST_HEADER}")
  CURL=("${BASE_CURL[@]}" -D -)
  header() { awk -v h="$1" 'BEGIN{IGNORECASE=1} tolower($0) ~ "^" tolower(h) ":" {sub(/^[^:]*:[[:space:]]*/,""); sub(/\r$/,""); print; exit}'; }
  MODULE="${URL}build/es6/node_modules/@haxtheweb/wc-autoload/wc-autoload.js"
  mod_headers="$("${CURL[@]}" "${MODULE}")" || { fail "could not fetch ${MODULE}"; mod_headers=""; }
  magic_headers="$("${CURL[@]}" "${URL}build.js")" || { fail "could not fetch ${URL}build.js"; magic_headers=""; }
  if [[ -n "${mod_headers}" ]]; then
    cc="$(header cache-control <<<"${mod_headers}")"
    lm="$(header last-modified <<<"${mod_headers}")"
    et="$(header etag <<<"${mod_headers}")"
    case "${cc}" in
      *max-age=2592000*) ok "build module Cache-Control: ${cc}" ;;
      *max-age=3600*) warn "build module Cache-Control: ${cc} (core older than the 30-day policy; upgrade it)" ;;
      "") fail "build module has no Cache-Control: check mod_headers and AllowOverride for the core" ;;
      *) fail "build module Cache-Control: ${cc} (expected public, max-age=2592000)" ;;
    esac
    if [[ "${lm}" == *"2009"* ]]; then
      fail "build module Last-Modified is faked: ${lm}"
    fi
    if [[ -n "${et}" ]]; then
      code="$("${BASE_CURL[@]}" -w '%{http_code}' -H "If-None-Match: ${et}" "${MODULE}" 2>/dev/null)"
      if [[ "${code}" == "304" ]]; then
        ok "revalidation with ETag answers 304"
      else
        fail "revalidation with ETag answered ${code}, expected 304"
      fi
    else
      fail "build module has no ETag"
    fi
  fi
  if [[ -n "${magic_headers}" ]]; then
    cc="$(header cache-control <<<"${magic_headers}")"
    case "${cc}" in
      *no-cache*|*max-age=0*) ok "build.js Cache-Control: ${cc}" ;;
      *) fail "build.js Cache-Control: ${cc:-none} (expected max-age=0: a cached build.js hides a new build ID)" ;;
    esac
  fi
else
  echo "check-cache-headers: no --url given, live probe skipped"
fi

if [[ ${failed} -eq 0 ]]; then
  echo "check-cache-headers: passed"
else
  echo "check-cache-headers: FAILED"
fi
exit ${failed}
