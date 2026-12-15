<?php

namespace App\Support;

class ActionButtons
{
    public static function link(string $href, string $title, string $iconClass): string
    {
        return sprintf(
            '<a class="vw-action" href="%s" title="%s" aria-label="%s"><i class="%s" aria-hidden="true"></i></a>',
            e($href),
            e($title),
            e($title),
            e($iconClass)
        );
    }

    public static function group(array $links): string
    {
        return '<div class="vw-action-group">'.implode('', $links).'</div>';
    }
}
