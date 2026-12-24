#!/bin/bash
# Fetch Dolphin pages with curl and report HTTP code, page title, and error text.
# Usage:
#   BASE_URL=http://localhost/dolph8 \
#   DOLPHIN_ADMIN_COOKIE="memberID=1; memberPassword=YOUR_HASH; skin=sky" \
#   bash tests/webtest.sh [guest] page.php another.php
# Set DOLPHIN_ERROR_LOG to your site's tmp/error.log to show new log lines per page.
BASE="${BASE_URL:-http://localhost/dolph8}"
ERRL="${DOLPHIN_ERROR_LOG:-}"
C_ADMIN="${DOLPHIN_ADMIN_COOKIE:-skin=sky}"
C_GUEST="${DOLPHIN_GUEST_COOKIE:-skin=sky}"

if [ "$1" = "guest" ]; then C="$C_GUEST"; shift; else C="$C_ADMIN"; fi

BODY="/tmp/t_body_$$.html"
trap 'rm -f "$BODY"' EXIT

for u in "$@"; do
  before=0
  if [ -n "$ERRL" ] && [ -f "$ERRL" ]; then before=$(wc -l < "$ERRL"); fi
  code=$(curl -s -m 40 -o "$BODY" -w "%{http_code}|%{time_total}" -b "$C" "$BASE/$u")
  after=0
  if [ -n "$ERRL" ] && [ -f "$ERRL" ]; then after=$(wc -l < "$ERRL"); fi
  title=$(grep -o '<title>[^<]*</title>' "$BODY" | head -1 | sed 's/<[^>]*>//g')
  err=$(grep -c 'Something went wrong' "$BODY")
  printf "%-45s | %s | err=%s | log+%s | %6s | %s\n" "$u" "$code" "$err" "$((after-before))" "$(wc -c < "$BODY")" "$title"
done
