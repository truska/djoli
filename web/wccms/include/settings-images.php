<?php
$kindLabel=$tab==='header'?'Header image':'Background image';
$imageRevision=SiteImageLibrary::revision($imageSettings);
$publishedImages=sitePublishedImages($imageSettings);
$imageRoute='simple-design.php?tab='.$tab;
$iniBytes=static function(string $value): int { $unit=strtolower(substr(trim($value),-1));return (int)((float)$value*(['g'=>1073741824,'m'=>1048576,'k'=>1024][$unit] ?? 1)); };
$maxUpload=20*1024*1024;
foreach(['upload_max_filesize','post_max_size'] as $option){$bytes=$iniBytes(ini_get($option));if($bytes>0)$maxUpload=min($maxUpload,$bytes);}
?>
<nav class="settings-tabs" aria-label="Global Design tabs">
<a class="simple-button" href="simple-design.php?tab=header" <?= $tab==='header'?'aria-current="page"':'' ?>>Header image</a>
<a class="simple-button" href="simple-design.php?tab=background" <?= $tab==='background'?'aria-current="page"':'' ?>>Background image</a>
</nav>
<h2><?= $kindLabel ?></h2>
<p><?= $tab==='header'?'Keep at least one published header image.':'No published background images means no background.' ?> One published image is always shown. With more than one, a random image is selected on each page load.</p>
<?php if($tab==='background'): ?><p>The background stays fixed beneath the header. Navigation tools remain on a plain panel on either side.</p><?php endif; ?>
<form method="post" action="<?= settingsEscape($imageRoute) ?>" enctype="multipart/form-data" class="settings-form" id="settings-image-upload">
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape($imageRevision) ?>"><input type="hidden" name="action" value="upload">
<label for="settings-image-files">Add images<input id="settings-image-files" type="file" name="images[]" accept="image/jpeg,image/png,image/webp" multiple required>
<small>Select one or more JPEG, PNG or WebP files, up to <?= round($maxUpload/1048576,1) ?> MB each and 24 million pixels. Up to <?= SiteImageLibrary::MAX_IMAGES ?> images in each list.</small></label>
<p>New images are published when uploaded. You can change publication and descriptions below.</p>
<button type="submit" class="simple-button primary">Upload images</button><p id="settings-upload-status" role="status" aria-live="polite"></p>
</form>
<div class="settings-image-list">
<?php foreach($imageSettings['images'] as $image):
$available=is_file(__DIR__.'/../../filestore/images/content/'.$image['file']);
$lastHeader=$tab==='header' && $image['published'] && $available && count($publishedImages)===1;
?>
<article class="settings-image-card" data-image-id="<?= settingsEscape($image['id']) ?>">
<div class="settings-image-preview"><?php if($available): ?><img src="../filestore/images/content/<?= settingsEscape(rawurlencode($image['file'])) ?>" alt="<?= settingsEscape($image['alt'] ?: $image['name']) ?>"><?php else: ?><p>File unavailable. Upload a replacement.</p><?php endif; ?></div>
<div class="settings-image-details"><h3><?= settingsEscape($image['name']) ?></h3><p class="status <?= $image['published']?'':'unpublished' ?>"><?= $image['published']?'Published':'Not published' ?></p>
<form method="post" action="<?= settingsEscape($imageRoute) ?>" class="settings-image-description">
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape($imageRevision) ?>"><input type="hidden" name="action" value="description"><input type="hidden" name="image_id" value="<?= settingsEscape($image['id']) ?>">
<label for="image-description-<?= settingsEscape($image['id']) ?>">Image description</label><input id="image-description-<?= settingsEscape($image['id']) ?>" name="description" maxlength="256" value="<?= settingsEscape($image['alt']) ?>">
<button type="submit" class="simple-button">Save description</button>
</form>
<div class="settings-image-actions">
<?php foreach(['publication','remove'] as $imageAction): ?>
<form method="post" action="<?= settingsEscape($imageRoute) ?>" <?= $lastHeader?'data-protect-last-image="true"':'' ?> <?= $imageAction==='remove'?'data-remove-image="true"':'' ?>>
<input type="hidden" name="csrf" value="<?= $csrf ?>"><input type="hidden" name="revision" value="<?= settingsEscape($imageRevision) ?>"><input type="hidden" name="action" value="<?= $imageAction ?>"><input type="hidden" name="image_id" value="<?= settingsEscape($image['id']) ?>">
<?php if($imageAction==='publication'): ?><input type="hidden" name="published" value="<?= $image['published']?'No':'Yes' ?>"><button class="simple-button publication-toggle <?= $image['published']?'is-published':'is-unpublished' ?>" type="submit"><?= $image['published']?'Unpublish image':'Publish image' ?></button>
<?php else: ?><button class="simple-button" type="submit">Delete image</button><?php endif; ?>
</form>
<?php endforeach; ?>
</div></div></article>
<?php endforeach; ?>
</div>
<?php if(!$imageSettings['images']): ?><div class="settings-empty-state"><p>No images in this list.<?= $tab==='background'?' The website has no background.':'' ?></p></div><?php endif; ?>
<dialog id="settings-last-image" class="settings-image-dialog" aria-labelledby="settings-last-image-title" data-open="<?= $protectLast?'true':'false' ?>">
<h2 id="settings-last-image-title">Keep one header image</h2><p>Upload and publish a new header image before deleting or unpublishing the last published image.</p>
<div class="settings-image-actions"><button class="simple-button primary" type="button" id="settings-add-replacement">Add a replacement</button><button class="simple-button" type="button" data-settings-dialog-close>Close</button></div>
</dialog>
<dialog id="settings-remove-image" class="settings-image-dialog" aria-labelledby="settings-remove-image-title">
<h2 id="settings-remove-image-title">Delete this image?</h2><p>It will be removed from this image list.</p>
<div class="settings-image-actions"><button class="simple-button" type="button" data-settings-dialog-close>Cancel</button><button class="simple-button primary" type="button" id="settings-confirm-remove">Delete image</button></div>
</dialog>
<script src="js/site-settings.js?v=<?= filemtime(__DIR__.'/../js/site-settings.js') ?>" defer></script>
