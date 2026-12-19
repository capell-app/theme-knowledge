@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\Frontend\Facades\Frontend;
    use Capell\LayoutBuilder\Support\LayoutContainerVisibility;

    $site = Frontend::site();
    $layout = Frontend::layout();
    // A container the editor hid renders nothing, its navigation or footer data included.
    $containers = LayoutContainerVisibility::visible($layout?->containers);
    $siteTitle = $site?->translation?->title ?? $site?->name;
    $homeUrl = $site?->siteDomain?->url ?? '/';
    $headerWidgets = data_get($containers, 'header.widgets', []);
    $hasHeaderWidgets = is_array($headerWidgets) && $headerWidgets !== [];
    $navigation = data_get($containers, 'header.meta.navigation', []);
    $navigation = is_array($navigation) ? $navigation : [];
    $navigation = array_replace([
        'brand' => $siteTitle,
        'homeUrl' => $homeUrl,
        'items' => [],
    ], $navigation);
    $links = data_get($navigation, 'items', []);
    $links = is_array($links) ? $links : [];
    $ctaLabel = data_get($navigation, 'ctaLabel', data_get($navigation, 'cta_label'));
    $ctaUrl = PublicUrlSanitizer::sanitize(data_get($navigation, 'ctaUrl', data_get($navigation, 'cta_url')));
    $safeNavHomeUrl = PublicUrlSanitizer::sanitize(data_get($navigation, 'homeUrl', $homeUrl)) ?? $homeUrl;
    $safeLinks = collect($links)
        ->map(static function (mixed $link): array {
            $link = (array) $link;
            $link['url'] = PublicUrlSanitizer::sanitize(data_get($link, 'url', data_get($link, 'href'))) ?? $homeUrl;

            return $link;
        })
        ->values()
        ->all();
@endphp

{{--
    Knowledge's own header chrome, wired through `Theme::meta.header_file`
    (see `layout/index.blade.php`'s `<x-dynamic-component>` fallback and
    `KnowledgeThemeServiceProvider::registerLayoutAreas()`'s docblock) —
    mirrors `capell-theme-platform::header.index` exactly.

    Renders configured header widgets when an admin supplies them. Otherwise,
    the demo's container metadata supplies Knowledge's complete docs-native
    navigation, including the shared keyboard-operable mobile disclosure.

    `rr-shell` is carried on this element (rather than a page-level wrapper,
    which does not exist since this theme is definition-only) so the
    `--rr-*` token derivations and `@container rr-tokens style(--theme-*: ...)`
    rules in `resources/css/theme-knowledge.css` still resolve here.
--}}
<header class="rr-shell rr-navbar">
    @if ($hasHeaderWidgets)
        <div class="rr-navbar-inner">
            <a
                href="{{ $homeUrl }}"
                class="rr-navbar-brand"
            >
                <span class="rr-navbar-wordmark">{{ $siteTitle }}</span>
            </a>

            <x-capell::layout.area
                area="header"
                :layout="$layout"
            />
        </div>
    @else
        <nav
            class="rr-navbar-inner"
            aria-label="{{ __('capell-theme-knowledge::generic.primary_navigation') }}"
        >
            <a
                href="{{ $safeNavHomeUrl }}"
                class="rr-navbar-brand"
            >
                <span class="rr-navbar-wordmark">
                    {{ data_get($navigation, 'brand', $siteTitle) }}
                </span>
            </a>

            <ul class="rr-navbar-links capell-desktop-nav">
                @foreach ($safeLinks as $link)
                    <li>
                        <a href="{{ data_get($link, 'url', $homeUrl) }}">
                            {{ data_get($link, 'label', data_get($link, 'title', '')) }}
                        </a>
                    </li>
                @endforeach
            </ul>

            @if (filled($ctaLabel) && filled($ctaUrl))
                <a
                    class="rr-button rr-button-filled capell-desktop-nav-action"
                    href="{{ $ctaUrl }}"
                >
                    {{ $ctaLabel }}
                </a>
            @endif

            {!!
                view('capell-theme-foundation::theme.partials.mobile-navigation', [
                    'links' => $safeLinks,
                    'ctaLabel' => $ctaLabel,
                    'ctaUrl' => $ctaUrl,
                ])->render()
            !!}
        </nav>
    @endif
</header>

<span
    id="main-content"
    tabindex="-1"
></span>
