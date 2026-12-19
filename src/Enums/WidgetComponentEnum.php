<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Enums;

use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;

/**
 * Knowledge's own bespoke layout-builder widget component keys.
 *
 * Registered against the shared, cross-package
 * `Capell\Core\Support\Renderables\RenderableRegistry` (type
 * `layout-widget`) by {@see KnowledgeThemeServiceProvider}, mirroring the
 * pattern `Capell\ThemePlatform\Enums\WidgetComponentEnum`
 * established for the reference layout-native theme conversion.
 *
 * These seven are Knowledge's signature docs/knowledge-base widgets (Wave
 * 6, Part 2 §E): a collapsible doc-tree sidebar, an in-article scroll-spy
 * table of contents, a search-first hero, version/changelog surfaces, an API
 * reference parameter table, an admonition callout system, and a
 * "was this helpful" feedback footer.
 */
enum WidgetComponentEnum: string
{
    case DocTreeSidebar = 'capell.widget.docs.doc-tree-sidebar';
    case InArticleTocScrollSpy = 'capell.widget.docs.in-article-toc-scroll-spy';
    case SearchSpotlightHero = 'capell.widget.docs.search-spotlight-hero';
    case VersionChangelogSurfaces = 'capell.widget.docs.version-changelog-surfaces';
    case ApiReferenceParameterTable = 'capell.widget.docs.api-reference-parameter-table';
    case CalloutAdmonitionSystem = 'capell.widget.docs.callout-admonition-system';
    case FeedbackFooter = 'capell.widget.docs.feedback-footer';
}
