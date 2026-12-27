<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use SiteToolkit\DTO\ContactFormDTO;
use SiteToolkit\DTO\SiteOptionsDTO;
use Theme\DTO\PostListQuery;

final class DtoTest extends TestCase
{
	public function testPublicPostQueryOnlyAcceptsBoundedParameters(): void
	{
		$query = PostListQuery::fromRequest([
			'page' => '999999', 'per_page' => '999', 'category' => '4',
			'search' => "<b>L\\'actualité</b>", 'post_status' => 'private',
		]);

		self::assertSame(1000, $query->page);
		self::assertSame(20, $query->perPage);
		self::assertSame(4, $query->category);
		self::assertSame("L'actualité", $query->search);
		self::assertObjectNotHasProperty('post_status', $query);
	}

	public function testMalformedPostQueryValuesAreSafe(): void
	{
		$query = PostListQuery::fromRequest(['page' => [], 'per_page' => '-1', 'category' => [], 'search' => []]);
		self::assertSame(1, $query->page);
		self::assertSame(6, $query->perPage);
		self::assertSame(0, $query->category);
		self::assertSame('', $query->search);
		self::assertSame(100, mb_strlen((new PostListQuery(search: str_repeat('é', 200)))->search));
	}

	public function testContactRequestUnslashesAndRejectsMalformedInputs(): void
	{
		$valid = ContactFormDTO::fromRequest([
			'name' => "O\\'Neil", 'email' => 'test@example.com', 'phone' => '', 'message' => 'Bonjour',
		]);
		self::assertTrue($valid->isValid());
		self::assertSame("O'Neil", $valid->name);

		$invalid = ContactFormDTO::fromRequest(['name' => [], 'email' => [], 'message' => [], 'website' => []]);
		self::assertArrayHasKey('honeypot', $invalid->validate());
		self::assertFalse(ContactFormDTO::fromRequest([
			'name' => 'Alice', 'email' => 'alice@example.com', 'message' => str_repeat('é', 5001),
		])->isValid());
	}

	public function testAcfRecipientRowsAreValidatedAndDeduplicated(): void
	{
		$options = SiteOptionsDTO::fromFields(['email_receivers' => [
			['email' => 'one@example.com'], ['email' => 'invalid'],
			['email' => 'one@example.com'], ['email' => 'two@example.com'], [],
		]]);

		self::assertSame(['one@example.com', 'two@example.com'], $options->emailReceivers);
	}
}
