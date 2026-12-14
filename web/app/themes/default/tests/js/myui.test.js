import { afterEach, describe, expect, it } from 'vite-plus/test';
import { Dropdown, initMyUI } from 'myui';
import { destroyMyUI } from '../../resources/js/myui-lifecycle.js';

describe('My UI integration', () => {
	afterEach(() => {
		const element = document.querySelector('.dropdown');
		if (element) Dropdown.getInstance(element)?.destroy();
		document.body.innerHTML = '';
	});

	it('initializes a real dropdown once and maintains its ARIA state', () => {
		document.body.innerHTML =
			'<div class="dropdown"><button class="dropdown__toggle">Menu</button><div class="dropdown__content"><a href="#">Link</a></div></div>';
		initMyUI({ theme: false });
		initMyUI({ theme: false });
		const button = document.querySelector('.dropdown__toggle');
		expect(button.getAttribute('aria-expanded')).toBe('false');
		button.click();
		expect(button.getAttribute('aria-expanded')).toBe('true');
		button.click();
		expect(button.getAttribute('aria-expanded')).toBe('false');
	});

	it('destroys instances before AJAX markup is replaced', () => {
		document.body.innerHTML =
			'<div id="results"><div class="dropdown"><button class="dropdown__toggle">Menu</button><div class="dropdown__content"></div></div></div>';
		initMyUI({ theme: false });
		const element = document.querySelector('.dropdown');
		expect(Dropdown.getInstance(element)).toBeDefined();
		destroyMyUI(document.querySelector('#results'));
		expect(Dropdown.getInstance(element)).toBeUndefined();
	});
});
