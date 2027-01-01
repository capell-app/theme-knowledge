@php
    use Capell\ThemeKnowledge\Support\PictureLinks;

    $heading = trim((string) $widget->getMeta('heading'));
    $panels = PictureLinks::panels($widget->getMeta('items'));
@endphp

{{--
    `picture-links` - two to four tall pictures side by side, each with a heading and the answers people want most.
    A panel without a picture is a plain coloured one.
--}}
@if ($panels !== [])
    <section
        class="rr-shell rr-doors"
        data-doors="{{ count($panels) }}"
    >
        @if ($heading !== '')
            <h2 class="rr-doors-title">{{ $heading }}</h2>
        @endif

        <div class="rr-doors-row">
            @foreach ($panels as $panel)
                <div
                    @class([
                        'rr-door',
                        'rr-door-plain' => $panel['picture'] === null,
                        'rr-door-focus-' . $panel['position'] => $panel['position'] !== null,
                    ])
                >
                    @if ($panel['picture'] !== null)
                        <x-capell::image-source
                            :image="$panel['picture']"
                            :alt="$panel['alt']"
                            :fetchpriority="$loop->first ? 'high' : null"
                        />
                        {{-- With several links a click on the picture could mean any of them. --}}
                        @if (count($panel['links']) === 1)
                            <x-capell-block-library::picture-link
                                :url="$panel['links'][0]['url']"
                                class="-z-1"
                            />
                        @endif
                    @endif

                    @if ($panel['heading'] !== '' || $panel['links'] !== [])
                        <div class="rr-door-words">
                            @if ($panel['heading'] !== '')
                                <{{ $heading === '' ? 'h2' : 'h3' }}
                                    class="rr-door-heading"
                                    >{{ $panel['heading'] }}</{{ $heading === '' ? 'h2' : 'h3' }}
                                >
                            @endif

                            @if ($panel['links'] !== [])
                                <ul class="rr-door-links">
                                    @foreach ($panel['links'] as $link)
                                        <li>
                                            @if (filled($link['url']))
                                                <a
                                                    href="{{ $link['url'] }}"
                                                    >{{ $link['label'] }}</a
                                                >
                                            @else
                                                {{ $link['label'] }}
                                            @endif
                                        </li>
                                    @endforeach
                                </ul>
                            @endif
                        </div>
                    @endif
                </div>
            @endforeach
        </div>
    </section>
@endif
