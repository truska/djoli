# Image handling

The simplified section editor uses `private/CmsImages.php`, `image-upload.php` and `js/section-images.js`. Existing blog/review uploaders remain available while those screens are migrated.

## Profiles and sizes

`cms_image_profile` defines each location: `id`, `folder`, WebP `quality`, `max_bytes`, `max_pixels`, and `max_images`. `folder` is a single directory name below `/filestore/images/` and must be writable by the site's PHP account.

`cms_image_size` defines widths for that profile: `profile_id`, `name`, `max_width`, `enabled`.

The initial `content` profile allows 20 images, 12 MiB each and 24 million pixels, with WebP quality 82. Enabled sizes are `sm` 400 px, `md` 800 px, and `lg` 1500 px; `xs` 200 px starts disabled. Change widths or `enabled` directly in the table. Changes affect newly processed images; existing variants remain intact. Additional locations can have different sets of size rows. At least one size must be enabled.

The original upload is preserved byte-for-byte under `images/<folder>/originals/`. Derivatives are stored as `images/<folder>/<size>/<asset-id>.webp`. Widths are capped at the source width, preserving aspect ratio. If several configured sizes resolve to the same width, the asset metadata reuses one WebP file. JPEG EXIF orientation is corrected in the derivatives; alpha transparency is retained. JPEG, PNG, WebP and static GIF are accepted; animated images are rejected rather than silently flattened.

The actual upload limit is the lowest of the profile and PHP request limits. `.user.ini` sets the CMS to a 16 MiB single-file limit, 20 MiB request limit and 256 MiB memory limit. PHP-FPM may cache these settings for up to its `user_ini.cache_ttl`. There is also a pre-decode memory check, so very large images can require a smaller export even when their compressed file size is acceptable.

## Assets, staging and saving

`cms_image_asset` records originals and the actual generated paths/dimensions. Gallery associations use `gallery.asset_id`, `record_id` and `form_name`; even a single image uses a gallery row.

Uploads are authenticated, checked against CMS Content permissions and a CSRF token, and bound to a server-issued editing draft and session. Files are validated by decoded type, MIME, byte count and pixel count. Source filenames never determine filesystem paths.

Each selected image is processed in a separate request. Selecting again adds to the current selection. Failed uploads can be retried or removed. Save and Copy wait until processing is complete. The browser posts a manifest containing image IDs, order, alternative descriptions, captions and publication status. The server validates ownership and source-gallery membership before applying it in the same database transaction as text/settings. A gallery revision prevents stale edits from overwriting changes.

Unsaved uploads stay staged. On subsequent uploads, staged assets older than 24 hours with no gallery associations are cleaned up, including their generated files. Sites with infrequent uploads may run `CmsImages::cleanExpired()` from an existing maintenance task. Ready assets are retained when an association is removed, so shared copies and archived associations cannot lose their files.

## Legacy migration and public display

Opening an old section does not change it. Its old `content.image` reference appears alongside gallery images in the Image tab. On Save, retained legacy images are imported, preserving their existing files, and attached through the gallery; `content.image` is cleared only within the successful save transaction. A missing legacy file gives an actionable error rather than silently losing the image.

The standard content layout uses `includes/content-images.php`, which supports both old references and new gallery assets. One image retains the ordinary image presentation; multiple images use the existing MagicZoom gallery. The section-list thumbnail uses the same metadata. Other special layouts continue to decide whether they render images.

Section copies have independent gallery associations and share immutable asset files. Descriptions, captions, ordering, publication and removal on a copy do not change the original. Physical asset deletion is deliberately separate from removing an image from a section.

## Verification

Run `php web/wccms/tests/images.php` from the site root. It uses isolated temporary files and rolls back database changes. It covers processing, legacy migration, ownership, stale edits, ordering, visibility and copy/removal isolation.

## Blogs

The `blog` profile uses the previous blog widths: xs 150, sm 300, md 600, lg 1200, all enabled. Its files remain under `images/blog/`. Blog and content upload ownership and gallery associations are checked separately, even when their numeric record IDs happen to match.

Blog gallery rows also use `is_cover` and `cover_only`. A selected cover supplies the blog listing image. A cover-only image is excluded from the article gallery, preserving the old separate `imagebanner` behavior. The Image tab can turn a gallery image into the cover, or include/exclude a cover from the article. Old banner references that already match a gallery filename are not duplicated. Legacy migration chooses the largest available existing file, since old uploaders sometimes saved a reduced base image alongside larger derivatives.

The shared Image tab template is `include/simple-image-panel.php`; the same JavaScript and processing endpoint serve both editors. Public blog rendering uses `includes/blog-images.php` for both index covers and detail galleries.

## Mix artwork

The `mix` profile uses one artwork image, with xs 150px CMS thumbnails and sm 300px website artwork enabled (MD/LG disabled), stored under `images/mixes/`. Its gallery associations use `form_name=feeds`/`form_id=25`, and editor/upload access is restricted to `feeds.mediatype=musicmix`. The single-image selector supports replacement and undo. Approved legacy Mixcloud artwork URLs are retained without downloading them on the server. See `MIX-EDITOR.md` for the complete mix workflow.
