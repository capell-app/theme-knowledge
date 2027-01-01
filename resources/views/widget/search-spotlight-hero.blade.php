@php
    use Capell\Core\Support\Content\PageHeading;
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\ThemeKnowledge\Support\PageHead;

    $smallLine = trim((string) $widget->getMeta('eyebrow'));
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.search_hero.heading'));
    $summary = (string) ($widget->getMeta('summary') ?? '');
    $searchAction = $knowledgeBaseIntegration->searchAction ?? (string) ($widget->getMeta('searchAction') ?? '#');
    $searchProvided = $knowledgeBaseIntegration->searchProvided ?? (bool) ($widget->getMeta('searchProvided') ?? false);
    $quickLinks = is_array($widget->getMeta('quickLinks')) ? array_slice($widget->getMeta('quickLinks'), 0, 10) : [];
    $safeQuickLinks = collect($quickLinks)
        ->map(static function (mixed $link): array {
            $link = (array) $link;
            $link['url'] = PublicUrlSanitizer::sanitize(data_get($link, 'url'));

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
    // The compact strip is only a search box and links: with neither, there is nothing to draw.
    $hasContent = $variant !== 'compact' || $searchProvided || $quickLinks !== [];
    $ownHeading = trim((string) $widget->getMeta('heading'));
    $articleHeading = $ownHeading ?: PageHead::title();
    $checkedOn = trim((string) $widget->getMeta('checkedOn'));
    $checkedBy = trim((string) $widget->getMeta('checkedBy'));
@endphp

{{--
    `search-spotlight-hero` - the opening of a help site, with at most ten links.

    The search box is drawn only where a search package answers it. Without one
    there is no form, and no note about it.

    - `full` (default): heading, summary, search box and links on the evening
      blue band under the header.
    - `compact`: the search box and links alone, for the top of any other page.
    - `article`: the title of a guide on plain paper, with who checked it and when.
--}}
@if ($variant === 'article')
    @if ($articleHeading !== '' || $summary !== '')
        <header class="rr-shell rr-section rr-article-head">
            <div class="rr-section-inner">
                @if ($smallLine !== '')
                    <p class="rr-eyebrow">{{ $smallLine }}</p>
                @endif

                @if ($articleHeading !== '')
                    <{{ $headingLevel ?? 'h1' }}
                        >{{ PageHeading::show($ownHeading === '' ? PageHead::heading() : null, $articleHeading) }}</{{ $headingLevel ?? 'h1' }}
                    >
                @endif

                @if ($summary !== '')
                    <p class="rr-lede">{{ $summary }}</p>
                @endif

                @if ($checkedOn !== '' || $checkedBy !== '')
                    <p class="rr-checked">
                        @if ($checkedOn !== '')
                            {{ __('capell-theme-knowledge::sections.article.checked') }}
                            <time
                                @if (preg_match('/^\d{4}-\d{2}-\d{2}/', $checkedOn) === 1) datetime="{{ substr($checkedOn, 0, 10) }}" @endif
                                >{{ PageHead::date($checkedOn) }}</time
                            >{{ $checkedBy !== '' ? ', ' . $checkedBy : '' }}
                        @else
                            {{ $checkedBy }}
                        @endif
                    </p>
                @endif

                @if ($safeQuickLinks !== [])
                    <div class="rr-quick-links">
                        @foreach ($safeQuickLinks as $link)
                            <a
                                @if (filled($link['url'])) href="{{ $link['url'] }}" @endif
                                class="rr-quick-link"
                            >
                                <span>{{ data_get($link, 'label', '') }}</span>
                            </a>
                        @endforeach
                    </div>
                @endif
            </div>
        </header>
        {{-- Said last, so an opening that fails leaves the heading to Page content. --}}
        @php
            if (($headingLevel ?? 'h1') === 'h1') {
                PageHead::standsAbovePageContent($articleHeading, $widget, $container ?? [], $widgetData ?? []);
            }
        @endphp
    @endif
@elseif ($hasContent)
    <section
        id="search-spotlight-hero"
        class="rr-shell rr-section {{ $variant === 'compact' ? 'rr-search-strip' : 'rr-opening' }}"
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
                            @if ($smallLine !== '')
                                <p class="rr-eyebrow">{{ $smallLine }}</p>
                            @endif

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
                                class="rr-search-submit"
                            >
                                {{ __('capell-theme-knowledge::sections.search_hero.button') }}
                            </button>
                        </form>
                    @endif

                    @if ($quickLinks !== [])
                        <p class="rr-quick-links-title">{{ __('capell-theme-knowledge::sections.search_hero.quick_links_label') }}</p>
                        <div class="rr-quick-links">
                            @foreach ($safeQuickLinks as $link)
                                <a
                                    @if (filled($link['url'])) href="{{ $link['url'] }}" @endif
                                    class="rr-quick-link"
                                >
                                    @if (filled(data_get($link, 'tag')))
                                        <span
                                            class="rr-quick-link-tag"
                                            >{{ data_get($link, 'tag') }}</span
                                        >
                                    @endif

                                    <span
                                        >{{ data_get($link, 'label', '') }}</span
                                    >
                                </a>
                            @endforeach
                        </div>
                    @endif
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
@endif
