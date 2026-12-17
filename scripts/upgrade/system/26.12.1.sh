#!/bin/bash
# 26.12.1 - ensure every users_sites account has a working wc-registry-graph.json symlink.
#
# IAM::liberate() now creates users_sites/{user}/wc-registry-graph.json beside
# wc-registry.json. Accounts liberated before that have no such link, so each
# site's own _sites/{site}/wc-registry-graph.json -> ../../wc-registry-graph.json
# link dangles and the browser gets a 403/404 for it. This patches them.
#
# Idempotent: skips accounts with a valid link, repairs missing or dangling ones,
# and skips any account whose core has no wc-registry-graph.json.
# Run directly:  sudo bash scripts/upgrade/system/26.12.1.sh
# Or via runner: bash scripts/upgrade/haxiam-bash-upgrade.sh (after bumping .version)
DIR="$( cd "$( dirname "${BASH_SOURCE[0]}" )" && pwd )"
cd "$DIR"
cd ../../../
source _iamConfig/config.cfg
patched=0
skipped=0
missing=0
for i in $(find "$haxiam/users_sites" -mindepth 1 -maxdepth 1 -type d); do
  cd "$i" || continue
  # -e is false for both "missing" and "dangling symlink" -> needs (re)create
  if [ -e "wc-registry-graph.json" ]; then
    skipped=$((skipped+1))
    continue
  fi
  target="../../cores/${haxcmscore}/wc-registry-graph.json"
  if [ ! -e "$target" ]; then
    missing=$((missing+1))
    continue
  fi
  # ln -sf atomically removes any dead entry before creating the fresh link
  ln -sf "$target" wc-registry-graph.json
  chown -h --reference=. wc-registry-graph.json 2>/dev/null
  patched=$((patched+1))
done
echo "wc-registry-graph.json symlink patch complete: ${patched} repaired, ${skipped} already valid, ${missing} skipped (core has no graph file)"
