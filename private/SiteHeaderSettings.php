<?php
/** Shared public/CMS header settings, independent of page content. */
function siteHeaderSettings(PDO $connection, bool $lock = false): array
{
    $row = DB::run($connection, "SELECT value FROM cms_site_settings WHERE name='header'".($lock ? ' FOR UPDATE' : ''))->fetchColumn();
    return array_replace(['tagline'=>'Communication is life','image'=>'','alt'=>''], json_decode($row ?: '{}', true) ?: []);
}
