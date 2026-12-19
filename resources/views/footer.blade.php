@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\Frontend\Facades\Frontend;
    use Capell\LayoutBuilder\Support\LayoutContainerVisibility;

    $site = Frontend::site();
    $layout = Frontend::layout();
    // A container the editor hid renders nothing, its navigation or footer data included.
    $containers = LayoutContainerVisibility::visible($layout?->containers);
    $siteTitle = $site?->translation?->title ?? $site?->name;
    // Any visible container placed in the footer area counts, not only the one keyed `footer`.
    $hasFooterWidgets = collect(is_array($containers) ? $containers : [])
        ->contains(static fn (mixed $container, int|string $key): bool => is_array($container)
            && ($key === 'footer' || data_get($container, 'meta.area') === 'footer')
            && (array_key_exists('widgets', $container) ? filled($container['widgets']) : ($container !== [] && array_is_list($container))));
    $footer = data_get($containers, 'footer.meta.footer', []);
    $footer = is_array($footer) ? $footer : [];
    $footer = array_replace(['brand' => $siteTitle], $footer);
    $columns = data_get($footer, 'items', data_get($footer, 'columns', []));
    $columns = is_array($columns) ? $columns : [];
@endphp

{{--
    Knowledge's own footer chrome, wired through `Theme::meta.footer_file`
    (see `layout/index.blade.php`'s `<x-dynamic-component>` fallback) —
    mirrors `capell-theme-platform::footer` exactly.

    Renders configured footer widgets when an admin supplies them. Otherwise,
    the demo's container metadata supplies the complete documentation footer.
--}}
<footer
    id="footer"
    class="rr-shell rr-section rr-footer"
>
    <h2 class="sr-only">{{ __('capell-theme-knowledge::generic.footer') }}</h2>

    <div class="rr-section-inner">
        @if ($hasFooterWidgets)
            <div class="rr-footer-brand">
                <p class="rr-footer-wordmark">{{ $siteTitle }}</p>
            </div>

            <x-capell::layout.area
                area="footer"
                :layout="$layout"
            />
        @else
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
                                            {{ data_get($link, 'label', data_get($link, 'title', '')) }}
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

            <div class="rr-footer-base">
                <span
                    >{{ __('capell-theme-knowledge::generic.footer_note') }}</span
                >
            </div>
        @endif
    </div>
</footer>
