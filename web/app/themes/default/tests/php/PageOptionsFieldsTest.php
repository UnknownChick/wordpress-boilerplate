<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SiteToolkit\Fields\Admin\PageOptionsFields;

final class PageOptionsFieldsTest extends TestCase
{
	protected function setUp(): void
	{
		$this->clearAcfState();
	}

	protected function tearDown(): void
	{
		$this->clearAcfState();
	}

	public function testSiteOptionsRequireAdministrativeCapability(): void
	{
		(new PageOptionsFields())->register();

		do_action('acf/init');

		self::assertCount(1, $GLOBALS['test_acf_options_pages']);
		self::assertSame('manage_options', $GLOBALS['test_acf_options_pages'][0]['capability']);
	}

	private function clearAcfState(): void
	{
		$GLOBALS['test_acf_options_pages'] = [];
		remove_all_actions('acf/init');
		remove_all_actions('acf/include_fields');
	}
}
