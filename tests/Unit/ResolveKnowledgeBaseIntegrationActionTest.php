<?php

declare(strict_types=1);

use Capell\ThemeKnowledge\Actions\ResolveKnowledgeBaseIntegrationAction;
use Capell\ThemeKnowledge\Tests\Fixtures\KnowledgeBaseAvailabilityStub;
use Illuminate\Routing\RouteCollection;
use Illuminate\Support\Facades\Route;

it('keeps the knowledge widgets on their safe fallback when the extension is unavailable', function (): void {
    $availability = new KnowledgeBaseAvailabilityStub(false);

    $integration = new ResolveKnowledgeBaseIntegrationAction($availability);
    $data = $integration->handle('guides', 'configuring-webhooks');

    expect($data->searchProvided)->toBeFalse()
        ->and($data->searchAction)->toBe('#search')
        ->and($data->feedbackProvided)->toBeFalse()
        ->and($data->feedbackAction)->toBeNull();
});

it('keeps feedback on its safe fallback when the extension is available but its public route is disabled', function (): void {
    $router = app('router');
    $registeredRoutes = $router->getRoutes();

    throw_unless($registeredRoutes instanceof RouteCollection, RuntimeException::class, 'Expected Laravel route collection.');

    $router->setRoutes(new RouteCollection);

    $availability = new KnowledgeBaseAvailabilityStub(true);

    try {
        $data = runBoundAction(ResolveKnowledgeBaseIntegrationAction::class, new ResolveKnowledgeBaseIntegrationAction($availability), 'guides', 'configuring-webhooks');
    } finally {
        $router->setRoutes($registeredRoutes);
    }

    expect($data->feedbackProvided)->toBeFalse()
        ->and($data->feedbackAction)->toBeNull();
});

it('uses installed knowledge base and search routes without signed editor URLs', function (): void {
    if (! Route::has('capell-frontend.search')) {
        Route::get('/theme-knowledge-search', static fn (): string => 'search')
            ->name('capell-frontend.search');
    }

    if (! Route::has('capell-knowledge-base.article.feedback')) {
        Route::post('/theme-knowledge-feedback/{collectionSlug}/{articleSlug}', static fn (): string => 'feedback')
            ->name('capell-knowledge-base.article.feedback');
    }

    // Routes are named after Router::addRoute() inserts them, so refresh the
    // test collection's lookup table before exercising production discovery.
    Route::getRoutes()->refreshNameLookups();

    $availability = new KnowledgeBaseAvailabilityStub(true);

    $data = runBoundAction(ResolveKnowledgeBaseIntegrationAction::class, new ResolveKnowledgeBaseIntegrationAction($availability), 'guides', 'configuring-webhooks');

    expect($data->searchProvided)->toBeTrue()
        ->and($data->searchAction)->toContain('search')
        ->and($data->feedbackProvided)->toBeTrue()
        ->and($data->feedbackAction)->toContain('guides/configuring-webhooks')
        ->and($data->feedbackAction)->not->toContain('signed');
});

it('does not expose a feedback endpoint without an article context', function (): void {
    if (! Route::has('capell-frontend.search')) {
        Route::get('/theme-knowledge-search-no-feedback', static fn (): string => 'search')
            ->name('capell-frontend.search');
    }

    Route::getRoutes()->refreshNameLookups();
    $availability = new KnowledgeBaseAvailabilityStub(true);

    $data = runBoundAction(ResolveKnowledgeBaseIntegrationAction::class, new ResolveKnowledgeBaseIntegrationAction($availability));

    expect($data->searchProvided)->toBeTrue()
        ->and($data->feedbackProvided)->toBeFalse()
        ->and($data->feedbackAction)->toBeNull();
});

it('resolves Search independently of Knowledge Base and header visibility', function (bool $search, bool $knowledgeBase, bool $headerEnabled): void {
    $router = app('router');
    $registeredRoutes = $router->getRoutes();

    throw_unless($registeredRoutes instanceof RouteCollection, RuntimeException::class, 'Expected Laravel route collection.');

    $router->setRoutes(new RouteCollection);
    config()->set('capell-search.enabled', true);
    config()->set('capell-search.show_header_search', $headerEnabled);

    try {
        Route::get('/independent-knowledge-search', static fn (): string => 'search')->name('capell-frontend.search');
        Route::post('/independent-knowledge-feedback/{collectionSlug}/{articleSlug}', static fn (): string => 'feedback')
            ->name('capell-knowledge-base.article.feedback');
        Route::getRoutes()->refreshNameLookups();

        $data = (new ResolveKnowledgeBaseIntegrationAction(new KnowledgeBaseAvailabilityStub($knowledgeBase, $search)))
            ->handle('guides', 'installation');

        expect($data->searchProvided)->toBe($search)
            ->and($data->searchAction)->toBe($search ? route('capell-frontend.search') : '#search')
            ->and($data->feedbackProvided)->toBe($knowledgeBase)
            ->and($data->feedbackAction)->toBe($knowledgeBase ? route('capell-knowledge-base.article.feedback', [
                'collectionSlug' => 'guides', 'articleSlug' => 'installation',
            ]) : null);

        // Package availability alone cannot promise an endpoint.
        $router->setRoutes(new RouteCollection);
        $withoutRoutes = (new ResolveKnowledgeBaseIntegrationAction(new KnowledgeBaseAvailabilityStub($knowledgeBase, $search)))
            ->handle('guides', 'installation');
        expect($withoutRoutes->searchProvided)->toBeFalse()
            ->and($withoutRoutes->feedbackProvided)->toBeFalse();
    } finally {
        $router->setRoutes($registeredRoutes);
    }
})->with([
    'neither package' => [false, false, true],
    'Search alone' => [true, false, true],
    'Knowledge Base alone' => [false, true, true],
    'both packages' => [true, true, true],
    'Search alone with header disabled' => [true, false, false],
]);

it('hides the knowledge search box when Search is installed but switched off', function (): void {
    if (! Route::has('capell-frontend.search')) {
        Route::get('/theme-knowledge-search-switch', static fn (): string => 'search')
            ->name('capell-frontend.search');
    }

    Route::getRoutes()->refreshNameLookups();
    $availability = new KnowledgeBaseAvailabilityStub(true);

    foreach ([false => false, true => true] as $enabled) {
        config(['capell-search.enabled' => $enabled]);
        app()->forgetScopedInstances();

        $data = runBoundAction(ResolveKnowledgeBaseIntegrationAction::class, new ResolveKnowledgeBaseIntegrationAction($availability));

        expect($data->searchProvided)->toBe($enabled)
            ->and($data->searchAction === '#search')->toBe(! $enabled);
    }
});
