<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support\Demo;

use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Enums\PageTypeEnum;
use Capell\FoundationTheme\Actions\BuildThemeDemoFormSectionAction;
use Capell\FoundationTheme\Contracts\ProvidesThemeDemoContent;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Capell\ThemeKnowledge\Enums\WidgetComponentEnum;
use Capell\ThemeKnowledge\Support\FormBuilderAvailability;
use InvalidArgumentException;
use Override;

/**
 * Complete, vertical-authentic demo content for the Knowledge theme —
 * "Fieldnote Knowledge", a fictional documentation/knowledge-base platform for
 * developer tools.
 *
 * Knowledge is layout-native (see `KnowledgeThemeServiceProvider`): it
 * registers no `ThemeRenderer` or section renderers, so every surface seeds
 * layout-builder `containers` (a `main` container carrying the shared
 * `page-content` widget plus this surface's bespoke Knowledge widget
 * instances) instead of a legacy `render_data['sections']` list — mirrors
 * `Capell\ThemePlatform\Support\Demo\PlatformDemoContent` exactly.
 *
 * Differentiation note (programme doc, §E "Five-way conversion
 * differentiation"): Knowledge's copy is deliberately calm — minimized
 * CTAs, scanability, and a serif-option body — never platform's dense
 * mono-labelled SaaS urgency, business's state-driven green/amber/red
 * urgency, or events's poster-bold countdown FOMO. The get-started surface
 * pairs release context with direct actions into the guide library.
 */
final class KnowledgeDemoContent implements ProvidesThemeDemoContent
{
    private const string BRAND = 'Fieldnote Knowledge';

    private const string DIRECTORY_URL = '/theme-knowledge-directory';

    private const string DETAIL_URL = '/theme-knowledge-detail';

    private const string CONTACT_URL = '/theme-knowledge-contact';

    private const string CHANGELOG_URL = '/theme-knowledge-cta';

    private const string SUPPORT_EMAIL = 'docs@fieldnote-docs.example';

    /**
     * @return array<int, ThemeDemoPageDefinition>
     */
    #[Override]
    public function definitions(string $themeKey, string $themeName, string $baseUrl): array
    {
        $homepage = $this->homepage($themeKey);
        $directory = $this->directory($themeKey);

        return [
            $homepage,
            $directory,
            $this->detail($themeKey),
            $this->contact($themeKey),
            $this->empty($themeKey),
            $this->notFound($themeKey),
            $this->cta($themeKey),
            $homepage->forSurface(
                surface: 'landing',
                name: self::BRAND . ' Library Landing',
                title: 'Explore the guide library — ' . self::BRAND,
                slug: 'theme-' . $themeKey . '-landing',
                renderDataOverrides: ['summary' => 'A search-first landing page for guides, API references, and changelogs.'],
                layout: LayoutEnum::Default,
            ),
            $directory->forSurface(
                surface: 'search',
                name: self::BRAND . ' Search Results',
                title: 'Search results for webhooks — ' . self::BRAND,
                slug: 'theme-' . $themeKey . '-search',
                renderDataOverrides: ['summary' => 'Guide and article results matching webhooks.'],
                layout: LayoutEnum::Results,
            ),
        ];
    }

    private function homepage(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'homepage',
            name: self::BRAND . ' Home',
            title: self::BRAND . ' — Documentation that reads like a well-kept field notebook',
            slug: 'theme-' . $themeKey,
            content: $this->prose(
                'Documentation your team actually reads',
                'Fieldnote Knowledge turns a scattered wiki into a scannable reference: a doc tree, a real search box, versioned changelogs, and an API reference that copies cleanly into your editor.',
            ),
            renderData: [
                'summary' => 'Fieldnote Knowledge is a documentation and knowledge-base platform built for scanability — a doc-tree sidebar, in-article contents, search-first landing, and a clean API reference.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
            type: PageTypeEnum::Home,
            layout: LayoutEnum::Home,
            containers: $this->containers('homepage', $themeKey),
            widgets: $this->widgets('homepage', $themeKey),
        );
    }

    private function directory(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'directory',
            name: self::BRAND . ' Guides',
            title: 'Guides — ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-directory',
            content: $this->prose(
                'Every guide, organised the way you actually look for it',
                'Browse the Fieldnote Knowledge guide library by product area, or jump straight to the API reference and the version changelog.',
            ),
            renderData: [
                'summary' => 'The full Fieldnote Knowledge guide index: onboarding, the API reference, and every release note in one scannable directory.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
            layout: LayoutEnum::Results,
            containers: $this->containers('directory', $themeKey),
            widgets: $this->widgets('directory', $themeKey),
        );
    }

    private function detail(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'detail',
            name: self::BRAND . ' Webhooks Guide',
            title: 'Configuring webhooks — ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-detail',
            content: $this->prose(
                'Configuring webhooks',
                'How to register an endpoint, verify the signing secret, and replay a failed delivery — with the full payload parameter reference alongside the article.',
            ),
            renderData: [
                'summary' => 'A worked example doc page: webhook configuration with an in-article table of contents, admonitions, and the endpoint parameter reference.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
            containers: $this->containers('detail', $themeKey),
            widgets: $this->widgets('detail', $themeKey),
        );
    }

    private function contact(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'contact',
            name: self::BRAND . ' Support',
            title: 'Ask the docs team — ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-contact',
            content: $this->prose(
                "Can't find it in the docs?",
                'Send the docs team a question and we will either point you to the right page or write the page that is missing.',
            ),
            renderData: [
                'summary' => "A quiet support surface for questions the docs don't yet answer, plus the same search box every other Fieldnote Knowledge page carries.",
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                'sections' => [$this->contactSplitSection($themeKey)],
            ],
            layout: LayoutEnum::System,
            containers: $this->containers('contact', $themeKey),
            widgets: $this->widgets('contact', $themeKey),
        );
    }

    private function empty(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'empty',
            name: self::BRAND . ' No Results',
            title: 'No matching pages — ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-empty',
            content: $this->prose(
                'No pages match that search',
                'Nothing in the guide library matched that query yet. Try a broader term, or browse the doc tree instead.',
            ),
            renderData: [
                'summary' => 'A graceful empty search-results state that still surfaces the doc tree and the most popular guides.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
            containers: $this->containers('empty', $themeKey),
            widgets: $this->widgets('empty', $themeKey),
        );
    }

    private function notFound(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'not-found',
            name: self::BRAND . ' 404',
            title: 'Page not found — ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-404',
            content: $this->prose(
                'This page moved or never existed',
                'The link is out of date. Search the docs, or head back to the guide library.',
            ),
            renderData: [
                'summary' => 'A quiet not-found page that routes visitors back into search rather than a hard sales pitch.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
            type: PageTypeEnum::NotFound,
            layout: LayoutEnum::System,
            containers: $this->containers('not-found', $themeKey),
            widgets: $this->widgets('not-found', $themeKey),
        );
    }

    private function cta(string $themeKey): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: 'cta',
            name: self::BRAND . ' Latest Release',
            title: 'Get started with v4.2 — ' . self::BRAND,
            slug: 'theme-' . $themeKey . '-cta',
            content: $this->prose(
                'What changed in this release',
                "A focused look at the newest version's breaking change, the minor additions, and where to read the full migration note.",
            ),
            renderData: [
                'summary' => 'A focused version-changelog surface highlighting the newest release, with the breaking change flagged distinctly from minor and patch entries.',
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
            ],
            containers: $this->containers('cta', $themeKey),
            widgets: $this->widgets('cta', $themeKey),
        );
    }

    /**
     * The layout-builder container payload for a Knowledge demo surface:
     * A `main` container carries page content and article widgets. The
     * doc-tree widget is placed in Knowledge's scoped `docs-sidebar` area
     * so canonical demo pages prove the advertised two-column contract.
     *
     * @return array<string, array<string, mixed>>
     */
    private function containers(string $surface, string $themeKey): array
    {
        $pageContentWidget = ['widget_key' => 'page-content', 'occurrence' => 1];
        $widgets = $surface === 'contact' ? [] : [$pageContentWidget];
        $sidebarWidgets = [];

        foreach ($this->bespokeWidgetsForSurface($surface, $themeKey) as $bespokeWidget) {
            $widgetReference = [
                'widget_key' => $bespokeWidget['key'],
                'occurrence' => 1,
            ];

            if ($bespokeWidget['component'] === WidgetComponentEnum::DocTreeSidebar->value) {
                $sidebarWidgets[] = $widgetReference;

                continue;
            }

            $widgets[] = $widgetReference;

            if (
                $surface === 'homepage'
                && $bespokeWidget['component'] === WidgetComponentEnum::SearchSpotlightHero->value
                && ($bespokeWidget['meta']['variant'] ?? null) !== 'compact'
            ) {
                // The full search hero owns the page's only h1: keep the portable
                // copy after it, without repeating the page title.
                $widgets = array_values(array_filter($widgets, static fn (array $widget): bool => $widget !== $pageContentWidget));
                $widgets[] = [
                    'widget_key' => 'page-content',
                    'occurrence' => 1,
                    'meta' => ['page_content' => ['content']],
                ];
            }

            if ($surface === 'contact' && $bespokeWidget['component'] === FoundationSectionWidgetComponentEnum::ContactSplit->value) {
                $widgets[] = $pageContentWidget;
            }
        }

        $containers = [
            'header' => [
                'meta' => ['navigation' => $this->navigation($themeKey)],
                'widgets' => [],
            ],
            'main' => [
                'meta' => ['html_class' => 'rr-shell'],
                'widgets' => $widgets,
            ],
        ];

        if ($sidebarWidgets !== []) {
            $containers['docs-sidebar'] = ['widgets' => $sidebarWidgets];
        }

        $containers['footer'] = [
            'meta' => ['footer' => $this->footer($themeKey)],
            'widgets' => [],
        ];

        return $containers;
    }

    /**
     * Widget blueprints `ThemeDemoPageInstaller::createDefinitionWidgets()`
     * dispatches through `WidgetCreator` before `containers()` above is
     * written onto the page's Layout, so every referenced `widget_key`
     * exists: the shared `page-content` widget, plus one
     * `WidgetCreator::bespokeContentWidget()` call per bespoke Knowledge
     * widget this surface carries, each with its own surface-scoped `key`
     * and real seeded copy as `meta`.
     *
     * @return list<array{method: string, args?: array<array-key, mixed>}>
     */
    private function widgets(string $surface, string $themeKey): array
    {
        $widgets = [
            ['method' => 'pageContentWidget'],
        ];

        foreach ($this->bespokeWidgetsForSurface($surface, $themeKey) as $bespokeWidget) {
            $widgets[] = [
                'method' => 'bespokeContentWidget',
                'args' => [
                    $bespokeWidget['key'],
                    $bespokeWidget['name'],
                    $bespokeWidget['component'],
                    $bespokeWidget['meta'],
                ],
            ];
        }

        return $widgets;
    }

    /**
     * The ordered list of bespoke Knowledge widget instances a demo
     * surface seeds, each resolved to the widget key, display name,
     * component, and meta {@see containers()} and {@see widgets()} need.
     * Surface-scoped, 1-indexed-occurrence widget keys (e.g.
     * `docs-search-spotlight-hero-homepage-1`) keep each surface's
     * copy on its own `Widget` row even though several surfaces reuse the
     * same widget type.
     *
     * @return list<array{key: string, name: string, component: string, meta: array<string, mixed>}>
     */
    private function bespokeWidgetsForSurface(string $surface, string $themeKey): array
    {
        $bySurface = $this->surfaceWidgetMeta($surface, $themeKey);
        $occurrenceByType = [];
        $bespokeWidgets = [];

        foreach ($bySurface as $type => $meta) {
            $occurrenceByType[$type] = ($occurrenceByType[$type] ?? 0) + 1;
            $occurrence = $occurrenceByType[$type];
            $component = $this->componentForType($type);

            $bespokeWidgets[] = [
                'key' => sprintf('docs-%s-%s-%d', $type, $surface, $occurrence),
                'name' => sprintf('Knowledge %s (%s)', ucfirst(str_replace('-', ' ', $type)), $surface),
                'component' => $component,
                'meta' => $meta,
            ];
        }

        return $bespokeWidgets;
    }

    private function componentForType(string $type): string
    {
        return match ($type) {
            'content-listing' => FoundationSectionWidgetComponentEnum::ContentListing->value,
            'cta' => FoundationSectionWidgetComponentEnum::Cta->value,
            'contact-split' => FoundationSectionWidgetComponentEnum::ContactSplit->value,
            'doc-tree-sidebar' => WidgetComponentEnum::DocTreeSidebar->value,
            'in-article-toc-scroll-spy' => WidgetComponentEnum::InArticleTocScrollSpy->value,
            'search-spotlight-hero' => WidgetComponentEnum::SearchSpotlightHero->value,
            'version-changelog-surfaces' => WidgetComponentEnum::VersionChangelogSurfaces->value,
            'api-reference-parameter-table' => WidgetComponentEnum::ApiReferenceParameterTable->value,
            'callout-admonition-system' => WidgetComponentEnum::CalloutAdmonitionSystem->value,
            'feedback-footer' => WidgetComponentEnum::FeedbackFooter->value,
            default => throw new InvalidArgumentException("Unknown Knowledge widget type [{$type}]."),
        };
    }

    /**
     * Ordered `[widgetType => meta]` map per surface — the single source of
     * truth {@see bespokeWidgetsForSurface()} turns into keyed widget
     * instances. Each surface below is intentionally individual copy for
     * Fieldnote Knowledge, not a repeated skeleton.
     *
     * @return array<string, array<string, mixed>>
     */
    private function surfaceWidgetMeta(string $surface, string $themeKey): array
    {
        return match ($surface) {
            'homepage' => [
                'search-spotlight-hero' => $this->searchSpotlightHero(
                    variant: 'full',
                    heading: 'Find what you need, fast',
                    summary: 'Search the whole Fieldnote Knowledge library, or jump straight into the guide, API reference, or changelog you were already looking for.',
                    quickLinks: [
                        ['tag' => 'Guide', 'label' => 'Getting started with Fieldnote Knowledge', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'Guide', 'label' => 'Configuring webhooks', 'url' => self::DETAIL_URL],
                        ['tag' => 'API', 'label' => 'Endpoint reference', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                        ['tag' => 'Changelog', 'label' => 'What changed in v4.2', 'url' => self::CHANGELOG_URL . '#version-changelog-surfaces'],
                    ],
                    artefact: [
                        'label' => 'Create a webhook',
                        'lines' => [
                            'POST /v4/webhooks',
                            '{',
                            '  "url": "https://example.com/hooks/fieldnote",',
                            '  "events": ["page.published", "page.archived"]',
                            '}',
                            '',
                            '201 Created',
                            '{ "id": "wh_2f81", "status": "active" }',
                        ],
                    ],
                    tree: $this->docTree(),
                ),
                'callout-admonition-system' => $this->calloutAdmonitionSystem(
                    variant: 'block',
                    admonitions: [
                        ['kind' => 'tip', 'body' => 'Search accepts partial matches, so "webhook" finds "Configuring webhooks" and "Webhook signing secrets" alike.'],
                        ['kind' => 'note', 'body' => 'Every guide below is versioned — switch the version selector in the guide itself to read docs for an older release.'],
                    ],
                ),
                'version-changelog-surfaces' => $this->versionChangelogSurfaces(
                    variant: 'rows',
                    heading: 'Recent releases',
                    summary: 'The last few entries from the full changelog — breaking changes are always flagged before minor and patch notes.',
                    entries: [
                        ['version' => 'v4.2.0', 'changeType' => 'breaking', 'title' => 'Webhook payloads now nest `data` under `event`', 'summary' => 'Update any signature-verification code that reads the payload root directly.'],
                        ['version' => 'v4.1.0', 'changeType' => 'minor', 'title' => 'Added the endpoint parameter reference', 'summary' => 'Every documented endpoint now lists its parameters with type badges and copyable request samples.'],
                        ['version' => 'v4.0.3', 'changeType' => 'patch', 'title' => 'Fixed a broken anchor link in the onboarding guide', 'summary' => 'The "Next steps" link at the bottom of the getting-started guide now resolves correctly.'],
                    ],
                ),
            ],
            'directory' => [
                'search-spotlight-hero' => $this->searchSpotlightHero(
                    variant: 'compact',
                    heading: 'Browse every guide',
                    summary: 'Search across guides, the API reference, and the changelog.',
                    quickLinks: [
                        ['tag' => 'Guide', 'label' => 'Getting started', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'Guide', 'label' => 'Authentication', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'Guide', 'label' => 'Configuring webhooks', 'url' => self::DETAIL_URL],
                        ['tag' => 'API', 'label' => 'Endpoint reference', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                        ['tag' => 'API', 'label' => 'Rate limits', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                        ['tag' => 'Changelog', 'label' => 'Full release history', 'url' => self::CHANGELOG_URL . '#version-changelog-surfaces'],
                    ],
                ),
                'content-listing' => [
                    'type' => 'content-listing',
                    'heading' => 'Guide results',
                    'summary' => 'Browse the guide and article index.',
                    'per_page' => 3,
                    'items' => [],
                ],
                'doc-tree-sidebar' => $this->docTreeSidebar(variant: 'flat-groups'),
            ],
            'detail' => [
                'search-spotlight-hero' => $this->searchSpotlightHero(
                    variant: 'compact',
                    heading: 'Configuring webhooks',
                    summary: 'How to register an endpoint, verify the signing secret, and replay a failed delivery.',
                    quickLinks: [
                        ['tag' => 'Guide', 'label' => 'Authentication', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'API', 'label' => 'Endpoint reference', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                    ],
                ),
                'doc-tree-sidebar' => $this->docTreeSidebar(variant: 'nested', currentUrl: self::DETAIL_URL),
                'in-article-toc-scroll-spy' => [
                    'variant' => 'rail',
                    'heading' => 'On this page',
                    'items' => [
                        ['label' => 'Search this guide', 'anchor' => 'search-spotlight-hero'],
                        ['label' => 'Security and migration notes', 'anchor' => 'callout-admonition-system'],
                        ['label' => 'Parameter reference', 'anchor' => 'api-reference-parameter-table'],
                        ['label' => 'Share feedback', 'anchor' => 'feedback-footer'],
                    ],
                ],
                'callout-admonition-system' => $this->calloutAdmonitionSystem(
                    variant: 'block',
                    admonitions: [
                        ['kind' => 'warning', 'body' => 'Webhook payloads are signed with your workspace secret — always verify the signature before trusting the payload body.'],
                        ['kind' => 'danger', 'body' => 'As of v4.2.0, the payload nests `data` under `event`. Code written against v4.1 or earlier will read the wrong path until updated.'],
                        ['kind' => 'tip', 'body' => 'Use the replay button in the endpoint dashboard to resend any delivery from the last 30 days without changing its payload.'],
                    ],
                ),
                'api-reference-parameter-table' => $this->apiReferenceParameterTable(
                    variant: 'table',
                    heading: 'Webhook delivery parameters',
                    summary: 'Every field the delivered payload carries, in delivery order.',
                    parameters: [
                        ['name' => 'event.type', 'type' => 'string', 'required' => true, 'description' => 'The event name, e.g. "page.published" or "comment.created".'],
                        ['name' => 'event.data', 'type' => 'object', 'required' => true, 'description' => 'The event payload body, shaped per event type.'],
                        ['name' => 'event.occurred_at', 'type' => 'string (ISO 8601)', 'required' => true, 'description' => 'When the event occurred on the server, not when it was delivered.'],
                        ['name' => 'signature', 'type' => 'string', 'required' => true, 'description' => "HMAC-SHA256 signature of the raw request body, using your endpoint's signing secret."],
                        ['name' => 'delivery_id', 'type' => 'string', 'required' => false, 'description' => 'A unique id for this delivery attempt, useful for de-duplicating retries.'],
                    ],
                    codeSample: "{\n  \"event\": {\n    \"type\": \"page.published\",\n    \"data\": { \"id\": \"pg_492\", \"slug\": \"webhooks\" },\n    \"occurred_at\": \"2026-06-30T09:12:00Z\"\n  },\n  \"signature\": \"sha256=…\",\n  \"delivery_id\": \"dlv_88f1\"\n}",
                ),
                'feedback-footer' => $this->feedbackFooter(
                    variant: 'survey',
                    collectionSlug: 'guides',
                    articleSlug: 'configuring-webhooks',
                    reasons: [
                        ['label' => 'Missing an example'],
                        ['label' => 'Out of date'],
                        ['label' => 'Hard to follow'],
                    ],
                ),
            ],
            'contact' => [
                'contact-split' => $this->contactSplitSection($themeKey),
                'search-spotlight-hero' => $this->searchSpotlightHero(
                    variant: 'compact',
                    heading: 'Ask the docs team',
                    summary: 'Search first — most answers are already written down.',
                    quickLinks: [
                        ['tag' => 'Guide', 'label' => 'Getting started', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'API', 'label' => 'Endpoint reference', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                    ],
                ),
                'callout-admonition-system' => $this->calloutAdmonitionSystem(
                    variant: 'inline',
                    admonitions: [
                        ['kind' => 'note', 'body' => 'We read every message within one working day and reply from ' . self::SUPPORT_EMAIL . '.'],
                    ],
                ),
                'feedback-footer' => $this->feedbackFooter(variant: 'simple'),
            ],
            'empty' => [
                'search-spotlight-hero' => $this->searchSpotlightHero(
                    variant: 'full',
                    heading: 'No pages match that search',
                    summary: 'Try a broader term, or start from the doc tree instead.',
                    quickLinks: [
                        ['tag' => 'Guide', 'label' => 'Getting started', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'Guide', 'label' => 'Authentication', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'API', 'label' => 'Endpoint reference', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                    ],
                ),
                'doc-tree-sidebar' => $this->docTreeSidebar(variant: 'nested'),
            ],
            'not-found' => [
                'search-spotlight-hero' => $this->searchSpotlightHero(
                    variant: 'compact',
                    heading: 'This page moved or never existed',
                    summary: 'Search the docs, or head back to the guide library.',
                    quickLinks: [
                        ['tag' => 'Guide', 'label' => 'Getting started', 'url' => self::DIRECTORY_URL],
                        ['tag' => 'Changelog', 'label' => 'Full release history', 'url' => self::CHANGELOG_URL . '#version-changelog-surfaces'],
                    ],
                ),
            ],
            'cta' => [
                'cta' => [
                    'type' => 'cta',
                    'heading' => 'Start your v4.2 upgrade',
                    'summary' => 'Read the webhook guide before updating your integration, or browse the guide library for your next step.',
                    'actions' => [
                        ['label' => 'Read the webhook guide', 'url' => self::DETAIL_URL, 'style' => 'primary'],
                        ['label' => 'Browse all guides', 'url' => self::DIRECTORY_URL, 'style' => 'secondary'],
                    ],
                ],
                'version-changelog-surfaces' => $this->versionChangelogSurfaces(
                    variant: 'timeline',
                    heading: 'What changed in v4.2',
                    summary: 'The newest release, with the breaking change first.',
                    entries: [
                        ['version' => 'v4.2.0', 'changeType' => 'breaking', 'title' => 'Webhook payloads now nest `data` under `event`', 'summary' => 'Update any signature-verification code that reads the payload root directly — see the full migration note in the webhooks guide.'],
                        ['version' => 'v4.2.0', 'changeType' => 'minor', 'title' => 'Added response-time badges to the endpoint reference', 'summary' => 'Every endpoint in the API reference now shows a typical response-time badge alongside its parameters.'],
                        ['version' => 'v4.2.0', 'changeType' => 'patch', 'title' => 'Fixed inconsistent code-sample copy formatting', 'summary' => 'Copied code samples no longer include the surrounding line numbers.'],
                    ],
                ),
                'callout-admonition-system' => $this->calloutAdmonitionSystem(
                    variant: 'block',
                    admonitions: [
                        ['kind' => 'danger', 'body' => "This is a breaking change. Read the webhooks guide's migration note before upgrading a production integration."],
                    ],
                ),
                'feedback-footer' => $this->feedbackFooter(variant: 'simple'),
            ],
            default => [],
        };
    }

    /**
     * @return array<string, mixed>
     */
    private function contactSplitSection(string $themeKey): array
    {
        $section = [
            ...BuildThemeDemoFormSectionAction::run(
                themeKey: $themeKey,
                heading: 'Get in touch with the docs team',
                summary: 'Send the question, page link, and context the documentation team needs to help.',
                fallbackUrl: 'mailto:' . self::SUPPORT_EMAIL,
                fallbackLabel: 'Email the docs team',
                successMessage: 'Thanks — the docs team will reply with an answer or the right page.',
            ),
            'type' => 'contact-split',
            'address_lines' => [self::BRAND, 'Documentation team', 'London, United Kingdom'],
            'latitude' => 51.5074,
            'longitude' => -0.1278,
            'map_label' => 'View the Fieldnote Knowledge documentation team on Google Maps',
        ];

        if (! FormBuilderAvailability::check()) {
            unset($section['form_handle']);
        }

        return $section;
    }

    /**
     * @param  list<array<string, mixed>>  $quickLinks
     * @param  array<string, mixed>  $artefact
     * @param  list<array<string, mixed>>  $tree
     * @return array<string, mixed>
     */
    private function searchSpotlightHero(string $variant, string $heading, string $summary, array $quickLinks, array $artefact = [], array $tree = []): array
    {
        return [
            ...($artefact !== [] ? ['artefact' => $artefact] : []),
            ...($tree !== [] ? ['tree' => $tree, 'treeHeading' => 'Documentation', 'treeVariant' => 'nested'] : []),
            'variant' => $variant,
            'eyebrow' => 'Documentation',
            'heading' => $heading,
            'summary' => $summary,
            'searchAction' => '#search',
            'searchProvided' => false,
            'quickLinks' => $quickLinks,
        ];
    }

    /**
     * @return list<array<string, mixed>>
     */
    private function docTree(): array
    {
        return [
            [
                'label' => 'Getting started',
                'children' => [
                    ['label' => 'Installation', 'url' => self::DIRECTORY_URL],
                    ['label' => 'Authentication', 'url' => self::DIRECTORY_URL],
                    ['label' => 'Your first request', 'url' => self::DIRECTORY_URL],
                ],
            ],
            [
                'label' => 'Guides',
                'children' => [
                    ['label' => 'Configuring webhooks', 'url' => self::DETAIL_URL],
                    ['label' => 'Rate limits', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                    ['label' => 'Pagination', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                ],
            ],
            [
                'label' => 'API reference',
                'children' => [
                    ['label' => 'Endpoints', 'url' => self::DETAIL_URL . '#api-reference-parameter-table'],
                    ['label' => 'Errors', 'url' => self::CONTACT_URL],
                ],
            ],
            ['label' => 'Changelog', 'url' => self::CHANGELOG_URL . '#version-changelog-surfaces'],
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function docTreeSidebar(string $variant, ?string $currentUrl = null): array
    {
        return [
            'variant' => $variant,
            'heading' => 'Documentation',
            'currentUrl' => $currentUrl ?? '',
            'tree' => $this->docTree(),
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $admonitions
     * @return array<string, mixed>
     */
    private function calloutAdmonitionSystem(string $variant, array $admonitions): array
    {
        return [
            'variant' => $variant,
            'admonitions' => $admonitions,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     * @return array<string, mixed>
     */
    private function versionChangelogSurfaces(string $variant, string $heading, string $summary, array $entries): array
    {
        return [
            'variant' => $variant,
            'heading' => $heading,
            'summary' => $summary,
            'entries' => $entries,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $parameters
     * @return array<string, mixed>
     */
    private function apiReferenceParameterTable(string $variant, string $heading, string $summary, array $parameters, string $codeSample): array
    {
        return [
            'variant' => $variant,
            'heading' => $heading,
            'summary' => $summary,
            'parameters' => $parameters,
            'codeSample' => $codeSample,
        ];
    }

    /**
     * @param  list<array<string, mixed>>  $reasons
     * @return array<string, mixed>
     */
    private function feedbackFooter(
        string $variant,
        ?string $collectionSlug = null,
        ?string $articleSlug = null,
        array $reasons = [],
    ): array {
        $data = [
            'variant' => $variant,
            'heading' => 'Was this page helpful?',
            'reasons' => $reasons,
        ];

        if ($collectionSlug !== null && $articleSlug !== null) {
            $data['knowledge_base_collection'] = $collectionSlug;
            $data['knowledge_base_article'] = $articleSlug;
        }

        return $data;
    }

    /**
     * @return array<string, mixed>
     */
    private function navigation(string $themeKey): array
    {
        return [
            'brand' => self::BRAND,
            'brandName' => self::BRAND,
            'homeUrl' => '/theme-' . $themeKey,
            'items' => [
                ['label' => 'Guides', 'url' => '/theme-' . $themeKey . '-directory'],
                ['label' => 'API reference', 'url' => '/theme-' . $themeKey . '-detail#api-reference-parameter-table'],
                ['label' => 'Changelog', 'url' => '/theme-' . $themeKey . '-cta'],
                ['label' => 'Support', 'url' => '/theme-' . $themeKey . '-contact'],
            ],
            'ctaLabel' => 'Ask a question',
            'ctaUrl' => '/theme-' . $themeKey . '-contact',
            'consultationUrl' => '/theme-' . $themeKey . '-contact',
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function footer(string $themeKey): array
    {
        $columns = [
            [
                'heading' => 'Documentation',
                'title' => 'Documentation',
                'links' => [
                    ['label' => 'Getting started', 'url' => '/theme-' . $themeKey . '-directory'],
                    ['label' => 'API reference', 'url' => '/theme-' . $themeKey . '-detail#api-reference-parameter-table'],
                    ['label' => 'Changelog', 'url' => '/theme-' . $themeKey . '-cta'],
                ],
            ],
            [
                'heading' => 'Product',
                'title' => 'Product',
                'links' => [
                    ['label' => 'Webhooks guide', 'url' => '/theme-' . $themeKey . '-detail'],
                    ['label' => 'Changelog', 'url' => '/theme-' . $themeKey . '-cta#version-changelog-surfaces'],
                ],
            ],
            [
                'heading' => 'Support',
                'title' => 'Support',
                'links' => [
                    ['label' => 'Ask the docs team', 'url' => '/theme-' . $themeKey . '-contact'],
                    ['label' => self::SUPPORT_EMAIL, 'url' => 'mailto:' . self::SUPPORT_EMAIL],
                ],
            ],
        ];

        return [
            'brand' => self::BRAND,
            'brandName' => self::BRAND,
            'summary' => 'Fieldnote Knowledge — documentation and knowledge base for developer tools, built to be searched, not skimmed.',
            'items' => $columns,
            'columns' => $columns,
        ];
    }

    private function prose(string $heading, string $summary): string
    {
        return sprintf('<h2>%s</h2><p>%s</p>', e($heading), e($summary));
    }
}
