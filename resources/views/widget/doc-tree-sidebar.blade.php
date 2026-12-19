@php
    $heading = (string) ($widget->getMeta('heading') ?? __('capell-theme-knowledge::sections.doc_tree.heading'));
    $tree = is_array($widget->getMeta('tree')) ? $widget->getMeta('tree') : [];
    $currentUrl = (string) ($widget->getMeta('currentUrl') ?? '');
    $variant = (string) ($widget->getMeta('variant') ?? 'nested');
@endphp

{{--
    `doc-tree-sidebar` — a native `<details>`-based collapsible tree, no JS
    required for expand/collapse (§0.4: near-zero per-theme JS). Rendered
    into the brand-new `docs-sidebar` Layout Builder area (Wave 6, §E).

    Two variants:
    - `nested` (default): folders may contain folders, native `<details>`
      nesting throughout.
    - `flat-groups`: one level of `<details>` groups, each containing only
      leaf links — a flatter, denser index for smaller doc trees.

    `rr-shell` is carried on this widget's root for the same reason
    documented in Night Shift's bespoke widget views.
--}}
@include('capell-theme-knowledge::partials.doc-tree', [
    'heading' => $heading,
    'tree' => $tree,
    'currentUrl' => $currentUrl,
    'variant' => $variant,
    'navClass' => 'rr-shell',
])
