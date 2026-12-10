#!/usr/bin/env bash
# Fails unless the plugin header, the VERSION constant, readme.txt's Stable tag
# and the block's version all say the version given (the release tag without v).
set -euo pipefail
cd "$(dirname "$0")/../purpleume"
want="$1"
header=$(sed -n 's/^ \* Version: *//p' purpleume.php)
constant=$(sed -n "s/^const VERSION *= *'\(.*\)';/\1/p" purpleume.php)
stable=$(sed -n 's/^Stable tag: *//p' readme.txt)
block=$(sed -n 's/^\t"version": "\(.*\)",/\1/p' block/block.json)
status=0
for pair in "header:$header" "VERSION:$constant" "Stable tag:$stable" "block.json:$block"; do
  if [ "${pair#*:}" != "$want" ]; then
    echo "${pair%%:*} is ${pair#*:}, not $want" >&2
    status=1
  fi
done
exit $status
