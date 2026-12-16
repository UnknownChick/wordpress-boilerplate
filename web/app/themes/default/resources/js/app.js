import '../scss/app.scss';
import { initMyUI } from 'myui';
import { header } from './header.js';
import { contactForm } from './contact-form.js';
import { initIcons } from './icons.js';
import { initPostsBrowser } from './posts-browser.js';

function initialize() {
	header();
	document.documentElement.classList.add('js');
	initMyUI();
	initIcons();
	contactForm();
	initPostsBrowser();
}

if (document.readyState === 'loading') {
	document.addEventListener('DOMContentLoaded', initialize, { once: true });
} else {
	initialize();
}
