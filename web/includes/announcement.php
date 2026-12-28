<!-- START content-announcement [20] -->

<?php
require_once __DIR__.'/../../private/AnnouncementImage.php';
// Announcement colours - can later be moved into site settings
$announcementBgDefault   = '#000000';
$announcementTextDefault = '#ffffff';

// Get first active announcement for today
$today = date('Y-m-d');

$selectannouncement = "
    SELECT *
    FROM `announcement`
    WHERE `announcement_type` = 'announcement' AND `showonweb` = 'Yes'
    AND `archived` = 0
    AND `showfrom` <= '$today'
    AND `showto` >= '$today'
    ORDER BY `showfrom` ASC, `sort` ASC, `id` ASC
    LIMIT 1
";

$queryannouncement = DB::run($conn, $selectannouncement);

if ($queryannouncement && ($queryannouncement)->rowCount() > 0) {

    $rowannouncement = ($queryannouncement)->fetch(PDO::FETCH_ASSOC);

    $heading      = $rowannouncement['heading'];
    $shortheading = !empty($rowannouncement['shortheading']) ? $rowannouncement['shortheading'] : $heading;
    $text         = $rowannouncement['text'];
    $image        = $rowannouncement['image'];

    $bgcolor   = !empty($rowannouncement['bgcolor']) ? $rowannouncement['bgcolor'] : $announcementBgDefault;
    $textcolor = !empty($rowannouncement['textcolor']) ? $rowannouncement['textcolor'] : $announcementTextDefault;

    $initiallyExpanded = $rowannouncement['status'] === 'show';
    $expandedAttribute = $initiallyExpanded ? 'true' : 'false';
    $collapseClass = $initiallyExpanded ? 'collapse show' : 'collapse';

    $collapseId = "announcementCollapse-" . $rowannouncement['id'];

    echo '<link rel="stylesheet" href="'.htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8').'/css/announcement-bar.css?v='.filemtime(__DIR__.'/../css/announcement-bar.css').'">';

    echo "<section class='announcement-section' style='background: {$bgcolor}; color: {$textcolor};'>";
        echo "<div class='container'>";

            // Collapsed banner
            echo "<button 
                    class='announcement-toggle w-100 border-0' 
                    type='button'
                    data-bs-toggle='collapse'
                    data-bs-target='#{$collapseId}'
                    aria-expanded='{$expandedAttribute}'
                    aria-controls='{$collapseId}'
                    style='background: {$bgcolor}; color: {$textcolor};'
                >";

                echo "<span class='announcement-toggle-heading'>{$shortheading}</span>";
                echo "<i class='fa-solid fa-chevron-down announcement-toggle-icon' aria-hidden='true'></i>";

            echo "</button>";

            // Expanded content
            echo "<div class='{$collapseClass}' id='{$collapseId}'>";
                echo "<div class='announcement-content py-4'>";

                    echo "<div class='row align-items-center'>";

                        if (!empty($image)) {

                            echo "<div class='col-12 col-md-5 mb-3 mb-md-0'>";
                                echo announcementImageHtml((string)$image,(string)$heading,(string)$baseURL);
                            echo "</div>";

                            echo "<div class='col-12 col-md-7'>";
                                echo "<h2 class='mb-3'>{$heading}</h2>";
                                echo "<div class='announcement-text'>{$text}</div>";
                            echo "</div>";

                        } else {

                            echo "<div class='col-12'>";
                                echo "<h2 class='mb-3'>{$heading}</h2>";
                                echo "<div class='announcement-text'>{$text}</div>";
                            echo "</div>";

                        }

                    echo "</div>";

                echo "</div>";
            echo "</div>";

        echo "</div>";
    echo "</section>";
}
?>

<?php if(!empty($image)): ?><script src="<?= htmlspecialchars(rtrim($baseURL,'/'),ENT_QUOTES,'UTF-8') ?>/js/announcement-animation.js?v=<?= filemtime(__DIR__.'/../js/announcement-animation.js') ?>" defer></script><?php endif; ?>
<!-- END content-announcement -->