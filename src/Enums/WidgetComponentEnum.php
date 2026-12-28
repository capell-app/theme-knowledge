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
 * They are the sections of a help or documentation site: a menu of its pages,
 * the headings of an article, an opening with search, tall pictures with the
 * most wanted answers, what changed in each version, a parameter table, notes
 * and a phone band, and the question whether a page helped.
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
    case PictureLinks = 'capell.widget.docs.picture-links';

    /** The icon in the Add widget window. */
    public function icon(): string
    {
        return match ($this) {
            self::DocTreeSidebar => 'heroicon-o-book-open',
            self::InArticleTocScrollSpy => 'heroicon-o-bookmark',
            self::SearchSpotlightHero => 'heroicon-o-magnifying-glass',
            self::VersionChangelogSurfaces => 'heroicon-o-clock',
            self::ApiReferenceParameterTable => 'heroicon-o-code-bracket',
            self::CalloutAdmonitionSystem => 'heroicon-o-exclamation-triangle',
            self::FeedbackFooter => 'heroicon-o-hand-thumb-up',
            self::PictureLinks => 'heroicon-o-photo',
        };
    }
}
