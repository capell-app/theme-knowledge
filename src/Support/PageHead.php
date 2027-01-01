<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support;

use Capell\Core\Actions\Presentation\ResolvePresentationSettingsAction;
use Capell\Core\Enums\PresentationDeviceVisibility;
use Capell\Core\Support\Content\PageHeading;
use Capell\Frontend\Facades\Frontend;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\LayoutAreas\LayoutAreaRegistry;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;
use Throwable;

/** What stands at the top of a guide: its title, and when somebody last checked it. */
final class PageHead
{
    /** The title of the page being read, from what the page has loaded: a public view may not ask the database for more. */
    public static function title(): string
    {
        return trim((string) self::heading()?->words);
    }

    /** The same title for the h1, with the formatting it may have. */
    public static function heading(): ?PageHeading
    {
        try {
            $page = Frontend::page();
        } catch (Throwable) {
            return null;
        }

        return $page instanceof Model && $page->relationLoaded('translation') ? PageHeading::ofTitle($page->getRelation('translation')) : null;
    }

    /**
     * Tells Page content that the opening of a guide has said the heading of the page, so that it stands once. An
     * opening with other words, or one that some screens do not get, leaves the heading to Page content.
     *
     * @param  array<array-key, mixed>  $container  the area that holds the opening
     * @param  array<array-key, mixed>  $widgetData  what the opening's place on the layout says
     */
    public static function standsAbovePageContent(string $words, Widget $widget, array $container, array $widgetData): void
    {
        try {
            $page = Frontend::page();
        } catch (Throwable) {
            return;
        }

        if (! $page instanceof Model || ! $page->relationLoaded('translation') || ! self::isOnEveryScreen($widget, $container, $widgetData)) {
            return;
        }

        $translation = $page->getRelation('translation');
        $heading = data_get($translation, 'meta.hero_title') ?: data_get($translation, 'title');

        if (is_string($heading) && trim($heading) !== '' && Str::squish($heading) === Str::squish($words)) {
            Frontend::setFrontendData('hero_shows_page_heading', true);
        }
    }

    /** A date as the reader's language writes it. Words that are no date stay as they were typed. */
    public static function date(mixed $value): string
    {
        $value = is_string($value) ? trim($value) : '';

        if (preg_match('/^\d{4}-\d{2}-\d{2}/', $value) !== 1) {
            return $value;
        }

        try {
            $date = CarbonImmutable::parse($value)->locale(app()->getLocale());
        } catch (Throwable) {
            return $value;
        }

        return $date instanceof CarbonImmutable ? $date->isoFormat('LL') : $value;
    }

    /**
     * @param  array<array-key, mixed>  $container
     * @param  array<array-key, mixed>  $widgetData
     */
    private static function isOnEveryScreen(Widget $widget, array $container, array $widgetData): bool
    {
        $area = data_get($container, 'meta.area');

        if (filled(data_get($container, 'meta.hidden_on')) || (filled($area) && $area !== LayoutAreaRegistry::MAIN)) {
            return false;
        }

        $blueprint = $widget->relationLoaded('blueprint') ? $widget->getRelation('blueprint') : null;
        $own = data_get($widgetData, 'meta.presentation');
        $defaults = $blueprint instanceof Model ? data_get($blueprint->getAttribute('meta'), 'presentation') : null;

        return ResolvePresentationSettingsAction::run(
            instanceSettings: is_array($own) ? $own : [],
            typeDefaults: is_array($defaults) ? $defaults : [],
        )->deviceVisibility === PresentationDeviceVisibility::All;
    }
}
