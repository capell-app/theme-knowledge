@php
    use Capell\Core\Support\Security\PublicUrlSanitizer;
    use Capell\FoundationTheme\Support\LayoutChromeContent;
    use Capell\Frontend\Facades\Frontend;

    $site = Frontend::site();
    $navigation = LayoutChromeContent::navigation(Frontend::layout());
    $showsSiteDetails = $navigation === [];
    $siteTitle = $site?->translation?->title ?? $site?->name;
    $homeUrl = $site?->siteDomain?->url ?? '/';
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
    $currentPath = '/' . trim(request()->path(), '/');
    $safeLinks = collect($links)
        ->map(static function (mixed $link) use ($homeUrl, $currentPath): array {
            $link = (array) $link;
            $link['url'] = PublicUrlSanitizer::sanitize(data_get($link, 'url', data_get($link, 'href'))) ?? $homeUrl;
            $link['active'] = $link['url'] === $currentPath;

            return $link;
        })
        ->values()
        ->all();
@endphp

{{--
    Knowledge's header, wired through `Theme::meta.header_file`. A layout that
    carries its own navigation, as the demo layouts do, shows that. Every other
    page shows the site's own logo and menu, drawn by Foundation's header.

    `rr-shell` is on this element because there is no page-level wrapper: the
    `--rr-*` tokens in `resources/css/theme-knowledge.css` resolve from it.
--}}
@if ($showsSiteDetails)
    <x-capell::header.index shell-class="rr-shell rr-site-header" />
@else
    <header class="rr-shell rr-navbar">
        <nav
            class="rr-navbar-inner"
            data-header-row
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
                        <a
                            href="{{ data_get($link, 'url', $homeUrl) }}"
                            @if ($link['active']) aria-current="page" @endif
                        >
                            {{ data_get($link, 'label', data_get($link, 'title', '')) }}
                        </a>
                    </li>
                @endforeach
            </ul>

            @if (filled($ctaLabel) && filled($ctaUrl))
                <a
                    class="rr-button rr-button-filled"
                    data-header-part
                    href="{{ $ctaUrl }}"
                >
                    {{ $ctaLabel }}
                </a>
            @endif

            {!!
                view('capell-theme-foundation::theme.partials.mobile-navigation', [
                    'links' => $safeLinks,
                ])->render()
            !!}
        </nav>
    </header>

    @include('capell-theme-foundation::theme.partials.header-fit')
@endif

<span
    id="main-content"
    tabindex="-1"
></span>
