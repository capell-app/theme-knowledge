<?php

declare(strict_types=1);

use Capell\Core\Models\Page;
use Capell\LayoutBuilder\Support\CapellLayoutManager;
use Capell\LayoutBuilder\Support\LayoutWidgetData;
use Capell\Tests\Support\RenderedHtml;
use Illuminate\Support\Arr;

use function Pest\Laravel\get;

require_once dirname(__DIR__, 4) . '/tests/Packages/Support/ThemeLayoutNativeSupport.php';

/**
 * A guide whose opening stands in an area of its own above Page content, which shows its title and text.
 *
 * @param  array<string, mixed>  $openingArea  the settings of that area
 * @param  array<string, mixed>  $openingMeta  what the opening's own place on the layout says
 */
function guideWithItsOpening(array $openingArea = [], array $openingMeta = []): RenderedHtml
{
    [$pageUrl] = layoutNativeThemeCreatePage('knowledge', 'Guide heading', 'detail');
    $page = Page::query()->where('meta->theme_demo->theme_key', 'knowledge')->where('meta->theme_demo->surface', 'detail')->firstOrFail();
    $layout = $page->layout()->firstOrFail();
    /** @var array<string, mixed> $main */
    $main = data_get($layout->containers, 'main');
    $opening = Arr::first(
        LayoutWidgetData::fromContainer($main),
        static fn (array $widget): bool => str_contains((string) LayoutWidgetData::key($widget), 'search-spotlight-hero'),
    );

    throw_unless(is_array($opening), LogicException::class, 'The sample guide has no opening.');

    $layout->forceFill(['containers' => [
        'top' => ['meta' => $openingArea, 'widgets' => [array_replace_recursive($opening, ['meta' => $openingMeta])]],
        'main' => ['widgets' => [['widget_key' => 'page-content', 'occurrence' => 1]]],
    ]])->save();
    $translation = $page->translations()->firstOrFail();
    $translation->update(['title' => 'Light the stove', 'meta' => Arr::except($translation->meta ?? [], ['hero_title', 'hero'])]);
    CapellLayoutManager::clearContainerWidgets();

    return new RenderedHtml((string) get($pageUrl->full_url)->assertOk()->getContent());
}

it('says the title of a guide once, in its opening', function (): void {
    $document = guideWithItsOpening();

    expect($document->count('//main//h1[contains(., "Light the stove")]'))->toBe(1)
        ->and($document->count('//main//header//h1[contains(., "Light the stove")]'))->toBe(1);
});

it('keeps the title in the page content when phones do not get the opening', function (array $openingArea, array $openingMeta): void {
    expect(guideWithItsOpening($openingArea, $openingMeta)->count('//main//article//h1[contains(., "Light the stove")]'))->toBe(1);
})->with([
    'its area is hidden on phones' => [['hidden_on' => ['mobile']], []],
    'the opening itself is for wide screens' => [[], ['presentation' => ['device_visibility' => 'desktop_only']]],
]);
