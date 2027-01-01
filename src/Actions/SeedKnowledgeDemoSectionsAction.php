<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Actions;

use Capell\ContentSections\Models\Section;
use Capell\Core\Enums\MediaCollectionEnum;
use Capell\Core\Models\Language;
use Capell\Core\Models\Site;
use Capell\FoundationTheme\Data\ThemeDemoInstallData;
use Capell\LayoutBuilder\Models\Widget;
use Capell\LayoutBuilder\Support\Creator\TypeCreator;
use Capell\LayoutBuilder\Support\Creator\WidgetCreator;
use Capell\LayoutBuilder\Support\Widgets\SampleWidget;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Lorisleiva\Actions\Concerns\AsFake;
use Lorisleiva\Actions\Concerns\AsObject;

/**
 * Fills the shared sections on the demo home page: a customer's words, the first night step by step, the questions and
 * the depots. Their words are translations and sections, which a page definition cannot carry.
 *
 * It touches only this demo's widgets on the sites it is given, and never replaces words or pictures that are there.
 */
final class SeedKnowledgeDemoSectionsAction
{
    use AsFake;
    use AsObject;

    private const string BRAND = 'Wayside Vans';

    public function handle(ThemeDemoInstallData $data): void
    {
        $languages = $data->languageCodes === []
            ? Language::query()->default()->get()
            : Language::query()->whereIn('code', $data->languageCodes)->get();
        $sites = $data->siteNames === []
            ? Site::query()->default()->get()
            : Site::query()->whereIn('name', $data->siteNames)->get();

        foreach ($sites as $site) {
            $this->fillSite($site, $languages);
        }
    }

    /** @param  Collection<int, Language>  $languages */
    private function fillSite(Site $site, Collection $languages): void
    {
        $this->fill('docs-testimonials-homepage-1', $languages, $site, picture: 'pan', items: [
            ['Bea and Oliver Tran', 'We rang from a lay-by in Kintyre at ten at night. Someone talked us through the fuse, and we had lights before the tea went cold.', ['position' => 'Six nights in the van called Mabel']],
        ]);
        $this->fill('docs-process-steps-homepage-1', $languages, $site, 'Your first night in the van, hour by hour', picture: 'night', items: [
            ['Park nose uphill', 'Handbrake on, then turn the fridge to gas.', ['icon' => '6pm']],
            ['Open the roof vent', 'Do it before you light the stove.', ['icon' => '7pm']],
            ['Fold the back seat flat', 'The bed boards are behind it.', ['icon' => '9pm']],
            ['Switch the heater to low', 'It runs until morning on one battery.', ['icon' => '11pm']],
        ]);
        $this->fill('docs-faq-section-homepage-1', $languages, $site, 'What people ask before a weekend away', items: [
            ['Can I bring the dog?', 'Yes, in eleven of our nineteen vans. Tell us when you book. Bring a towel, because wet dog is hard to wash out of a seat.', []],
            ['Is there a toilet on board?', 'The four-berth vans have one in the locker behind the driver. The two-berth vans do not, but every site on our map does.', []],
            ['Can we take the van to Ireland?', 'Ask us before you book, so that we can put it on your hire agreement. [Say here what your insurance covers, and where.]', []],
            ['How far will a full tank take us?', 'About 400 miles, or Oban to Durness and back. Fill up before Ullapool. After that, stations are far apart and close at six.', []],
            ['Can we park on a beach overnight?', 'No. The sand is soft, and the tide does not wait. Ask us for the nearest site with a view of the sea.', []],
        ]);
        $this->fill('docs-default-homepage-1', $languages, $site, 'Come and ask at a depot', content: <<<'HTML'
            <p><strong>Oban</strong><br>14 Harbour Road<br>Every day, 8am to 6pm</p>
            <p><strong>Penrith</strong><br>Unit 2, Station Yard<br>Friday to Monday, 8am to 6pm</p>
            <p><a href="mailto:help@waysidevans.example">help@waysidevans.example</a></p>
            HTML);
    }

    /**
     * @param  Collection<int, Language>  $languages
     * @param  list<array{string, string, array<string, string>}>  $items
     */
    private function fill(string $key, Collection $languages, Site $site, string $title = '', string $content = '', ?string $picture = null, array $items = []): void
    {
        $widget = Widget::query()->where('key', WidgetCreator::keyForSite($key, $site))->first();

        if (! $widget instanceof Widget) {
            return;
        }

        $isUntouched = SampleWidget::is($widget);
        $this->fillWidget($widget, $languages, $site, $title, $content, $picture, $items);

        // The words, picture and list added here are the demo's too, so that they do not count as an owner's change.
        if ($isUntouched) {
            SampleWidget::record($widget);
        }
    }

    /**
     * @param  Collection<int, Language>  $languages
     * @param  list<array{string, string, array<string, string>}>  $items
     */
    private function fillWidget(Widget $widget, Collection $languages, Site $site, string $title, string $content, ?string $picture, array $items): void
    {
        if ($title !== '' || $content !== '') {
            foreach ($languages as $language) {
                $widget->translations()->firstOrCreate(
                    ['language_id' => $language->getKey()],
                    ['title' => $title, 'content' => $content === '' ? null : $content],
                );
            }
        }

        // Filled once: a picture or a list that somebody took away since does not come back.
        if (data_get($widget->admin, 'demo_filled') === true) {
            return;
        }

        $this->addPicture($widget, $picture);

        if ($items === [] || $widget->assets()->exists()) {
            return;
        }

        // All or none: a list cut short by an error would count as filled on the next run and stay short.
        DB::transaction(function () use ($widget, $languages, $site, $items): void {
            // The installer gives a new widget the plain type; the lists below belong to the one that holds sections.
            $types = resolve(TypeCreator::class);
            $types->createDefaultContentType();
            $widget->forceFill([
                'blueprint_id' => $types->assetsWidgetType()->getKey(),
                'admin' => [...($widget->admin ?? []), 'demo_filled' => true],
            ])->save();

            foreach ($items as $order => [$itemTitle, $itemContent, $meta]) {
                $section = Section::query()->create(['name' => self::BRAND . ': ' . $itemTitle, 'site_id' => $site->getKey(), 'meta' => $meta]);

                foreach ($languages as $language) {
                    $section->translations()->create([
                        'language_id' => $language->getKey(),
                        'title' => $itemTitle,
                        'content' => '<p>' . e($itemContent) . '</p>',
                    ]);
                }

                $widget->assets()->create(['asset_id' => $section->getKey(), 'asset_type' => $section->getMorphClass(), 'order' => $order + 1]);
            }
        });
    }

    private function addPicture(Widget $widget, ?string $picture): void
    {
        $file = $picture === null ? null : dirname(__DIR__, 2) . '/publishes/demo-media/roadside/' . $picture . '-1.webp';

        if ($file === null || ! is_file($file) || $widget->getMedia(MediaCollectionEnum::BackgroundImage->value)->isNotEmpty()) {
            return;
        }

        $widget->addMedia($file)->preservingOriginal()->toMediaCollection(MediaCollectionEnum::BackgroundImage->value, 'public');
    }
}
