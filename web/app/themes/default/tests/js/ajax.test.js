import { afterEach, beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ajax } from '../../resources/js/ajax.js';

describe('ajax', () => {
	beforeEach(() => {
		window.themeAjax = { url: '/wp/wp-admin/admin-ajax.php', nonce: 'valid' };
	});

	afterEach(() => {
		vi.unstubAllGlobals();
		delete window.themeAjax;
	});

	it('sends a POST with reserved action and nonce fields', async () => {
		const fetchMock = vi.fn().mockResolvedValue({
			ok: true,
			json: async () => ({ success: true, data: { id: 42 } }),
		});
		vi.stubGlobal('fetch', fetchMock);
		const form = new FormData();
		form.set('action', 'forged');
		form.set('nonce', 'forged');
		form.set('name', 'Alice');

		await expect(ajax('contact_form', form)).resolves.toEqual({ id: 42 });
		const [url, options] = fetchMock.mock.calls[0];
		expect(url).toBe('/wp/wp-admin/admin-ajax.php');
		expect(options.method).toBe('POST');
		expect(options.credentials).toBe('same-origin');
		expect(options.body.get('action')).toBe('contact_form');
		expect(options.body.get('nonce')).toBe('valid');
		expect(options.body.get('name')).toBe('Alice');
	});

	it('propagates a useful JSON error and forwards cancellation', async () => {
		const fetchMock = vi.fn().mockResolvedValue({
			ok: false,
			json: async () => ({ success: false, data: { message: 'Expiré' } }),
		});
		vi.stubGlobal('fetch', fetchMock);
		const controller = new AbortController();
		await expect(
			ajax('theme_posts', { page: 2 }, { signal: controller.signal }),
		).rejects.toThrow('Expiré');
		expect(fetchMock.mock.calls[0][1].body.get('page')).toBe('2');
		expect(fetchMock.mock.calls[0][1].signal).toBe(controller.signal);
	});

	it('rejects invalid responses and missing configuration', async () => {
		vi.stubGlobal(
			'fetch',
			vi.fn().mockResolvedValue({
				ok: true,
				json: async () => {
					throw new Error('not json');
				},
			}),
		);
		await expect(ajax('theme_posts')).rejects.toThrow('Réponse serveur invalide');
		delete window.themeAjax;
		await expect(ajax('theme_posts')).rejects.toThrow('Configuration AJAX manquante');
	});
});
