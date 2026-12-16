import { defineConfig, devices } from '@playwright/test';
import { testEnvironment } from './tests/e2e/environment.js';

const { baseURL } = testEnvironment();

export default defineConfig({
	testDir: './tests/e2e',
	testMatch: '**/*.spec.js',
	fullyParallel: false,
	forbidOnly: Boolean(process.env.CI),
	retries: process.env.CI ? 1 : 0,
	workers: 1,
	reporter: process.env.CI ? 'github' : 'list',
	use: {
		...devices['Desktop Chrome'],
		baseURL,
		trace: 'retain-on-failure',
	},
	webServer: {
		command: 'node tests/e2e/server.js',
		url: baseURL,
		timeout: 30_000,
		reuseExistingServer: false,
		env: { ...process.env, VITE_DEV_SERVER: '', WP_ENVIRONMENT_TYPE: 'local' },
	},
});
