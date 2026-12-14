import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { loadEnv } from 'vite';
import { defineConfig, lazyPlugins } from 'vite-plus';

const themeDir = path.dirname(fileURLToPath(import.meta.url));
const bedrockDir = path.resolve(themeDir, '../../../..');

const reloadWordPress = {
	name: 'reload-wordpress-templates',
	handleHotUpdate({ file, server }) {
		if (file.endsWith('.php') || file.endsWith('.twig')) {
			server.ws.send({ type: 'full-reload' });
		}
	},
};

export default defineConfig(({ mode }) => {
	// Only read the public site URL and Vite settings, never expose Bedrock secrets.
	const env = loadEnv(mode, bedrockDir, ['WP_HOME', 'VITE_']);
	const siteOrigin = new URL(env.WP_HOME || 'http://localhost:8000').origin;

	return {
		// Watch Bedrock's .env files as well as reading them above. Vite restarts
		// when WP_HOME changes, so its CORS origin cannot remain stale.
		envDir: bedrockDir,
		fmt: {
			singleQuote: true,
			useTabs: true,
			printWidth: 100,
			ignorePatterns: ['assets/**', 'pnpm-lock.yaml'],
		},
		lint: {
			ignorePatterns: ['assets/**'],
		},
		base: './',
		publicDir: false,
		plugins: lazyPlugins(() => [reloadWordPress]),
		server: {
			host: 'localhost',
			port: 1337,
			strictPort: true,
			cors: { origin: siteOrigin },
		},
		build: {
			manifest: true,
			outDir: 'dist',
			rolldownOptions: {
				input: path.resolve(themeDir, 'resources/js/app.js'),
			},
		},
		test: {
			environment: 'jsdom',
			include: ['tests/js/**/*.test.js'],
		},
	};
});
