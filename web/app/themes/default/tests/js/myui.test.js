import { afterEach, describe, expect, it } from 'vite-plus/test';
import { Dropdown, initMyUI, Tooltip } from 'myui';
import { destroyMyUI } from '../../resources/js/myui-lifecycle.js';

describe('My UI integration', () => {
	afterEach(() => {
		destroyMyUI(document.body);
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

	it('keeps different component instances separate on the same element', () => {
		document.body.innerHTML =
			'<div class="dropdown" data-tooltip="Help"><button class="dropdown__toggle">Menu</button><div class="dropdown__content"></div></div>';
		initMyUI({ theme: false });
		const element = document.querySelector('.dropdown');
		const dropdown = Dropdown.getInstance(element);
		const tooltip = Tooltip.getInstance(element);
		expect(dropdown).toBeInstanceOf(Dropdown);
		expect(tooltip).toBeInstanceOf(Tooltip);
		dropdown.destroy();
		expect(Tooltip.getInstance(element)).toBe(tooltip);
	});
});
