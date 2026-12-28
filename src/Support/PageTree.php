<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support;

use Capell\Core\Support\Security\PublicUrlSanitizer;
use Capell\Frontend\Facades\Frontend;

/** Reads a stored page tree in the order in which a reader sees it, however deep it is. */
final class PageTree
{
    /** The page that is being read, unless the section names another one. */
    public static function current(mixed $named): string
    {
        $named = is_string($named) ? trim($named) : '';

        return $named !== '' ? $named : '/' . trim(request()->path(), '/');
    }

    /**
     * What the menu draws: a page is marked when it is the one being read, and so is each group that holds it.
     *
     * @return list<array{label: string, url: string, isCurrent: bool, holdsCurrent: bool, children: list<array<string, mixed>>}>
     */
    public static function nodes(mixed $tree, string $currentUrl): array
    {
        $nodes = [];

        foreach (is_array($tree) ? $tree : [] as $node) {
            $label = data_get($node, 'label');
            $url = PublicUrlSanitizer::sanitize(data_get($node, 'url')) ?? '';
            $children = self::nodes(data_get($node, 'children'), $currentUrl);
            $isCurrent = $url !== '' && self::address($url) === self::address($currentUrl);

            $nodes[] = [
                'label' => is_scalar($label) ? trim((string) $label) : '',
                'url' => $url,
                'isCurrent' => $isCurrent,
                'holdsCurrent' => $isCurrent || in_array(true, array_column($children, 'holdsCurrent'), true),
                'children' => $children,
            ];
        }

        return $nodes;
    }

    /**
     * The pages before and after the one being read, so that a manual can be read from front to back.
     *
     * @return array{previous: array{label: string, url: string}|null, next: array{label: string, url: string}|null}
     */
    public static function neighbours(mixed $tree, string $currentUrl): array
    {
        $pages = self::pages($tree);
        $place = array_search(self::address($currentUrl), array_keys($pages), true);
        $pages = array_values($pages);

        return [
            'previous' => is_int($place) ? ($pages[$place - 1] ?? null) : null,
            'next' => is_int($place) ? ($pages[$place + 1] ?? null) : null,
        ];
    }

    /** @return array<string, array{label: string, url: string}> each page once, by its address */
    private static function pages(mixed $tree): array
    {
        $pages = [];

        foreach (is_array($tree) ? $tree : [] as $node) {
            $url = PublicUrlSanitizer::sanitize(data_get($node, 'url'));
            $label = data_get($node, 'label');

            // A link to a part of a page is no page of its own.
            if (is_string($url) && $url !== '' && ! str_contains($url, '#') && is_string($label) && trim($label) !== '') {
                $pages[self::address($url)] ??= ['label' => trim($label), 'url' => $url];
            }

            $pages += self::pages(data_get($node, 'children'));
        }

        return $pages;
    }

    /** One spelling for each page: without a slash at the end, and without the part that a language or a site adds. */
    private static function address(string $url): string
    {
        if (! str_starts_with($url, '/')) {
            return rtrim($url, '/');
        }

        $path = '/' . trim($url, '/') . '/';
        $mount = '/' . trim((string) Frontend::domain()?->path, '/') . '/';

        return '/' . trim($mount !== '//' && str_starts_with($path, $mount) ? substr($path, strlen($mount) - 1) : $path, '/');
    }
}
