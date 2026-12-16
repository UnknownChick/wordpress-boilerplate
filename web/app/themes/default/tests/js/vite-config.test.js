import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadEnv } from 'vite';
import { describe, expect, it } from 'vite-plus/test';
import config from '../../vite.config.js';

describe('Vite and Bedrock environment', () => {
	it('watches Bedrock env files and allows the configured WordPress origin', () => {
		const themeDir = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
		const bedrockDir = path.resolve(themeDir, '../../../..');
		const env = loadEnv('development', bedrockDir, ['WP_HOME']);
		const expectedOrigin = new URL(env.WP_HOME || 'http://localhost:8000').origin;
		const options = config({ command: 'serve', mode: 'development' });

		expect(options.envDir).toBe(bedrockDir);
		expect(options.server.cors.origin).toBe(expectedOrigin);
	});
});
