<?php

declare(strict_types=1);

namespace Capell\ThemeKnowledge\Support;

use Capell\Core\Support\Security\PublicUrlSanitizer;
use Illuminate\Support\Facades\Storage;

/**
 * The tall pictures of the picture links section, ready to draw: two to four of them, each with a heading, a picture
 * and up to three links. What an owner left out is left out here, so the view never draws an empty part.
 */
final class PictureLinks
{
    /** Where pictures uploaded for the section are kept. */
    public const string DISK = 'public';

    public const int MOST_PANELS = 4;

    public const int MOST_LINKS = 3;

    /** @return list<array{heading: string, picture: string|null, alt: string, position: string|null, links: list<array{label: string, url: string|null}>}> */
    public static function panels(mixed $stored): array
    {
        $panels = [];

        foreach (is_array($stored) ? $stored : [] as $item) {
            $links = [];

            foreach (is_array(data_get($item, 'links')) ? data_get($item, 'links') : [] as $link) {
                $label = self::text(data_get($link, 'label'));

                if ($label !== '') {
                    $links[] = ['label' => $label, 'url' => PublicUrlSanitizer::sanitize(data_get($link, 'url'))];
                }
            }

            $upload = self::text(data_get($item, 'pictureUpload'));
            $panel = [
                'heading' => self::text(data_get($item, 'heading')),
                'picture' => PublicUrlSanitizer::sanitize($upload !== '' ? self::uploaded($upload) : data_get($item, 'picture')),
                'alt' => self::text(data_get($item, 'pictureAlt')),
                'position' => self::position(data_get($item, 'pictureFocus')),
                'links' => array_slice($links, 0, self::MOST_LINKS),
            ];

            if ($panel['heading'] !== '' || $panel['links'] !== [] || $panel['picture'] !== null) {
                $panels[] = $panel;
            }
        }

        return array_slice($panels, 0, self::MOST_PANELS);
    }

    /** Which part of a wide picture stays in view when a tall panel cuts its sides off. */
    private static function position(mixed $focus): ?string
    {
        return in_array($focus, ['start', 'end'], true) ? $focus : null;
    }

    private static function text(mixed $value): string
    {
        return is_string($value) ? trim($value) : '';
    }

    /** Without the site's own address in front: Core refuses a full one on a site without https. */
    private static function uploaded(string $path): string
    {
        $address = Storage::disk(self::DISK)->url($path);
        $site = rtrim(url('/'), '/') . '/';

        return str_starts_with($address, $site) ? '/' . substr($address, strlen($site)) : $address;
    }
}
