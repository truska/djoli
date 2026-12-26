# Stacked pages and suitable layouts

Everything between the site header and footer is rendered in content section order. Pages use the stacked page container (`page-standard-stage.php`). Header and footer remain separate shared templates.

The existing `layout.type` field controls suitable layout choices. No second grouping column was added. `private/LayoutRegistry.php` reads published, non-archived layouts with existing PHP templates. To add another layout, create its template under `web/includes`, register it in `layout` with the appropriate type, and enable it. The matching chooser updates automatically.

| Type | Use |
| --- | --- |
| `content` | Original, story and Stage content designs |
| `banner` | Image-only banners; offered with Content layouts |
| `blog` | Per-article designs, also flagged `blog_detail=1` |
| `blog-content` | The article selected by the blog URL, as a stackable section |
| `blog-list` | Full blog index with search and pagination |
| `recent-blog` | Recent-blog cards, usable on any page |
| `media` | Media/mix sections |
| `review-list`, `review-content` | Review listing and detail sections |
| `form` | Contact/signup forms |
| `page`, `admin` | Page containers and shared administrative templates |
| `old` | Retired/unused layouts; not offered in normal editing |

Pages → New section opens a grouped layout chooser. Editing a section shows only the layouts suitable for its selected section type. A layout/type change takes effect on Save; existing stored content and images are retained. The server checks suitability as well as the visible selector.

Banner sections use the normal content image library and open on Images without loading the text editor. Uploads retain the original and prepare XS (160), SM (400), MD (800), LG (1500) and XL (2400), capped at the source width. Public banners use the largest source with responsive alternatives. Multiple images have manual navigation; they do not autoplay.

The previous footer banners were migrated into page 1 section 121 and page 34 section 122. The original `banner` rows/files remain intact. The migration keeps a completion ledger so rerunning it does not resurrect renamed or removed sections. Backups and the ledger are in `private/migration-backups`. The footer no longer includes banners directly.

Blog article content and Recent Blogs are independent sections. Add normal content before/after them using the same Pages section editor and Move up/Move down controls.

## Banner layouts

- **Scrolling Banner** (`content-banner-section.php`): contained carousel with manual navigation.
- **Full Banner** (`content-banner-full.php`): outside the constrained page container, spanning the browser including the scroll-control lane. Displays one randomly selected published image per request, with no controls, captions, border or default bottom gap. Existing spacing fields can add padding later.

The homepage comparison is section 135, copied from the published Will image in section 121, directly below the original scrolling banner. Gallery associations are independent; files are safely shared. Both layouts use image-only editing and can be selected under Content.

## CMS-owned element spacing

Every page-stack element has **Padding top (px)** and **Padding bottom (px)** in its Settings tab. The existing `content.padding-top` and `content.padding-bottom` columns are used; values are whole pixels from 0 to 1000 and apply on every screen size. Zero removes the corresponding gap.

`private/ContentSpacing.php` and the page-stack wrapper apply those two values once for every layout, including full-width banners, article blocks, Recent Blogs, media and forms. Layouts retain their internal heading/text/card padding but do not supply outer section gaps. The one-time spacing migration seeds the fields from the previous desktop margins and container gaps; it records completion so subsequent runs do not overwrite CMS edits. Full Banner defaults remain zero. Existing values are backed up in `private/migration-backups`.
