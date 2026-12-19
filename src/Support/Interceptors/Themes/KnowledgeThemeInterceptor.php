<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support\Interceptors\Themes;

use Capell\Core\Contracts\ModelInterceptors\ThemeInterceptorInterface;
use Capell\Core\Models\Theme;

/**
 * Sets Knowledge's default header/footer chrome on its own `Theme` row.
 *
 * Registered scoped to `KnowledgeThemeServiceProvider::THEME_KEY` (see
 * `registerModelInterceptor(Theme::class, self::class, self::THEME_KEY)`), so
 * this only ever runs for a Theme whose `key` is `docs` — mirrors
 * `Capell\ThemePlatform\Support\Interceptors\Themes\PlatformThemeInterceptor`
 * exactly.
 *
 * `header_file` / `footer_file` are `x-capell::layout.index`'s own
 * documented per-theme chrome override seam (its `<x-dynamic-component>`
 * fallback) — see `KnowledgeThemeServiceProvider::registerLayoutAreas()`
 * for why this is used instead of a Blade view-chain override of the
 * `capell::header.index` / `capell::footer.index` class-aliased components.
 */
final class KnowledgeThemeInterceptor implements ThemeInterceptorInterface
{
    public const string HEADER = 'capell-theme-knowledge::header.index';

    public const string FOOTER = 'capell-theme-knowledge::footer';

    public function beforeCreate(array $data): array
    {
        if (! isset($data['meta']) || ! is_array($data['meta'])) {
            $data['meta'] = [];
        }

        $data['meta'] = array_merge([
            'header_file' => self::HEADER,
            'footer_file' => self::FOOTER,
        ], $data['meta']);

        return $data;
    }

    public function afterCreated(Theme $theme, array $data): void {}
}
