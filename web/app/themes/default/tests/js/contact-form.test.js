import { beforeEach, describe, expect, it, vi } from 'vite-plus/test';
import { ajax } from '../../resources/js/ajax.js';
import { contactForm } from '../../resources/js/contact-form.js';

vi.mock('../../resources/js/ajax.js', () => ({ ajax: vi.fn() }));

describe('contact form', () => {
	beforeEach(() => {
		vi.clearAllMocks();
		document.body.innerHTML = `
			<form data-contact-form>
				<input name="name" value="Alice">
				<button type="submit">Send</button>
				<p data-contact-form-feedback></p>
			</form>`;
	});

	it('submits once and displays a success message', async () => {
		ajax.mockResolvedValueOnce({ message: 'Envoyé' });
		contactForm();
		contactForm();
		document
			.querySelector('form')
			.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
		await vi.waitFor(() =>
			expect(document.querySelector('[data-contact-form-feedback]').textContent).toBe(
				'Envoyé',
			),
		);
		expect(ajax).toHaveBeenCalledTimes(1);
		expect(ajax.mock.calls[0][1].get('name')).toBe('Alice');
		expect(document.querySelector('[data-contact-form-feedback]').dataset.state).toBe(
			'success',
		);
		expect(document.querySelector('button').disabled).toBe(false);
	});

	it('displays errors as text', async () => {
		ajax.mockRejectedValueOnce(new Error('<b>Erreur</b>'));
		contactForm();
		document
			.querySelector('form')
			.dispatchEvent(new Event('submit', { bubbles: true, cancelable: true }));
		await vi.waitFor(() =>
			expect(document.querySelector('[data-contact-form-feedback]').textContent).toBe(
				'<b>Erreur</b>',
			),
		);
		expect(document.querySelector('[data-contact-form-feedback] b')).toBeNull();
	});
});
