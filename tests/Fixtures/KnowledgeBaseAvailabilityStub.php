<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Tests\Fixtures;

use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Override;

final readonly class KnowledgeBaseAvailabilityStub implements OptionalExtensionAvailability
{
    public function __construct(private bool $available, private ?bool $searchAvailable = null) {}

    /**
     * @param  list<class-string>  $requiredClasses
     */
    #[Override]
    public function packageAvailable(string $packageName, array $requiredClasses = []): bool
    {
        return match ($packageName) {
            'capell-app/knowledge-base' => $this->available,
            'capell-app/search' => $this->searchAvailable ?? $this->available,
            default => false,
        };
    }

    #[Override]
    public function livewireComponentAvailable(string $packageName, string $componentName): bool
    {
        return false;
    }
}
