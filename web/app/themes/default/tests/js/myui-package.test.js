import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { build } from 'vite';
import { describe, expect, it } from 'vite-plus/test';

describe('installed My UI package', () => {
	it('retains the auto entry when bundled as a side-effect import', async () => {
		const root = path.resolve(path.dirname(fileURLToPath(import.meta.url)), '../..');
		const entry = '\0myui-auto-test';
		const result = await build({
			root,
			configFile: false,
			logLevel: 'silent',
			plugins: [
				{
					name: 'myui-auto-test',
					resolveId: (id) => (id === 'virtual:myui-auto-test' ? entry : undefined),
					load: (id) => (id === entry ? "import 'myui/auto';" : undefined),
				},
			],
			build: {
				write: false,
				minify: false,
				rolldownOptions: { input: 'virtual:myui-auto-test' },
			},
		});
		const output = result.output.find((item) => item.type === 'chunk');
		expect(output.code).toContain('DOMContentLoaded');
		expect(output.code).toContain('dropdown');
	});
});
