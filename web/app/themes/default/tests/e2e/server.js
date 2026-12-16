import { spawn } from 'node:child_process';
import { randomBytes } from 'node:crypto';
import path from 'node:path';
import { fileURLToPath } from 'node:url';
import { testEnvironment } from './environment.js';

const { host, port } = testEnvironment();
const directory = path.dirname(fileURLToPath(import.meta.url));
const webRoot = path.resolve(directory, '../../../../..');
const mailStub = path.join(directory, 'mail-stub.php');
const salts = Object.fromEntries(
	[
		'AUTH_KEY',
		'SECURE_AUTH_KEY',
		'LOGGED_IN_KEY',
		'NONCE_KEY',
		'AUTH_SALT',
		'SECURE_AUTH_SALT',
		'LOGGED_IN_SALT',
		'NONCE_SALT',
	].map((name) => [name, `e2e-${randomBytes(32).toString('hex')}`]),
);
const server = spawn(
	'php',
	[
		'-d',
		`auto_prepend_file=${mailStub}`,
		'-d',
		'sendmail_path=/bin/false',
		'-S',
		`${host}:${port}`,
		'-t',
		webRoot,
	],
	{
		stdio: ['ignore', 'inherit', 'pipe'],
		env: {
			...process.env,
			...salts,
			VITE_DEV_SERVER: '',
			WP_ENVIRONMENT_TYPE: 'local',
			SMTP_HOST: '',
			SMTP_USERNAME: '',
			SMTP_PASSWORD: '',
		},
	},
);

let stderr = '';
server.stderr.setEncoding('utf8');
server.stderr.on('data', (chunk) => {
	stderr += chunk;
	let newline;
	while ((newline = stderr.indexOf('\n')) !== -1) {
		const line = stderr.slice(0, newline);
		stderr = stderr.slice(newline + 1);
		if (/^\[[^\]]+\] \S+ (?:Accepted|Closing|\[(?:200|302)\]: .*)$/.test(line)) continue;
		process.stderr.write(`${line}\n`);
	}
});
server.stderr.on('end', () => {
	if (stderr) process.stderr.write(stderr);
});

for (const signal of ['SIGINT', 'SIGTERM']) {
	process.on(signal, () => server.kill(signal));
}
server.on('error', (error) => {
	console.error(error.message);
	process.exitCode = 1;
});
server.on('exit', (code) => {
	process.exitCode = code ?? 1;
});
