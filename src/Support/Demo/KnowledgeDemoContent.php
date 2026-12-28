<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support\Demo;

use Capell\Core\Enums\LayoutEnum;
use Capell\Core\Enums\PageTypeEnum;
use Capell\FoundationTheme\Actions\BuildThemeDemoFormSectionAction;
use Capell\FoundationTheme\Contracts\ProvidesThemeDemoContent;
use Capell\FoundationTheme\Enums\FoundationSectionWidgetComponentEnum;
use Capell\FoundationTheme\Support\Demo\ThemeDemoPageDefinition;
use Capell\LayoutBuilder\Enums\WidgetComponentEnum as LayoutWidgetComponentEnum;
use Capell\ThemeKnowledge\Actions\SeedKnowledgeDemoSectionsAction;
use Capell\ThemeKnowledge\Enums\WidgetComponentEnum;
use Capell\ThemeKnowledge\Support\FormBuilderAvailability;
use Carbon\CarbonImmutable;
use InvalidArgumentException;
use Override;

/**
 * The help pages of "Wayside Vans", an invented campervan hire firm with two depots.
 *
 * The home page asks where the visitor is: before, during or after the trip. Every link on it leads to a guide with
 * its full text, see {@see KnowledgeDemoGuides}. One of them is a long technical article, because the theme is for
 * manuals and API documentation as well.
 *
 * The theme is layout-native, so every page is a set of layout containers with widgets. The shared sections on the home
 * page (quote, steps, questions, depots) hold their words as sections and translations, which
 * {@see SeedKnowledgeDemoSectionsAction} adds after the pages.
 */
final class KnowledgeDemoContent implements ProvidesThemeDemoContent
{
    private const string BRAND = 'Wayside Vans';

    private const string DIRECTORY_URL = '/theme-knowledge-directory';

    private const string BOOKING_URL = '/theme-knowledge-cta';

    private const string CONTACT_URL = '/theme-knowledge-contact';

    private const string PHONE = '01632 960 733';

    private const string EMAIL = 'help@waysidevans.example';

    /**
     * @return array<int, ThemeDemoPageDefinition>
     */
    #[Override]
    public function definitions(string $themeKey, string $themeName, string $baseUrl): array
    {
        $homepage = $this->page($themeKey, 'homepage', 'Home', 'Campervan help, sorted by where you are in the trip', 'What to do before, during and after a trip in one of our vans.', '', KnowledgeDemoGuides::FIRST_SCREEN, type: PageTypeEnum::Home, layout: LayoutEnum::Home);

        return [
            $homepage,
            $this->page($themeKey, 'directory', 'Guides', 'Van guides', 'Every guide we have written for people who hire one of our vans, with the day somebody last checked it.', '', 'woods', layout: LayoutEnum::Results),
            ...array_map(fn (array $guide): ThemeDemoPageDefinition => $this->page($themeKey, $guide['surface'], $guide['title'], $guide['title'], $guide['summary'], $guide['text'], $guide['picture']), KnowledgeDemoGuides::all()),
            $this->page($themeKey, 'contact', 'Depots', 'Come and ask at a depot', 'Two depots, one phone number, and a form for questions that can wait until tomorrow.', $this->depotText(), 'dawn', sections: [$this->contactSplitSection($themeKey)], layout: LayoutEnum::System),
            $this->page($themeKey, 'empty', 'No results', 'No guide matches those words', 'Try one plain word, such as stove or deposit. You can also open the full list of guides.', '', 'night'),
            $this->page($themeKey, 'not-found', 'Page not found', 'This page has moved on', 'The address is old or was typed wrong. The guides are all still here.', '', 'night', type: PageTypeEnum::NotFound, layout: LayoutEnum::System),
            $this->page($themeKey, 'cta', 'Find my booking', 'Find my booking', 'Your booking number is at the top of the email we sent when you booked. It starts with a W.', $this->bookingText(), 'woods'),
            $homepage->forSurface(
                surface: 'landing',
                name: self::BRAND . ' Trip help',
                title: 'Help for every part of the trip',
                slug: 'theme-' . $themeKey . '-landing',
                renderDataOverrides: ['summary' => 'What to do before, during and after a trip in one of our vans.'],
                layout: LayoutEnum::Default,
            ),
            $this->page($themeKey, 'search', 'Search results', 'What we found', 'Pages of this site, the newest first.', '', KnowledgeDemoGuides::FIRST_SCREEN, layout: LayoutEnum::Results),
        ];
    }

    /** @param  list<array<string, mixed>>  $sections */
    private function page(string $themeKey, string $surface, string $name, string $title, string $summary, string $content, string $picture, array $sections = [], PageTypeEnum $type = PageTypeEnum::Default, LayoutEnum $layout = LayoutEnum::Default): ThemeDemoPageDefinition
    {
        return new ThemeDemoPageDefinition(
            surface: $surface,
            name: self::BRAND . ' ' . $name,
            title: $title,
            slug: 'theme-' . $themeKey . match ($surface) {
                'homepage' => '',
                'not-found' => '-404',
                default => '-' . $surface,
            },
            content: $content,
            renderData: [
                'summary' => $summary,
                // Without a picture of its own, a page carries the first screen.
                ...($picture === KnowledgeDemoGuides::FIRST_SCREEN ? [] : ['page_image' => 'roadside/' . $picture . '-1']),
                'navigation' => $this->navigation($themeKey),
                'footer' => $this->footer($themeKey),
                ...($sections === [] ? [] : ['sections' => $sections]),
            ],
            type: $type,
            layout: $layout,
            containers: $this->containers($surface, $themeKey),
            widgets: $this->widgets($surface, $themeKey),
        );
    }

    /**
     * The layout containers of a page: its widgets in the `main` container, and the menu of guides in the theme's own
     * `docs-sidebar` area.
     *
     * @return array<string, array<string, mixed>>
     */
    private function containers(string $surface, string $themeKey): array
    {
        // Every page here opens with a widget that carries the page's only main heading, so its text follows without one.
        $pageContent = ['widget_key' => 'page-content', 'occurrence' => 1, 'meta' => ['page_content' => ['content']]];
        $widgets = [];
        $sidebarWidgets = [];

        foreach ($this->bespokeWidgetsForSurface($surface, $themeKey) as $bespokeWidget) {
            $reference = ['widget_key' => $bespokeWidget['key'], 'occurrence' => 1];

            if ($bespokeWidget['component'] === WidgetComponentEnum::DocTreeSidebar->value) {
                $sidebarWidgets[] = $reference;

                continue;
            }

            $widgets[] = $reference;
        }

        // The text stands under the title, and under the list of its headings where there is one.
        $place = $surface === 'detail' ? 2 : 1;

        // Core puts its own words on an error page without any, and the opening has said it already.
        if ($surface !== 'not-found') {
            array_splice($widgets, $place, 0, [$pageContent]);
        }

        return [
            'header' => ['meta' => ['navigation' => $this->navigation($themeKey)], 'widgets' => []],
            'main' => ['meta' => ['html_class' => 'rr-shell'], 'widgets' => $widgets],
            ...($sidebarWidgets === [] ? [] : ['docs-sidebar' => ['widgets' => $sidebarWidgets]]),
            'footer' => ['meta' => ['footer' => $this->footer($themeKey)], 'widgets' => []],
        ];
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
            'picture-links' => WidgetComponentEnum::PictureLinks->value,
            'testimonials' => LayoutWidgetComponentEnum::ApTestimonials->value,
            'process-steps' => LayoutWidgetComponentEnum::ApProcessSteps->value,
            'faq-section' => LayoutWidgetComponentEnum::ApFaqSection->value,
            'default' => LayoutWidgetComponentEnum::Default->value,
            default => throw new InvalidArgumentException("Unknown Knowledge widget type [{$type}]."),
        };
    }

    /**
     * The widgets of each page in order, by type: the one source for the containers and the widgets above.
     *
     * @return array<string, array<string, mixed>>
     */
    private function surfaceWidgetMeta(string $surface, string $themeKey): array
    {
        foreach (KnowledgeDemoGuides::all() as $guide) {
            if ($guide['surface'] === $surface) {
                return $this->guideWidgets($guide);
            }
        }

        return match ($surface) {
            'homepage' => [
                'search-spotlight-hero' => ['variant' => 'full', 'heading' => 'Campervan help, sorted by where you are in the trip'],
                'picture-links' => ['items' => $this->doors()],
                'callout-admonition-system' => $this->phoneBand('Broken down or locked out? Ring now, day or night', "Have the van's name ready. It is painted on the driver's door."),
                'testimonials' => ['columns' => 1],
                'process-steps' => ['background_position' => 'bottom'],
                'faq-section' => [],
                'default' => ['background_image' => KnowledgeDemoGuides::picture('dawn')],
            ],
            'directory' => [
                'search-spotlight-hero' => ['variant' => 'article', 'summary' => 'Every guide we have written for people who hire one of our vans, with the day somebody last checked it.'],
                'version-changelog-surfaces' => [
                    'variant' => 'rows',
                    'heading' => 'All guides, the newest check first',
                    'entries' => $this->guideRows(),
                ],
                'callout-admonition-system' => $this->phoneBand('Not in the list? Ring us', 'Someone answers day and night while a van is out.'),
                'doc-tree-sidebar' => $this->pageMenu('flat-groups'),
            ],
            'contact' => [
                'search-spotlight-hero' => ['variant' => 'article', 'summary' => 'Two depots, one phone number, and a form for questions that can wait until tomorrow.'],
                'contact-split' => $this->contactSplitSection($themeKey),
                'callout-admonition-system' => $this->phoneBand('Stuck on the road? Do not write, ring', "Have the van's name ready. It is painted on the driver's door."),
            ],
            'empty' => [
                'search-spotlight-hero' => ['variant' => 'full', 'heading' => 'No guide matches those words', 'summary' => 'Try one plain word, such as stove or deposit. You can also open the full list of guides.'],
                'picture-links' => ['items' => $this->doors()],
            ],
            'not-found' => [
                'search-spotlight-hero' => ['variant' => 'full', 'heading' => 'This page has moved on', 'summary' => 'The address is old or was typed wrong. The guides are all still here.', 'quickLinks' => [['label' => 'All van guides', 'url' => self::DIRECTORY_URL], ['label' => 'Home', 'url' => '/theme-' . $themeKey]]],
                'picture-links' => ['items' => $this->doors()],
            ],
            'cta' => [
                'search-spotlight-hero' => ['variant' => 'article', 'summary' => 'Your booking number is at the top of the email we sent when you booked. It starts with a W.'],
                'cta' => [
                    'type' => 'cta',
                    'heading' => 'Want to change something?',
                    'summary' => 'Moving your dates is free until 14 days before you collect the van.',
                    'actions' => [
                        ['label' => 'Change or cancel your dates', 'url' => KnowledgeDemoGuides::url('change-dates'), 'style' => 'primary'],
                        ['label' => 'Browse all guides', 'url' => self::DIRECTORY_URL, 'style' => 'secondary'],
                    ],
                ],
            ],
            'search' => [
                'search-spotlight-hero' => ['variant' => 'full', 'heading' => 'What we found', 'quickLinks' => [['label' => 'All van guides', 'url' => self::DIRECTORY_URL], ['label' => 'Ask at a depot', 'url' => self::CONTACT_URL]]],
                'content-listing' => [
                    'type' => 'content-listing',
                    'heading' => 'Pages of this site',
                    'summary' => 'The newest first.',
                    'per_page' => 6,
                    'items' => [],
                ],
            ],
            default => [],
        };
    }

    /**
     * @param  array<string, mixed>  $guide
     * @return array<string, array<string, mixed>>
     */
    private function guideWidgets(array $guide): array
    {
        $headings = [];

        foreach (is_array($guide['headings']) ? $guide['headings'] : [] as $anchor => $label) {
            $headings[] = ['label' => $label, 'anchor' => $anchor === 'words-and-answers' ? 'api-reference-parameter-table' : $anchor];
        }

        $widgets = [
            'search-spotlight-hero' => ['variant' => 'article', 'summary' => $guide['summary'], 'checkedOn' => $guide['checked'], 'checkedBy' => $guide['checkedBy']],
            'doc-tree-sidebar' => $this->pageMenu('nested'),
        ];

        if ($guide['surface'] !== 'detail') {
            return $widgets;
        }

        return [
            ...$widgets,
            'in-article-toc-scroll-spy' => ['variant' => 'rail', 'heading' => 'On this page', 'items' => $headings],
            'api-reference-parameter-table' => [
                'variant' => 'table',
                'heading' => 'Every word the van knows',
                'summary' => 'Send one word in each message.',
                'parameters' => [
                    ['name' => 'BATTERY', 'type' => 'percent', 'required' => false, 'description' => 'What is left in the living battery, and what the heater will use tonight.'],
                    ['name' => 'WATER', 'type' => 'percent', 'required' => false, 'description' => 'Clean water left, and how full the waste tank is.'],
                    ['name' => 'GAS', 'type' => 'percent', 'required' => false, 'description' => 'What is left in the bottle, counted in kettles.'],
                    ['name' => 'WHERE', 'type' => 'map link', 'required' => false, 'description' => 'Where the van is parked. Useful in a large field at night.'],
                    ['name' => 'WARN', 'type' => 'word and number', 'required' => false, 'description' => 'Sends you a message once when water, gas or battery reaches the number.'],
                ],
                'codeSample' => "WARN WATER 20\nWARN GAS 15\nWARN BATTERY 40",
            ],
            'callout-admonition-system' => [
                'variant' => 'block',
                'admonitions' => [
                    ['kind' => 'tip', 'body' => 'Send HELLO before you leave the depot. The van answers with its name, so you know that you saved the right number.'],
                    ['kind' => 'warning', 'body' => 'Never send a message while you drive. Ask your passenger, or stop first.'],
                ],
            ],
            'feedback-footer' => [
                'variant' => 'survey',
                'heading' => 'Did this help?',
                'knowledge_base_collection' => 'guides',
                'knowledge_base_article' => 'ask-the-van',
                'reasons' => [['label' => 'Something is missing'], ['label' => 'It is out of date'], ['label' => 'Hard to follow']],
            ],
        ];
    }

    /** @return list<array<string, mixed>> */
    private function doors(): array
    {
        $door = static fn (string $heading, string $picture, string $alt, array $links, ?string $focus = null): array => [
            'heading' => $heading,
            'picture' => KnowledgeDemoGuides::picture($picture),
            'pictureAlt' => $alt,
            ...($focus === null ? [] : ['pictureFocus' => $focus]),
            'links' => array_map(static fn (string $surface, string $label): array => ['label' => $label, 'url' => KnowledgeDemoGuides::url($surface)], array_keys($links), $links),
        ];

        return [
            $door(KnowledgeDemoGuides::BEFORE, KnowledgeDemoGuides::FIRST_SCREEN, 'Blue campervan with a raised roof parked by the sea', ['what-to-bring' => 'What to bring, and what is in the van', 'second-driver' => 'Add a second driver', 'change-dates' => 'Change or cancel your dates']),
            $door(KnowledgeDemoGuides::ON_THE_ROAD, 'stove', 'Camping stove with a pot of water over a blue flame', ['light-the-stove' => 'Light the stove', 'find-a-pitch' => 'Find a pitch tonight', 'empty-the-water-tank' => 'Empty the water tank']),
            $door(KnowledgeDemoGuides::BRINGING_BACK, 'woods', 'Yellow campervan among autumn trees', ['how-clean-is-clean' => 'How clean is clean', 'running-late' => 'If you are running late', 'deposit' => 'Get your deposit back'], 'end'),
        ];
    }

    /** @return array<string, mixed> */
    private function phoneBand(string $heading, string $text): array
    {
        return ['variant' => 'phone', 'phone' => self::PHONE, 'heading' => $heading, 'text' => $text];
    }

    /** @return list<array<string, string>> */
    private function guideRows(): array
    {
        $guides = KnowledgeDemoGuides::all();
        usort($guides, static fn (array $one, array $other): int => strcmp($other['checked'], $one['checked']));

        return array_map(static fn (array $guide): array => [
            'version' => CarbonImmutable::parse($guide['checked'])->format('j F Y'),
            'changeType' => 'none',
            'title' => $guide['title'],
            'summary' => $guide['summary'],
            'url' => '/' . $guide['slug'],
        ], $guides);
    }

    /** @return array<string, mixed> */
    private function pageMenu(string $variant): array
    {
        $parts = [];

        foreach (KnowledgeDemoGuides::all() as $guide) {
            $parts[$guide['part']][] = ['label' => $guide['title'], 'url' => '/' . $guide['slug']];
        }

        return [
            'variant' => $variant,
            'heading' => 'Van guides',
            'tree' => array_map(static fn (string $label, array $children): array => ['label' => $label, 'children' => $children], array_keys($parts), $parts),
        ];
    }

    private function depotText(): string
    {
        return <<<'HTML'
            <h2>Oban</h2>
            <p>14 Harbour Road. Every day, 8am to 6pm. Park behind the building, where the vans stand.</p>
            <h2>Penrith</h2>
            <p>Unit 2, Station Yard. Friday to Monday, 8am to 6pm. It is four minutes on foot from the station.</p>
            <p>Write to <a href="mailto:help@waysidevans.example">help@waysidevans.example</a>.</p>
            HTML;
    }

    private function bookingText(): string
    {
        return <<<'HTML'
            <ol>
                <li>Search your email for <strong>Wayside Vans</strong>. The number looks like W-20417.</li>
                <li>Cannot find it? Ring us on <a href="tel:01632960733">01632 960 733</a> and give the name of the driver and the day you collect the van.</li>
                <li>Write the number down. The depot asks for it, and so does the breakdown service.</li>
            </ol>
            <h2>What your booking shows</h2>
            <p>The van's name, the depot, the hour we expect you, who may drive, and what is still to pay. If any of it is wrong, tell us before the day itself.</p>
            HTML;
    }

    /**
     * @return array<string, mixed>
     */
    private function contactSplitSection(string $themeKey): array
    {
        $section = [
            ...BuildThemeDemoFormSectionAction::run(
                themeKey: $themeKey,
                heading: 'Ask us something',
                summary: 'Tell us your booking number if you have one.',
                fallbackUrl: 'mailto:' . self::EMAIL,
                fallbackLabel: 'Write to us',
                successMessage: 'Thank you. We answer within one working day.',
            ),
            'type' => 'contact-split',
            'form_name' => 'Your question',
            'form_description' => 'Please fill in every field.',
            'fallback_message' => 'Write to ' . self::EMAIL . ' and we answer within one working day.',
            'address_lines' => [self::BRAND, '14 Harbour Road', 'Oban'],
            'opening_rows' => [
                ['day' => 'Oban, every day', 'hours' => '8am to 6pm'],
                ['day' => 'Penrith, Friday to Monday', 'hours' => '8am to 6pm'],
            ],
            'answer_time' => 'Within one working day.',
        ];

        $fields = $section['fields'];
        data_set($fields, '2.label', 'What is it about?');
        data_set($fields, '2.options', ['before' => 'Before the trip', 'after' => 'After the trip', 'money' => 'Money and deposits', 'other' => 'Something else']);
        $section['fields'] = $fields;

        if (! FormBuilderAvailability::check()) {
            unset($section['form_handle']);
        }

        return $section;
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
                ['label' => 'Van guides', 'url' => self::DIRECTORY_URL],
                ['label' => 'Text the van', 'url' => KnowledgeDemoGuides::url('detail')],
                ['label' => 'Depots', 'url' => self::CONTACT_URL],
            ],
            'ctaLabel' => 'Find my booking',
            'ctaUrl' => self::BOOKING_URL,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function footer(string $themeKey): array
    {
        $columns = [
            [
                'title' => 'Your trip',
                'links' => [
                    ['label' => KnowledgeDemoGuides::BEFORE, 'url' => KnowledgeDemoGuides::url('what-to-bring')],
                    ['label' => KnowledgeDemoGuides::ON_THE_ROAD, 'url' => KnowledgeDemoGuides::url('light-the-stove')],
                    ['label' => KnowledgeDemoGuides::BRINGING_BACK, 'url' => KnowledgeDemoGuides::url('how-clean-is-clean')],
                ],
            ],
            [
                'title' => 'Help',
                'links' => [
                    ['label' => 'All van guides', 'url' => self::DIRECTORY_URL],
                    ['label' => 'Text the van', 'url' => KnowledgeDemoGuides::url('detail')],
                    ['label' => 'Find my booking', 'url' => self::BOOKING_URL],
                ],
            ],
            [
                'title' => 'Contact',
                'links' => [
                    ['label' => self::PHONE, 'url' => 'tel:01632960733'],
                    ['label' => self::EMAIL, 'url' => 'mailto:' . self::EMAIL],
                    ['label' => 'Oban and Penrith depots', 'url' => self::CONTACT_URL],
                ],
            ],
        ];

        return [
            'brand' => self::BRAND,
            'brandName' => self::BRAND,
            'summary' => 'Nineteen campervans for hire from Oban and Penrith.',
            'note' => '© 2026 ' . self::BRAND,
            'legalLinks' => [
                ['label' => 'Changing and cancelling', 'url' => KnowledgeDemoGuides::url('change-dates')],
                ['label' => 'Your deposit', 'url' => KnowledgeDemoGuides::url('deposit')],
            ],
            'items' => $columns,
            'columns' => $columns,
        ];
    }
}
