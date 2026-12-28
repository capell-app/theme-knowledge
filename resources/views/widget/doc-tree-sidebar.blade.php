@php
    use Capell\ThemeKnowledge\Support\PageTree;

    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.doc_tree.heading'));
    $tree = is_array($widget->getMeta('tree')) ? $widget->getMeta('tree') : [];
    $currentUrl = PageTree::current($widget->getMeta('currentUrl'));
    $neighbours = PageTree::neighbours($tree, $currentUrl);
    $variant = (string) ($widget->getMeta('variant') ?? 'nested');
@endphp

{{--
    `doc-tree-sidebar` - the pages of a manual as groups that open and close, without a script. It stands in the
    `docs-sidebar` area beside the text.

    - `nested` (default): only the group of the page being read is open.
    - `flat-groups`: every group is open.

    The pages before and after the one being read follow the text, in the order of the groups.
--}}
@if ($neighbours['previous'] !== null || $neighbours['next'] !== null)
    <nav
        class="rr-shell rr-way"
        aria-label="{{ __('capell-theme-knowledge::sections.way.label') }}"
    >
        @foreach (['previous' => 'prev', 'next' => 'next'] as $side => $relation)
            @if ($neighbours[$side] !== null)
                <a
                    href="{{ $neighbours[$side]['url'] }}"
                    rel="{{ $relation }}"
                    class="rr-way-link rr-way-{{ $side }}"
                >
                    <span
                        class="rr-way-side"
                        >{{ __('capell-theme-knowledge::sections.way.' . $side) }}</span
                    >
                    <span
                        class="rr-way-title"
                        >{{ $neighbours[$side]['label'] }}</span
                    >
                </a>
            @endif
        @endforeach
    </nav>
@endif

@if ($tree !== [])
    @include('capell-theme-knowledge::partials.doc-tree', [
        'heading' => $heading,
        'tree' => $tree,
        'currentUrl' => $currentUrl,
        'variant' => $variant,
        'navClass' => 'rr-shell rr-tree-nav',
    ])
@endif
