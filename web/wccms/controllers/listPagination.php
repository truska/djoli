<?php
/** Shared numbered pagination for the newer CMS lists. */
function renderCmsListPagination(string $label, int $page, int $pages, callable $url): string
{
    $pages = max(1,$pages);
    $page = max(1,min($page,$pages));
    $escape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
    $numbers = array_unique(array_merge([1, $pages], range(max(1,$page-2), min($pages,$page+2))));
    sort($numbers);
    ob_start();
    ?>
    <nav class="simple-toolbar cms-pagination" aria-label="<?= $escape($label) ?>">
        <?php foreach (['First'=>1, 'Previous'=>$page-1] as $text=>$target): ?>
            <?php if ($page>1): ?><a class="simple-button" href="<?= $escape($url($target)) ?>"<?= $text==='Previous'?' rel="prev"':'' ?>><?= $text ?></a><?php else: ?><span class="simple-button is-disabled" aria-disabled="true"><?= $text ?></span><?php endif; ?>
        <?php endforeach; ?>
        <?php $previous=0; foreach ($numbers as $number): ?>
            <?php if ($previous && $number>$previous+1): ?><span class="cms-pagination-gap" aria-hidden="true">…</span><?php endif; ?>
            <?php if ($number===$page): ?><span class="simple-button is-current" aria-current="page" aria-label="Page <?= $number ?>"><?= $number ?></span><?php else: ?><a class="simple-button" aria-label="Page <?= $number ?>" href="<?= $escape($url($number)) ?>"><?= $number ?></a><?php endif; ?>
        <?php $previous=$number; endforeach; ?>
        <?php foreach (['Next'=>$page+1, 'Last'=>$pages] as $text=>$target): ?>
            <?php if ($page<$pages): ?><a class="simple-button" href="<?= $escape($url($target)) ?>"<?= $text==='Next'?' rel="next"':'' ?>><?= $text ?></a><?php else: ?><span class="simple-button is-disabled" aria-disabled="true"><?= $text ?></span><?php endif; ?>
        <?php endforeach; ?>
    </nav>
    <?php
    return ob_get_clean();
}
