{{-- One level of a page tree. A group draws the level below it in the same way. --}}
@foreach ($nodes as $node)
    @if ($node['children'] !== [])
        <details
            class="rr-tree-node"
            @if ($variant === 'flat-groups' || $node['holdsCurrent']) open @endif
        >
            <summary>{{ $node['label'] }}</summary>

            <div class="rr-tree-children">
                @if ($node['url'] !== '')
                    <a
                        href="{{ $node['url'] }}"
                        class="rr-tree-leaf"
                        @if ($node['isCurrent']) aria-current="page" @endif
                    >
                        {{ $node['label'] }}
                    </a>
                @endif

                @include('capell-theme-knowledge::partials.doc-tree-nodes', ['nodes' => $node['children']])
            </div>
        </details>
    @else
        <a
            @if ($node['url'] !== '') href="{{ $node['url'] }}" @endif
            class="rr-tree-leaf"
            @if ($node['isCurrent']) aria-current="page" @endif
        >
            {{ $node['label'] }}
        </a>
    @endif
@endforeach
