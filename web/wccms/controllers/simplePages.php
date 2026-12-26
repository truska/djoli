<?php
/** Move a section within its page; caller owns the transaction. */
function movePageSection(PDO $connection, int $pageId, int $sectionId, string $direction, string $expectedOrder): void
{
    if (!in_array($direction, ['up', 'down'], true)) {
        throw new RuntimeException('Choose Move up or Move down.');
    }
    $rows = DB::run($connection, 'SELECT id, sort FROM content WHERE page = ? AND archived = 0 ORDER BY sort, id FOR UPDATE', [$pageId])->fetchAll();
    $ids = array_map('intval', array_column($rows, 'id'));
    $signature = json_encode(array_map(static fn($row) => [(int)$row['id'], $row['sort']], $rows));
    if (!hash_equals(hash('sha256', $signature), $expectedOrder)) {
        throw new RuntimeException('The sections have changed. Please try again using the updated list.');
    }
    $index = array_search($sectionId, $ids, true);
    if ($index === false) {
        throw new RuntimeException('This section is no longer on this page.');
    }
    $other = $index + ($direction === 'up' ? -1 : 1);
    if (!isset($ids[$other])) {
        return;
    }
    [$ids[$index], $ids[$other]] = [$ids[$other], $ids[$index]];
    // Renumber to keep ordering unambiguous even when old sort values are duplicated.
    foreach ($ids as $position => $id) {
        DB::run($connection, 'UPDATE content SET sort = ? WHERE id = ? AND page = ?', [($position + 1) * 10, $id, $pageId]);
    }
}

/** Set publication explicitly so repeated submissions cannot flip it twice. */
function setPageSectionPublication(PDO $connection, int $pageId, int $sectionId, string $published): void
{
    if (!in_array($published, ['Yes', 'No'], true)) {
        throw new RuntimeException('Choose Published or Not published.');
    }
    $section = DB::run($connection, 'SELECT id FROM content WHERE id=? AND page=? AND archived=0 FOR UPDATE', [$sectionId, $pageId])->fetch();
    if (!$section) {
        throw new RuntimeException('This section is no longer on this page.');
    }
    DB::run($connection, 'UPDATE content SET showonweb=? WHERE id=? AND page=? AND archived=0', [$published, $sectionId, $pageId]);
}

/** Recognisable decorative icons for the page chooser. */
function pageCardIcon(array $page): string
{
    $name = strtolower(($page['name'] ?? '').' '.($page['slug'] ?? ''));
    foreach ([
        '/home|welcome/' => 'fa-house',
        '/about/' => 'fa-user',
        '/mix/' => 'fa-headphones',
        '/blog/' => 'fa-newspaper',
        '/review|testimonial/' => 'fa-comments',
        '/merchandise/' => 'fa-shirt',
        '/product|shop/' => 'fa-bag-shopping',
        '/sunbeams/' => 'fa-sun',
        '/party/' => 'fa-music',
        '/contact/' => 'fa-envelope',
        '/privacy/' => 'fa-lock',
        '/policy|terms|t&c/' => 'fa-file-shield',
        '/news/' => 'fa-bullhorn',
        '/event/' => 'fa-calendar-days',
    ] as $pattern => $icon) {
        if (preg_match($pattern, $name)) return $icon;
    }
    return 'fa-file-lines';
}
