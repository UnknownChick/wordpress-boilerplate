<?php

declare(strict_types=1);

namespace SiteToolkit\Services;

use PHPMailer\PHPMailer\Exception;
use PHPMailer\PHPMailer\PHPMailer;

/** Configures WordPress to use SMTP for outgoing emails. */
class MailService
{
	public function register(): void
	{
		if (defined('SMTP_HOST') && is_string(SMTP_HOST) && SMTP_HOST !== '') {
			add_action('phpmailer_init', [$this, 'configureSMTP']);
		}
	}

	/**
	 * @param PHPMailer $phpmailer
	 * @throws Exception
	 */
	public function configureSMTP(PHPMailer $phpmailer): void
	{
		$phpmailer->isSMTP();
		$phpmailer->Host       = SMTP_HOST;
		$phpmailer->SMTPAuth   = (bool) SMTP_USERNAME;
		$phpmailer->Port       = (int) SMTP_PORT;
		$phpmailer->Username   = (string) SMTP_USERNAME;
		$phpmailer->Password   = (string) SMTP_PASSWORD;
		$phpmailer->SMTPSecure = 'tls';

		if (is_string(SMTP_FROM) && is_email(SMTP_FROM)) {
			$phpmailer->From = SMTP_FROM;
			$phpmailer->FromName = (string) SMTP_FROM_NAME;
		}

		if (defined('SMTP_DEBUG') && SMTP_DEBUG != 0) {
			$phpmailer->SMTPDebug   = SMTP_DEBUG;
			$phpmailer->Debugoutput = function (string $str, int $level): void {
				error_log("PHPMailer debug level $level: $str");
			};
		}
	}
}
