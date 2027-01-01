@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\FoundationTheme\Support\BreakableAddress;
    use Capell\FoundationTheme\Support\LayoutChromeContent;
    use Capell\Frontend\Facades\Frontend;

    $site = Frontend::site();
    $footer = LayoutChromeContent::footer(Frontend::layout());
    $showsSiteDetails = $footer === [];
    $siteTitle = $site?->translation?->title ?? $site?->name;
    $footer = array_replace(['brand' => $siteTitle, 'note' => __('capell-theme-knowledge::generic.footer_note')], $footer);
    $columns = data_get($footer, 'items', data_get($footer, 'columns', []));
    $columns = is_array($columns) ? $columns : [];
    $legalLinks = collect(is_array(data_get($footer, 'legalLinks')) ? data_get($footer, 'legalLinks') : [])
        ->map(static fn (mixed $link): array => ['label' => (string) data_get($link, 'label'), 'url' => PublicUrlSanitizer::sanitize(data_get($link, 'url'))])
        ->filter(static fn (array $link): bool => $link['label'] !== '' && filled($link['url']))
        ->values()
        ->all();
@endphp

{{--
    Knowledge's footer, wired through `Theme::meta.footer_file`. A layout that
    carries its own footer content, as the demo layouts do, shows that. Every
    other page shows the site's own details, drawn by Foundation's footer.
--}}
@if ($showsSiteDetails)
    <x-capell::footer.index shell-class="rr-shell rr-site-footer" />
@else
    <footer
        id="footer"
        class="rr-shell rr-section rr-footer"
    >
        <h2 class="sr-only">
            {{ __('capell-theme-knowledge::generic.footer') }}
        </h2>

        <div class="rr-section-inner">
            <div class="rr-footer-grid">
                <div class="rr-footer-brand">
                    <p class="rr-footer-wordmark">{{ data_get($footer, 'brand', $siteTitle) }}</p>
                    @if (filled(data_get($footer, 'summary')))
                        <p class="rr-footer-summary">{{ data_get($footer, 'summary') }}</p>
                    @endif
                </div>

                @foreach ($columns as $column)
                    <section>
                        <h3 class="rr-footer-heading">
                            {{ data_get($column, 'title', data_get($column, 'heading', '')) }}
                        </h3>
                        <ul class="rr-footer-links">
                            @foreach (data_get($column, 'links', []) as $link)
                                @php
                                    $safeLinkUrl = is_array($link) ? PublicUrlSanitizer::sanitize(data_get($link, 'url', data_get($link, 'href'))) : null;
                                @endphp
                                <li>
                                    @if (filled($safeLinkUrl))
                                        <a href="{{ $safeLinkUrl }}">
                                            <span
                                                >{{ BreakableAddress::html(data_get($link, 'label', data_get($link, 'title', ''))) }}</span
                                            >
                                        </a>
                                    @else
                                        {{ is_array($link) ? data_get($link, 'label', data_get($link, 'title', '')) : $link }}
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                    </section>
                @endforeach
            </div>

            @if (filled(data_get($footer, 'note')) || $legalLinks !== [])
                <div
                    class="rr-footer-base"
                    data-privacy-consent-place
                >
                    @if (filled(data_get($footer, 'note')))
                        <span>{{ data_get($footer, 'note') }}</span>
                    @endif

                    @foreach ($legalLinks as $link)
                        <a href="{{ $link['url'] }}">{{ $link['label'] }}</a>
                    @endforeach
                </div>
            @endif
        </div>
    </footer>
@endif
