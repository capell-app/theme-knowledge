<?php

declare(strict_types=1);

use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Layout;
use Capell\Core\Models\Page;
use Capell\Core\Models\PageUrl;
use Capell\Core\Models\SiteDomain;
use Capell\Core\Models\Theme;
use Capell\Core\Support\Renderables\RenderableRegistry;
use Capell\Core\Support\Themes\ThemeChromeRegistry;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\DiscoveryFoundation\Data\PublicUrlRegistryEntryData;
use Capell\DiscoveryFoundation\Enums\PublicUrlContentType;
use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageInstaller;
use Capell\Frontend\Events\FrontendRenderPreparing;
use Capell\Frontend\Support\Render\PublicViewQueryGuard;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\WidgetCreator;
use Capell\LayoutBuilder\Support\LayoutAreas\LayoutAreaRegistry;
use Capell\Search\Contracts\Search;
use Capell\Search\Drivers\SiteDiscoverySearch;
use Capell\Search\Settings\SearchSettings;
use Capell\ThemeKnowledge\Enums\WidgetComponentEnum;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Capell\ThemeKnowledge\Support\Demo\KnowledgeDemoContent;
use Capell\ThemeKnowledge\Tests\Fixtures\KnowledgeBaseAvailabilityStub;
use Dom\HTMLDocument;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Foundation\Vite;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Lang;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\View;

use function Pest\Laravel\get;

/*
|--------------------------------------------------------------------------
| Knowledge bespoke widgets, docs-sidebar area, header/footer chrome seam
|--------------------------------------------------------------------------
|
| Mirrors PlatformBespokeWidgetsTest's structure for the layout-native
| pattern, extended with a docs-sidebar Layout Builder area assertion (Wave
| 6, §E) this theme introduces.
|
*/

function bootKnowledgeThemeForBespokeWidgetTests(): void
{
    CapellCore::forcePackageInstalled('capell-app/theme-foundation');
    CapellCore::forcePackageInstalled(KnowledgeThemeServiceProvider::$packageName);

    View::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/views');
    Lang::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/lang');

    $registry = resolve(ThemeRegistry::class);
    $provider = new KnowledgeThemeServiceProvider(app());
    $provider->register();
    $provider->boot($registry);
}

it('registers the brand-new docs-sidebar layout area scoped to docs only', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    $areaRegistry = resolve(LayoutAreaRegistry::class);

    expect($areaRegistry->options(KnowledgeThemeServiceProvider::THEME_KEY))
        ->toHaveKey(KnowledgeThemeServiceProvider::DOCS_SIDEBAR_AREA);

    // Not a global area: another theme's own area options must not see it.
    expect($areaRegistry->options('platform'))
        ->not->toHaveKey(KnowledgeThemeServiceProvider::DOCS_SIDEBAR_AREA);

    CapellCore::clearPackages();
});

it('sets header_file and footer_file defaults on a seeded Knowledge Theme via KnowledgeThemeInterceptor', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Chrome Test'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.chrome-test.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );

    $theme = Theme::query()->where('key', KnowledgeThemeServiceProvider::THEME_KEY)->firstOrFail();

    expect($theme->meta['header_file'] ?? null)->toBe('capell-theme-knowledge::header.index')
        ->and($theme->meta['footer_file'] ?? null)->toBe('capell-theme-knowledge::footer');

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('renders real header and footer chrome on the seeded homepage through the header_file/footer_file seam', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Chrome Render Test'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.chrome-render-test.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );

    $homepage = Page::query()
        ->where('meta->theme_demo->theme_key', KnowledgeThemeServiceProvider::THEME_KEY)
        ->where('meta->theme_demo->surface', 'homepage')
        ->firstOrFail();

    $homepage->loadMissing(['pageUrl.siteDomain', 'translations']);

    $pageUrl = $homepage->pageUrl;

    throw_unless($pageUrl instanceof PageUrl, RuntimeException::class, 'Expected the seeded homepage to have a PageUrl.');

    $response = get($pageUrl->full_url);

    $response->assertOk();

    $html = $response->getContent();

    expect($html)->toBeString();

    expect($html)
        ->toContain('<header')
        ->toContain('<nav')
        ->toContain('<footer')
        ->toContain('id="main-content"')
        ->toContain('Wayside Vans')
        ->toContain('href="/theme-knowledge"')
        ->toContain('Van guides')
        ->toContain('Find my booking')
        ->toContain('Your trip')
        ->toContain('Help')
        ->toContain('Contact')
        ->not->toContain('href="/"')
        ->not->toContain('capell-app/theme-knowledge')
        ->not->toContain('authoring');

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('renders each bespoke widget view with real seeded copy and expected content fragments', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    $searchWidget = resolve(WidgetCreator::class)->bespokeContentWidget(
        key: 'docs-search-spotlight-hero-render-test-1',
        name: 'Search hero render test',
        component: WidgetComponentEnum::SearchSpotlightHero->value,
        meta: [
            'variant' => 'full',
            'heading' => 'Find what you need, fast',
            'summary' => 'Search the whole library.',
            'quickLinks' => [['tag' => 'Guide', 'label' => 'Getting started', 'url' => '#getting-started']],
        ],
    );

    $treeWidget = resolve(WidgetCreator::class)->bespokeContentWidget(
        key: 'docs-doc-tree-sidebar-render-test-1',
        name: 'Doc tree render test',
        component: WidgetComponentEnum::DocTreeSidebar->value,
        meta: [
            'variant' => 'nested',
            'heading' => 'Documentation',
            'tree' => [['label' => 'Getting started', 'url' => '#getting-started']],
        ],
    );

    $admonitionWidget = resolve(WidgetCreator::class)->bespokeContentWidget(
        key: 'docs-callout-admonition-system-render-test-1',
        name: 'Admonitions render test',
        component: WidgetComponentEnum::CalloutAdmonitionSystem->value,
        meta: [
            'variant' => 'block',
            'admonitions' => [['kind' => 'tip', 'body' => 'Search accepts partial matches.']],
        ],
    );

    $searchHtml = view('capell-theme-knowledge::widget.search-spotlight-hero', ['widget' => $searchWidget])->render();
    $treeHtml = view('capell-theme-knowledge::widget.doc-tree-sidebar', ['widget' => $treeWidget])->render();
    $admonitionHtml = view('capell-theme-knowledge::widget.callout-admonition-system', ['widget' => $admonitionWidget])->render();

    expect($searchHtml)
        ->toContain('Find what you need, fast')
        ->toContain('Getting started')
        ->toMatch('~<h1\s*>~')
        ->not->toMatch('~<h2\s*>~')
        ->not->toContain('capell-app/theme-knowledge');

    expect($treeHtml)
        ->toContain('Getting started')
        ->not->toContain('capell-app/theme-knowledge');

    expect($admonitionHtml)
        ->toContain('Search accepts partial matches.')
        ->not->toContain('capell-app/theme-knowledge');

    CapellCore::clearPackages();
});

it('draws search and feedback only when a package answers them', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    $searchWidget = resolve(WidgetCreator::class)->bespokeContentWidget(
        key: 'docs-search-integration-state-test-1',
        name: 'Search integration state test',
        component: WidgetComponentEnum::SearchSpotlightHero->value,
        meta: [
            'variant' => 'compact',
            'heading' => 'Search the docs',
            'quickLinks' => [['tag' => 'Guide', 'label' => 'Getting started', 'url' => '#getting-started']],
        ],
    );

    $feedbackWidget = resolve(WidgetCreator::class)->bespokeContentWidget(
        key: 'docs-feedback-integration-state-test-1',
        name: 'Feedback integration state test',
        component: WidgetComponentEnum::FeedbackFooter->value,
        meta: [
            'variant' => 'survey',
            'heading' => 'Was this page helpful?',
            'knowledge_base_collection' => 'guides',
            'knowledge_base_article' => 'configuring-webhooks',
            'reasons' => [['label' => 'Missing an example']],
        ],
    );

    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(false));

    $unavailableSearchHtml = view('capell-theme-knowledge::widget.search-spotlight-hero', ['widget' => $searchWidget])->render();
    $unavailableFeedbackHtml = view('capell-theme-knowledge::widget.feedback-footer', ['widget' => $feedbackWidget])->render();

    expect($unavailableSearchHtml)
        ->toContain('href="#getting-started"')
        ->not->toContain('unavailable')
        ->not->toContain('<form')
        ->not->toContain('<kbd');

    expect(trim($unavailableFeedbackHtml))->toBe('');

    if (! Route::has('capell-frontend.search')) {
        Route::get('/theme-knowledge-search-live', static fn (): string => 'search')
            ->name('capell-frontend.search');
    }

    if (! Route::has('capell-knowledge-base.article.feedback')) {
        Route::post('/theme-knowledge-feedback-live/{collectionSlug}/{articleSlug}', static fn (): string => 'feedback')
            ->name('capell-knowledge-base.article.feedback');
    }

    Route::getRoutes()->refreshNameLookups();

    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(false, true));
    $searchOnlyHtml = view('capell-theme-knowledge::widget.search-spotlight-hero', ['widget' => $searchWidget])->render();
    $searchOnlyFeedback = view('capell-theme-knowledge::widget.feedback-footer', ['widget' => $feedbackWidget])->render();
    expect($searchOnlyHtml)->toContain('<form', 'action="' . route('capell-frontend.search') . '"')
        ->and(trim($searchOnlyFeedback))->toBe('');

    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(true, false));
    $knowledgeOnlyHtml = view('capell-theme-knowledge::widget.search-spotlight-hero', ['widget' => $searchWidget])->render();
    $knowledgeOnlyFeedback = view('capell-theme-knowledge::widget.feedback-footer', ['widget' => $feedbackWidget])->render();
    expect($knowledgeOnlyHtml)->toContain('href="#getting-started"')->not->toContain('<form')
        ->and($knowledgeOnlyFeedback)->toContain('<form', 'name="helpful"');

    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(true));

    $liveSearchHtml = view('capell-theme-knowledge::widget.search-spotlight-hero', ['widget' => $searchWidget])->render();
    $liveFeedbackHtml = view('capell-theme-knowledge::widget.feedback-footer', ['widget' => $feedbackWidget])->render();

    expect($liveSearchHtml)
        ->toContain('<form')
        ->toContain('role="search"')
        ->toContain('type="submit"')
        ->toContain('Search the guides')
        ->not->toContain('<kbd');

    expect($liveFeedbackHtml)
        ->toContain('<form')
        ->toContain('name="helpful"')
        ->toContain('name="comment"')
        ->toContain('Missing an example')
        ->not->toContain('name="_token"');

    CapellCore::clearPackages();
});

it('throws a clear error naming the missing key when a widget references an unregistered bespoke component', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    $registry = resolve(RenderableRegistry::class);

    expect($registry->get('layout-widget', WidgetComponentEnum::DocTreeSidebar->value)->blade)
        ->toBe('capell-theme-knowledge::widget.doc-tree-sidebar');

    expect(fn () => $registry->get('layout-widget', 'capell.widget.docs.does-not-exist'))
        ->toThrow(InvalidArgumentException::class, 'Renderable [capell.widget.docs.does-not-exist] of type [layout-widget] is not registered.');

    CapellCore::clearPackages();
});

it('seeds real Layout containers and a page-content Widget through ThemeDemoPageInstaller', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Definition Test'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.definition-test.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );

    $homepage = Page::query()
        ->where('meta->theme_demo->theme_key', KnowledgeThemeServiceProvider::THEME_KEY)
        ->where('meta->theme_demo->surface', 'homepage')
        ->firstOrFail();
    $site = $homepage->site()->firstOrFail();

    $layout = $homepage->layout;

    throw_unless($layout instanceof Layout, RuntimeException::class, 'Expected the seeded homepage to have a Layout.');

    $containers = $layout->containers;
    throw_unless(is_array($containers), RuntimeException::class, 'Expected the seeded Layout to carry a containers array.');

    $mainWidgets = data_get($containers, 'main.widgets', []);
    throw_unless(is_array($mainWidgets), RuntimeException::class, 'Expected the main container to carry a widgets array.');

    $mainWidgetKeys = array_column($mainWidgets, 'widget_key');
    expect(data_get($containers, 'header.meta.navigation.homeUrl'))->toBe('/theme-knowledge')
        ->and(data_get($containers, 'header.widgets'))->toBe([])
        ->and(data_get($containers, 'main.meta.html_class'))->toBe('rr-shell')
        ->and(data_get($containers, 'footer.meta.footer.columns'))->toHaveCount(3)
        ->and(data_get($containers, 'footer.widgets'))->toBe([])
        ->and($mainWidgetKeys)->toContain('page-content')
        ->toContain(WidgetCreator::keyForSite('docs-search-spotlight-hero-homepage-1', $site))
        ->toContain(WidgetCreator::keyForSite('docs-picture-links-homepage-1', $site))
        ->toContain(WidgetCreator::keyForSite('docs-callout-admonition-system-homepage-1', $site))
        ->toContain(WidgetCreator::keyForSite('docs-process-steps-homepage-1', $site))
        ->not->toContain(WidgetCreator::keyForSite('docs-doc-tree-sidebar-homepage-1', $site))
        ->and(array_key_exists(KnowledgeThemeServiceProvider::DOCS_SIDEBAR_AREA, $containers))->toBeFalse();

    $searchWidget = Widget::query()->where('key', WidgetCreator::keyForSite('docs-search-spotlight-hero-homepage-1', $site))->firstOrFail();
    $tocWidget = Widget::query()->where('key', WidgetCreator::keyForSite('docs-in-article-toc-scroll-spy-detail-1', $site))->firstOrFail();
    $tocItems = $tocWidget->meta['items'] ?? null;

    throw_unless(is_array($tocItems), RuntimeException::class, 'Knowledge demo table-of-contents items must be an array.');

    $heroHtml = view('capell-theme-knowledge::widget.search-spotlight-hero', ['widget' => $searchWidget])->render();

    expect($heroHtml)->toContain('Campervan help, sorted by where you are in the trip')
        ->and(substr_count($heroHtml, '<h1'))->toBe(1)
        ->and($searchWidget->component)->toBe('capell.widget.docs.search-spotlight-hero');

    // Every heading in the list is on the page it stands on.
    $guide = Page::query()->where('meta->theme_demo->surface', 'detail')->firstOrFail()->loadMissing('pageUrl.siteDomain');
    $html = (string) get((string) $guide->pageUrl?->full_url)->assertOk()->getContent();

    foreach (array_column($tocItems, 'anchor') as $anchor) {
        expect($html)->toContain('id="' . $anchor . '"')->toContain('href="#' . $anchor . '"');
    }

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('creates a bespoke content widget through WidgetCreator with caller-supplied key, component, and meta', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();

    $widget = resolve(WidgetCreator::class)->bespokeContentWidget(
        key: 'docs-version-changelog-surfaces-standalone-test-1',
        name: 'Standalone changelog test',
        component: WidgetComponentEnum::VersionChangelogSurfaces->value,
        meta: ['heading' => 'Test heading', 'entries' => []],
    );

    expect($widget)->toBeInstanceOf(Widget::class)
        ->and($widget->key)->toBe('docs-version-changelog-surfaces-standalone-test-1')
        ->and($widget->component)->toBe(WidgetComponentEnum::VersionChangelogSurfaces->value)
        ->and($widget->meta['heading'] ?? null)->toBe('Test heading');

    CapellCore::clearPackages();
});

it('renders a focused action linked to the real guide and directory on the seeded booking route', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();
    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Get Started Test'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.get-started-test.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );
    $page = Page::query()
        ->where('meta->theme_demo->theme_key', KnowledgeThemeServiceProvider::THEME_KEY)
        ->where('meta->theme_demo->surface', 'cta')
        ->sole();
    $page->loadMissing('pageUrl.siteDomain');

    $pageUrl = $page->pageUrl;
    throw_unless($pageUrl instanceof PageUrl, RuntimeException::class);
    $response = get($pageUrl->full_url)->assertOk();
    $html = $response->getContent();
    $document = HTMLDocument::createFromString(is_string($html) ? $html : '', LIBXML_NOERROR);
    $cta = $document->querySelector('#layout-container-0d6e4079e36703eb .theme-cta');

    expect($cta)->not->toBeNull()
        ->and(trim($document->querySelector('h1')->textContent ?? ''))->toBe('Find my booking')
        ->and($cta?->querySelector('h2')?->textContent)->toContain('Want to change something?')
        ->and(trim($cta?->querySelector('a[href="/theme-knowledge-change-dates"]')->textContent ?? ''))->toBe('Change or cancel your dates')
        ->and(trim($cta?->querySelector('a[href="/theme-knowledge-directory"]')->textContent ?? ''))->toBe('Browse all guides');

    get('https://docs.get-started-test.test/theme-knowledge-detail')->assertOk()->assertSee('Ask the van by text message');
    get('https://docs.get-started-test.test/theme-knowledge-directory')->assertOk()->assertSee('Every guide we have written');

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('serves distinct pages of a listing through real GET navigation on the seeded Knowledge route', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();
    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Directory Pagination Test'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.directory-test.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );
    $firstResponse = get('https://docs.directory-test.test/theme-knowledge-search')->assertOk();
    $secondResponse = get('https://docs.directory-test.test/theme-knowledge-search?page=2')->assertOk();
    $first = HTMLDocument::createFromString((string) $firstResponse->getContent(), LIBXML_NOERROR);
    $second = HTMLDocument::createFromString((string) $secondResponse->getContent(), LIBXML_NOERROR);
    $urls = static function (HTMLDocument $document): array {
        $urls = [];
        foreach ($document->querySelectorAll('.theme-content-listing a.group') as $link) {
            $urls[] = $link->getAttribute('href');
        }

        return $urls;
    };
    $firstItems = $urls($first);
    $secondItems = $urls($second);

    expect($firstItems)->toHaveCount(6)
        ->and($secondItems)->toHaveCount(6)
        ->and(array_intersect($firstItems, $secondItems))->toBe([])
        ->and($first->querySelector('.theme-content-listing nav a[rel="next"]')?->getAttribute('href'))
        ->toBe('https://docs.directory-test.test/theme-knowledge-search?page=2')
        ->and($second->querySelector('.theme-content-listing nav a[aria-current="page"]')?->textContent)->toBe('2')
        ->and($firstResponse->getContent())->not->toContain('wire:click')->not->toContain('create_redirect=')->not->toContain('preview=');

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('submits the public Knowledge search hero to Search without Knowledge Base and finds matching content', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();
    $chrome = resolve(ThemeChromeRegistry::class);
    $chrome->registerHeader('capell-theme-knowledge::header.index', 'Knowledge');
    $chrome->registerFooter('capell-theme-knowledge::footer', 'Knowledge');
    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(false, true));
    config()->set('capell-search.enabled', true);
    config()->set('capell-search.show_header_search', false);
    config()->set('capell-search.filters.enabled', false);

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Independent Search'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.independent-search.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );
    $homepage = Page::query()
        ->where('meta->theme_demo->theme_key', KnowledgeThemeServiceProvider::THEME_KEY)
        ->where('meta->theme_demo->surface', 'homepage')
        ->firstOrFail();
    $homepage->loadMissing(['pageUrl.siteDomain', 'translations']);
    $pageUrl = $homepage->pageUrl;
    throw_unless($pageUrl instanceof PageUrl, RuntimeException::class);
    $domain = $pageUrl->siteDomain;
    throw_unless($domain instanceof SiteDomain, RuntimeException::class);
    $matchingUrl = 'https://docs.independent-search.test/sprocket-reference';
    app()->instance(Search::class, new SiteDiscoverySearch(new Collection([
        new PublicUrlRegistryEntryData(
            canonicalUrl: $matchingUrl,
            sourcePackage: 'capell-app/core',
            siteKey: $domain->site_id,
            languageKey: (int) $domain->language_id,
            siteId: $domain->site_id,
            languageId: $domain->language_id,
            languageCode: 'en',
            title: 'Sprocket reference',
            contentType: PublicUrlContentType::Page,
        ),
    ])));

    $response = get($pageUrl->full_url)->assertOk();
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);
    $form = $document->querySelector('form[role="search"]');
    expect($form)->not->toBeNull()
        ->and($form?->getAttribute('method'))->toBe('get')
        ->and($form?->querySelector('input[name="q"]'))->not->toBeNull();
    $action = $form?->getAttribute('action');
    throw_unless(is_string($action), RuntimeException::class);
    expect($action)->toBe(route('capell-frontend.search'));

    // Submit the rendered action through the real Search route and driver.
    $this->withHeader('DNT', '1')->get($action . '?q=sprocket')
        ->assertOk()
        ->assertSee('href="' . $matchingUrl . '"', false);

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});

it('opens the start page without asking the database while it is drawn, whatever Search is', function (string $search, bool $hasSearchBox): void {
    bootKnowledgeThemeForBespokeWidgetTests();
    $chrome = resolve(ThemeChromeRegistry::class);
    $chrome->registerHeader('capell-theme-knowledge::header.index', 'Knowledge');
    $chrome->registerFooter('capell-theme-knowledge::footer', 'Knowledge');
    $this->registerAndMigrateSettings(['2026_05_10_190869_01_add_search_settings'], dirname(__DIR__, 3) . '/search/database/settings');
    $settings = resolve(SearchSettings::class);
    $settings->enabled = $search !== 'off';
    $settings->save();

    ThemeDemoPageInstaller::run(
        data: new ThemeDemoInstallData(
            siteNames: ['Knowledge Start Page'],
            languageCodes: ['en'],
            baseUrl: 'https://docs.start-page.test',
        ),
        themeKey: KnowledgeThemeServiceProvider::THEME_KEY,
        themeName: 'Knowledge',
        contentProvider: new KnowledgeDemoContent,
    );
    $homepage = Page::query()
        ->where('meta->theme_demo->theme_key', KnowledgeThemeServiceProvider::THEME_KEY)
        ->where('meta->theme_demo->surface', 'homepage')
        ->firstOrFail();
    $homepage->loadMissing('pageUrl.siteDomain');
    $pageUrl = $homepage->pageUrl;
    throw_unless($pageUrl instanceof PageUrl, RuntimeException::class);

    if ($search === 'on disk, not installed') {
        CapellCore::forcePackageInstalled('capell-app/search', false);
        // A package that is not installed starts nothing, so nothing of Search is loaded ahead and its header is not there.
        Event::listen(FrontendRenderPreparing::class, static function (FrontendRenderPreparing $event): void {
            $event->context->setFrontendData('search.enabled', null);
            $event->context->setFrontendData('search.header.enabled', false);
            $event->context->setFrontendData('search.header.visible', false);
        });
    }

    app()->forgetScopedInstances();
    $whileDrawing = [];
    DB::listen(static function (QueryExecuted $query) use (&$whileDrawing): void {
        if (resolve(PublicViewQueryGuard::class)->isActive()) {
            $whileDrawing[] = $query->sql;
        }
    });

    $response = get($pageUrl->full_url)->assertOk();
    $document = HTMLDocument::createFromString((string) $response->getContent(), LIBXML_NOERROR);

    expect($whileDrawing)->toBe([])
        ->and($document->querySelector('#search-spotlight-hero h1')?->textContent)->not->toBeEmpty()
        ->and($document->querySelector('#search-spotlight-hero form[role="search"]') !== null)->toBe($hasSearchBox);

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
})->with([
    'Search on' => ['on', true],
    'Search off' => ['off', false],
    'Search on disk, not installed' => ['on disk, not installed', false],
]);

it('adds the active CSP nonce to the API copy interaction', function (): void {
    bootKnowledgeThemeForBespokeWidgetTests();
    resolve(Vite::class)->useCspNonce('test-nonce');
    $widget = (new Widget)->forceFill(['meta' => ['heading' => 'API reference', 'codeSample' => 'example code']]);

    $html = view('capell-theme-knowledge::widget.api-reference-parameter-table', ['widget' => $widget])->render();

    expect($html)->toContain('example code')
        ->toContain('data-copy-trigger')
        ->toContain('<script nonce="test-nonce">')
        ->not->toContain('<script>');

    CapellCore::clearPackages();
    resolve(ThemeRegistry::class)->reset();
});
