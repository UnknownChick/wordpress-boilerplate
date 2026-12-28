#!/usr/bin/env bash
set -euo pipefail

root="$(cd "$(dirname "${BASH_SOURCE[0]}")/../.." && pwd)"
cd "$root"

if [[ "${WP_E2E_TESTING:-}" != '1' || "${WP_E2E_ALLOW_DB_WRITES:-}" != '1' || "${WP_ENV:-}" != 'local' \
    || "${WP_ENVIRONMENT_TYPE:-local}" != 'local' || ! "${DB_NAME:-}" =~ ^wp_e2e_[a-z0-9_]+$ \
    || ! "${DB_HOST:-}" =~ ^(localhost|127\.0\.0\.1)(:[0-9]+)?$ \
    || "${DATABASE_URL+x}" != 'x' || -n "$DATABASE_URL" \
    || ! "${WP_HOME:-}" =~ ^http://(localhost|127\.0\.0\.1):[0-9]+$ \
    || "${WP_SITEURL:-}" != "${WP_HOME:-}/wp" \
    || -z "${E2E_ADMIN_USER:-}" || -z "${E2E_ADMIN_PASSWORD:-}" ]]; then
    echo 'Refusing setup: provide an explicitly isolated local wp_e2e_* database and test credentials.' >&2
    exit 1
fi

# Never reuse a real site's WordPress salts during test setup.
export AUTH_KEY='e2e-only-auth-key' SECURE_AUTH_KEY='e2e-only-secure-auth-key'
export LOGGED_IN_KEY='e2e-only-logged-in-key' NONCE_KEY='e2e-only-nonce-key'
export AUTH_SALT='e2e-only-auth-salt' SECURE_AUTH_SALT='e2e-only-secure-auth-salt'
export LOGGED_IN_SALT='e2e-only-logged-in-salt' NONCE_SALT='e2e-only-nonce-salt'

selected="$(wp db query 'SELECT DATABASE()' --skip-column-names --path=web/wp | tr -d '\r\n')"
if [[ "$selected" != "$DB_NAME" ]]; then
    echo 'Refusing setup: the active database does not match DB_NAME.' >&2
    exit 1
fi

tables="$(wp db query 'SELECT COUNT(*) FROM information_schema.tables WHERE table_schema = DATABASE()' --skip-column-names --path=web/wp | tr -d '\r\n')"
if [[ "$tables" != '0' ]]; then
    echo 'Refusing setup: the isolated test database is not empty.' >&2
    exit 1
fi

wp core install --url="$WP_HOME" --title='E2E Test Site' --admin_user="$E2E_ADMIN_USER" \
    --admin_password="$E2E_ADMIN_PASSWORD" --admin_email='admin@example.test' --skip-email --path=web/wp
wp theme activate default --path=web/wp
wp plugin activate secure-custom-fields --path=web/wp
wp option update show_on_front posts --path=web/wp
wp option update posts_per_page 3 --path=web/wp
wp post create --post_type=page --post_status=publish --post_name=contact --post_title='Contact' --path=web/wp --porcelain
wp post create --post_type=post --post_status=publish --post_title='E2E Unique Alpha' --post_content='Test content.' --path=web/wp --porcelain
wp post create --post_type=post --post_status=publish --post_title='E2E Other Beta' --post_content='Test content.' --path=web/wp --porcelain
wp post create --post_type=post --post_status=publish --post_title='E2E Other Gamma' --post_content='Test content.' --path=web/wp --porcelain
wp post create --post_type=post --post_status=publish --post_title='E2E Other Delta' --post_content='Test content.' --path=web/wp --porcelain
