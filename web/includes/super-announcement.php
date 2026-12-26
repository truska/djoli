<?php
// The public controller identifies the configured homepage, including its slug URL.
if (($homePage ?? 'No') !== 'Yes') { return; }
$superAnnouncement = DB::run($conn, "SELECT * FROM announcement
    WHERE announcement_type='super' AND showonweb='Yes' AND status='show'
    AND archived=0 AND showfrom<=? AND showto>=?
    ORDER BY showfrom ASC, sort ASC, id ASC LIMIT 1", [date('Y-m-d'), date('Y-m-d')])->fetch();
if (!$superAnnouncement) { return; }
$superBackground = preg_match('/^#[0-9a-fA-F]{6}$/D', $superAnnouncement['bgcolor'] ?? '') ? $superAnnouncement['bgcolor'] : '#000000';
$superTextColor = preg_match('/^#[0-9a-fA-F]{6}$/D', $superAnnouncement['textcolor'] ?? '') ? $superAnnouncement['textcolor'] : '#ffffff';
?>
<style>
#super-announcement :is(.modal-content,.super-header,.modal-body,.modal-footer) { background: <?= $superBackground ?>; color: <?= $superTextColor ?>; }
#super-announcement .super-title { text-align: center; font-size: clamp(2rem, 5vw, 3.5rem); font-weight: 700; line-height: 1.15; margin-bottom: 1rem; }
#super-announcement .super-subtitle { text-align: center; font-size: clamp(1.25rem, 3vw, 1.75rem); margin-bottom: 1.5rem; }
#super-announcement .modal-body { padding-inline:clamp(20px,4vw,40px); overflow-wrap:anywhere; }
#super-announcement .modal-body :is(p,h1,h2,h3,h4,h5,h6,a) { color: inherit; }
#super-announcement .modal-body img { max-width: 100%; height: auto; }
#super-announcement .super-close { border: 0; background: transparent; color: inherit; font-size: 2rem; line-height: 1; padding: .5rem; }
#super-announcement .super-action { background: transparent; color: inherit; border: 1px solid currentColor; border-radius: .25rem; padding: .5rem 1rem; }
#super-announcement button:focus-visible { outline: 2px solid currentColor; outline-offset: 3px; }
</style>
<div class="modal fade" id="super-announcement" tabindex="-1" aria-label="Super Announcement" aria-describedby="super-announcement-text" aria-hidden="true" data-announcement-id="<?= (int)$superAnnouncement['id'] ?>">
    <div class="modal-dialog modal-dialog-centered modal-dialog-scrollable modal-lg">
        <div class="modal-content">
            <div class="super-header d-flex justify-content-end p-2"><button type="button" class="super-close" data-bs-dismiss="modal" aria-label="Close announcement">&times;</button></div>
            <div class="modal-body" id="super-announcement-text">
                <?php if (trim($superAnnouncement['heading']) !== ''): ?><h2 class="super-title"><?= htmlspecialchars($superAnnouncement['heading'], ENT_QUOTES, 'UTF-8') ?></h2><?php endif; ?>
                <?php if (trim($superAnnouncement['shortheading']) !== ''): ?><p class="super-subtitle"><?= htmlspecialchars($superAnnouncement['shortheading'], ENT_QUOTES, 'UTF-8') ?></p><?php endif; ?>
                <?= $superAnnouncement['text'] ?>
            </div>
            <div class="modal-footer border-0">
                <button type="button" class="super-action" data-bs-dismiss="modal">Close</button>
                <button type="button" class="super-action" id="super-announcement-hide">Hide for 10 days</button>
            </div>
        </div>
    </div>
</div>
<script src="<?= htmlspecialchars($baseURL, ENT_QUOTES, 'UTF-8') ?>/js/super-announcement.js?v=1"></script>
