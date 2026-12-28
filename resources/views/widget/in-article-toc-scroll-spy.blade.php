@php
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.toc.heading'));
    $items = is_array($widget->getMeta('items')) ? $widget->getMeta('items') : [];
    $variant = (string) ($widget->getMeta('variant') ?? 'rail');
@endphp

{{--
    `in-article-toc-scroll-spy` - the headings of the page as links. Foundation's `scroll-spy.js` marks the one being
    read with `aria-current="true"`.
--}}
@if ($items !== [])
    <div class="rr-shell rr-toc-section">
        <div class="rr-section-inner">
            <nav
                class="rr-toc {{ $variant === 'inline' ? 'rr-toc-inline' : '' }}"
                data-scroll-spy
                aria-label="{{ $heading }}"
            >
                <p class="rr-toc-heading">{{ $heading }}</p>

                @foreach ($items as $item)
                    <a href="#{{ data_get($item, 'anchor', '') }}">
                        {{ data_get($item, 'label', '') }}
                    </a>
                @endforeach
            </nav>
        </div>
    </div>
@endif
