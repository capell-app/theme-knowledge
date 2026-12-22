<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Support\Renderables\RenderableRegistry;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\LayoutBuilder\Actions\ResolveWidgetPickerPreviewAction;
use Capell\LayoutBuilder\Data\WidgetPickerPreviewData;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\TypeCreator;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Illuminate\Support\Facades\Lang;

function knowledgePickerBoot(): void
{
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    CapellCore::forcePackageInstalled(KnowledgeThemeServiceProvider::$packageName);
    Lang::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/lang');

    $provider = new KnowledgeThemeServiceProvider(app());
    $provider->register();
    $provider->boot(resolve(ThemeRegistry::class));
}

function knowledgePickerDone(): void
{
    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
}

function knowledgePickerCard(string $component, string $storedName): WidgetPickerPreviewData
{
    $widget = new Widget(['key' => 'picker-check', 'name' => $storedName, 'component' => $component, 'status' => true]);
    $widget->setRelation('image', null);
    $widget->setRelation('blueprint', resolve(TypeCreator::class)->defaultWidgetType());

    return ResolveWidgetPickerPreviewAction::run($widget);
}

it('gives every Knowledge widget a plain name and description in the Add widget picker', function (): void {
    knowledgePickerBoot();
    $components = array_keys(resolve(RenderableRegistry::class)->allForType('layout-widget'));
    $components = array_values(array_filter($components, static fn (string $key): bool => str_starts_with($key, 'capell.widget.docs.')));

    $generic = __('capell-layout-builder::type.default_widget_description');

    expect($components)->not->toBeEmpty();

    foreach ($components as $component) {
        // Named as the demo content names it, e.g. "Knowledge Hero (home)".
        $card = knowledgePickerCard($component, 'Knowledge Some-section (home)');

        // Bug caught: Knowledge widgets showed the shared fallback text and an internal "Knowledge X (surface)" name.
        expect($card->description)->not->toBe('')
            ->and($card->description)->not->toBe($generic)
            ->and($card->description)->not->toContain('general-purpose')
            ->and($card->name)->not->toStartWith('Knowledge ')
            ->and($card->name)->toContain('(Home)');
    }

    knowledgePickerDone();
});

it('keeps the name an editor gave a Knowledge widget', function (): void {
    knowledgePickerBoot();
    $component = collect(resolve(RenderableRegistry::class)->allForType('layout-widget'))
        ->keys()
        ->first(static fn (string $key): bool => str_starts_with($key, 'capell.widget.docs.'), '');

    expect(knowledgePickerCard($component, 'Spring banner')->name)->toBe('Spring banner');

    knowledgePickerDone();
});
