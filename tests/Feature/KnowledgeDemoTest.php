<?php

declare(strict_types=1);

use Capell\ContentSections\Models\Section;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Models\Theme;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageInstaller;
use Capell\Frontend\Facades\Frontend;
use Capell\Frontend\Support\State\FrontendState;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\WidgetCreator;
use Capell\ThemeKnowledge\Actions\InstallKnowledgeThemeDemoAction;
use Capell\ThemeKnowledge\Actions\SeedKnowledgeDemoSectionsAction;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Capell\ThemeKnowledge\Support\Demo\KnowledgeDemoContent;
use Capell\ThemeKnowledge\Support\Demo\KnowledgeDemoGuides;
use Capell\ThemeKnowledge\Support\PageTree;
use Illuminate\Database\Eloquent\Builder;

it('leaves the settings of the theme alone when the demo is installed', function (): void {
    $theme = Theme::factory()->create(['key' => KnowledgeThemeServiceProvider::THEME_KEY, 'meta' => ['editor' => ['preset' => ['active' => 'late-edition']]]]);
    app()->bind(ThemeDemoPageInstaller::class, static fn (): object => new class
    {
        public function handle(): int
        {
            return 3;
        }
    });

    expect(InstallKnowledgeThemeDemoAction::run(new ThemeDemoInstallData([], [], 'https://example.test')))->toBe(3)
        ->and($theme->refresh()->meta)->toBe(['editor' => ['preset' => ['active' => 'late-edition']]]);
});

it('fills the shared sections of the demo once, and never replaces the words of an owner', function (): void {
    $language = Language::factory()->create();
    $other = Language::factory()->create();
    $site = Site::factory()->create();
    $steps = Widget::factory()->create(['key' => WidgetCreator::keyForSite('docs-process-steps-homepage-1', $site), 'meta' => ['component' => 'capell.widget.modern.process-steps']]);
    $steps->translations()->delete();
    $steps->translations()->create(['language_id' => $language->getKey(), 'title' => 'Our own evening']);
    $own = Widget::factory()->create(['key' => 'process-steps', 'meta' => ['component' => 'capell.widget.modern.process-steps']]);

    $demo = new ThemeDemoInstallData([$site->name], [$language->code], 'https://example.test');
    SeedKnowledgeDemoSectionsAction::run($demo);
    SeedKnowledgeDemoSectionsAction::run($demo);
    $sections = Section::query()->whereKey($steps->assets()->pluck('asset_id'));

    expect($steps->refresh()->assets()->count())->toBe(4)
        ->and((clone $sections)->pluck('site_id')->unique()->all())->toBe([$site->getKey()])
        ->and($steps->translations()->where('language_id', $other->getKey())->exists())->toBeFalse()
        ->and((clone $sections)->whereHas('translations', static fn (Builder $query): Builder => $query->where('language_id', $other->getKey()))->exists())->toBeFalse()
        ->and($steps->translations()->where('language_id', $language->getKey())->value('title'))->toBe('Our own evening')
        ->and($own->refresh()->assets()->count())->toBe(0);

    // The demo of a second site has widgets of its own, so these stay as they are.
    SeedKnowledgeDemoSectionsAction::run(new ThemeDemoInstallData([Site::factory()->create()->name], [$language->code], 'https://example.test'));

    expect((clone $sections)->pluck('site_id')->unique()->all())->toBe([$site->getKey()]);

    // A list that the owner emptied stays empty.
    $steps->assets()->delete();
    SeedKnowledgeDemoSectionsAction::run($demo);

    expect($steps->assets()->count())->toBe(0);
});

it('counts what it fills in as the demo\'s own, until somebody changes it', function (): void {
    // Catches: a second run of the demo taking its own questions for an owner's and leaving old sections in place.
    $language = Language::factory()->create();
    $site = Site::factory()->create();
    $key = WidgetCreator::keyForSite('docs-faq-section-homepage-1', $site);
    $creator = resolve(WidgetCreator::class);
    $widget = $creator->bespokeContentWidget($key, 'Questions', 'capell.widget.modern.faq-section');
    $demo = new ThemeDemoInstallData([$site->name], [$language->code], 'https://example.test');

    SeedKnowledgeDemoSectionsAction::run($demo);

    expect($widget->assets()->count())->toBe(5)
        ->and($creator->hasEditedBespokeWidget($key))->toBeFalse();

    $widget->translations()->update(['title' => 'What our own drivers ask']);
    SeedKnowledgeDemoSectionsAction::run($demo);

    expect($creator->hasEditedBespokeWidget($key))->toBeTrue();
});

it('gives every demo guide a full text, a date and a page of its own', function (): void {
    $definitions = (new KnowledgeDemoContent)->definitions('knowledge', 'Knowledge', 'https://example.test');
    $slugs = array_map(static fn (object $definition): string => '/' . $definition->slug, $definitions);

    foreach (KnowledgeDemoGuides::all() as $guide) {
        expect($guide['checked'])->toMatch('/^\d{4}-\d{2}-\d{2}$/')
            ->and($slugs)->toContain(KnowledgeDemoGuides::url($guide['surface']));
    }
});

it('links the demo only to pages that it installs', function (): void {
    $definitions = (new KnowledgeDemoContent)->definitions('knowledge', 'Knowledge', 'https://example.test');
    $slugs = array_map(static fn (object $definition): string => '/' . $definition->slug, $definitions);

    foreach ($definitions as $definition) {
        $words = json_encode([$definition->widgets, $definition->content], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);
        preg_match_all('~"(?:url|homeUrl|ctaUrl)":"(/[^"#]*)|href=\\\\?"(/[^"#\\\\]*)~', $words, $links);

        expect(array_values(array_diff(array_filter([...$links[1], ...$links[2]]), $slugs)))->toBe([]);
    }
});

it('finds the page before and the page after in the order of the page tree', function (): void {
    $tree = [
        ['label' => 'Before', 'children' => [['label' => 'Pack', 'url' => '/pack'], ['label' => 'A part', 'url' => '/pack#list']]],
        ['label' => 'On the road', 'children' => [['label' => 'Stove', 'url' => '/stove'], ['label' => 'Tank', 'url' => '/tank']]],
    ];

    expect(PageTree::neighbours($tree, '/stove'))->toBe(['previous' => ['label' => 'Pack', 'url' => '/pack'], 'next' => ['label' => 'Tank', 'url' => '/tank']])
        ->and(PageTree::neighbours($tree, '/pack')['previous'])->toBeNull()
        ->and(PageTree::neighbours($tree, '/elsewhere'))->toBe(['previous' => null, 'next' => null])
        ->and(PageTree::neighbours(null, '/pack')['next'])->toBeNull();
});

it('finds a page however deep it is, however its address is written, and under the address of a language', function (string $current, string $path): void {
    Frontend::swap((new FrontendState)->withDomain(new SiteDomain(['path' => $path])));
    $tree = [['label' => 'Vans', 'children' => [['label' => 'Mabel', 'children' => [['label' => 'Kitchen', 'url' => '/kitchen/', 'children' => [['label' => 'Stove', 'url' => '/stove/']]]]]]], ['label' => 'Home', 'url' => '/']];

    expect(PageTree::neighbours($tree, $current))->toBe(['previous' => ['label' => 'Kitchen', 'url' => '/kitchen/'], 'next' => ['label' => 'Home', 'url' => '/']])
        ->and(data_get(PageTree::nodes($tree, $current), '0.children.0.children.0.children.0.isCurrent'))->toBeTrue()
        ->and(array_column(PageTree::nodes($tree, $current), 'holdsCurrent'))->toBe([true, false]);
})->with([
    'the same address' => ['/stove/', ''],
    'without the slash' => ['/stove', '/'],
    'in a language' => ['/de/stove', '/de'],
]);
