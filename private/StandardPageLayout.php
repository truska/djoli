<?php
/** Presentation settings for existing content records; no data conversion. */
function standardSectionPresentation(array $section, int $ordinal): array
{
    $widths = ['50%'=>[50,50], '60%'=>[60,40], '70%'=>[70,30], '80%'=>[80,20], '100%'=>[100,0]];
    [$text,$media] = $widths[$section['left_width'] ?? '50%'] ?? $widths['50%'];
    $align = in_array($section['halignment'] ?? '', ['left','center','right'], true) ? $section['halignment'] : 'left';
    $background = in_array($section['bgcolor'] ?? '', ['dark','medium','light','white'], true) ? $section['bgcolor'] : 'light';
    $spacing = static fn($key) => max(0,min(1000,(int)($section[$key] ?? 0)));
    return ['reverse'=>$ordinal%2===0, 'stacked'=>$media===0, 'text'=>$text, 'media'=>$media,
        'align'=>$align, 'background'=>$background, 'top'=>$spacing('padding-top'), 'bottom'=>$spacing('padding-bottom'),
        'mobile_top'=>$spacing('padding-top-mobile'), 'mobile_bottom'=>$spacing('padding-bottom-mobile')];
}
function standardSectionHasText($html): bool
{
    $visible = preg_replace('/[\s\x{00a0}]+/u','',html_entity_decode(strip_tags((string)$html), ENT_QUOTES|ENT_HTML5, 'UTF-8'));
    return $visible !== '' || (bool)preg_match('/<(?:img|iframe|video|audio|svg|table)\b/i',(string)$html);
}
