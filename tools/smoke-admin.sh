#!/usr/bin/env bash
# Log in to the admin panel and fetch every admin page, reporting PHP errors.
# Usage: bash tools/smoke-admin.sh [base-url]
BASE="${1:-http://127.0.0.1:8080}"
JAR=/tmp/dolphin-admin.txt
rm -f "$JAR"

curl -s -c "$JAR" -b "$JAR" -o /dev/null -d 'ID=admin&Password=admin123&relocate=' "$BASE/administration/index.php"

for f in "$(dirname "$0")/../.run/site/administration"/*.php; do
  p="administration/$(basename "$f")"
  out=$(curl -s -b "$JAR" -c "$JAR" --max-time 60 -w '\n@@HTTP:%{http_code} SIZE:%{size_download}' "$BASE/$p")
  meta=$(printf '%s' "$out" | tail -1 | sed 's/^@@//')
  body=$(printf '%s' "$out" | sed '$d')
  errs=$(printf '%s' "$body" | grep -oiE '(Fatal error|Parse error|Uncaught [A-Za-z]+|Warning:[^<]{0,60}|Deprecated:[^<]{0,60})' | head -3 | tr '\n' ' ')
  printf '%-38s %-26s %s\n' "$p" "$meta" "$errs"
done
