import { spawnSync } from 'node:child_process';
import { chmodSync, existsSync, mkdtempSync, rmSync, writeFileSync } from 'node:fs';
import os from 'node:os';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { afterEach, describe, expect, it } from 'vite-plus/test';

const themeDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
const script = path.resolve(themeDir, '../../../../tests/ci/setup-wordpress.sh');
const tempDirectories = [];

afterEach(() => {
	for (const directory of tempDirectories.splice(0)) {
		rmSync(directory, { recursive: true, force: true });
	}
});

function runSetup(overrides = {}) {
	const directory = mkdtempSync(path.join(os.tmpdir(), 'wp-e2e-safety-'));
	tempDirectories.push(directory);
	const marker = path.join(directory, 'mutated');
	const fakeWp = path.join(directory, 'wp');
	writeFileSync(
		fakeWp,
		`#!/usr/bin/env bash
if [[ "$*" == *'SELECT DATABASE()'* ]]; then printf '%s\\n' "$FAKE_DATABASE"; exit 0; fi
if [[ "$*" == *'information_schema.tables'* ]]; then printf '%s\\n' "$FAKE_TABLES"; exit 0; fi
printf 'unexpected write\\n' > "$FAKE_MARKER"
exit 99
`,
	);
	chmodSync(fakeWp, 0o755);
	const env = {
		...process.env,
		PATH: `${directory}${path.delimiter}${process.env.PATH}`,
		WP_E2E_TESTING: '1',
		WP_E2E_ALLOW_DB_WRITES: '1',
		WP_ENV: 'local',
		WP_ENVIRONMENT_TYPE: 'local',
		DB_NAME: 'wp_e2e_ci',
		DB_HOST: '127.0.0.1:3306',
		DATABASE_URL: '',
		WP_HOME: 'http://127.0.0.1:18750',
		WP_SITEURL: 'http://127.0.0.1:18750/wp',
		E2E_ADMIN_USER: 'test-admin',
		E2E_ADMIN_PASSWORD: 'test-only-password',
		FAKE_DATABASE: 'wp_e2e_ci',
		FAKE_TABLES: '0',
		FAKE_MARKER: marker,
		...overrides,
	};
	return { result: spawnSync('bash', [script], { env, encoding: 'utf8' }), marker };
}

describe('WordPress E2E setup safety', () => {
	it('refuses to run without explicit permission', () => {
		const { result, marker } = runSetup({ WP_E2E_ALLOW_DB_WRITES: '' });
		expect(result.status).toBe(1);
		expect(result.stderr).toContain('Refusing setup');
		expect(existsSync(marker)).toBe(false);
	});

	it('refuses a connection to a different database', () => {
		const { result, marker } = runSetup({ FAKE_DATABASE: 'production' });
		expect(result.status).toBe(1);
		expect(result.stderr).toContain('active database does not match');
		expect(existsSync(marker)).toBe(false);
	});

	it('refuses a non-empty database', () => {
		const { result, marker } = runSetup({ FAKE_TABLES: '1' });
		expect(result.status).toBe(1);
		expect(result.stderr).toContain('not empty');
		expect(existsSync(marker)).toBe(false);
	});

	it('reaches installation only after confirming an empty matching database', () => {
		const { result, marker } = runSetup();
		expect(result.status).toBe(99);
		expect(existsSync(marker)).toBe(true);
	});
});
