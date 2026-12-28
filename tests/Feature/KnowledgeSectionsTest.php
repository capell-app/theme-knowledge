<?php

declare(strict_types=1);

use Capell\FoundationTheme\Contracts\OptionalExtensionAvailability;
use Capell\Tests\Support\RenderedHtml;
use Capell\Tests\Support\UnfilledThemeSections;
use Capell\ThemeKnowledge\Support\PageHead;
use Capell\ThemeKnowledge\Support\PictureLinks;
use Capell\ThemeKnowledge\Tests\Fixtures\KnowledgeBaseAvailabilityStub;
use Illuminate\Http\Request;

/** @param  array<string, mixed>  $section */
function knowledgeSection(string $view, array $section): string
{
    return html_entity_decode(UnfilledThemeSections::for(dirname(__DIR__, 2))->render('widget.' . $view, $section), ENT_QUOTES | ENT_HTML5);
}

/**
 * The rules of the theme's stylesheet as pairs of selector and declarations.
 *
 * @return list<array{string, string}>
 */
function knowledgeStyleRules(): array
{
    $css = (string) preg_replace('~/\*.*?\*/~s', '', (string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme-knowledge.css'));
    preg_match_all('/([^{};]+)\{([^{}]*)\}/', $css, $rules, PREG_SET_ORDER);

    return array_map(static fn (array $rule): array => [(string) preg_replace('/\s+/', ' ', trim($rule[1])), $rule[2]], $rules);
}

/** @return array<string, array{array<string, mixed>&array{type: string}}> */
function knowledgeSectionsMadeBefore(): array
{
    /** @var array<string, array<string, mixed>&array{type: string}> $stored */
    $stored = json_decode((string) file_get_contents(dirname(__DIR__) . '/Fixtures/sections-made-before.json'), true, flags: JSON_THROW_ON_ERROR);

    return array_map(static fn (array $section): array => [$section], $stored);
}

/**
 * @param  list<array<string, mixed>>  $links
 * @return array<string, mixed>
 */
function knowledgePanel(string $heading, array $links = [['label' => 'Pack the van', 'url' => '/pack']], ?string $picture = '/van.webp'): array
{
    return ['heading' => $heading, 'picture' => $picture, 'pictureAlt' => 'A van by the sea', 'links' => $links];
}

beforeEach(function (): void {
    app('translator')->addNamespace('capell-theme-knowledge', dirname(__DIR__, 2) . '/resources/lang');
});

it('still shows every word and link of a section made before the redesign', function (array $section): void {
    app()->instance(OptionalExtensionAvailability::class, new KnowledgeBaseAvailabilityStub(true));
    $html = knowledgeSection($section['type'], $section);

    expect($html)->not->toContain('javascript:');

    if ($section['type'] === 'feedback-footer') {
        // The form, and so its words, come with the Knowledge Base package.
        $section = $html === '' ? [] : ['heading' => $section['heading']];
    }

    // A search strip has never drawn its heading.
    if (($section['variant'] ?? null) === 'compact') {
        $section = ['quickLinks' => $section['quickLinks']];
    }

    unset($section['searchAction']);

    array_walk_recursive($section, function (mixed $value, string|int $key) use ($html): void {
        if (is_string($value) && $value !== '' && ! in_array($key, ['type', 'variant', 'treeVariant', 'kind', 'changeType', 'currentUrl'], true)) {
            expect($html)->toContain($value);
        }
    });
})->with(knowledgeSectionsMadeBefore());

it('draws two to four panels, each with its heading, its picture and at most three links', function (): void {
    $links = array_map(static fn (int $number): array => ['label' => 'Answer ' . $number, 'url' => '/answer-' . $number], range(1, 5));
    $document = new RenderedHtml(knowledgeSection('picture-links', ['items' => array_map(static fn (int $number): array => knowledgePanel('Part ' . $number, $links), range(1, 6))]));

    expect($document->count('//h2'))->toBe(PictureLinks::MOST_PANELS)
        ->and($document->count('//img[@src="/van.webp"][@alt="A van by the sea"]'))->toBe(PictureLinks::MOST_PANELS)
        ->and($document->count('//li/a'))->toBe(PictureLinks::MOST_PANELS * PictureLinks::MOST_LINKS);
});

it('draws a plain coloured panel where a picture is missing, the picture alone where the words are, and no empty panel', function (): void {
    $html = knowledgeSection('picture-links', ['items' => [knowledgePanel('Before', picture: null), knowledgePanel('After'), knowledgePanel('', []), knowledgePanel('', [], null)]]);
    $document = new RenderedHtml($html);

    expect($document->count('//img'))->toBe(2)
        ->and($document->count('//*[contains(@class, "rr-door-plain")]'))->toBe(1)
        ->and($document->count('//*[contains(@class, "rr-door-words")]'))->toBe(2)
        ->and($html)->toContain('data-doors="3"')
        ->and(knowledgeSection('picture-links', ['items' => [['picture' => '/van.webp']]]))->toContain('src="/van.webp"')
        ->and(trim(knowledgeSection('picture-links', ['items' => [['pictureAlt' => 'Nothing to show']]])))->toBe('');
});

it('keeps the words of a panel link with an unsafe address, and drops the address', function (): void {
    expect(knowledgeSection('picture-links', ['items' => [knowledgePanel('Before', [['label' => 'Pack', 'url' => 'javascript:alert(1)']], 'javascript:alert(2)')]]))
        ->toContain('Pack')
        ->not->toContain('javascript:')
        ->not->toContain('<img');
});

it('makes the number in the phone band a link only when it can be dialled', function (string $phone, ?string $link): void {
    $html = knowledgeSection('callout-admonition-system', ['variant' => 'phone', 'phone' => $phone, 'heading' => 'Locked out?', 'text' => 'Ring us']);

    expect($html)->toContain($phone)->toContain('Locked out?')->toContain('Ring us');
    $link === null ? expect($html)->not->toContain('href="tel:') : expect($html)->toContain('href="' . $link . '"');
})->with([
    'a number' => ['01632 960 733', 'tel:01632960733'],
    'a number from abroad' => ['+44 (0)1632 960 733', 'tel:+441632960733'],
    'words' => ['Ask at the desk', null],
]);

it('leaves the phone band out when nothing is filled in', function (): void {
    expect(trim(knowledgeSection('callout-admonition-system', ['variant' => 'phone'])))->toBe('');
});

it('heads a guide with its title, and says who checked it and when', function (): void {
    $html = knowledgeSection('search-spotlight-hero', ['variant' => 'article', 'heading' => 'Light the stove', 'checkedOn' => '2026-11-18', 'checkedBy' => 'Morag Reid']);
    $document = new RenderedHtml($html);

    expect($document->count('//h1'))->toBe(1)
        ->and($document->count('//time[@datetime="2026-11-18"]'))->toBe(1)
        ->and($html)->toContain('November 18, 2026')->toContain('Morag Reid')
        ->and(PageHead::date('Spring 2026'))->toBe('Spring 2026')
        ->and(trim(knowledgeSection('search-spotlight-hero', ['variant' => 'article'])))->toBe('');
});

it('links a change to its page, and labels only a change that has a label', function (): void {
    $html = knowledgeSection('version-changelog-surfaces', ['entries' => [
        ['version' => '2 December', 'changeType' => 'none', 'title' => 'Text the van', 'url' => '/text'],
        ['version' => 'v4', 'changeType' => 'breaking', 'title' => 'New keys', 'url' => 'javascript:alert(1)'],
    ]]);

    expect($html)->toContain('href="/text"')->toContain('New keys')->toContain('Breaking')
        ->not->toContain('javascript:')->not->toContain('Patch');
});

it('marks the page being read in the page tree and opens its folder', function (): void {
    app()->instance('request', Request::create('/light-the-stove'));
    $document = new RenderedHtml(knowledgeSection('doc-tree-sidebar', ['tree' => [
        ['label' => 'Before', 'children' => [['label' => 'Pack', 'url' => '/pack']]],
        ['label' => 'On the road', 'children' => [['label' => 'Stove', 'url' => '/light-the-stove']]],
    ]]));

    expect($document->count('//a[@href="/light-the-stove"][@aria-current="page"]'))->toBe(1)
        ->and($document->count('//a[@aria-current]'))->toBe(1)
        ->and($document->count('//details[@open]//a[@href="/light-the-stove"]'))->toBe(1);
});

it('draws every level of a page tree', function (): void {
    $tree = [];

    foreach (['four', 'three', 'two', 'one'] as $page) {
        $tree = [['label' => $page, 'url' => '/' . $page, ...($tree === [] ? [] : ['children' => $tree])]];
    }

    app()->instance('request', Request::create('/four'));
    $document = new RenderedHtml(knowledgeSection('doc-tree-sidebar', ['tree' => $tree]));

    expect($document->count('//nav[contains(@class, "rr-tree-nav")]//a[@href]'))->toBe(4)
        ->and($document->count('//details[@open]//details[@open]//details[@open]//a[@href="/four"][@aria-current="page"]'))->toBe(1);
});

it('gives each look of the list of headings rules of its own', function (): void {
    expect(knowledgeSection('in-article-toc-scroll-spy', ['variant' => 'inline', 'items' => [['label' => 'Gas', 'anchor' => 'gas']]]))->toContain('rr-toc-inline')
        ->and((string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme-knowledge.css'))->toContain('.rr-toc-inline {');
});

it('never crops a picture that an owner put in an article', function (): void {
    $crops = array_filter(knowledgeStyleRules(), static fn (array $rule): bool => preg_match('/aspect-ratio|object-fit: cover/', $rule[1]) === 1
        && str_contains($rule[0], '.capell-standard-page-content') && ! str_contains($rule[0], 'img.object-cover'));

    expect($crops)->toBe([]);
});

it('writes no words in the bare accent, which an owner may pick as pale as the paper', function (): void {
    foreach (knowledgeStyleRules() as [$selector, $declarations]) {
        expect($declarations)->not->toMatch('/(?<![-\w])color: var\(--(?:rr|theme)-accent\b(?!-)/', $selector);
    }
});

it('shows where the keyboard is in every kind of field, and turns its arrows for right-to-left', function (): void {
    $selectors = implode("\n", array_column(array_filter(knowledgeStyleRules(), static fn (array $rule): bool => str_contains($rule[1], '0 0 0 6px')), 0));
    $css = (string) file_get_contents(dirname(__DIR__, 2) . '/resources/css/theme-knowledge.css');

    expect($selectors)->toContain('select:focus-visible')->toContain('textarea:focus-visible')->toContain('summary:focus-visible')
        ->and($css)->not->toMatch('/(?<![-\w])(?:margin|padding|border)-(?:left|right)\b|(?<![-\w])(?:left|right):|text-align: (?:left|right)/');

    foreach (['→', '←', '›', '‹'] as $arrow) {
        if (str_contains($css, $arrow)) {
            expect($css)->toContain('[dir=');
        }
    }
});

it('keeps the open menu button readable, and breaks a long link word instead of cutting it off', function (): void {
    $rules = array_column(knowledgeStyleRules(), 1, 0);

    expect($rules['.rr-navbar .capell-mobile-nav[open] .capell-mobile-nav__toggle'] ?? '')->toContain('color: var(--rr-ink)')
        ->and($rules['.rr-door-links a'] ?? '')->toContain('overflow-wrap: anywhere');
});

it('keeps the suggestions of an error page in line with its sections, off the edge of the window', function (): void {
    $rules = array_column(knowledgeStyleRules(), 1, 0);

    expect($rules['.capell-error-page:has(.rr-shell)'] ?? '')->toContain('padding: 0')
        ->and($rules['.capell-error-page:has(.rr-shell) .capell-error-recovery'] ?? '')->toContain('padding-inline: var(--')->toContain('margin-inline: auto');
});
