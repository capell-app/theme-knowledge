@php
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.changelog.heading'));
    $summary = (string) ($widget->getMeta('summary') ?? '');
    $entries = is_array($widget->getMeta('entries')) ? $widget->getMeta('entries') : [];
    $variant = (string) ($widget->getMeta('variant') ?? 'rows');
@endphp

{{--
    `version-changelog-surfaces` - what changed, newest first. The version may be a date. A label is drawn only for a
    change that has one.

    - `rows` (default): ruled rows.
    - `timeline`: the same changes along a line.
--}}
@if ($entries !== [])
    <section
        id="version-changelog-surfaces"
        class="rr-shell rr-section rr-section-raised"
    >
        <div class="rr-section-inner">
            <h2>{{ $heading }}</h2>

            @if ($summary !== '')
                <p class="rr-lede">{{ $summary }}</p>
            @endif

            <div
                class="{{ $variant === 'timeline' ? 'rr-changelog-timeline' : 'rr-changelog' }}"
            >
                @foreach ($entries as $entry)
                    @php
                        $changeType = (string) data_get($entry, 'changeType', 'none');
                        $entryUrl = \Capell\Core\Support\Security\PublicUrlSanitizer::sanitize(data_get($entry, 'url'));
                        $flagClass = match ($changeType) {
                            'breaking' => 'rr-changelog-flag-breaking',
                            'minor' => 'rr-changelog-flag-minor',
                            default => 'rr-changelog-flag-patch',
                        };
                        $flagLabel = match ($changeType) {
                            'breaking' => __('capell-theme-knowledge::sections.changelog.flag_breaking'),
                            'minor' => __('capell-theme-knowledge::sections.changelog.flag_minor'),
                            default => __('capell-theme-knowledge::sections.changelog.flag_patch'),
                        };
                    @endphp

                    <article class="rr-changelog-row">
                        <span class="rr-changelog-version">
                            {{ data_get($entry, 'version', '') }}
                        </span>

                        <div>
                            @if ($changeType !== 'none')
                                <span
                                    class="rr-changelog-flag {{ $flagClass }}"
                                    >{{ $flagLabel }}</span
                                >
                            @endif

                            <h3>
                                @if (filled($entryUrl))
                                    <a
                                        href="{{ $entryUrl }}"
                                        >{{ data_get($entry, 'title', '') }}</a
                                    >
                                @else
                                    {{ data_get($entry, 'title', '') }}
                                @endif
                            </h3>
                            @if (filled(data_get($entry, 'summary')))
                                <p>{{ data_get($entry, 'summary') }}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
