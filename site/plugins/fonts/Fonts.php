<?php

use Kirby\Cms\Site;
use Kirby\Data\Yaml;
use Kirby\Exception\InvalidArgumentException;
use Kirby\Filesystem\Dir;
use Kirby\Filesystem\F;
use Kirby\Http\Remote;
use Kirby\Toolkit\Str;

/**
 * Google Fonts, served from this site.
 *
 * The site's `fonts` list names each font by family, weight and italic. Its
 * files are downloaded once into assets/fonts/<key>/, and assets/fonts/fonts.css
 * gives each font a class, `font-<key>`, that the writer's Font button puts
 * on highlighted text. Visitors never load anything from Google.
 */
class Fonts
{
    public const WEIGHTS = [
        100 => 'Thin',
        200 => 'ExtraLight',
        300 => 'Light',
        400 => 'Regular',
        500 => 'Medium',
        600 => 'SemiBold',
        700 => 'Bold',
        800 => 'ExtraBold',
        900 => 'Black',
    ];

    // Google sends woff2 only to browsers it knows support it.
    protected const AGENT = 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/131.0.0.0 Safari/537.36';

    public static function root(): string
    {
        return kirby()->root('index') . '/assets/fonts';
    }

    /**
     * The fonts in a list as the Panel stores it (YAML, or already decoded),
     * in order, without repeats.
     */
    public static function entries(array|string|null $rows): array
    {
        $rows = is_string($rows) ? Yaml::decode($rows) : ($rows ?? []);
        $entries = [];

        foreach ($rows as $row) {
            $family = trim(preg_replace('/\s+/', ' ', $row['family'] ?? ''));
            $weight = (int)($row['weight'] ?? 400);
            $italic = in_array($row['italic'] ?? false, [true, 'true', 1, '1'], true);

            if ($family === '') {
                continue;
            }
            // Google font names are letters, digits and spaces; anything else
            // would end up in CSS and URLs.
            if (!preg_match('/^[A-Za-z0-9 ]+$/', $family) || !isset(static::WEIGHTS[$weight])) {
                throw new InvalidArgumentException(
                    message: '"' . $family . '" is not a Google Fonts name. Copy it as fonts.google.com writes it, e.g. Roboto Condensed.'
                );
            }

            $key = Str::slug($family) . '-' . $weight . ($italic ? '-italic' : '');
            $name = $weight === 400 && $italic ? 'Italic' : static::WEIGHTS[$weight] . ($italic ? ' Italic' : '');

            $entries[$key] = [
                'key'    => $key,
                'family' => $family,
                'weight' => $weight,
                'italic' => $italic,
                'label'  => $family . ' ' . $name,
            ];
        }

        return array_values($entries);
    }

    public static function forSite(Site|null $site = null): array
    {
        return static::entries(($site ?? site())->content()->get('fonts')->value());
    }

    /**
     * Downloads a font's files unless they are already here. The folder's
     * face.css, written last, marks a complete download.
     */
    public static function download(array $font): void
    {
        $dir = static::root() . '/' . $font['key'];
        if (F::exists($dir . '/face.css')) {
            return;
        }

        $style = $font['italic'] ? 'ital,wght@1,' : 'wght@';
        $url = 'https://fonts.googleapis.com/css2?family=' . str_replace(' ', '+', $font['family'])
            . ':' . $style . $font['weight'] . '&display=swap';
        $css = static::fetch($url, $font);

        // One @font-face per character set (latin, latin-ext, …), each with
        // its own file; browsers only download the sets a page uses.
        preg_match_all('!/\*\s*([^*]+?)\s*\*/\s*@font-face\s*\{(.*?)\}!s', $css, $faces, PREG_SET_ORDER);
        if (!$faces) {
            throw new InvalidArgumentException(message: 'Google Fonts sent no files for ' . $font['label'] . '.');
        }

        Dir::remove($dir); // leftovers of an unfinished download
        Dir::make($dir);
        $out = '';

        foreach ($faces as $i => [, $subset, $body]) {
            if (!preg_match('!url\((https://fonts\.gstatic\.com/[^)\s]+\.woff2)\)!', $body, $src)) {
                continue;
            }
            $file = (Str::slug($subset) ?: 'part-' . $i) . '.woff2';
            F::write($dir . '/' . $file, static::fetch($src[1], $font));
            $body = str_replace($src[1], $font['key'] . '/' . $file, $body);
            $out .= '/* ' . $font['label'] . ', ' . $subset . " */\n@font-face {" . $body . "}\n";
        }

        F::write($dir . '/face.css', $out);
    }

    protected static function fetch(string $url, array $font): string
    {
        try {
            $response = Remote::get($url, ['agent' => static::AGENT, 'timeout' => 20]);
        } catch (Throwable) {
            throw new InvalidArgumentException(
                message: 'Could not reach Google Fonts to download ' . $font['label'] . '. Check the internet connection and save again.'
            );
        }

        if ($response->code() !== 200) {
            throw new InvalidArgumentException(
                message: 'Google Fonts has no ' . $font['label'] . '. Check the name and that fonts.google.com offers this weight and style.'
            );
        }

        return $response->content();
    }

    /**
     * Downloads what is missing, writes fonts.css, and removes the files of
     * fonts no longer listed.
     */
    public static function build(array $fonts): void
    {
        $css = "/* Generated from the Fonts list in the Panel's site settings. Don't edit: saving that list rewrites this file. */\n\n";
        $classes = '';

        foreach ($fonts as $font) {
            static::download($font);
            $css .= F::read(static::root() . '/' . $font['key'] . '/face.css') . "\n";
            $classes .= '.font-' . $font['key'] . " {\n"
                . '    font-family: "' . $font['family'] . "\", Helvetica, sans-serif;\n"
                . '    font-weight: ' . $font['weight'] . ";\n"
                . '    font-style: ' . ($font['italic'] ? 'italic' : 'normal') . ";\n}\n\n";
        }

        F::write(static::root() . '/fonts.css', $css . $classes);

        $keep = array_column($fonts, 'key');
        foreach (Dir::dirs(static::root()) as $dir) {
            if (!in_array($dir, $keep, true) && F::exists(static::root() . '/' . $dir . '/face.css')) {
                Dir::remove(static::root() . '/' . $dir);
            }
        }
    }

    /**
     * The URL of fonts.css for the site's pages, or null when there are no
     * fonts. Builds it first if it is missing (e.g. a fresh deploy).
     */
    public static function stylesheet(): string|null
    {
        $file = static::root() . '/fonts.css';

        if (!F::exists($file)) {
            try {
                $fonts = static::forSite();
                if (!$fonts) {
                    return null;
                }
                static::build($fonts);
            } catch (Throwable) {
                return null; // the text keeps the site's normal font
            }
        }

        return url('assets/fonts/fonts.css') . '?v=' . F::modified($file);
    }
}
