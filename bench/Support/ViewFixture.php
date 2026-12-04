<?php declare(strict_types=1);

namespace Bench\Support;

use RecursiveDirectoryIterator;
use RecursiveIteratorIterator;
use STDW\View\Engine\PhpEngine;
use STDW\View\ViewConfig;
use STDW\View\ViewManager;

final class ViewFixture
{
    public function __construct(
        public readonly string $dir,
        public readonly ViewConfig $config,
        public readonly ViewManager $manager,
    ) { }


    public static function create(): self
    {
        $dir = sys_get_temp_dir() . '/stougeiro_view_bench_' . uniqid('', true);
        mkdir($dir, 0700, true);

        $fixture = new self(
            $dir,
            new ViewConfig([
                'storage' => $dir,
                'aliases' => ['admin' => $dir . '/admin'],
            ]),
            new ViewManager(
                new ViewConfig([
                    'storage' => $dir,
                    'aliases' => ['admin' => $dir . '/admin'],
                ]),
                new PhpEngine(),
            ),
        );

        $fixture->write('small.php', 'Hello, <?= $name ?>!');
        $fixture->write('layout.php', '<title><?= $this->yield("title", "Untitled") ?></title><?= $this->yield("content") ?>');
        $fixture->write('child.php', '<?php $this->extends("layout") ?><?php $this->block("title") ?>T<?php $this->endblock() ?><?php $this->block("content") ?>Hello, <?= $name ?>!<?php $this->endblock() ?>');
        $fixture->write('chain-1.php', '<?php $this->extends("layout") ?><?php $this->block("title") ?>T<?php $this->endblock() ?><?php $this->block("content") ?>Hello, <?= $name ?>!<?php $this->endblock() ?>');

        return $fixture;
    }

    public function write(string $relativePath, string $content): void
    {
        $file = $this->dir . '/' . $relativePath;
        $directory = dirname($file);

        if ( ! is_dir($directory)) {
            mkdir($directory, 0700, true);
        }

        file_put_contents($file, $content);
    }

    public function cleanup(): void
    {
        if ( ! is_dir($this->dir)) {
            return;
        }

        $iterator = new RecursiveIteratorIterator(
            new RecursiveDirectoryIterator($this->dir, \FilesystemIterator::SKIP_DOTS),
            RecursiveIteratorIterator::CHILD_FIRST
        );

        foreach ($iterator as $item) {
            $item->isDir() ? rmdir($item->getPathname()) : unlink($item->getPathname());
        }

        rmdir($this->dir);
    }
}
