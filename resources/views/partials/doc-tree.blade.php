@php
    use Capell\ThemeKnowledge\Support\PageTree;
@endphp

<nav
    class="{{ $navClass ?? '' }}"
    aria-label="{{ $heading }}"
>
    <p class="rr-toc-heading">{{ $heading }}</p>

    <div
        class="rr-tree"
        data-doc-tree-variant="{{ $variant }}"
    >
        {{-- A menu used on many pages marks the one that is being read. --}}
        @include('capell-theme-knowledge::partials.doc-tree-nodes', ['nodes' => PageTree::nodes($tree, PageTree::current($currentUrl))])
    </div>
</nav>
