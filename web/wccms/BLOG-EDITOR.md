# Simplified blog editing

Home links to **Edit blogs** and **New blog**. The unused Manage photos placeholder is removed because each editor includes its own Image tab.

`simple-blogs.php` lists non-archived posts by date and ID descending, with 12 posts per page. It supports title/body search, publication filtering, copy, quick publish/unpublish and the existing double-chevron navigation. Every post remains in the `blog` table; no page/content records or navigation entries are created for individual posts.

`simple-blog.php` uses the same shared editor JavaScript, fixed Save button and Text/Settings/Image structure as the content editor. The traditional CMS remains available through the collapsible sidebar.

## Fields

- Text: `title`, `text`, `text1`, `shorttext`, `video`.
- Settings: `date`, `showonweb`, `name`, `slug`, `layout`.
- Image: gallery images and the existing separate listing-cover behavior.

Posts can use the original layout (`layout=0`) or a registered blog-detail layout selected in Settings. Layout rows with `blog_detail=1` appear here and are excluded from ordinary content-section choices. The hidden `type`, `category`, `keyword`, `course`, `embed`, and `home-head` fields are preserved when saving or copying. New posts use the existing defaults (`type=1`, `layout=0`).

The title is required; the internal name and address are generated when blank. Existing addresses stay intact when the title changes. New generated slugs avoid existing values. Dates must be real calendar dates; future dates do not schedule publication, matching the current public renderer. A new blog defaults to not published. Copies always start unpublished and have independent gallery associations. Vimeo addresses are converted into the existing video-code field.

Permissions follow the existing Blog CMS form (21) and its Edit/New menu rules; the Copy form action controls copying. Saves use CSRF protection, bound queries, record and gallery revisions, transactional text/settings/image updates and a creation token to avoid duplicate posts after repeated submissions. Only exposed fields are updated. Failed saves retain the submitted text and staged image selection.

Image handling and profiles are documented in `IMAGE-HANDLER.md`. Existing images are read without changing records; saving retained legacy images migrates them into the asset-backed gallery and clears their old image/banner columns only after a successful save.

## Verification

Run `php web/wccms/tests/blogs.php` and `php web/wccms/tests/images.php` from the site root. Both use temporary files and rolled-back database changes. Browser verification additionally covered Home/list navigation, editing, fixed Save, cover selection, public templates, independent copies, new posts, filtering and loading existing posts. Temporary browser-test records and files are removed afterwards.

## First alternative detail layout

Layout `content-blog-detail.php` is registered as **Blog detail: images and text**. It remains available as layout 31; blog 82 now previews the second alternative below. `content-blog.php` remains the existing detail dispatcher and original fallback for other posts. No page-level content layout is switched.

`blog-layout-components.php` provides reusable Magic Zoom Plus gallery and Vimeo components, driven by `blog-images.php`/asset metadata rather than rebuilding image paths in each layout. One gallery image has no thumbnail selectors; multiple images have selectors connected to a unique main-image ID. Both cases support expanded viewing. The first variant places images in the left half, main text/video in the right half, and existing Additional text below across the full width. Additional text remains one intact HTML field for this preview; its H2 headings have not been converted into separate records.


## Second alternative: The Stage

Layout 32 (`content-blog-stage.php`, **Blog detail: The Stage**) is the current preview on blog 82 only. It uses a dark journal heading with orange accents, conditional section links, a photo gallery beside the opening text, a separate optional video feature, and a readable Additional text area. It reuses the same image metadata, Magic Zoom gallery and validated Vimeo components as layout 31. The title, main text, Additional text and gallery associations are not rewritten. Separate blog-section records are still a later step.

With no photos the opening text takes a centered reading width; a single photo has no thumbnail strip. Empty video and Additional text sections, including their navigation links, are omitted. CSS is scoped to `.blog-stage` and stacks the layout on smaller screens. The temporary bracketed layout number remains beside the back link.

Run `php web/wccms/tests/blog-stage.php` with each of `multiple`, `single`, `text-only`, and `no-video` to verify conditional rendering, intact text and valid section anchors. All variant database changes roll back.


## Public blog index redesign

`includes/content-blog-home.php` now renders the full `/blog-index` and bare `/dj-oli-blog` listing with up to 24 published posts per page (eight desktop rows of three), stable newest-first ordering, title/summary/main/additional-text search, and top/bottom pagination. Links retain the search and jump to the results so visitors skip the site header between pages. Cover images use the shared image metadata; posts without artwork receive a decorative journal placeholder. The grid is three columns on desktop, two on tablets and one on small screens.

The prior renderer is preserved verbatim in `includes/content-blog-home-original.php`; homepage previews still delegate to it. The separate related-blog layout below now handles the preview beneath articles. No layout-table or content-record changes were needed. `private/PublicBlogIndex.php` owns the bounded query and URL helpers. `tests/public-blog-index.php` verifies pagination completeness, literal search, unpublished/archived exclusion and empty-result rendering with rolled-back data changes.

The public index progressively filters after five typed characters with a 400 ms pause. `js/blog-index-search.js` replaces only the results, preserving focus, the caret and scroll position, cancelling stale requests and resetting pagination. Shortening below five characters restores the unfiltered list; clearing also restores it. The Search button/Enter can still submit shorter terms, and the ordinary GET form remains available without JavaScript.


## Video-to-blog conversion (21 December 2026)

The eight nonarchived video feeds were copied into blogs using their original dates and layout 32. Seven Vimeo entries retain their published status and normalized privacy hashes. The unpublished Beathubz Christmas Disco is blog 124, still unpublished, with its original provider/reference retained in the source snapshot and a clear draft note requesting an updated link. Archived video feeds were excluded; original feeds are retained. The Videos menu was subsequently hidden after the import was reviewed.

The source table has no per-video text fields. Each new blog carries the existing video page introduction. Four available covers were imported from the largest local source into the blog asset profile, with original files retained and independent blog gallery/cover associations. Sources 19, 21 and 26 have no usable artwork; the public listing uses its placeholder. Source 15 also has a missing old artwork file and remains a draft.

| Video feed | Blog | Original date |
| --- | --- | --- |
| 27 | 123 | 2016-04-01 |
| 15 | 124 (draft) | 2021-12-04 |
| 21 | 125 | 2022-03-13 |
| 19 | 126 | 2022-10-16 |
| 26 | 127 | 2023-09-10 |
| 24 | 128 | 2023-11-15 |
| 23 | 129 | 2024-02-01 |
| 25 | 130 | 2024-04-01 |

`cms_video_blog_import` stores the source snapshot, destination and notes, making repeated runs safe. `private/VideoBlogMigration.php` performs copies inside a transaction. The CLI-only runner `migrations/20261221-video-blog-import.php` defaults to a rolled-back preview with temporary image files; `--apply` commits. `tests/video-blog-import.php` checks original dates/publication, privacy hashes, complete image copies, source preservation, index ordering and repeat safety using rollback and temporary artwork. Video playback availability is controlled by Vimeo; browser verification checks the correct embed addresses rather than external playback.

After the conversion, menu entry 2 (Videos) was set to not published. Page 4 (`my-videos`) was unpublished and removed from the CMS page chooser, page search and sitemap settings. Old `/my-videos` URLs, including individual video paths, temporarily redirect to `/blog-index` via `.htaccess`; unrelated unpublished pages keep their existing routing. Original video/feed records remain intact.


## Recent-blog content layout

Layout **33 — Recent blogs: eight cards** (`content-blog-related.php`) is a normal `type=content`, `blog_detail=0` layout, selectable in the existing CMS content layout dropdown. Content element 60 on page 8 now selects it instead of layout 21. Its heading is **See Recent Blogs**. Article layouts 31/32 and other blog detail templates remain independent; the content element renders below all of them. The original Blog Home layout and its backup remain available for other uses.

The query selects the eight newest published, nonarchived posts **after** excluding the current article ID. If the current article is among the latest eight, the ninth fills the last slot. On other pages the same layout shows the latest eight without exclusion. It uses four columns/two rows on desktop, two columns on tablets and one on small screens, with a narrow navy heading and a View all blogs link. It has no search or pagination. The main index still uses three columns and 24 posts per page.

`blog-index-cards.php` renders identical image/title/date/excerpt/read-link cards for both layouts. `PublicBlogIndex.php::publicBlogRelatedPosts` owns the bounded selection. `tests/related-blogs.php` checks latest/second-post exclusion, ninth-post fill, reusable layout registration, hidden/archived filtering and unchanged source records. Browser checks cover the grid and both article/index links.

## Logo motif

`css/brand-motif.css`, loaded by the public shared header, replaces generic decorative rings with the actual transparent pixel-scatter O from `filestore/images/logos/djoli-logo.png`. A CSS alpha mask crops x=176–360 of the 500×181 logo and recolours it without modifying the image. Blogs use orange, mixes teal, and reviews coral. The motif appears on image-free cards and the shared listing/detail heading bands, with lower opacity behind headings. It is decorative, has no pointer interaction or motion, and leaves real artwork and photographs untouched. CSS variables control its colour, scale and opacity.
