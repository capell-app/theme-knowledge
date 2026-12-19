<?php

declare(strict_types=1);

use Capell\ThemeKnowledge\Health\ThemeKnowledgeHealthCheck;
use Illuminate\Filesystem\Filesystem;
use Illuminate\Support\Str;

it('finds the committed screenshots from the monorepo checkout', function (): void {
    expect((new ThemeKnowledgeHealthCheck)->missingScreenshotFiles())->toBe([]);
});

it('finds the shipped screenshots when the package is installed under vendor', function (): void {
    $packageRoot = dirname(__DIR__, 2);
    $installed = sys_get_temp_dir() . '/capell-health-' . Str::random(8) . '/app/vendor/capell-app/theme-knowledge';
    mkdir($installed . '/src/Health', 0777, true);
    symlink($packageRoot . '/docs', $installed . '/docs');

    // Load a copy of the check from the installed location, under its own
    // namespace, so __DIR__ is the vendor path an application would have.
    $namespace = 'InstalledLayout' . Str::random(8);
    file_put_contents(
        $installed . '/src/Health/ThemeKnowledgeHealthCheck.php',
        str_replace('namespace Capell\\ThemeKnowledge\\Health;', 'namespace ' . $namespace . ';', (string) file_get_contents($packageRoot . '/src/Health/ThemeKnowledgeHealthCheck.php')),
    );
    require $installed . '/src/Health/ThemeKnowledgeHealthCheck.php';
    $class = $namespace . '\\ThemeKnowledgeHealthCheck';

    try {
        /** @var ThemeKnowledgeHealthCheck $check A namespaced copy of the same class. */
        $check = new $class;

        expect($check->missingScreenshotFiles())->toBe([]);
    } finally {
        unlink($installed . '/docs');
        (new Filesystem)->deleteDirectory(dirname($installed, 4));
    }
});
