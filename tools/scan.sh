#!/usr/bin/env bash
# PHP 8 compatibility scanner for the Dolphin 7 tree.
# Usage: bash tools/scan.sh <root>
ROOT="${1:-src/Dolphin-v.7.4.2}"
cd "$ROOT" || exit 1

patterns=(
  'each\s*\('
  'create_function\s*\('
  '\bereg(i)?(_replace)?\s*\('
  '\bsplit\s*\('
  '\bmysql_(query|connect|pconnect|fetch_array|fetch_assoc|fetch_row|num_rows|select_db|result|error|close|real_escape_string|escape_string|insert_id|affected_rows)\s*\('
  'get_magic_quotes_gpc|get_magic_quotes_runtime|set_magic_quotes_runtime'
  'money_format\s*\('
  'mcrypt_'
  '\$HTTP_RAW_POST_DATA'
  '\$HTTP_(POST|GET|SERVER|COOKIE|ENV|SESSION)_VARS'
  'utf8_(en|de)code\s*\('
  'libxml_disable_entity_loader\s*\('
  '(g|)m?strftime\s*\('
  'function\s+__autoload\s*\('
  'assert\s*\(\s*["'"'"']'
  'session_register\s*\('
  '\bis_real\s*\('
  'set_current_user\s*\('
  '\bdl\s*\('
  'preg_replace\s*\(\s*["'"'"'][^"'"'"']*/[a-zA-Z]*e[a-zA-Z]*["'"'"']'
  '\$\{?[A-Za-z_][A-Za-z0-9_]*\([^)]*\)\{'
  '\$[A-Za-z_][A-Za-z0-9_]*\{[0-9$]'
)

printf '%-52s %8s %8s\n' "PATTERN" "FILES" "HITS"
for pat in "${patterns[@]}"; do
  files=$(grep -rIl --include=*.php -E "$pat" . 2>/dev/null | wc -l)
  hits=$(grep -rIo --include=*.php -E "$pat" . 2>/dev/null | wc -l)
  if [ "$hits" -gt 0 ]; then
    printf '%-52s %8s %8s\n' "$pat" "$files" "$hits"
  fi
done
