<?php
/** Shared visual marker, enabled only for this development hostname. */
function siteIsDevelopmentHost(): bool
{
    $host = parse_url('http://' . ($_SERVER['HTTP_HOST'] ?? ''), PHP_URL_HOST);
    return is_string($host) && strtolower(rtrim($host, '.')) === 'dev-djoli.witecanvas.com';
}
function renderDevelopmentBannerHead(): void
{
    static $rendered = false;
    if ($rendered || !siteIsDevelopmentHost()) return;
    $rendered = true;
    $version = filemtime(__DIR__ . '/../web/css/development-banner.css');
    echo '<link rel="stylesheet" href="/css/development-banner.css?v=' . $version . '">';
}
function renderDevelopmentBanner(): void
{
    static $rendered = false;
    if ($rendered || !siteIsDevelopmentHost()) return;
    $rendered = true;
    echo '<div id="site-development-banner" role="note" aria-label="Development site">Development</div>';
}
