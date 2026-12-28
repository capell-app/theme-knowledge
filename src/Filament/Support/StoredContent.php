<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Filament\Support;

use Filament\Forms\Components\Field;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * What a widget already holds for a field of its form.
 *
 * A section may hold content that is older than the rules of its fields. The rules are for what the owner changes, so
 * such a section can always be saved again.
 */
final class StoredContent
{
    /**
     * Whether the field still holds a stored value. The rows of a list can be moved, so a field in a row is compared
     * with that field in every stored row.
     */
    public static function isUnchanged(Field $field): bool
    {
        // The raw state: reading the other one asks whether a field is a number, which asks here again.
        $state = self::comparable($field->getRawState());

        return array_any(self::values($field), static fn (mixed $stored): bool => self::comparable($stored) === $state);
    }

    /** How many rows are stored for a list. */
    public static function rows(Field $field): int
    {
        $rows = self::values($field)[0] ?? null;

        return is_array($rows) ? count($rows) : 0;
    }

    /** @return list<mixed> */
    private static function values(Field $field): array
    {
        $record = $field->getRecord();
        $meta = $record instanceof Model ? $record->getAttribute('meta') : null;
        $path = explode('.', $field->getStatePath() ?? '');
        $root = array_search('meta', $path, true);

        if (! is_array($meta) || $root === false) {
            return [];
        }

        $values = [$meta];

        foreach (array_slice($path, $root + 1) as $key) {
            $found = [];

            foreach ($values as $value) {
                if (Str::isUuid($key)) {
                    // The form gives each row a key of its own.
                    array_push($found, ...(is_array($value) ? array_values($value) : []));
                } else {
                    $found[] = is_array($value) ? ($value[$key] ?? null) : null;
                }
            }

            $values = $found;
        }

        return $values;
    }

    /** A form gives back `4.8` as words, and an empty string for what is not stored at all. */
    private static function comparable(mixed $value): mixed
    {
        return match (true) {
            blank($value) => null,
            is_string($value), is_int($value), is_float($value) => trim((string) $value),
            default => $value,
        };
    }
}
