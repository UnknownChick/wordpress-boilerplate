/** Refuse to run mutating browser tests against a normal WordPress site. */
export function testEnvironment(env = process.env) {
	if (
		env.WP_E2E_TESTING !== '1' ||
		env.WP_E2E_ALLOW_DB_WRITES !== '1' ||
		env.WP_ENV !== 'local' ||
		(env.WP_ENVIRONMENT_TYPE && env.WP_ENVIRONMENT_TYPE !== 'local') ||
		!/^wp_e2e_[a-z0-9_]+$/.test(env.DB_NAME || '') ||
		!/^(localhost|127\.0\.0\.1)(:\d+)?$/.test(env.DB_HOST || '') ||
		env.DATABASE_URL !== '' ||
		!env.E2E_ADMIN_USER ||
		!env.E2E_ADMIN_PASSWORD
	) {
		throw new Error(
			'E2E tests require an explicitly configured local, isolated wp_e2e_* database.',
		);
	}

	let url;
	try {
		url = new URL(env.WP_HOME);
	} catch {
		throw new Error('WP_HOME must be a local HTTP URL with an explicit port.');
	}

	if (
		url.protocol !== 'http:' ||
		!['localhost', '127.0.0.1'].includes(url.hostname) ||
		!url.port ||
		Number(url.port) === 0 ||
		url.username ||
		url.password ||
		url.pathname !== '/' ||
		url.search ||
		url.hash ||
		env.WP_SITEURL !== `${url.origin}/wp`
	) {
		throw new Error('E2E tests require matching local WP_HOME and WP_SITEURL values.');
	}

	return { baseURL: url.origin, host: url.hostname, port: url.port };
}
