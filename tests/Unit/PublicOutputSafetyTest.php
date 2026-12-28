<?php

declare(strict_types=1);

use Capell\FoundationTheme\Testing\AssertsPublicThemeOutputSafety;

uses(AssertsPublicThemeOutputSafety::class);

it('keeps public Blade free of authoring or package metadata, and legacy sections free of database access', function (): void {
    $this->assertLayoutNativeThemeOutputIsSafe(__DIR__ . '/../../resources/views', 'capell-app/theme-knowledge');
});

it('keeps the @php block count within the frozen baseline and static calls whitelisted', function (): void {
    $this->assertPhpBlockPolicy(__DIR__ . '/../../resources/views', 14, ['Frontend', 'PublicUrlSanitizer', 'LayoutChromeContent', 'PageHead', 'PageTree', 'PictureLinks']);
});
