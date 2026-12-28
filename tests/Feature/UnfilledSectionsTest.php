<?php

declare(strict_types=1);

use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Capell\Tests\Support\UnfilledThemeSections;
use Capell\ThemeKnowledge\KnowledgeThemeServiceProvider;
use Capell\ThemeKnowledge\Tests\Fixtures\KnowledgeBaseAvailabilityStub;

require_once __DIR__ . '/../../../../tests/Packages/Support/ThemeLayoutNativeSupport.php';

/*
 * A section an owner places but does not fill must not publish invented
 * content. The search box and the feedback question work without any.
 */
$unfilled = UnfilledThemeSections::for(dirname(__DIR__, 2), ['search-spotlight-hero', 'feedback-footer']);

beforeEach(function (): void {
    layoutNativeBootTheme(KnowledgeThemeServiceProvider::THEME_KEY);
});

it('publishes only allowed output when the section is unfilled', function (string $view) use ($unfilled): void {
    $unfilled->assertUnfilledOutput($view);
})->with($unfilled->views());

it('shows the quick links and no note where there is no search', function (): void {
    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(available: false));
    $sections = UnfilledThemeSections::for(dirname(__DIR__, 2));

    expect($sections->render('widget.search-spotlight-hero', ['quickLinks' => [['label' => 'Start here', 'url' => '/start']]]))
        ->toContain('href="/start"')
        ->not->toContain('data-search-unavailable')
        ->not->toContain('<form');
});
