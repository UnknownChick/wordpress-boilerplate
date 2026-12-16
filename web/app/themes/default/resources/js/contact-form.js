import { ajax } from './ajax.js';

const initialized = new WeakSet();

export function contactForm() {
	document.querySelectorAll('[data-contact-form]').forEach((form) => {
		if (initialized.has(form)) return;
		initialized.add(form);

		const feedback = form.querySelector('[data-contact-form-feedback]');
		const submitButton = form.querySelector('button[type="submit"]');

		function setFeedback(message, state = '') {
			if (!feedback) return;
			feedback.textContent = message;
			feedback.dataset.state = state;
		}

		form.addEventListener('submit', async (event) => {
			event.preventDefault();
			setFeedback('');
			if (submitButton) submitButton.disabled = true;

			try {
				const result = await ajax('contact_form', new FormData(form));
				setFeedback(result.message, 'success');
				form.reset();
			} catch (error) {
				setFeedback(error.message, 'error');
			} finally {
				if (submitButton) submitButton.disabled = false;
			}
		});
	});
}
