<?php

use Kirby\Cms\App as Kirby;
use Kirby\Cms\Language;
use Kirby\Cms\Page;
use Kirby\Content\VersionCache;
use Kirby\Data\Yaml;

/**
 * Two-way connections: when a cluster's "Connected clusters" change, the
 * clusters on the other end are updated to match.
 */

// Adds or removes `$uuid` in a cluster's connections. Written straight to
// storage, so it doesn't run the hooks again and works while someone else is
// editing that cluster. Unsaved edits are updated too, or publishing them
// later would undo this.
$setConnection = function (Page $cluster, string $uuid, bool $connected): void {
    $language = Language::ensure('default');

    foreach (['latest', 'changes'] as $id) {
        $version = $cluster->version($id);
        if ($version->exists($language) === false) {
            continue;
        }

        $fields = $cluster->storage()->read($version->id(), $language);
        $old = Yaml::decode($fields['related'] ?? '');
        $new = array_values(array_diff($old, [$uuid]));
        if ($connected) {
            $new = in_array($uuid, $old) ? $old : [...$old, $uuid];
        }
        if ($new === $old) {
            continue;
        }

        $fields['related'] = $new ? Yaml::encode($new) : '';
        $cluster->storage()->update($version->id(), $language, $fields);
        VersionCache::remove($version, $language);
    }
};

// Brings the other clusters in line with a change from `$before` to `$after`
// (lists of page uuids) in the connections of the cluster `$uuid`.
$sync = function (string $uuid, array $before, array $after) use ($setConnection): void {
    foreach ([[array_diff($after, $before), true], [array_diff($before, $after), false]] as [$uuids, $connected]) {
        foreach ($uuids as $other) {
            $page = kirby()->page($other);
            if ($page?->intendedTemplate()->name() === 'cluster' && $other !== $uuid) {
                $setConnection($page, $uuid, $connected);
            }
        }
    }
};

$isCluster = fn(Page $page): bool => $page->intendedTemplate()->name() === 'cluster';
$related = fn(Page $page): array => $page->content()->get('related')->yaml();

Kirby::plugin('thatonegirlwithpinkhair/connections', [
    'hooks' => [
        'page.update:after' => function (Page $newPage, Page $oldPage) use ($sync, $isCluster, $related) {
            if ($isCluster($newPage)) {
                $sync($newPage->uuid()->toString(), $related($oldPage), $related($newPage));
            }
        },
        // A copy keeps the original's connections.
        'page.duplicate:after' => function (Page $duplicatePage) use ($sync, $isCluster, $related) {
            if ($isCluster($duplicatePage)) {
                $sync($duplicatePage->uuid()->toString(), [], $related($duplicatePage));
            }
        },
        'page.delete:after' => function (bool $status, Page $page) use ($sync, $isCluster, $related) {
            if ($status && $isCluster($page)) {
                $sync($page->uuid()->toString(), $related($page), []);
            }
        },
    ],
]);
