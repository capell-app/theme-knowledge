<?php

declare(strict_types=1);

use Capell\Core\Models\Layout;
use Capell\Frontend\Contracts\FrontendContextReader;
use Capell\Frontend\Facades\Frontend;
use Illuminate\Support\Facades\View;

it('lets the email address in the footer break after its @ or a dot', function (): void {
    View::addNamespace('capell-theme-knowledge', __DIR__ . '/../../resources/views');
    $footer = ['brand' => 'Wayside Vans', 'columns' => [['title' => 'Contact', 'links' => [['label' => 'help@waysidevans.example', 'url' => 'mailto:help@waysidevans.example'], ['label' => 'Our depots', 'url' => '/depots']]]]];
    $reader = Mockery::mock(FrontendContextReader::class)->shouldIgnoreMissing();
    $reader->shouldReceive('layout')->andReturn((new Layout)->forceFill(['containers' => ['footer' => ['meta' => ['footer' => $footer], 'widgets' => []]]]));
    $reader->shouldReceive('site')->andReturnNull();
    app()->instance(FrontendContextReader::class, $reader);
    Frontend::clearResolvedInstances();

    // Catches: "help@waysidevans.e / xample" on a window 1024 px wide.
    expect(view('capell-theme-knowledge::footer')->render())
        ->toContain('>help@<wbr>waysidevans.<wbr>example</span')
        ->toContain('href="mailto:help@waysidevans.example"')
        ->toContain('>Our depots</span');
});
