<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Actions;

use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Capell\FoundationTheme\Support\SearchSwitch;
use Capell\ThemeKnowledge\Data\KnowledgeBaseIntegrationData;
use Illuminate\Support\Facades\Route;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Resolves optional Search and Knowledge Base routes without importing package
 * internals into the theme. The returned URLs are safe to render in cached
 * public markup because they are ordinary, non-signed endpoints.
 *
 * @method static KnowledgeBaseIntegrationData run(?string $collectionSlug = null, ?string $articleSlug = null)
 */
final readonly class ResolveKnowledgeBaseIntegrationAction
{
    use AsFake;
    use AsObject;

    private const string PACKAGE_NAME = 'capell-app/knowledge-base';

    public function __construct(private OptionalExtensionAvailability $availability) {}

    public function handle(?string $collectionSlug = null, ?string $articleSlug = null): KnowledgeBaseIntegrationData
    {
        $available = $this->availability->packageAvailable(self::PACKAGE_NAME);
        $searchProvided = $this->availability->packageAvailable('capell-app/search')
            && resolve(SearchSwitch::class)->enabled()
            && $this->routeExists('capell-frontend.search');
        $feedbackProvided = $available
            && $collectionSlug !== null
            && $collectionSlug !== ''
            && $articleSlug !== null
            && $articleSlug !== ''
            && $this->routeExists('capell-knowledge-base.article.feedback');

        return new KnowledgeBaseIntegrationData(
            searchAction: $searchProvided ? $this->searchAddress() : '#search',
            searchProvided: $searchProvided,
            feedbackAction: $feedbackProvided
                ? route('capell-knowledge-base.article.feedback', [
                    'collectionSlug' => $collectionSlug,
                    'articleSlug' => $articleSlug,
                ])
                : null,
            feedbackProvided: $feedbackProvided,
        );
    }

    /** Of the site that is shown: a help centre below a path searches its own guides. */
    private function searchAddress(): string
    {
        $switch = resolve(SearchSwitch::class);
        $address = $switch->onThisSite($switch->resultsUrl());

        return $address === $switch->resultsUrl() ? route('capell-frontend.search') : url($address);
    }

    private function routeExists(string $name): bool
    {
        return Route::getRoutes()->getByName($name) !== null;
    }
}
