@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;

    $eyebrow = (string) ($widget->getMeta('eyebrow') ?? __('capell-theme-knowledge::sections.search_hero.eyebrow'));
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.search_hero.heading'));
    $summary = (string) ($widget->getMeta('summary') ?? '');
    $searchAction = $knowledgeBaseIntegration->searchAction ?? (string) ($widget->getMeta('searchAction') ?? '#');
    $searchProvided = $knowledgeBaseIntegration->searchProvided ?? (bool) ($widget->getMeta('searchProvided') ?? false);
    $quickLinks = is_array($widget->getMeta('quickLinks')) ? array_slice($widget->getMeta('quickLinks'), 0, 10) : [];
    $safeQuickLinks = collect($quickLinks)
        ->map(static function (mixed $link): array {
            $link = (array) $link;
            $link['url'] = PublicUrlSanitizer::sanitize(data_get($link, 'url')) ?? '#';

            return $link;
        })
        ->values()
        ->all();
    $variant = (string) ($widget->getMeta('variant') ?? 'full');
    $artefact = is_array($widget->getMeta('artefact')) ? $widget->getMeta('artefact') : [];
    $artefactLines = collect(data_get($artefact, 'lines', []))
        ->filter(static fn (mixed $line): bool => is_string($line))
        ->take(14)
        ->values()
        ->all();
    $hasArtefact = $variant !== 'compact' && $artefactLines !== [];
    $tree = is_array($widget->getMeta('tree')) ? $widget->getMeta('tree') : [];
    $hasTree = $variant !== 'compact' && $tree !== [];
@endphp

{{--
    `search-spotlight-hero` — re-scoped from a Cmd+K command palette per the
    programme's feasibility review (§0.4 explicitly bans fuzzy-search command
    palettes/libraries with an unbounded client index): a prominent search
    box plus payload-fed quick links, capped at <= 10 per §0.3.

    Real search integration is provider-resolved: `searchProvided` is set
    by the theme/demo caller when a search package is installed and wires a
    real `searchAction` endpoint. When it is not installed, this view shows
    an explicit integration note and the curated static `quickLinks`, never
    a working-looking form that posts to a same-page no-op.

    Two variants:
    - `full` (default): the full landing hero — heading, summary, search
      box, and quick-link grid.
    - `compact`: a single-row search bar plus a smaller quick-link row, for
      placement as a recurring in-page element (e.g. atop a directory) not
      just the homepage.
--}}
<section
    id="search-spotlight-hero"
    class="rr-shell rr-section"
>
    <div class="rr-section-inner">
        <div
            class="rr-search-hero {{ $variant === 'compact' ? 'rr-search-hero-compact' : '' }} {{ $hasArtefact ? 'rr-search-hero-split' : '' }} {{ $hasTree ? 'rr-search-hero-tree' : '' }}"
        >
            @if ($hasTree)
                @include('capell-theme-knowledge::partials.doc-tree', [
                    'heading' => (string) ($widget->getMeta('treeHeading') ?? __('capell-theme-knowledge::sections.doc_tree.heading')),
                    'tree' => $tree,
                    'currentUrl' => (string) ($widget->getMeta('currentUrl') ?? ''),
                    'variant' => (string) ($widget->getMeta('treeVariant') ?? 'nested'),
                    'navClass' => 'rr-hero-tree',
                ])
            @endif

            <div class="rr-search-hero-main">
                @if ($variant !== 'compact')
                    <div>
                        <p class="rr-eyebrow">{{ $eyebrow }}</p>
                        <{{ $headingLevel ?? 'h1' }}
                            >{{ $heading }}</{{ $headingLevel ?? 'h1' }}
                        >

                        @if ($summary !== '')
                            <p class="rr-lede">{{ $summary }}</p>
                        @endif
                    </div>
                @endif

                @if ($searchProvided)
                    <form
                        action="{{ $searchAction }}"
                        method="get"
                        class="rr-search-box"
                        role="search"
                    >
                        <label
                            for="rr-search-input"
                            class="sr-only"
                        >
                            {{ __('capell-theme-knowledge::sections.search_hero.label') }}
                        </label>
                        <input
                            id="rr-search-input"
                            type="search"
                            name="q"
                            enterkeyhint="search"
                            placeholder="{{ __('capell-theme-knowledge::sections.search_hero.placeholder') }}"
                            required
                        />
                        <button
                            type="submit"
                            class="rr-button rr-button-filled rr-search-submit"
                        >
                            {{ __('capell-theme-knowledge::sections.search_hero.button') }}
                        </button>
                    </form>
                @else
                    <div
                        class="rr-search-unavailable"
                        role="note"
                        data-search-unavailable
                    >
                        <p class="rr-search-unavailable-heading">
                            {{ __('capell-theme-knowledge::sections.search_hero.unavailable_heading') }}
                        </p>
                        <p>{{ __('capell-theme-knowledge::sections.search_hero.unavailable_body') }}</p>
                    </div>
                @endif

                @if ($quickLinks !== [])
                    <p class="rr-toc-heading">{{ __('capell-theme-knowledge::sections.search_hero.quick_links_label') }}</p>
                @endif

                <div class="rr-quick-links">
                    @foreach ($safeQuickLinks as $link)
                        <a
                            href="{{ data_get($link, 'url', '#') }}"
                            class="rr-quick-link"
                        >
                            <span
                                class="rr-quick-link-tag"
                                >{{ data_get($link, 'tag', '') }}</span
                            >
                            <span>{{ data_get($link, 'label', '') }}</span>
                        </a>
                    @endforeach
                </div>
            </div>

            @if ($hasArtefact)
                <figure
                    class="rr-hero-artefact"
                    aria-label="{{ data_get($artefact, 'label', '') }}"
                >
                    <figcaption class="rr-hero-artefact-label">
                        {{ data_get($artefact, 'label', '') }}
                    </figcaption>
                    <pre
                        class="rr-hero-artefact-code"
                    ><code>{{ implode("\n", $artefactLines) }}</code></pre>
                </figure>
            @endif
        </div>
    </div>
</section>
