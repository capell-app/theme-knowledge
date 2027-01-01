<?php

declare(strict_types=1);

use Capell\Core\Enums\VendorAssetEnum;
use Capell\Core\Facades\CapellCore;
use Capell\Core\ThemeStudio\Actions\ResolveBrandProfileAction;
use Capell\Core\ThemeStudio\Assets\ThemeTokenRenderer;
use Capell\Core\ThemeStudio\Data\BrandProfileData;
use Capell\Core\ThemeStudio\Data\ThemeOverrideData;
use Capell\Core\ThemeStudio\Data\ThemePresetData;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Capell\ThemeKnowledge\Support\Demo\KnowledgeDemoContent;

require_once dirname(__DIR__, 3) . '/theme-foundation/tests/Support/CaptureTokenAssertions.php';

it('defines the docs theme contract', function (): void {
    $definition = KnowledgeThemeServiceProvider::definition();

    expect($definition->package)->toBe('capell-app/theme-knowledge')
        ->and($definition->key)->toBe(KnowledgeThemeServiceProvider::THEME_KEY)
        ->and($definition->name)->toBe('Knowledge')
        ->and($definition->includedSections)->toContain('contact-split')
        ->and($definition->extends)->toBe('default')
        ->and($definition->runtime->value)->toBe('blade')
        ->and($definition->assets)->toBe(['css' => 'vendor/capell/themes/knowledge.css'])
        ->and($definition->presets)->toHaveCount(2);

    $presetKeys = array_map(static fn (ThemePresetData $preset): string => $preset->key, $definition->presets);

    expect($presetKeys)->toBe(['knowledge', 'late-edition']);
});

// Outcome: a visitor in the dark reads pale words on dark paper, with a contrast of at least 7 to 1.
it('keeps the late edition preset readable and backed by a real dark palette', function (): void {
    $definition = KnowledgeThemeServiceProvider::definition();
    $darkPreset = $definition->presets[1];
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme-knowledge.css');
    $profile = (new BrandProfileData)->merge($darkPreset->values);
    $contrastIssues = (new ThemeTokenRenderer)->contrastIssues($profile);
    $shell = captureCssDeclarations($css, '.dark .rr-shell');
    $tokens = [...$profile->tokens(), ...$shell];
    $paper = captureTokenRgb($shell['--rr-paper'], $tokens);

    expect($contrastIssues)
        ->toBe([])
        ->and(captureContrast([255, 255, 255], $paper))->toBeGreaterThanOrEqual(10)
        ->and(captureContrast(captureTokenRgb($shell['--rr-ink'], $tokens), $paper))->toBeGreaterThanOrEqual(7);
});

it('uses the shared contact split with an honest optional form path', function (): void {
    CapellCore::clearPackages();

    $contact = collect((new KnowledgeDemoContent)->definitions('knowledge', 'Knowledge', 'https://example.test'))
        ->firstWhere('surface', 'contact');
    $contactSplit = collect($contact?->sections())->firstWhere('type', 'contact-split');

    expect($contact)->toBeInstanceOf(ThemeDemoPageDefinition::class)
        ->and($contact?->bespokeWidgetComponentKeys())->toContain(FoundationSectionWidgetComponentEnum::ContactSplit->value)
        ->and(array_column((array) data_get($contact?->containers, 'main.widgets'), 'widget_key'))->toContain('docs-contact-split-contact-1')
        ->and(data_get($contact?->containers, 'main.widgets.1.widget_key'))->toBe('page-content')
        ->and(data_get($contactSplit, 'form_handle'))->toBeNull()
        ->and(data_get($contactSplit, 'fields'))->toHaveCount(4)
        ->and(data_get($contactSplit, 'address_lines'))->toContain('Wayside Vans', 'Oban')
        ->and(data_get($contactSplit, 'opening_rows'))->toHaveCount(2)
        ->and(data_get($contactSplit, 'answer_time'))->toBe('Within one working day.');

    $formBuilderPath = realpath(__DIR__ . '/../../../form-builder');
    throw_unless(is_string($formBuilderPath), RuntimeException::class, 'Expected the Form Builder package path.');

    CapellCore::registerPackage('capell-app/form-builder', path: $formBuilderPath);

    $installedContact = collect((new KnowledgeDemoContent)->definitions('knowledge', 'Knowledge', 'https://example.test'))
        ->firstWhere('surface', 'contact');

    expect(data_get(collect($installedContact?->sections())->firstWhere('type', 'contact-split'), 'form_handle'))
        ->toBe('knowledge-enquiry');

    CapellCore::clearPackages();
});

it('registers docs as definition-only with no legacy renderer', function (): void {
    CapellCore::clearPackages();
    CapellCore::forcePackageInstalled('capell-app/theme-foundation');
    CapellCore::forcePackageInstalled(KnowledgeThemeServiceProvider::$packageName);

    $registry = resolve(ThemeRegistry::class);
    $provider = new KnowledgeThemeServiceProvider(app());
    $provider->register();
    $provider->boot($registry);

    $themeCssImport = collect(CapellCore::getVendorAssetsForType(VendorAssetEnum::TailwindImport))
        ->firstWhere('packageName', KnowledgeThemeServiceProvider::$packageName);

    expect($registry->has(KnowledgeThemeServiceProvider::THEME_KEY))->toBeTrue()
        ->and($themeCssImport?->condition)->toBe('theme-css:knowledge');

    CapellCore::clearPackages();
});

it('exposes the docs-navigation identity control to Theme Studio', function (): void {
    $definition = KnowledgeThemeServiceProvider::definition();
    $groups = $definition->frontendEditorGroups();
    $tokens = $definition->frontendEditorTokens();

    expect($groups['identity'] ?? null)->toBe(['docsNavigation'])
        ->and($tokens['docsNavigation']['options'] ?? null)->toBe(['plain', 'guided', 'condensed']);

    foreach ($definition->presets as $preset) {
        expect($preset->values['docsNavigation'] ?? null)->toBe('plain');
    }

    foreach ($tokens['docsNavigation']['options'] as $option) {
        $brand = ResolveBrandProfileAction::run(new BrandProfileData, $definition, new ThemeOverrideData(
            themeKey: $definition->key,
            presetKey: $definition->presets[0]->key,
            values: ['docsNavigation' => $option],
        ));
        expect($brand->tokens()['--theme-docs-navigation'] ?? null)->toBe($option)
            ->and((new ThemeTokenRenderer)->css($brand))->toMatch('/--theme-docs-navigation\\s*:\\s*' . preg_quote($option, '/') . '\\s*;/');
    }

    $invalid = ResolveBrandProfileAction::run(new BrandProfileData, $definition, new ThemeOverrideData(
        themeKey: $definition->key,
        values: ['docsNavigation' => 'invalid; color: red'],
    ));
    expect($invalid->tokens())->not->toHaveKey('--theme-docs-navigation');
});
