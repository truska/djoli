<?php
/** Identical public blog cards for the index and CMS-selectable recent-blog blocks. */
require_once __DIR__.'/../../private/PublicBlogIndex.php';
require_once __DIR__.'/blog-images.php';
function renderPublicBlogCards(array $indexPosts,string $indexBase,string $idPrefix='blog-index-post'): string
{
    $indexBase=rtrim($indexBase,'/');
    $indexEscape=static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8');
    ob_start();
    ?>
        <div class="blog-index-grid">
            <?php foreach($indexPosts as $indexPost):
                $indexMedia=siteBlogImages((int)$indexPost['id']);$indexCover=$indexMedia['cover'];
                $indexPhoto=$indexCover['url'] ?? '';
                $indexDate=strtotime($indexPost['date']);
                $indexHasVideo=preg_match('/^[0-9]+(?:\?h=[a-zA-Z0-9]+)?$/D',trim((string)$indexPost['video']));
            ?>
            <article class="blog-index-card">
                <a class="blog-index-story" href="<?= $indexEscape($indexBase.'/dj-oli-blog/'.$indexPost['id'].'/'.rawurlencode($indexPost['slug'])) ?>" aria-labelledby="<?= $indexEscape($idPrefix) ?>-<?= (int)$indexPost['id'] ?>">
                    <div class="blog-index-image"><?php if($indexPhoto!==''): ?><img src="<?= $indexEscape($indexPhoto) ?>" alt="<?= $indexEscape(($indexCover['alt'] ?? '') ?: $indexPost['title']) ?>" width="400" height="150" loading="lazy"><?php else: ?><div class="blog-index-placeholder" aria-hidden="true"><span>Oli’s journal</span></div><?php endif; ?><?php if($indexHasVideo): ?><span class="blog-index-video"><span aria-hidden="true">&#9655;</span> Video</span><?php endif; ?></div>
                    <div class="blog-index-card-body"><time datetime="<?= date('Y-m-d',$indexDate) ?>"><?= $indexEscape(date('j M Y',$indexDate)) ?></time><h2 id="<?= $indexEscape($idPrefix) ?>-<?= (int)$indexPost['id'] ?>" title="<?= $indexEscape($indexPost['title']) ?>"><?= $indexEscape($indexPost['title']) ?></h2><p><?= $indexEscape(publicBlogIndexExcerpt($indexPost)) ?></p><span class="blog-index-read">Read story <span aria-hidden="true">&rarr;</span></span></div>
                </a>
            </article>
            <?php endforeach; ?>
        </div>
    <?php
    return ob_get_clean();
}
