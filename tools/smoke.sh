#!/usr/bin/env bash
# Fetch a list of Dolphin pages and report the HTTP status plus any PHP error text.
# Usage: bash tools/smoke.sh [base-url]
BASE="${1:-http://127.0.0.1:8080}"
JAR=/tmp/dolphin-smoke.txt
rm -f "$JAR"

pages="index.php join.php member.php browse.php search.php tags.php calendar.php faq.php contact.php terms_of_use.php privacy.php about_us.php advice.php help.php services.php sites.php search_home.php get_rss_feed.php administration/index.php"

for p in $pages; do
  out=$(curl -s -b "$JAR" -c "$JAR" -L --max-time 60 -w '\n@@HTTP:%{http_code} SIZE:%{size_download}' "$BASE/$p")
  meta=$(printf '%s' "$out" | tail -1 | sed 's/^@@//')
  body=$(printf '%s' "$out" | sed '$d')
  errs=$(printf '%s' "$body" | grep -oiE '(Fatal error|Parse error|Uncaught [A-Za-z]+|Deprecated:[^<]{0,80}|Warning:[^<]{0,80})' | head -3 | tr '\n' ' ')
  printf '%-28s %-28s %s\n' "$p" "$meta" "$errs"
done
