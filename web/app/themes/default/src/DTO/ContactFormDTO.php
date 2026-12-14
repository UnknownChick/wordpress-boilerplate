<?php

declare(strict_types=1);

namespace Theme\DTO;

defined('ABSPATH') || die();

/**
 * Data Transfer Object for the contact form submission.
 *
 * Never trust raw request superglobals in a controller/AJAX handler:
 * always pass them through a DTO first so sanitization and validation
 * live in one obvious place instead of being scattered around.
 *
 * @see \Theme\Ajax\ContactFormAjax
 */
final class ContactFormDTO
{
	public function __construct(
		public readonly string $name,
		public readonly string $email,
		public readonly string $phone,
		public readonly string $message,
		public readonly string $honeypot = '',
	) {
	}

	/**
	 * Build the DTO from a raw request payload (e.g. $_POST),
	 * sanitizing every field along the way.
	 *
	 * @param array<string, mixed> $data
	 */
	public static function fromRequest(array $data): self
	{
		$honeypot = $data['website'] ?? '';

		return new self(
			name: sanitize_text_field(self::field($data, 'name')),
			email: sanitize_email(self::field($data, 'email')),
			phone: sanitize_text_field(self::field($data, 'phone')),
			message: sanitize_textarea_field(self::field($data, 'message')),
			honeypot: is_string($honeypot) ? sanitize_text_field(wp_unslash($honeypot)) : 'invalid',
		);
	}

	private static function field(array $data, string $key): string
	{
		$value = $data[$key] ?? '';

		return is_string($value) ? wp_unslash($value) : '';
	}

	/**
	 * @return array<string, string> Field => error message. Empty when valid.
	 */
	public function validate(): array
	{
		$errors = [];

		if ($this->honeypot !== '') {
			// Spam bots fill every field: reject without leaking the reason.
			$errors['honeypot'] = __('Une erreur est survenue.', 'default');

			return $errors;
		}

		if ($this->name === '' || $this->length($this->name) > 150) {
			$errors['name'] = __('Le nom est requis.', 'default');
		}

		if ($this->email === '' || strlen($this->email) > 254 || !is_email($this->email)) {
			$errors['email'] = __('Une adresse email valide est requise.', 'default');
		}

		if ($this->length($this->phone) > 50) {
			$errors['phone'] = __('Le numéro de téléphone est trop long.', 'default');
		}

		if ($this->message === '') {
			$errors['message'] = __('Le message est requis.', 'default');
		} elseif ($this->length($this->message) > 5000) {
			$errors['message'] = __('Le message est trop long (5000 caractères maximum).', 'default');
		}

		return $errors;
	}

	public function isValid(): bool
	{
		return empty($this->validate());
	}

	private function length(string $value): int
	{
		return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
	}
}
