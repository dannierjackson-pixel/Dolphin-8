#!/usr/bin/env bash
# Lint every PHP file under a root, appending each error to a report as it is found.
# Usage: bash tools/lint-loop.sh <root> <php-binary> <report>
ROOT="${1:-src/Dolphin-v.7.4.2}"
PHP="${2:-/c/xampp/php/php.exe}"
REPORT="${3:-/tmp/dolphin-lint.txt}"

: > "$REPORT"
cd "$ROOT" || exit 1
count=0
bad=0
while IFS= read -r -d '' f; do
  count=$((count + 1))
  out=$("$PHP" -l "$f" 2>&1)
  case "$out" in
    *"No syntax errors detected"*) ;;
    *)
      bad=$((bad + 1))
      printf '%s: %s\n' "$f" "$(printf '%s' "$out" | tr '\n' ' ')" >> "$REPORT"
      ;;
  esac
done < <(find . -name '*.php' -print0)
echo "checked=$count broken=$bad" | tee -a "$REPORT"
