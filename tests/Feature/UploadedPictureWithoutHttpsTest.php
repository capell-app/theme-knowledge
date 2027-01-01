<?php

declare(strict_types=1);

use Capell\ThemeKnowledge\Support\PictureLinks;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\URL;

// Outcome: a visitor of a site without https sees the picture an editor uploaded, as on a site with it.
it('draws an uploaded picture with and without https', function (string $site): void {
    config()->set('app.url', $site);
    URL::forceRootUrl($site);
    Storage::fake('public', ['url' => $site . '/storage']);

    $html = Blade::render('<x-capell::image-source :image="$image" alt="Roof" width="800" height="450" />', ['image' => PictureLinks::panels([['heading' => 'Roof', 'pictureUpload' => 'theme-knowledge/roof.webp']])[0]['picture']]);

    expect($html)->toContain('<img')->toContain('/storage/theme-knowledge/roof.webp');
})->with(['http://site.test', 'https://site.test']);
