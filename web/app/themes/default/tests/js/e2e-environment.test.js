import { describe, expect, it } from 'vite-plus/test';
import { testEnvironment } from '../e2e/environment.js';

const valid = {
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
};

describe('isolated E2E environment', () => {
	it('accepts an explicitly configured local test installation', () => {
		expect(testEnvironment(valid)).toEqual({
			baseURL: 'http://127.0.0.1:18750',
			host: '127.0.0.1',
			port: '18750',
		});
	});

	it.each([
		{ WP_E2E_TESTING: undefined },
		{ WP_E2E_ALLOW_DB_WRITES: undefined },
		{ WP_ENV: 'production' },
		{ WP_ENVIRONMENT_TYPE: 'production' },
		{ DB_NAME: 'wordpress' },
		{ DB_HOST: 'database.example.com' },
		{ DATABASE_URL: 'mysql://example.com/production' },
		{ WP_HOME: 'https://example.com' },
		{ WP_HOME: 'http://user@127.0.0.1:18750' },
		{ WP_HOME: 'http://127.0.0.1:0' },
		{ WP_SITEURL: 'http://127.0.0.1:18750/other' },
		{ E2E_ADMIN_PASSWORD: '' },
	])('rejects unsafe configuration %j', (overrides) => {
		expect(() => testEnvironment({ ...valid, ...overrides })).toThrow();
	});
});
