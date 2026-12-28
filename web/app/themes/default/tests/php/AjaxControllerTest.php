<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SiteToolkit\Core\AjaxController;
use SiteToolkit\Core\AjaxException;

class FixturePrivateAjax extends AjaxController
{
	protected function action(): string { return 'test_private'; }
	protected function handle(): array { return ['ok' => true]; }
}

class FixturePublicAjax extends AjaxController
{
	protected function action(): string { return 'test_public'; }
	protected function isPublic(): bool { return true; }
	protected function handle(): array { throw new AjaxException('Invalid data', 422); }
}

final class FixtureAuthorizedPublicAjax extends FixturePublicAjax
{
	protected function isAuthorized(): bool { return true; }
}

class FixtureCapabilityAjax extends FixturePrivateAjax
{
	protected function isAuthorized(): bool { return current_user_can('edit_posts'); }
}

final class FixtureFailingAjax extends FixtureCapabilityAjax
{
	protected function handle(): array { throw new RuntimeException('sensitive exception details'); }
}

final class AjaxControllerTest extends TestCase
{
	protected function setUp(): void
	{
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST = ['nonce' => 'valid'];
		$GLOBALS['test_logged_in'] = false;
		$GLOBALS['test_capabilities'] = [];
	}

	private function response(AjaxController $controller): TestJsonResponse
	{
		try {
			$controller->dispatch();
		} catch (TestJsonResponse $response) {
			return $response;
		}

		self::fail('The AJAX controller did not send a JSON response.');
	}

	public function testEndpointsArePrivateUnlessExplicitlyPublic(): void
	{
		(new FixturePrivateAjax())->register();
		(new FixturePublicAjax())->register();
		self::assertNotFalse(has_action('wp_ajax_test_private'));
		self::assertFalse(has_action('wp_ajax_nopriv_test_private'));
		self::assertNotFalse(has_action('wp_ajax_nopriv_test_public'));
	}

	public function testMethodNonceAndDefaultDenyAreEnforced(): void
	{
		$controller = new FixturePrivateAjax();
		$_SERVER['REQUEST_METHOD'] = 'GET';
		self::assertSame(405, $this->response($controller)->status);
		$_SERVER['REQUEST_METHOD'] = 'POST';
		$_POST['nonce'] = [];
		self::assertSame(403, $this->response($controller)->status);
		$_POST['nonce'] = 'valid';
		self::assertSame(403, $this->response($controller)->status);

		$GLOBALS['test_logged_in'] = true;
		$response = $this->response($controller);
		self::assertFalse($response->success);
		self::assertSame(403, $response->status);
	}

	public function testPublicVisibilityDoesNotGrantAuthorizationByDefault(): void
	{
		self::assertSame(403, $this->response(new FixturePublicAjax())->status);

		$response = $this->response(new FixtureAuthorizedPublicAjax());
		self::assertSame(422, $response->status);
		self::assertSame('Invalid data', $response->data['message']);
	}

	public function testCapabilityGrantsAccessExplicitly(): void
	{
		$GLOBALS['test_logged_in'] = true;
		self::assertSame(403, $this->response(new FixtureCapabilityAjax())->status);

		$GLOBALS['test_capabilities']['edit_posts'] = true;
		self::assertTrue($this->response(new FixtureCapabilityAjax())->success);
	}

	public function testUnexpectedErrorsDoNotLeakDetails(): void
	{
		$GLOBALS['test_logged_in'] = true;
		$GLOBALS['test_capabilities']['edit_posts'] = true;
		$logFile = tempnam(sys_get_temp_dir(), 'site-toolkit-ajax-');
		self::assertNotFalse($logFile);
		$previousLog = ini_get('error_log');
		ini_set('error_log', $logFile);
		try {
			$response = $this->response(new FixtureFailingAjax());
			self::assertStringContainsString('RuntimeException', file_get_contents($logFile));
		} finally {
			ini_set('error_log', $previousLog ?: '');
			unlink($logFile);
		}
		self::assertSame(500, $response->status);
		self::assertStringNotContainsString('sensitive exception details', $response->data['message']);
	}
}
