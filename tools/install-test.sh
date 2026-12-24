#!/usr/bin/env bash
# Drives the Dolphin web installer over HTTP and reports PHP errors it finds.
# Usage: bash tools/install-test.sh [base-url]
BASE="${1:-http://127.0.0.1:8080}"
DIR="${2:-.run/site}"
JAR=/tmp/dolphin-cookies.txt
rm -f "$JAR"

ROOT="$(cd "$(dirname "$0")/.." && pwd)/$DIR"

common=(
  --data-urlencode "site_url=$BASE/"
  --data-urlencode "dir_root=$ROOT/"
  --data-urlencode "dir_php=C:/xampp/php/php.exe"
  --data-urlencode "sql_file=./sql/v74.sql"
  --data-urlencode "db_host=localhost"
  --data-urlencode "db_port="
  --data-urlencode "db_sock="
  --data-urlencode "db_name=dolph8"
  --data-urlencode "db_user=root"
  --data-urlencode "db_password="
  --data-urlencode "site_title=Dolphin Test"
  --data-urlencode "site_desc=Test site"
  --data-urlencode "site_email=admin@example.com"
  --data-urlencode "notify_email=no-reply@example.com"
  --data-urlencode "bug_report_email=admin@example.com"
  --data-urlencode "admin_username=admin"
  --data-urlencode "admin_password=admin123"
)

for step in preInstall step1 step2 step3 step4 step5 step6 step7; do
  out=$(curl -s -b "$JAR" -c "$JAR" -w '\n@@HTTP:%{http_code}' \
        "${common[@]}" --data-urlencode "action=$step" "$BASE/install/index.php")
  code=$(printf '%s' "$out" | tail -1)
  body=$(printf '%s' "$out" | sed '$d')
  errs=$(printf '%s' "$body" | grep -oiE '(Fatal error|Parse error|Warning|Deprecated|Notice|Uncaught)[^<]{0,160}' | head -5)
  printf '%-10s %s  bytes=%s\n' "$step" "$code" "$(printf '%s' "$body" | wc -c)"
  if [ -n "$errs" ]; then
    printf '%s\n' "$errs" | sed 's/^/    ! /'
  fi
done
