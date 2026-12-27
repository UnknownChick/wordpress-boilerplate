#!/usr/bin/env bash
set -euo pipefail

theme_dir="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
web_root="$(cd "$theme_dir/../../.." && pwd)"
modules="${APACHE_MODULE_DIR:-/usr/lib/apache2/modules}"
tmp_dir="$(mktemp -d "${TMPDIR:-/tmp}/theme-apache.XXXXXXXX")"
server_pid=''

cleanup() {
    if [[ -n "$server_pid" ]]; then
        kill "$server_pid" 2>/dev/null || true
        wait "$server_pid" 2>/dev/null || true
    fi
    rm -f "$tmp_dir/httpd.conf" "$tmp_dir/error.log" "$tmp_dir/httpd.pid"
    rmdir "$tmp_dir" 2>/dev/null || true
}
trap cleanup EXIT

port="$(php -r '$socket = stream_socket_server("tcp://127.0.0.1:0", $errno, $error); if (!$socket) { fwrite(STDERR, $error); exit(1); } echo substr(strrchr(stream_socket_get_name($socket, false), ":"), 1);')"

cat > "$tmp_dir/httpd.conf" <<EOF
ServerRoot "/etc/apache2"
ServerName 127.0.0.1
Listen 127.0.0.1:$port
LoadModule mpm_event_module "$modules/mod_mpm_event.so"
LoadModule authz_core_module "$modules/mod_authz_core.so"
LoadModule dir_module "$modules/mod_dir.so"
PidFile "$tmp_dir/httpd.pid"
ErrorLog "$tmp_dir/error.log"
LogLevel warn
DocumentRoot "$web_root"
<Directory />
    Require all denied
</Directory>
<Directory "$web_root">
    Options FollowSymLinks
    AllowOverride All
    Require all granted
</Directory>
EOF

if [[ "${APACHE_TEST_NO_REWRITE:-0}" != '1' ]]; then
    printf 'LoadModule rewrite_module "%s/mod_rewrite.so"\n' "$modules" >> "$tmp_dir/httpd.conf"
fi

apache2 -t -f "$tmp_dir/httpd.conf"
apache2 -X -f "$tmp_dir/httpd.conf" &
server_pid=$!
base="http://127.0.0.1:$port/app/themes/default"
mu_base="http://127.0.0.1:$port/app/mu-plugins/site-toolkit"
ready=0

for _ in {1..50}; do
    if curl -fsS --max-time 1 "$base/style.css" -o /dev/null 2>/dev/null; then
        ready=1
        break
    fi
    sleep 0.1
done

if [[ "$ready" != '1' ]]; then
    cat "$tmp_dir/error.log" >&2
    exit 1
fi

assert_status() {
    local path="$1" expected="$2" actual base_url="${3:-$base}"
    actual="$(curl -sS -o /dev/null -w '%{http_code}' "$base_url/$path")"
    if [[ "$actual" != "$expected" ]]; then
        printf 'Expected %s for %s, got %s\n' "$expected" "$base_url/$path" "$actual" >&2
        exit 1
    fi
    printf 'OK %s -> %s\n' "$base_url/$path" "$actual"
}

assert_status 'src/Core/Container.php' 403
assert_status 'config/services.php' 403
assert_status 'tests/php/bootstrap.php' 403
assert_status 'src/Plugin.php' 403 "$mu_base"
assert_status 'src/Core/AjaxController.php' 403 "$mu_base"
if [[ "${APACHE_TEST_NO_REWRITE:-0}" != '1' ]]; then
    assert_status 'node_modules/myui/package.json' 403
fi
assert_status 'style.css' 200
manifest="$theme_dir/dist/.vite/manifest.json"
if [[ ! -r "$manifest" ]]; then
    echo 'Build the theme assets before running this check.' >&2
    exit 1
fi
asset="$(php -r '$manifest = json_decode(file_get_contents($argv[1]), true); echo $manifest["resources/js/app.js"]["file"] ?? "";' "$manifest")"
if [[ -z "$asset" || "$asset" == *'..'* ]]; then
    echo 'The Vite manifest does not contain a valid app entry.' >&2
    exit 1
fi
assert_status "dist/$asset" 200
