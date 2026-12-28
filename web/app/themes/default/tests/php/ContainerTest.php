<?php

declare(strict_types=1);

use PHPUnit\Framework\TestCase;
use Theme\Attributes\Condition;
use Theme\Attributes\OnHook;
use Theme\Contracts\Registerable;
use Theme\Core\ClassDiscovery;
use Theme\Core\Container;

interface FixtureContract {}
final class FixtureService implements FixtureContract {}
final class FixtureConsumer { public function __construct(public FixtureContract $service, public string $name = 'default') {} }
final class FixtureCycleA { public function __construct(FixtureCycleB $dependency) {} }
final class FixtureCycleB { public function __construct(FixtureCycleA $dependency) {} }

#[Condition('wp_test_condition')]
#[OnHook('test_theme_lazy_registration')]
final class FixtureLazyService implements Registerable
{
	public static int $constructed = 0;
	public static int $registered = 0;
	public function __construct() { self::$constructed++; }
	public function register(): void { self::$registered++; }
}

final class ContainerTest extends TestCase
{
	public function testAutowiringSingletonsAliasesAndRebinding(): void
	{
		$container = Container::getInstance();
		$container->singleton(FixtureService::class, FixtureService::class);
		$container->bind(FixtureContract::class, FixtureService::class);
		$consumer = $container->get(FixtureConsumer::class);

		self::assertSame($container->get(FixtureService::class), $consumer->service);
		self::assertSame('default', $consumer->name);
		self::assertSame($container, $container->get(Container::class));

		$container->bind(FixtureService::class, static fn () => new FixtureService());
		self::assertNotSame($consumer->service, $container->get(FixtureService::class));
	}

	public function testCyclesFailWithAUsefulError(): void
	{
		$this->expectException(LogicException::class);
		$this->expectExceptionMessage('Circular dependency:');
		Container::getInstance()->get(FixtureCycleA::class);
	}

	public function testDiscoveryEvaluatesConditionsAndInstantiatesAtHookTime(): void
	{
		$GLOBALS['test_condition'] = false;
		ClassDiscovery::boot(FixtureLazyService::class, Container::getInstance());
		self::assertSame(0, FixtureLazyService::$constructed);
		do_action('test_theme_lazy_registration');
		self::assertSame(0, FixtureLazyService::$constructed);

		$GLOBALS['test_condition'] = true;
		do_action('test_theme_lazy_registration');
		self::assertSame(1, FixtureLazyService::$constructed);
		self::assertSame(1, FixtureLazyService::$registered);
		remove_all_actions('test_theme_lazy_registration');
	}

	public function testDiscoveryFindsConcreteRegisterableClassesInTheTheme(): void
	{
		$classes = ClassDiscovery::find(dirname(__DIR__, 2) . '/src', 'Theme');
		self::assertContains(Theme\Ajax\PostsAjax::class, $classes);
		self::assertNotContains('Theme\\Ajax\\ContactFormAjax', $classes);
		self::assertNotContains('Theme\\Admin\\Admin', $classes);
		self::assertNotContains('Theme\\Repositories\\SiteOptionsRepository', $classes);
		self::assertNotContains(Theme\Core\AbstractPostType::class, $classes);
		self::assertNotContains('Theme\\Services\\PerformanceOptimizer', $classes);
	}
}
