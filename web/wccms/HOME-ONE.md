# Home 1 preview

URL: `/home-1`. Page ID 34 is available through **About Us → New home page 1**, the last dropdown item. It is a separate published preview, visible in the CMS but excluded from page-search/sitemap settings. The existing `welcome` page remains the homepage; its content, banners and homepage preference are unchanged.

Registered layouts:

| ID | Type | Name | File |
| --- | --- | --- | --- |
| 43 | content | Stories: alternating image and text | content-story.php |
| 44 | page | Stories: creative page | page-stories.php |
| 45 | content | Recent blogs: four cards | content-blog-latest-four.php |

These are normal CMS layouts. The page has no separate promotional introduction: editable content items begin directly below the site header. Story blocks alternate image-left/image-right by visible story order, stacking on smaller screens. They render existing headings, subheadings, text fields, gallery images and optional Vimeo codes. Blank spacer-only additional text is omitted visually, but retained in storage. Galleries reuse Magic Zoom; one image has no thumbnails, multiple images have selectors. A story without media uses the reading width.

Independent content copies:

| Source content | Preview content | Story |
| --- | --- | --- |
| 81 | 116 | Sponsor Will’s Marathon / Running for 1Voice |
| 79 | 117 | DJ Oli / Music for your Party |
| 66 | 118 | Join our team |
| 52 | 119 | Latest Blogs, four cards |

All text, video references and image references are copied. New gallery associations, when present, use the new content IDs. Existing image files/assets remain shared until replaced; editing/removing a copied association does not edit the source content. Invalid legacy empty `mediatype` values are normalized to NULL only in copies.

Banner rows 34/6/1/29 are independently copied to 40/41/42/43 on page 34, retaining the existing footer carousel and artwork. Linking banners is deferred. The preview page flag removes the inherited negative banner side margins to avoid horizontal overflow; original pages retain their existing banner layout.

The CLI-only `migrations/20261221-home-one-preview.php` defaults to a rolled-back preview, with `--apply` committing. If `home-1` already exists it stops without modifying it, making repeated runs safe. The original homepage is checked before commit. `tests/home-one.php` verifies copies, CMS layouts, text/video preservation, alternation, image variants, four latest blogs and banner records. Gallery fixtures use transaction rollback. Browser checks covered the menu entry, three alternating stories, one video embed, four blog cards, four banner slides, available image files, direct story placement, desktop/mobile overflow and the unchanged original homepage.
