<?php

declare(strict_types=1);

use Capell\Core\ThemeStudio\Data\BrandProfileData;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Dom\HTMLDocument;
use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

require_once dirname(__DIR__, 3) . '/theme-foundation/tests/Support/CaptureTokenAssertions.php';
require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

it('pairs the dark outer canvas and reading rail with the content surface', function (): void {
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme-knowledge.css');
    $shell = captureCssDeclarations($css, '.dark .rr-shell');
    $outer = captureCssDeclarations($css, '.dark .capell-layout-main:has(> .grow > .rr-shell)');
    $preset = KnowledgeThemeServiceProvider::definition()->presets[0];
    $tokens = [...(new BrandProfileData)->merge($preset->values)->tokens(), ...captureFoundationTokens(true), ...$shell];
    $ink = captureTokenRgb($shell['--rr-ink'], $tokens);
    $paper = captureTokenRgb($shell['--rr-paper'], $tokens);
    $canvas = captureTokenRgb($outer['background'], $tokens);

    expect($canvas)->toBe($paper)
        ->and(captureContrast($ink, $canvas))->toBeGreaterThanOrEqual(4.5);
});

it('renders the whole docs rail with the same theme surface as the main column', function (): void {
    [$url] = layoutNativeThemeCreatePage('knowledge', 'Capture surfaces', 'detail');
    $response = resolve(Kernel::class)->handle(Request::create($url->full_url));
    expect($response->getStatusCode())->toBe(200);
    $html = $response->getContent();
    $document = HTMLDocument::createFromString(is_string($html) ? $html : '', LIBXML_NOERROR);

    expect($document->querySelector('#layout-container-742fc4e1f2db537f nav.rr-shell'))->not->toBeNull()
        ->and($document->querySelector('#layout-container-0d6e4079e36703eb.rr-shell'))->not->toBeNull();
});

it('renders the homepage docs tree inside the search hero instead of a separate rail', function (): void {
    [$url] = layoutNativeThemeCreatePage('knowledge', 'Capture surfaces');
    $response = resolve(Kernel::class)->handle(Request::create($url->full_url));
    expect($response->getStatusCode())->toBe(200);
    $html = $response->getContent();
    $document = HTMLDocument::createFromString(is_string($html) ? $html : '', LIBXML_NOERROR);

    expect($document->querySelector('#search-spotlight-hero nav.rr-hero-tree .rr-tree'))->not->toBeNull()
        ->and($document->querySelector('#search-spotlight-hero nav.rr-hero-tree a.rr-tree-leaf, #search-spotlight-hero nav.rr-hero-tree summary'))->not->toBeNull()
        ->and($document->querySelector('#layout-container-742fc4e1f2db537f'))->toBeNull()
        ->and($document->querySelectorAll('nav .rr-tree'))->toHaveCount(1);
});
