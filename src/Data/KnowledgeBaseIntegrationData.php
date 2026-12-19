<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Data;

use Spatie\LaravelData\Data;

final class KnowledgeBaseIntegrationData extends Data
{
    public function __construct(
        public readonly string $searchAction,
        public readonly bool $searchProvided,
        public readonly ?string $feedbackAction,
        public readonly bool $feedbackProvided,
    ) {}
}
