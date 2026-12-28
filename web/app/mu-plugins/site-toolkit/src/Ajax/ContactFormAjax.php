<?php

declare(strict_types=1);

namespace SiteToolkit\Ajax;

use SiteToolkit\Core\AjaxController;
use SiteToolkit\Core\AjaxException;
use SiteToolkit\DTO\ContactFormDTO;
use SiteToolkit\Repositories\SiteOptionsRepository;
use SiteToolkit\Services\RateLimiter;

/**
 * Handles contact form submissions for a consuming theme.
 *
 * JS POSTs to admin-ajax.php?action=contact_form with a `nonce` field;
 * the SMTP transport itself is configured globally in
 * SiteToolkit\Services\MailService, so a plain wp_mail() call is enough here.
 */
class ContactFormAjax extends AjaxController
{
	private const RATE_LIMIT_TTL = MINUTE_IN_SECONDS;
	private const RATE_LIMIT_MAX = 3;

	public function __construct(
		private SiteOptionsRepository $siteOptions,
		private RateLimiter $rateLimiter,
	) {
	}

	protected function action(): string
	{
		return 'contact_form';
	}

	protected function isPublic(): bool
	{
		return true;
	}

	/** Explicit opt-in for anonymous submissions protected by validation and throttling. */
	protected function isAuthorized(): bool
	{
		return true;
	}

	protected function handle(): array
	{
		$this->guardRateLimit();

		$dto = ContactFormDTO::fromRequest($_POST);
		$errors = $dto->validate();

		if (!empty($errors)) {
			throw new AjaxException(reset($errors), 422);
		}

		$this->send($dto);

		return [
			'message' => __('Votre message a bien été envoyé, merci !', 'default'),
		];
	}

	private function send(ContactFormDTO $dto): void
	{
		$recipients = $this->siteOptions->get()->emailReceivers ?: [get_option('admin_email')];

		$subject = sprintf(__('[%s] Nouveau message de contact', 'default'), get_bloginfo('name'));

		$body = sprintf(
			"Nom : %s\nEmail : %s\nTéléphone : %s\n\nMessage :\n%s",
			$dto->name,
			$dto->email,
			$dto->phone ?: '—',
			$dto->message
		);

		$sent = wp_mail(
			$recipients,
			$subject,
			$body,
			['Reply-To: ' . $dto->name . ' <' . $dto->email . '>']
		);

		if (!$sent) {
			throw new AjaxException(__("L'envoi du message a échoué, veuillez réessayer plus tard.", 'default'), 500);
		}
	}

	/**
	 * Basic IP-based throttling to slow down spam/bots hitting the endpoint.
	 */
	private function guardRateLimit(): void
	{
		if (!$this->rateLimiter->allowCurrentClient('contact_form', self::RATE_LIMIT_MAX, self::RATE_LIMIT_TTL)) {
			throw new AjaxException(__('Trop de tentatives, veuillez patienter avant de réessayer.', 'default'), 429);
		}
	}
}
