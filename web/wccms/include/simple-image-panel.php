<?php $imageEscape = static fn($value)=>htmlspecialchars((string)$value,ENT_QUOTES,'UTF-8'); $imageKind = $imageKind ?? 'content'; ?>
<section id="image-panel" class="editor-tab-panel" role="tabpanel" aria-labelledby="image-tab" <?= !empty($imagePanelInitiallyVisible)?'':'hidden' ?>>
<div class="editor-panel"><h2><?= (int)$imageProfile['max_images']===1?'Artwork':'Images' ?></h2>
<p><?= (int)$imageProfile['max_images']===1?'Select artwork for this mix. Selecting another image replaces the current choice when you Save.':'Select one or more images. You can select more later, or drop images into the area below.' ?></p>
<p>JPEG, PNG, WebP and still GIF images · up to <?= (int)$imageProfile['max_images'] ?> <?= (int)$imageProfile['max_images']===1?'image':'images' ?> · <?= round($imageLibrary->uploadLimit($imageProfile)/1048576,1) ?> MB each.</p>
<input type="hidden" name="image_draft" value="<?= $imageEscape($imageDraft) ?>">
<input type="hidden" name="images_revision" value="<?= $imageEscape($imageRevision) ?>">
<input type="hidden" id="images-manifest" name="images_manifest" value="<?= $imageEscape(json_encode($imageManifest)) ?>">
<div id="image-drop-area" class="image-drop-area">
<button type="button" class="simple-button primary" id="select-section-images"><i class="fa fa-images" aria-hidden="true"></i> <?= (int)$imageProfile['max_images']===1?'Select image':'Select images' ?></button>
<input id="section-image-files" type="file" accept="image/jpeg,image/png,image/webp,image/gif" <?= (int)$imageProfile['max_images']>1?'multiple':'' ?> hidden>
<p class="field-help">Or drop images here</p>
</div>
<p><?php if((int)$imageProfile['max_images']===1): ?>Artwork is prepared when selected. Press Save to apply a replacement or removal.<?php else: ?>Images are prepared as you select them. Press Save to apply additions, removals and ordering to this <?= $imageKind==='blog'?'blog':'section' ?>.<?php endif; ?></p>
<?php if($imageKind==='blog'): ?><p>The cover image appears in the blog listing. “Cover only” keeps an image out of the article gallery.</p><?php endif; ?>
<p id="image-upload-status" role="status" aria-live="polite"></p>
<button type="button" id="undo-image-remove" class="simple-button" hidden><i class="fa fa-rotate-left" aria-hidden="true"></i> Undo last removal</button>
<div id="section-image-list" class="section-image-list"></div>
<p id="no-section-images" <?= $imageItems ? 'hidden' : '' ?>>No images selected.</p>
</div></section>
<script type="application/json" id="section-image-data"><?= json_encode(['items'=>$imageItems,'draft'=>$imageDraft,'csrf'=>$_SESSION['simple_pages_csrf'],'allowCover'=>$imageKind==='blog','maxImages'=>(int)$imageProfile['max_images'],'maxBytes'=>$imageLibrary->uploadLimit($imageProfile)],JSON_HEX_TAG|JSON_HEX_AMP|JSON_HEX_APOS|JSON_HEX_QUOT|JSON_INVALID_UTF8_SUBSTITUTE) ?></script>
