@php
    $admonitions = is_array($widget->getMeta('admonitions')) ? $widget->getMeta('admonitions') : [];
    $variant = (string) ($widget->getMeta('variant') ?? 'block');
    $phone = trim((string) $widget->getMeta('phone'));
    $digits = (string) preg_replace('/[^0-9+]/', '', (string) preg_replace('/\(0\)/', '', $phone));
    $phoneUrl = strlen($digits) >= 3 && preg_match('/\p{L}/u', $phone) !== 1 ? 'tel:' . $digits : null;
    $bandHeading = trim((string) $widget->getMeta('heading'));
    $bandText = trim((string) $widget->getMeta('text'));
    $kindOf = static fn (mixed $admonition): string => in_array(data_get($admonition, 'kind'), ['tip', 'warning', 'danger'], true) ? (string) data_get($admonition, 'kind') : 'note';
@endphp

{{--
    `callout-admonition-system` - what a reader must not miss.

    - `block` (default) and `inline`: notes, tips and warnings.
    - `phone`: one number across the page in the lamp colour, for the case that cannot wait.
--}}
@if ($variant === 'phone' && ($phone !== '' || $bandHeading !== '' || $bandText !== ''))
    <section class="rr-shell rr-section rr-phone">
        <div class="rr-section-inner">
            @if ($phone !== '')
                <p class="rr-phone-line">
                    @if ($phoneUrl !== null)
                        <a
                            href="{{ $phoneUrl }}"
                            class="rr-phone-number"
                            >{{ $phone }}</a
                        >
                    @else
                        <span class="rr-phone-number">{{ $phone }}</span>
                    @endif
                </p>
            @endif

            @if ($bandHeading !== '' || $bandText !== '')
                <div>
                    @if ($bandHeading !== '')
                        <h2>{{ $bandHeading }}</h2>
                    @endif

                    @if ($bandText !== '')
                        <p>{{ $bandText }}</p>
                    @endif
                </div>
            @endif
        </div>
    </section>
@endif

@if ($variant !== 'phone' && $admonitions !== [])
    <section
        id="callout-admonition-system"
        class="rr-shell rr-section rr-notes-section"
    >
        <div class="rr-section-inner">
            <div class="rr-notes">
                @foreach ($admonitions as $admonition)
                    <div
                        class="rr-admonition rr-admonition-{{ $kindOf($admonition) }} {{ $variant === 'inline' ? 'rr-admonition-inline' : '' }}"
                    >
                        <p class="rr-admonition-label">{{ __('capell-theme-knowledge::sections.admonitions.label_' . $kindOf($admonition)) }}</p>
                        <p>{{ data_get($admonition, 'body', '') }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    </section>
@endif
