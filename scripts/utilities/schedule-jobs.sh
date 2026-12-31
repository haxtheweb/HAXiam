#!/bin/bash
# schedule-jobs.sh
#
# Have system cron run everyone's scheduled jobs (haxtheweb/issues#3581).
# Plugins such as Forms delete old data on a schedule; on HAXiam nothing else
# starts that work. Every five minutes the core looks for spaces that have
# something due and runs only those, as the web server's user.
#
#   sudo bash scripts/utilities/schedule-jobs.sh           # set it up
#   bash scripts/utilities/schedule-jobs.sh --check        # only say whether it is
#
# Writes /etc/cron.d/haxiam-schedules once. A file that is already there is
# left as it is, so an operator's own times stay. What the jobs say goes to
# the system log under the name haxiam-schedules.
#
# Ends with 0 when it is set up, 1 when it is not.
set -euo pipefail

DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )/../.." && pwd )"
CRON_FILE="${HAXIAM_CRON_FILE:-/etc/cron.d/haxiam-schedules}"

if [[ -f "${CRON_FILE}" ]]; then
  echo "Scheduled jobs: ${CRON_FILE} is there."
  exit 0
fi
if [[ "${1:-}" == "--check" ]]; then
  echo "Scheduled jobs: not set up, so old form answers and the like are never deleted. Run: sudo bash ${DIR}/scripts/utilities/schedule-jobs.sh"
  exit 1
fi
if [[ $EUID -ne 0 ]]; then
  echo "Please run as root" >&2
  exit 1
fi

core="HAXcms-1.x.x"
user="www-data"
if [[ -r "${DIR}/_iamConfig/config.cfg" ]]; then
  # shellcheck disable=SC1091
  source "${DIR}/_iamConfig/config.cfg"
  core="${haxcmscore:-${core}}"
  user="${wwwuser:-${user}}"
fi
script="${DIR}/cores/${core}/system/backend/php/scripts/run-schedules.php"
if [[ ! -f "$(dirname "${script}")/../lib/HAXCMSSchedulerSpaces.php" ]]; then
  echo "Scheduled jobs: the core in cores/${core} is too old to run them here. Update it, then run this again." >&2
  exit 1
fi

mkdir -p "$(dirname "${CRON_FILE}")"
tmp="$(mktemp)"
cat > "${tmp}" <<CRON
# HAXiam: everyone's scheduled jobs (scripts/utilities/schedule-jobs.sh)
*/5 * * * * ${user} php ${script} 2>&1 | logger -t haxiam-schedules
CRON
# cron ignores a file others can write
install -m 0644 "${tmp}" "${CRON_FILE}"
rm -f "${tmp}"
echo "Scheduled jobs: wrote ${CRON_FILE}; they run every five minutes."
if ! command -v cron >/dev/null 2>&1; then
  echo "cron itself is not installed: apt-get install -y cron" >&2
fi
