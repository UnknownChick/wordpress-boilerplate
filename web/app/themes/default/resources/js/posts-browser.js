import { initMyUI } from 'myui';
import { ajax } from './ajax.js';
import { initIcons } from './icons.js';
import { destroyMyUI } from './myui-lifecycle.js';

const initialized = new WeakSet();

export function initPostsBrowser(root = document) {
	root.querySelectorAll('[data-posts-browser]').forEach((browser) => {
		if (initialized.has(browser)) return;
		initialized.add(browser);

		const form = browser.querySelector('[data-posts-filter]');
		const list = browser.querySelector('[data-posts-results]');
		const more = browser.querySelector('[data-posts-more]');
		const feedback = browser.querySelector('[data-posts-feedback]');
		if (!form || !list || !more) return;

		let page = 1;
		let pages = Number(browser.dataset.pages || 0);
		let filters = { search: '', category: 0 };
		let pending;
		more.hidden = page >= pages;

		async function load(reset) {
			pending?.abort();
			const controller = new AbortController();
			pending = controller;
			more.disabled = true;
			browser.setAttribute('aria-busy', 'true');
			if (feedback) feedback.textContent = '';

			const fields = new FormData(form);
			const requestedFilters = reset
				? { search: fields.get('s') || '', category: fields.get('category') || 0 }
				: filters;
			try {
				const result = await ajax(
					'theme_posts',
					{
						page: reset ? 1 : page + 1,
						per_page: browser.dataset.perPage || 6,
						...requestedFilters,
					},
					{ signal: controller.signal },
				);
				if (pending !== controller) return;

				// HTML comes from our auto-escaped Twig partial, not raw request data.
				if (reset) {
					destroyMyUI(list);
					list.innerHTML = result.html;
				} else {
					list.insertAdjacentHTML('beforeend', result.html);
				}
				page = result.page;
				pages = result.pages;
				filters = requestedFilters;
				more.hidden = page >= pages;
				initMyUI({ root: list, theme: false });
				initIcons(list);
				browser.dispatchEvent(
					new CustomEvent('theme:posts-loaded', { bubbles: true, detail: result }),
				);
			} catch (error) {
				if (error.name !== 'AbortError' && feedback) feedback.textContent = error.message;
			} finally {
				if (pending === controller) {
					pending = undefined;
					more.disabled = false;
					browser.removeAttribute('aria-busy');
				}
			}
		}

		form.addEventListener('submit', (event) => {
			event.preventDefault();
			load(true);
		});
		more.addEventListener('click', () => load(false));
	});
}
