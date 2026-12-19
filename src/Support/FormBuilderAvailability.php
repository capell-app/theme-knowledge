<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support;

use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;

final class FormBuilderAvailability
{
    private const string PACKAGE_NAME = 'capell-app/form-builder';

    public static function check(): bool
    {
        return resolve(OptionalExtensionAvailability::class)
            ->packageAvailable(self::PACKAGE_NAME);
    }
}
