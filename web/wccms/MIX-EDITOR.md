# Mix management

Home links to **Edit mixes** and **New mix**. `simple-mixes.php` is a compact vertical list with search, publication filtering, 12 items per page, copy and publish controls, separate item-navigation chevrons, and pinned whole-page top/bottom controls. Search matches the title and internal name.

`simple-mix.php` uses the same fixed Save, collapsible sidebar and Text/Settings/Image tabs as the other simplified editors. Mixes have no long text field: Text contains `title` and the complete Mixcloud address (`mediaref`); Settings contains `date`, `showonweb` and internal `name`. New records set `mediatype=musicmix`, `mediasource=mixcloud`, and start unpublished. Copies always start unpublished. Video records cannot be edited or published through these screens.

The existing media CMS form (25) controls Edit/New/Copy permissions. Saves include CSRF checks, record and gallery revisions, transactional details/artwork updates and creation tokens. The simple-form editor becomes ready without initializing TinyMCE when it has no rich text areas.

## Mixcloud links

`private/MediaLinks.php` handles both full Mixcloud URLs and the old Oli Peter slug references. New saves require an individual Mixcloud show address and store a canonical HTTPS URL; `feeds.mediaref` is widened to 512 characters. Tracking query parameters are removed. The URL is not fetched by the server.

The mixes menu's **All** entry now uses its linked mixes page. Individual valid mix choices open Mixcloud directly. Video menu routing is deliberately unchanged. The public mix index supports both old and new references and the shared artwork metadata.

One pre-existing entry, **Good Friday 18th April 2025** (feed 29), has an extra path fragment in its stored reference. It is marked **Check link** in the CMS and needs its correct full Mixcloud address pasted into the editor. Invalid references are not turned into guessed external URLs or clickable recent-menu items.

## Artwork

The `mix` image profile stores files under `/filestore/images/mixes/`, generating only xs 150px CMS thumbnails and sm 300px website artwork as WebP, plus the untouched original. MD and LG are disabled. One artwork image is allowed. Selecting a new image replaces the pending choice; Undo restores the previous selection. Failed replacements can also be undone before saving. Article-gallery ordering/caption controls are omitted for this single artwork.

Gallery associations use `form_id=25` and `form_name=feeds`; asset processing/draft permissions use the `mix` profile and validate that the source feed is a music mix. Retained old local artwork is imported from the content image folder when saved. Existing external artwork on approved Mixcloud image hosts is retained as an external gallery reference, without server-side downloads. It can be replaced with an uploaded image at any time. Copies share immutable assets but have independent associations.

## Verification

Run `php web/wccms/tests/mixes.php`. It uses temporary files and rolled-back database changes, covering URL normalization, invalid links, complete-address storage, mix/video isolation, artwork, copies, legacy remote references, publishing and menu routing. Content and blog image tests remain available in the same tests directory. Real browser tests also cover artwork replacement/undo/error recovery, full saves, public menu/index previews, copying, creation, filtering and existing records. Temporary browser records/files are removed afterwards.

Two existing local artwork files (the old Spooky Halloween Disco and Saint Patrick mixes) are absent from the migrated file store. Their references remain available and do not block editing other mix details. The Image tab can replace them; the public index uses a styled mixes placeholder when artwork is unavailable.


## Public mixes index

`/my-mixes` now uses `includes/content-mix-index.php`, matching the blog index with a compact header/search, six mixes per page, and pagination at the top and bottom. Artwork is 210px deep on desktop (230px on small screens) and uses `object-fit: contain` so the whole cover remains visible. Asset-backed artwork uses the configured SM variant; legacy and approved external artwork continue to work. Missing artwork gets a decorative placeholder. Valid cards link directly to Mixcloud in a new tab; malformed existing references stay non-clickable.

`private/PublicMixIndex.php` filters published, nonarchived music mixes, searches their titles, and orders by date/id. Mix records have no description field on this site. The shared `js/blog-index-search.js` uses per-form configuration for five-character live filtering, cancelling stale requests and preserving focus. Clearing restores all mixes; Search/Enter and the plain GET form remain available.

The previous renderer is preserved in `includes/content-media-home-original.php`; `content-media-home.php` delegates there for other routes. On the mixes page it renders the new index once, also suppressing the old duplicate recent-mixes element below it. No feed records, image profiles or content/layout assignments are changed. `tests/public-mix-index.php` covers pagination, filtering, safe links, and duplicate suppression with rolled-back database changes.
