@php
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.feedback.heading'));
    $reasonMeta = is_array($widget->getMeta('reasons')) ? $widget->getMeta('reasons') : [];
    $reasons = [];

    foreach ($reasonMeta as $reason) {
        $reasonLabel = is_string($reason) ? $reason : data_get($reason, 'label');

        if (is_string($reasonLabel) && $reasonLabel !== '') {
            $reasons[] = $reasonLabel;
        }
    }

    $variant = (string) ($widget->getMeta('variant') ?? 'simple');
    $feedbackProvided = ($knowledgeBaseIntegration->feedbackProvided ?? false) === true;
@endphp

{{--
    `feedback-footer` — "was this page helpful" style footer widget. A real
    Knowledge Base route produces a cache-safe POST form. Without that
    route, the widget renders nothing. It never reaches into any admin/editing surface.

    Two variants:
    - `simple` (default): a single yes/no choice row.
    - `survey`: adds optional reason choices to the live feedback form.
--}}
@if ($feedbackProvided)
    <section
        id="feedback-footer"
        class="rr-shell rr-section rr-feedback-section"
    >
        <div class="rr-section-inner">
            <div class="rr-feedback">
                <h2 class="rr-toc-heading">{{ $heading }}</h2>

                {{-- The public endpoint is deliberately CSRF-exempt so this form remains safe in cached HTML. --}}
                <form
                    method="post"
                    action="{{ $knowledgeBaseIntegration->feedbackAction }}"
                    class="rr-feedback-form"
                >
                    @if ($variant === 'survey' && $reasons !== [])
                        <fieldset class="rr-feedback-reasons">
                            <legend>
                                {{ __('capell-theme-knowledge::sections.feedback.reason_heading') }}
                            </legend>
                            <div class="rr-feedback-reason-options">
                                @foreach ($reasons as $reasonLabel)
                                    <label class="rr-feedback-reason">
                                        <input
                                            type="radio"
                                            name="comment"
                                            value="{{ $reasonLabel }}"
                                        />
                                        <span>{{ $reasonLabel }}</span>
                                    </label>
                                @endforeach
                            </div>
                        </fieldset>
                    @endif

                    <div class="rr-feedback-choices">
                        <button
                            type="submit"
                            name="helpful"
                            value="1"
                            class="rr-feedback-choice"
                        >
                            {{ __('capell-theme-knowledge::sections.feedback.yes') }}
                        </button>
                        <button
                            type="submit"
                            name="helpful"
                            value="0"
                            class="rr-feedback-choice"
                        >
                            {{ __('capell-theme-knowledge::sections.feedback.no') }}
                        </button>
                    </div>
                </form>
            </div>
        </div>
    </section>
@endif
