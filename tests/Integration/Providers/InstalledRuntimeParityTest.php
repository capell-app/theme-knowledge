<?php

declare(strict_types=1);

use Capell\Core\Actions\EnablePackageAction;
use Capell\Core\Actions\RuntimeRefresh\RefreshInstalledPackageRuntimeAction;
use Capell\Core\Facades\CapellCore;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\Tests\Support\InstalledRuntimeParity;
use Capell\Tests\Support\InstalledRuntimeState;
use Capell\Tests\Support\InstalledRuntimeTestCase;

it('matches fresh installed boot after in-process installation and repeated refresh', function (): void {
    InstalledRuntimeParity::assertPackage('theme-knowledge');
});

it('activates a preloaded theme when enabling without legacy callback replay', function (): void {
    InstalledRuntimeState::run(static function (): void {
        $app = InstalledRuntimeTestCase::boot(InstalledRuntimeParity::manifest('theme-knowledge'), false, sourceRoot: dirname(__DIR__, 3));
        $registry = $app->make(ThemeRegistry::class);
        expect($registry->has('knowledge'))->toBeFalse();

        $package = CapellCore::getPackage('capell-app/theme-knowledge');
        EnablePackageAction::run($package);
        expect($registry->has('knowledge'))->toBeTrue();
        $definition = $registry->definition('knowledge');
        RefreshInstalledPackageRuntimeAction::run($package, replayBootedCallbacks: false);
        RefreshInstalledPackageRuntimeAction::run($package, replayBootedCallbacks: false);

        expect($registry->definition('knowledge'))->toBe($definition);
    });
});
