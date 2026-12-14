import { afterEach, describe, expect, it } from 'vite-plus/test';
import { initIcons } from '../../resources/js/icons.js';

describe('site icons', () => {
	afterEach(() => {
		document.body.innerHTML = '';
	});

	it('renders both My UI and site icons inside injected markup', () => {
		document.body.innerHTML =
			'<div id="results"><i data-lucide="house"></i><i data-lucide="phone"></i></div>';
		initIcons(document.querySelector('#results'));
		expect(document.querySelectorAll('#results svg')).toHaveLength(2);
	});
});
