<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge;

use Capell\Core\Data\RenderableDefinitionData;
use Capell\Core\Data\VendorAssetData;
use Capell\Core\Enums\FrontendRuntime;
use Capell\Core\Enums\VendorAssetEnum;
use Capell\Core\Facades\CapellCore;
use Capell\Core\Models\Theme;
use Capell\Core\Support\Renderables\RenderableRegistry;
use Capell\Core\ThemeStudio\Data\ThemeDefinitionData;
use Capell\Core\ThemeStudio\Data\ThemePresetData;
use Capell\Core\ThemeStudio\Theme\ThemeRegistry;
use Capell\FoundationTheme\Support\Assets\PackagedThemeStylesheet;
use Capell\FoundationTheme\Support\Editor\StandardThemeEditorSchema;
use Capell\FoundationTheme\Support\Providers\AbstractThemeServiceProvider;
use Capell\FoundationTheme\Support\Providers\RegistersLayoutNativeThemeDefaults;
use Capell\FoundationTheme\Support\Providers\RegistersWidgetPickerCopy;
use Capell\LayoutBuilder\Contracts\Extenders\WidgetContentExtender;
use Capell\LayoutBuilder\Support\LayoutAreas\LayoutAreaRegistry;
use Capell\ThemeKnowledge\Actions\ResolveKnowledgeBaseIntegrationAction;
use Capell\ThemeKnowledge\Enums\WidgetComponentEnum;
use Capell\ThemeKnowledge\Filament\Extenders\KnowledgeWidgetContentExtender;
use Capell\ThemeKnowledge\Providers\ConsoleServiceProvider;
use Capell\ThemeKnowledge\Support\Interceptors\Themes\KnowledgeThemeInterceptor;
use Illuminate\Contracts\View\View as ViewContract;
use Illuminate\Support\Facades\View;
use Override;

/**
 * Definition-only, layout-native theme provider for the Knowledge
 * docs/knowledge-base theme (Wave 6), modelled on
 * `Capell\ThemePlatform\PlatformThemeServiceProvider`. Registers a
 * `ThemeDefinitionData`, the shared `header`/`footer` layout areas, a
 * brand-new theme-scoped `docs-sidebar` layout area for the doc-tree
 * navigation, and Knowledge's seven bespoke
 * `capell.widget.docs.*` layout-builder widget keys. It registers no
 * `ThemeRenderer` or section renderers, so every public surface renders
 * through the shared `x-capell::layout` + layout-builder container pipeline
 * instead of a theme-owned page shell.
 */
final class KnowledgeThemeServiceProvider extends AbstractThemeServiceProvider
{
    use RegistersLayoutNativeThemeDefaults;
    use RegistersWidgetPickerCopy;

    public const string THEME_KEY = 'knowledge';

    /**
     * The new Layout Builder area this theme introduces (Wave 6, §E) for the
     * doc-tree navigation sidebar rendered by the `doc-tree-sidebar` widget.
     * Registered scoped to `THEME_KEY` via `LayoutAreaRegistry::register()`
     * (the same mechanism `RegistersLayoutNativeThemeDefaults::registerStandardLayoutAreas()`
     * uses for the shared, global `header`/`footer` areas) so it becomes
     * selectable by an admin placing widgets in the Layout Builder for this
     * theme only, without touching any other theme's area options.
     */
    public const string DOCS_SIDEBAR_AREA = 'docs-sidebar';

    public static string $packageName = 'capell-app/theme-knowledge';

    public static function definition(): ThemeDefinitionData
    {
        return new ThemeDefinitionData(
            key: self::THEME_KEY,
            name: 'Knowledge',
            description: 'For help sites, with large picture links, plain guides and a number to ring.',
            package: self::$packageName,
            previewImage: '/vendor/capell/themes/knowledge.webp',
            tags: ['Knowledge', 'Knowledge Base', 'Help Centre', 'Documentation', 'Search-first'],
            bestFit: ['Help centres', 'Product documentation', 'Developer/API references', 'Internal knowledge bases', 'Technical handbooks'],
            presets: [
                new ThemePresetData(
                    key: self::THEME_KEY,
                    name: 'Knowledge',
                    description: 'Evening blue bands and lamp yellow on white, with soft serif headings over a plain reading face.',
                    previewImage: '/vendor/capell/themes/knowledge.webp',
                    values: [
                        'primaryColor' => '#14284a',
                        // The theme draws the pale lamp yellow of its bands from this darker yellow, which stays readable as words on white.
                        'accentColor' => '#8a5a00',
                        'neutralColor' => '#101d36',
                        'surfaceColor' => '#ffffff',
                        'foregroundColor' => '#101d36',
                        'headingFont' => 'fraunces',
                        'bodyFont' => 'manrope',
                        'spacing' => 'balanced',
                        'alignment' => 'left',
                        'cardStyle' => 'flat',
                        'navigationStyle' => 'quiet',
                        'layoutPresentation' => 'structured',
                        'motionIntensity' => 'minimal',
                        'mediaTreatment' => 'natural',
                        'radius' => 'sm',
                        'headingScale' => 'balanced',
                        'cardDensity' => 'comfortable',
                        'docsNavigation' => 'plain',
                    ],
                ),
                new ThemePresetData(
                    key: 'late-edition',
                    name: 'Late Edition',
                    description: 'A dark look for reading at night: pale words on near-black with green touches and a serif reading face.',
                    previewImage: '/vendor/capell/themes/knowledge.webp',
                    values: [
                        'primaryColor' => '#e7e3da',
                        'accentColor' => '#3ddc97',
                        'neutralColor' => '#b7ab9a',
                        'surfaceColor' => '#100e0a',
                        'foregroundColor' => '#e7e3da',
                        'spacing' => 'balanced',
                        'alignment' => 'left',
                        'cardStyle' => 'bordered',
                        'navigationStyle' => 'quiet',
                        'layoutPresentation' => 'structured',
                        'motionIntensity' => 'minimal',
                        'mediaTreatment' => 'natural',
                        'radius' => 'sm',
                        'headingScale' => 'balanced',
                        'cardDensity' => 'comfortable',
                        'docsNavigation' => 'plain',
                    ],
                    typePairing: 'newsreader+source-sans',
                ),
            ],
            includedSections: [
                'doc-tree-sidebar',
                'in-article-toc-scroll-spy',
                'search-spotlight-hero',
                'version-changelog-surfaces',
                'api-reference-parameter-table',
                'callout-admonition-system',
                'feedback-footer',
                'picture-links',
                'contact-split',
            ],
            assets: ['css' => PackagedThemeStylesheet::publicPath(self::THEME_KEY)],
            runtime: FrontendRuntime::Blade,
            frontend: [
                'colourUses' => ['primaryColor' => 'capell-theme-knowledge::theme.primary_colour_use'],
                'runtime' => ['uses_foundation_script' => true],
                'editor' => StandardThemeEditorSchema::withExtraTokens(
                    groups: ['identity' => ['docsNavigation']],
                    tokens: ['docsNavigation' => ['options' => ['plain', 'guided', 'condensed']]],
                ),
            ],
            extends: 'default',
        );
    }

    #[Override]
    public function register(): void
    {
        parent::register();

        $this->app->register(ConsoleServiceProvider::class);
        $this->app->tag(KnowledgeWidgetContentExtender::class, WidgetContentExtender::TAG);
    }

    #[Override]
    protected function bootTheme(ThemeRegistry $registry): void
    {
        $this->loadTranslationsFrom(__DIR__ . '/../resources/lang', 'capell-theme-knowledge');

        $this->registerWidgetPickerCopy('capell-theme-knowledge', 'Knowledge', array_column(WidgetComponentEnum::cases(), 'value', 'name'), static fn (string $key, string $field): mixed => trans('capell-theme-knowledge::widget_picker.' . $key . '.' . $field), array_combine(array_column(WidgetComponentEnum::cases(), 'name'), array_map(static fn (WidgetComponentEnum $widget): string => $widget->icon(), WidgetComponentEnum::cases())), []);

        $this->registerThemeViewNamespace('capell-theme-knowledge', __DIR__ . '/../resources/views');

        $this->registerVendorCssAssets();
        $this->registerKnowledgeBaseIntegrationViewData();
        $this->registerLayoutAreas();
        $this->registerBespokeWidgetRenderables();
        $this->registerModelInterceptors();

        // Definition-only registration: Knowledge ships no ThemeRenderer
        // or section renderers. Public pages render through the shared
        // `x-capell::layout` + layout-builder container pipeline instead of
        // a theme-owned page shell.
        $registry->register(definition: self::definition());
    }

    private function registerVendorCssAssets(): void
    {
        CapellCore::registerVendorAsset(new VendorAssetData(
            type: VendorAssetEnum::TailwindImport,
            value: 'resources/css/theme-knowledge.css',
            packageName: self::$packageName,
            condition: 'theme-css:knowledge',
        ));
        CapellCore::registerVendorAsset(VendorAssetData::tailwindSource('resources/views/**/*.blade.php', self::$packageName));
    }

    private function registerKnowledgeBaseIntegrationViewData(): void
    {
        View::composer([
            'capell-theme-knowledge::widget.search-spotlight-hero',
            'capell-theme-knowledge::widget.feedback-footer',
            // Dynamic anonymous components resolve these views with a leading dot.
            'capell-theme-knowledge::.widget.search-spotlight-hero',
            'capell-theme-knowledge::.widget.feedback-footer',
        ], function (ViewContract $view): void {
            $widget = $view->getData()['widget'] ?? null;
            $collectionSlug = is_object($widget) && method_exists($widget, 'getMeta')
                ? $widget->getMeta('knowledge_base_collection')
                : null;
            $articleSlug = is_object($widget) && method_exists($widget, 'getMeta')
                ? $widget->getMeta('knowledge_base_article')
                : null;

            $view->with('knowledgeBaseIntegration', ResolveKnowledgeBaseIntegrationAction::run(
                collectionSlug: is_string($collectionSlug) ? $collectionSlug : null,
                articleSlug: is_string($articleSlug) ? $articleSlug : null,
            ));
        });
    }

    /**
     * Registers the shared, global `header`/`footer` layout areas via
     * `RegistersLayoutNativeThemeDefaults::registerStandardLayoutAreas()`,
     * plus Knowledge's own brand-new `docs-sidebar` area (Wave 6, §E),
     * scoped to `THEME_KEY` so it only becomes a selectable Layout Builder
     * area option for Knowledge pages, not for any other active theme.
     *
     * `LayoutAreaRegistry::register()` accepts an optional `$themeKey` for
     * exactly this purpose (see its own doc comment): a `null`/omitted
     * `$themeKey` registers into the shared global scope every theme sees
     * (used for `header`/`footer` above), while a non-null `$themeKey`
     * registers into that theme's own scope only, layered over the global
     * scope at read time via `LayoutAreaRegistry::areasForTheme()`. This is
     * the existing, generalised mechanism — no changes to
     * `packages/layout-builder` itself were necessary to add a new area.
     *
     * Its own namespace is loaded by `bootTheme()` before this callback.
     * `registerStandardLayoutAreas()` defers the foreign Layout Builder labels.
     */
    private function registerLayoutAreas(): void
    {
        $this->registerStandardLayoutAreas();

        $this->callAfterResolving(LayoutAreaRegistry::class, function (LayoutAreaRegistry $registry): void {
            $registry->register(
                self::DOCS_SIDEBAR_AREA,
                __('capell-theme-knowledge::generic.docs_sidebar_area'),
                self::THEME_KEY,
            );
        });
    }

    /**
     * Registers Knowledge's own bespoke layout-builder widget component
     * keys (every case of {@see WidgetComponentEnum})
     * against the shared `RenderableRegistry`, mirroring
     * `PlatformThemeServiceProvider::registerBespokeWidgetRenderables()`.
     *
     * These keys are owned solely by Knowledge — registering
     * them here is additive and cannot collide with or change any
     * other theme's rendering.
     *
     * Defensive registration, NOT graceful degradation at render time: each
     * blade target is only registered if `view()->exists()` for it, mirroring
     * Platform's own defensive check.
     */
    private function registerBespokeWidgetRenderables(): void
    {
        $registry = resolve(RenderableRegistry::class);

        $blade = [
            WidgetComponentEnum::DocTreeSidebar->value => 'capell-theme-knowledge::widget.doc-tree-sidebar',
            WidgetComponentEnum::InArticleTocScrollSpy->value => 'capell-theme-knowledge::widget.in-article-toc-scroll-spy',
            WidgetComponentEnum::SearchSpotlightHero->value => 'capell-theme-knowledge::widget.search-spotlight-hero',
            WidgetComponentEnum::VersionChangelogSurfaces->value => 'capell-theme-knowledge::widget.version-changelog-surfaces',
            WidgetComponentEnum::ApiReferenceParameterTable->value => 'capell-theme-knowledge::widget.api-reference-parameter-table',
            WidgetComponentEnum::CalloutAdmonitionSystem->value => 'capell-theme-knowledge::widget.callout-admonition-system',
            WidgetComponentEnum::FeedbackFooter->value => 'capell-theme-knowledge::widget.feedback-footer',
            WidgetComponentEnum::PictureLinks->value => 'capell-theme-knowledge::widget.picture-links',
        ];

        foreach (WidgetComponentEnum::cases() as $widgetComponent) {
            $bladeView = $blade[$widgetComponent->value];

            if (! view()->exists($bladeView)) {
                continue;
            }

            $registry->register(new RenderableDefinitionData(
                key: $widgetComponent->value,
                type: 'layout-widget',
                blade: $bladeView,
            ));
        }
    }

    /**
     * Registers {@see KnowledgeThemeInterceptor}, scoped to
     * `self::THEME_KEY` so it only fires for a Theme row keyed
     * `docs` — mirrors
     * `PlatformThemeServiceProvider::registerModelInterceptors()`.
     */
    private function registerModelInterceptors(): void
    {
        CapellCore::registerModelInterceptor(Theme::class, interceptorClass: KnowledgeThemeInterceptor::class, key: self::THEME_KEY);
        $this->registerThemeChrome(self::THEME_KEY, KnowledgeThemeInterceptor::HEADER, KnowledgeThemeInterceptor::FOOTER);
    }
}
