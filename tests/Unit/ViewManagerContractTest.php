<?php declare(strict_types=1);

use STDW\Contract\View\AliasManagerInterface;
use STDW\Contract\View\ViewManagerInterface;
use STDW\View\ViewConfig;
use STDW\View\ViewManager;
use Tests\Support\FakeEngine;

it('implements the view manager and alias manager contracts', function () {
    $manager = new ViewManager(new ViewConfig(['storage' => '/views']), new FakeEngine());

    expect($manager)->toBeInstanceOf(ViewManagerInterface::class)
        ->and($manager)->toBeInstanceOf(AliasManagerInterface::class);
});

it('keeps the alias capability independent from the view manager contract', function () {
    expect(is_subclass_of(AliasManagerInterface::class, ViewManagerInterface::class))->toBeFalse();
});

it('lets a consumer depend on the alias capability alone', function () {
    $aliasOnly = new class implements AliasManagerInterface {
        public function alias(string $name, ?string $path = null): ?string
        {
            return $path;
        }

        public function resolveAlias(string $view): string
        {
            return '/views/' . $view . '.php';
        }
    };

    $resolve = static fn (AliasManagerInterface $aliases, string $view): string => $aliases->resolveAlias($view);

    expect($resolve($aliasOnly, 'home'))->toBe('/views/home.php');
});
