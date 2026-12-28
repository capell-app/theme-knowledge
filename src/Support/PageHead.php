<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support;

use Capell\Frontend\Facades\Frontend;
use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Throwable;

/** What stands at the top of a guide: its title, and when somebody last checked it. */
final class PageHead
{
    /** The title of the page being read, from what the page has loaded: a public view may not ask the database for more. */
    public static function title(): string
    {
        try {
            $page = Frontend::page();
        } catch (Throwable) {
            return '';
        }

        if (! $page instanceof Model || ! $page->relationLoaded('translation')) {
            return '';
        }

        $title = data_get($page->getRelation('translation'), 'title');

        return is_string($title) ? trim($title) : '';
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
}
