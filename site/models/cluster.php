<?php

use Kirby\Cms\Files;
use Kirby\Cms\Page;

class ClusterPage extends Page
{
    public function gallery(): Files
    {
        return $this->content()->get('gallery')->toFiles();
    }
    public function panelThumbs(): string
    {
        $html = '';
        foreach ($this->gallery() as $file) {
            $thumb = $file->thumb(['width' => 96, 'height' => 72, 'crop' => true]);
            $html .= '<img src="' . esc($thumb->url()) . '" alt="">';
        }
        return '<span class="cluster-thumbs">' . $html . '</span>';
    }

    // Titles of the connected clusters, for the clusters table on Home. As on
    // the site, a connection set on either cluster counts for both. One per line.
    public function connectionNames(): string
    {
        $html = '';
        $own = $this->content()->get('related')->toPages();
        foreach ($this->siblings(false)->template('cluster') as $other) {
            if ($own->has($other) || $other->content()->get('related')->toPages()->has($this)) {
                $html .= '<span>' . esc($other->title()->value()) . '</span>';
            }
        }
        return '<span class="cluster-connections">' . $html . '</span>';
    }
}
