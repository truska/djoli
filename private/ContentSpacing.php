<?php
/** All page elements use the same two CMS-owned spacing values. */
function cmsContentSpacing(array $section): array
{
    return [
        'top'=>max(0,min(1000,(int)($section['padding-top'] ?? 0))),
        'bottom'=>max(0,min(1000,(int)($section['padding-bottom'] ?? 0))),
    ];
}
