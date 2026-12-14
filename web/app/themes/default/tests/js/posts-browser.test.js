import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ajax } from '../../resources/js/ajax.js';
import { initPostsBrowser } from '../../resources/js/posts-browser.js';

vi.mock('../../resources/js/ajax.js', () => ({ ajax: vi.fn() }));
vi.mock('../../resources/js/icons.js', () => ({ initIcons: vi.fn() }));
vi.mock('../../resources/js/myui-lifecycle.js', () => ({ destroyMyUI: vi.fn() }));
vi.mock('myui', () => ({ initMyUI: vi.fn() }));

describe('posts browser', () => {
	beforeEach(() => {
		vi.clearAllMocks();
		document.body.innerHTML = `
			<div data-posts-browser data-pages="2" data-per-page="3">
				<form data-posts-filter><input name="s" value="first"></form>
				<ul data-posts-results><li>Initial</li></ul>
				<button type="button" data-posts-more hidden>More</button>
				<p data-posts-feedback></p>
			</div>`;
	});

	it('replaces search results and appends the next page using the applied filters', async () => {
		ajax.mockResolvedValueOnce({ html: '<li>Found</li>', page: 1, pages: 2, total: 4 });
		ajax.mockResolvedValueOnce({ html: '<li>Next</li>', page: 2, pages: 2, total: 4 });
		initPostsBrowser();
		initPostsBrowser();

		const form = document.querySelector('form');
		const input = form.querySelector('input');
		const more = document.querySelector('[data-posts-more]');
		expect(more.hidden).toBe(false);
		form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
		await vi.waitFor(() =>
			expect(document.querySelector('[data-posts-results]').textContent).toContain('Found'),
		);
		expect(ajax).toHaveBeenCalledTimes(1);
		expect(ajax.mock.calls[0][1]).toMatchObject({ page: 1, per_page: '3', search: 'first' });

		input.value = 'not submitted';
		more.click();
		await vi.waitFor(() =>
			expect(document.querySelector('[data-posts-results]').textContent).toContain('Next'),
		);
		expect(ajax.mock.calls[1][1]).toMatchObject({ page: 2, search: 'first' });
		expect(more.hidden).toBe(true);
	});

	it('shows errors without clearing existing results', async () => {
		ajax.mockRejectedValueOnce(new Error('Serveur indisponible'));
		initPostsBrowser();
		document
			.querySelector('form')
			.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
		await vi.waitFor(() =>
			expect(document.querySelector('[data-posts-feedback]').textContent).toBe(
				'Serveur indisponible',
			),
		);
		expect(document.querySelector('[data-posts-results]').textContent).toContain('Initial');
	});

	it('ignores a stale response after a newer search', async () => {
		let finishFirst;
		ajax.mockImplementationOnce(
			() =>
				new Promise((resolve) => {
					finishFirst = resolve;
				}),
		);
		ajax.mockResolvedValueOnce({ html: '<li>New</li>', page: 1, pages: 1, total: 1 });
		initPostsBrowser();
		const form = document.querySelector('form');
		form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
		form.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
		await vi.waitFor(() =>
			expect(document.querySelector('[data-posts-results]').textContent).toContain('New'),
		);
		expect(ajax.mock.calls[0][2].signal.aborted).toBe(true);
		finishFirst({ html: '<li>Old</li>', page: 1, pages: 1, total: 1 });
		await Promise.resolve();
		expect(document.querySelector('[data-posts-results]').textContent).not.toContain('Old');
	});
});
