<?php
/** The editable left side shared by listing bars; search controls stay in each layout. */
function renderPublicListingHeading(array $section, string $id, string $accessibleFallback, string $eyebrow): string
{
    $escape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
    $heading=trim((string)($section['heading'] ?? ''));
    $subheading=trim((string)($section['subheading'] ?? ''));
    $visible=($section['showheading'] ?? '')==='Yes' && $heading!=='';
    $label=$heading!==''?$heading:(trim((string)($section['title'] ?? '')) ?: $accessibleFallback);
    $html='<div class="listing-heading-copy"><div class="blog-index-eyebrow"><span aria-hidden="true"></span>'.$escape($eyebrow).'</div><h1 id="'.$escape($id).'"'.($visible?'':' class="visually-hidden"').'>'.$escape($label).'</h1>';
    if($subheading!=='')$html.='<p>'.$escape($subheading).'</p>';
    return $html.'</div>';
}
