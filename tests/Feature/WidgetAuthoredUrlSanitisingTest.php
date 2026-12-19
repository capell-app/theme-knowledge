<?php

declare(strict_types=1);

use Illuminate\Support\Facades\View;

/*
|--------------------------------------------------------------------------
| Author-supplied doc-tree URLs must never reach public HTML unsanitised
|--------------------------------------------------------------------------
|
| doc-tree-sidebar renders CMS-authored node/child `url` fields straight into
| an `href`. Blade escaping does not neutralise a `javascript:` scheme in
| href context, so both are now routed through PublicUrlSanitizer.
*/

const KNOWLEDGE_HOSTILE_URL = 'javascript:alert(1)';

const KNOWLEDGE_LEGIT_URL = 'https://capell.test/docs/getting-started';

/**
 * @param  array<string, mixed>  $meta
 */
function knowledgeDocTreeWidgetStub(array $meta): object
{
    return new class($meta)
    {
        /** @param array<string, mixed> $meta */
        public function __construct(private readonly array $meta) {}

        public function getMeta(string $key, mixed $default = null): mixed
        {
            return $this->meta[$key] ?? $default;
        }
    };
}

it('drops a javascript: scheme doc-tree node url', function (): void {
    View::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/views');

    $html = view('capell-theme-knowledge::widget.doc-tree-sidebar', [
        'widget' => knowledgeDocTreeWidgetStub([
            'tree' => [
                ['label' => 'Getting started', 'url' => KNOWLEDGE_HOSTILE_URL],
            ],
        ]),
    ])->render();

    expect($html)
        ->not->toContain('javascript:')
        ->not->toContain('alert(1)');
});

it('keeps a legitimate https doc-tree node url', function (): void {
    View::addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/views');

    $html = view('capell-theme-knowledge::widget.doc-tree-sidebar', [
        'widget' => knowledgeDocTreeWidgetStub([
            'tree' => [
                ['label' => 'Getting started', 'url' => KNOWLEDGE_LEGIT_URL],
            ],
        ]),
    ])->render();

    expect($html)->toContain('href="' . KNOWLEDGE_LEGIT_URL . '"');
});
