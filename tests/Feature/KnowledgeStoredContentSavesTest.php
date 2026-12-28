<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Blueprint;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\Site;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Providers\FoundationThemeServiceProvider;
use Capell\LayoutBuilder\Livewire\Filament\LayoutBuilder;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Testing\WidgetFormRules;
use Capell\Tests\Support\Concerns\CreatesAdminUser;
use Capell\ThemeKnowledge\Enums\WidgetComponentEnum;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Filament\Actions\Testing\TestAction;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\View;
use Illuminate\Support\Str;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;

/*
 * A section may hold content that is older than its fields. An owner who changes something else must be able to save
 * it, and nothing that was stored may be lost.
 */

uses(CreatesAdminUser::class);

beforeEach(function (): void {
    CapellCore::forcePackageInstalled(FoundationThemeServiceProvider::$packageName);
    CapellCore::forcePackageInstalled(KnowledgeThemeServiceProvider::$packageName);
    View::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/views');
    Lang::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/lang');
    $provider = new KnowledgeThemeServiceProvider(app());
    $provider->register();
    $provider->boot(resolve(ThemeRegistry::class));
    test()->actingAsAdmin();
});

afterEach(function (): void {
    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

/**
 * Opens a section that holds this content in the panel of the visual editor.
 *
 * @param  array<string, mixed>  $meta
 * @return array{Testable, Widget}
 */
function knowledgeOpenedSection(string $component, array $meta): array
{
    $site = Site::factory()->create();
    $widget = Widget::factory()->create([
        'key' => 'section',
        'blueprint_id' => Blueprint::factory()->create(['type' => 'widget'])->getKey(),
        'meta' => ['component' => $component, ...$meta],
    ]);
    $layout = Layout::factory()->site($site)->create(['containers' => ['main' => ['widgets' => [['widget_key' => 'section', 'occurrence' => 1]]]]]);
    $page = Page::factory()->create(['site_id' => $site->getKey(), 'layout_id' => $layout->getKey()]);
    $editor = Livewire::test(LayoutBuilder::class, ['layoutId' => $layout->getKey(), 'siteId' => $site->getKey(), 'pageId' => $page->getKey(), 'pageClass' => Page::class])
        ->call('openInspectorWidget', 'main', 0);

    return [$editor, $widget];
}

/** Whether every stored value is still in what was saved; a form may add empty fields, and give rows new keys. */
function knowledgeStillHolds(mixed $saved, mixed $stored): bool
{
    if (! is_array($stored)) {
        return $saved === $stored;
    }

    $saved = is_array($saved) ? (array_is_list($stored) ? array_values($saved) : $saved) : [];

    foreach ($stored as $key => $value) {
        if (! array_key_exists($key, $saved) || ! knowledgeStillHolds($saved[$key], $value)) {
            return false;
        }
    }

    return true;
}

/** @return array<string, array{array<string, mixed>&array{type: string}}> */
function knowledgeStoredSections(): array
{
    /** @var array<string, array<string, mixed>&array{type: string}> $stored */
    $stored = json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/sections-made-before.json'), true, flags: JSON_THROW_ON_ERROR);

    return array_map(static fn (array $section): array => [$section], $stored);
}

it('saves a section made before the redesign, and keeps every stored value', function (array $section): void {
    $component = 'capell.widget.docs.' . $section['type'];
    unset($section['type']);
    $section['keptByNobody'] = 'an older key';

    expect(WidgetComponentEnum::tryFrom($component))->not->toBeNull();

    [$editor, $widget] = knowledgeOpenedSection($component, $section);
    $editor->call('saveInspectorWidget')->assertHasNoErrors();

    expect(knowledgeStillHolds($widget->refresh()->meta, $section))->toBeTrue();
})->with(knowledgeStoredSections());

it('changes the words and links of picture links in the editor', function (): void {
    [$editor, $widget] = knowledgeOpenedSection(WidgetComponentEnum::PictureLinks->value, ['items' => [
        ['heading' => 'Before', 'links' => [['label' => 'Pack', 'url' => '/pack']]],
        ['heading' => 'After', 'picture' => 'https://example.test/van.webp', 'links' => [['label' => 'Clean', 'url' => '/clean']]],
    ]]);

    $rows = $editor->get('inspectorWidgetData.meta.items');
    $row = 'inspectorWidgetData.meta.items.' . array_key_first(is_array($rows) ? $rows : []);
    $links = $editor->get($row . '.links');

    $editor->set($row . '.heading', 'Before you go')
        ->set($row . '.links.' . array_key_first(is_array($links) ? $links : []) . '.url', '/what-to-pack')
        ->call('saveInspectorWidget')
        ->assertHasNoErrors();

    $items = array_values((array) data_get($widget->refresh()->meta, 'items'));

    expect(data_get($items, '0.heading'))->toBe('Before you go')
        ->and(data_get(array_values((array) data_get($items, '0.links')), '0.url'))->toBe('/what-to-pack')
        ->and(data_get($items, '1.picture'))->toBe('https://example.test/van.webp');
});

it('refuses an unsafe address that the owner types', function (): void {
    [$editor, $widget] = knowledgeOpenedSection(WidgetComponentEnum::PictureLinks->value, ['items' => [
        ['heading' => 'Before', 'links' => [['label' => 'Pack', 'url' => '/pack']]],
        ['heading' => 'After', 'links' => []],
    ]]);
    $rows = $editor->get('inspectorWidgetData.meta.items');
    $row = 'inspectorWidgetData.meta.items.' . array_key_first(is_array($rows) ? $rows : []);
    $links = $editor->get($row . '.links');

    $editor->set($row . '.links.' . array_key_first(is_array($links) ? $links : []) . '.url', 'javascript:alert(1)')
        ->call('saveInspectorWidget');

    expect(json_encode($widget->refresh()->meta, JSON_THROW_ON_ERROR))->not->toContain('javascript:');
});

it('keeps every reason of a stored survey when the owner adds one and moves it', function (): void {
    [$editor, $widget] = knowledgeOpenedSection(WidgetComponentEnum::FeedbackFooter->value, ['variant' => 'survey', 'reasons' => ['Out of date', ['label' => 'Hard to follow']]]);
    $list = TestAction::make('add')->schemaComponent('meta.reasons', 'inspectorWidgetForm');

    $editor->callAction($list);
    $keys = array_keys((array) $editor->get('inspectorWidgetData.meta.reasons'));

    $editor->set('inspectorWidgetData.meta.reasons.' . $keys[2] . '.label', 'Something is missing')
        ->callAction(TestAction::make('reorder')->schemaComponent('meta.reasons', 'inspectorWidgetForm')->arguments(['items' => [$keys[2], $keys[0], $keys[1]]]))
        ->callAction(TestAction::make('moveUp')->schemaComponent('meta.reasons', 'inspectorWidgetForm')->arguments(['item' => $keys[1]]))
        ->call('saveInspectorWidget')
        ->assertHasNoErrors();

    // A row with a key of its own stays the same row in the browser, wherever it is moved.
    expect(array_column((array) data_get($widget->refresh()->meta, 'reasons'), 'label'))->toBe(['Something is missing', 'Hard to follow', 'Out of date'])
        ->and(array_filter($keys, Str::isUuid(...)))->toHaveCount(3);
});

it('changes and removes the page menu and the example beside the heading of an opening', function (): void {
    [$editor, $widget] = knowledgeOpenedSection(WidgetComponentEnum::SearchSpotlightHero->value, [
        'variant' => 'full',
        'heading' => 'Find help',
        'tree' => [['label' => 'Guides', 'children' => [['label' => 'Stove', 'url' => '/stove']]]],
        'treeHeading' => 'Guides',
        'artefact' => ['label' => 'Ask the van', 'lines' => ['BATTERY', '', 'WATER']],
    ]);

    $editor->assertSet('inspectorWidgetData.meta.artefact.lines', "BATTERY\n\nWATER")
        ->set('inspectorWidgetData.meta.artefact.lines', "GAS\n  low")
        ->set('inspectorWidgetData.meta.treeHeading', 'All guides')
        ->set('inspectorWidgetData.meta.tree', [])
        ->call('saveInspectorWidget')
        ->assertHasNoErrors();

    $meta = $widget->refresh()->meta;

    expect(data_get($meta, 'artefact'))->toBe(['label' => 'Ask the van', 'lines' => ['GAS', '  low']])
        ->and(data_get($meta, 'treeHeading'))->toBe('All guides')
        ->and(data_get($meta, 'tree'))->toBe([]);
});

it('shows at most six fields of a section at first, and no name twice', function (WidgetComponentEnum $component): void {
    // Bug caught: the hero's panel was 2,400 pixels long, with two groups named Look and two named Picture.
    expect(WidgetFormRules::broken(knowledgeOpenedSection($component->value, ['heading' => 'Heading'])[0]->instance()))->toBe([]);
})->with(WidgetComponentEnum::cases());
