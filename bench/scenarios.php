<?php declare(strict_types=1);

use Bench\Support\ViewFixture;
use STDW\Bench\Scenario;

return [
    'view.resolve.plain' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): ViewFixture => ViewFixture::create(),
        run: static fn (ViewFixture $fixture, int $i): string => $fixture->manager->resolveAlias('home'),
        teardown: static function (ViewFixture $fixture): void { $fixture->cleanup(); },
    ),
    'view.resolve.dotted' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): ViewFixture => ViewFixture::create(),
        run: static fn (ViewFixture $fixture, int $i): string => $fixture->manager->resolveAlias('pages.about'),
        teardown: static function (ViewFixture $fixture): void { $fixture->cleanup(); },
    ),
    'view.resolve.alias' => Scenario::make(
        iterations: 10_000,
        setup: static fn (): ViewFixture => ViewFixture::create(),
        run: static fn (ViewFixture $fixture, int $i): string => $fixture->manager->resolveAlias('admin:sidebar'),
        teardown: static function (ViewFixture $fixture): void { $fixture->cleanup(); },
    ),
    'view.render.small' => Scenario::make(
        iterations: 1000,
        setup: static fn (): ViewFixture => ViewFixture::create(),
        run: static fn (ViewFixture $fixture, int $i): string => $fixture->manager->render('small', ['name' => "User{$i}"]),
        teardown: static function (ViewFixture $fixture): void { $fixture->cleanup(); },
    ),
    'view.render.shared_data' => Scenario::make(
        iterations: 1000,
        setup: static function (): ViewFixture {
            $fixture = ViewFixture::create();
            $shared = [];

            for ($i = 0; $i < 50; $i++) {
                $shared["key{$i}"] = "value{$i}";
            }

            $fixture->manager->share($shared);

            return $fixture;
        },
        run: static fn (ViewFixture $fixture, int $i): string => $fixture->manager->render('small', ['name' => "User{$i}"]),
        teardown: static function (ViewFixture $fixture): void { $fixture->cleanup(); },
    ),
    'view.render.extends_chain' => Scenario::make(
        iterations: 500,
        setup: static fn (): ViewFixture => ViewFixture::create(),
        run: static fn (ViewFixture $fixture, int $i): string => $fixture->manager->render('child', ['name' => "User{$i}"]),
        teardown: static function (ViewFixture $fixture): void { $fixture->cleanup(); },
    ),
];
