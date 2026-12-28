@php
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.api_table.heading'));
    $summary = (string) ($widget->getMeta('summary') ?? '');
    $parameters = is_array($widget->getMeta('parameters')) ? array_slice($widget->getMeta('parameters'), 0, 100) : [];
    $codeSample = (string) ($widget->getMeta('codeSample') ?? '');
    $variant = (string) ($widget->getMeta('variant') ?? 'table');
@endphp

{{--
    `api-reference-parameter-table` - at most a hundred rows, and an example that can be copied.

    - `table` (default): a table, whose rows stack on a phone.
    - `cards`: one card for each row.
--}}
@if ($parameters !== [] || $codeSample !== '')
    <section
        id="api-reference-parameter-table"
        class="rr-shell rr-section"
    >
        <div class="rr-section-inner">
            <h2>{{ $heading }}</h2>

            @if ($summary !== '')
                <p class="rr-lede">{{ $summary }}</p>
            @endif

            @if ($variant === 'cards')
                <div class="rr-api-cards">
                    @foreach ($parameters as $parameter)
                        <div class="rr-api-card">
                            <span
                                class="rr-api-param-name"
                                >{{ data_get($parameter, 'name', '') }}</span
                            >
                            <span
                                class="rr-type-badge {{ data_get($parameter, 'required', false) ? 'rr-type-badge-required' : '' }}"
                            >
                                {{ data_get($parameter, 'type', '') }}
                            </span>
                            <p>{{ data_get($parameter, 'description', '') }}</p>
                        </div>
                    @endforeach
                </div>
            @elseif ($parameters !== [])
                <div class="rr-api-table">
                    <table>
                        <thead>
                            <tr>
                                <th scope="col">
                                    {{ __('capell-theme-knowledge::sections.api_table.column_name') }}
                                </th>
                                <th scope="col">
                                    {{ __('capell-theme-knowledge::sections.api_table.column_type') }}
                                </th>
                                <th scope="col">
                                    {{ __('capell-theme-knowledge::sections.api_table.column_description') }}
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($parameters as $parameter)
                                <tr>
                                    <td class="rr-api-param-name">
                                        {{ data_get($parameter, 'name', '') }}
                                    </td>
                                    <td>
                                        <span
                                            class="rr-type-badge {{ data_get($parameter, 'required', false) ? 'rr-type-badge-required' : '' }}"
                                        >
                                            {{ data_get($parameter, 'type', '') }}
                                        </span>
                                    </td>
                                    <td>
                                        {{ data_get($parameter, 'description', '') }}
                                    </td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                </div>
            @endif

            @if ($codeSample !== '')
                <div class="rr-copy-block">
                    <pre
                        class="rr-code-block"
                    ><code data-copy-source>{{ $codeSample }}</code></pre>
                    <button
                        type="button"
                        class="rr-copy-button"
                        data-copy-trigger
                        aria-label="{{ __('capell-theme-knowledge::sections.api_table.copy_label') }}"
                    >
                        {{ __('capell-theme-knowledge::sections.api_table.copy_button') }}
                    </button>
                </div>

                {{--
                    Inline Clipboard API hydration (~0.5KB), kept as an inline
                    script for a single small per-widget behaviour that has no
                    shared Foundation module equivalent (§0.4 budget: per-theme
                    custom JS ~0-2KB). Delegated (not per-button) so multiple
                    instances of this widget on one page only need one listener.
                --}}
                <script{!! ($nonce = app(\Illuminate\Foundation\Vite::class)->cspNonce()) !== null && $nonce !== '' ? ' nonce="' . e($nonce) . '"' : '' !!}>
                    document.addEventListener('click', function (event) { var
                    trigger = event.target.closest('[data-copy-trigger]'); if
                    (!trigger) { return; } var block =
                    trigger.closest('.rr-copy-block'); var source = block ?
                    block.querySelector('[data-copy-source]') : null; if
                    (!source || !navigator.clipboard) { return; }
                    navigator.clipboard.writeText(source.textContent ||
                    '').then(function () { trigger.dataset.copyState = 'copied';
                    window.setTimeout(function () { delete
                    trigger.dataset.copyState; }, 1500); }); });
                    </script>

            @endif
        </div>
    </section>
@endif
