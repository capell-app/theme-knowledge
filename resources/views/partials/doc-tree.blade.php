<nav
    class="{{ $navClass ?? '' }}"
    aria-label="{{ $heading }}"
>
    <p class="rr-toc-heading">{{ $heading }}</p>

    <div
        class="rr-tree"
        data-doc-tree-variant="{{ $variant }}"
    >
        @foreach ($tree as $node)
            @php
                $nodeChildren = is_array(data_get($node, 'children')) ? data_get($node, 'children') : [];
                $nodeUrl = (string) (\Capell\Core\Support\Security\PublicUrlSanitizer::sanitize(data_get($node, 'url', '')) ?? '');
                $isCurrent = $nodeUrl !== '' && $nodeUrl === $currentUrl;
            @endphp

            @if ($nodeChildren !== [])
                <details
                    class="rr-tree-node"
                    @if ($variant === 'flat-groups' || $isCurrent) open @endif
                >
                    <summary>{{ data_get($node, 'label', '') }}</summary>

                    <div class="rr-tree-children">
                        @foreach ($nodeChildren as $child)
                            @php
                                $childUrl = (string) (\Capell\Core\Support\Security\PublicUrlSanitizer::sanitize(data_get($child, 'url', '')) ?? '');
                                $childIsCurrent = $childUrl !== '' && $childUrl === $currentUrl;
                            @endphp

                            <a
                                href="{{ $childUrl }}"
                                class="rr-tree-leaf"
                                @if ($childIsCurrent) aria-current="page" @endif
                            >
                                {{ data_get($child, 'label', '') }}
                            </a>
                        @endforeach
                    </div>
                </details>
            @else
                <a
                    href="{{ $nodeUrl }}"
                    class="rr-tree-leaf"
                    @if ($isCurrent) aria-current="page" @endif
                >
                    {{ data_get($node, 'label', '') }}
                </a>
            @endif
        @endforeach
    </div>
</nav>
