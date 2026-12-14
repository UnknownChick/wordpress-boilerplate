/** Call a theme admin-ajax endpoint with the shared WordPress nonce. */
export async function ajax(action, data = {}, { signal } = {}) {
	const config = window.themeAjax;
	if (!config?.url || !config?.nonce) {
		throw new Error('Configuration AJAX manquante.');
	}

	const body = data instanceof FormData ? data : new FormData();
	if (!(data instanceof FormData)) {
		for (const [key, value] of Object.entries(data)) {
			if (value !== undefined && value !== null) body.set(key, String(value));
		}
	}
	// Reserved values must not be overridden by user-supplied form fields.
	body.set('action', action);
	body.set('nonce', config.nonce);

	const response = await fetch(config.url, {
		method: 'POST',
		body,
		credentials: 'same-origin',
		signal,
	});

	let result;
	try {
		result = await response.json();
	} catch {
		throw new Error('Réponse serveur invalide.');
	}

	if (!response.ok || !result?.success) {
		throw new Error(result?.data?.message || 'Une erreur est survenue.');
	}

	return result.data;
}
