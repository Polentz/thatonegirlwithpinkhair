<?php

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Site;

require_once __DIR__ . '/Fonts.php';

/**
 * Google Fonts for highlighted text: the site's Fonts list (Panel) is
 * downloaded and served from this site, and the writer's Font button
 * (index.js) offers it.
 */
Kirby::plugin('thatonegirlwithpinkhair/fonts', [
    'hooks' => [
        // Download new fonts before the list is saved, so a name Google
        // doesn't know is refused with a message instead of being saved.
        'site.update:before' => function (array $strings) {
            if (array_key_exists('fonts', $strings)) {
                foreach (Fonts::entries($strings['fonts']) as $font) {
                    Fonts::download($font);
                }
            }
        },
        'site.update:after' => function (Site $newSite, Site $oldSite) {
            if ($newSite->content()->get('fonts')->value() !== $oldSite->content()->get('fonts')->value()) {
                Fonts::build(Fonts::forSite($newSite));
            }
        },
    ],
    'api' => [
        'routes' => [
            // The fonts the Font button offers.
            [
                'pattern' => 'fonts',
                'action'  => fn() => array_map(
                    fn($font) => ['key' => $font['key'], 'label' => $font['label']],
                    Fonts::forSite()
                ),
            ],
        ],
    ],
]);
