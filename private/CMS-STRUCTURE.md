# Pages, menu and header

Dashboard Settings opens Header settings at `simple-settings.php`. Dashboard Menu opens a confirmation dialog with No focused by default; Yes opens the dedicated `simple-menu.php` screen. The former Settings Menu URL redirects there.

Pages → New page creates an unpublished page using the standard stacked container (layout 48). Page settings edits the name, unique address, browser title, description and publication status. Content is managed through the existing section editor. Placement in the menu is optional and managed exclusively through the separate Menu screen; Pages has no menu editing shortcuts.

The Menu list edits existing rows in the `menu` table. Items show their level and website order and use the same Edit, Move up, Move down and publication controls as page sections. New/Edit opens a separate form within that screen; ordering uses list buttons. Top-level groups and their children move together. Child moves stay within their own parent, with boundary buttons disabled. Publication changes only the selected menu item. Page dropdowns can contain one level of page links. Automatic Blog/Mix/Video dropdowns retain their existing behavior. Hidden links remain available for editing; unpublished target pages are excluded from public navigation. Saving or ordering a menu uses a revision of the entire menu to reject stale forms.

Header settings live in `cms_site_settings`, name `header`, as JSON. Run `php private/setup/20261223-header-settings.php` when installing these files on another database. The setup is idempotent and preserves existing settings. Tagline and image description are plain text. An empty tagline hides it. An empty image uses the existing original header photograph, including the existing development IP alternate. A chosen replacement applies to all visitors.

Header uploads accept JPEG, PNG and WebP up to 20 MB / 24 million pixels, decode and re-encode to WebP with a maximum dimension of 1600 pixels. They write randomly named `cms-header-*.webp` files in the existing content image folder, which must be writable by PHP-FPM. Old photographs are retained when replaced, and originals remain untouched. Failed saves remove any newly generated image.

Permissions follow existing CMS roles: Pages view/add uses form 4; Header/Menu Settings uses the existing Admin preferences permission (form 2). All writes require authentication and CSRF tokens. Page and header edits reject stale revisions.

Verification: `php web/wccms/tests/site-structure.php` exercises creation, publication, optional menu placement, dropdown ordering/grouping, hiding, public escaping, unpublished links, stale revisions and settings persistence. Database fixtures roll back.

## Archiving

Compact red 44px bin buttons are available for pages (in page content/settings), sections, blogs, mixes, both announcement types and menu items. A shared native dialog defaults to Cancel; confirmation needs one click on Archive and no typed text. The common authenticated POST handler is `simple-archive.php`, with CSRF, existing form permissions and record revision checks. Only configured record kinds are accepted.

Archiving sets `archived=1` and `showonweb=No`; announcements also get `status=hide`. Existing active-record filters exclude them from normal lists, counts, selectors and editors. Content, gallery records and physical files are retained. Archiving a menu dropdown also archives its child menu links, preserving their associated pages. Archiving a page keeps its sections intact. There is no new archive management or restore screen.

Run `php web/wccms/tests/archive.php` for rollback-based checks of archive flags, preserved content/images, both announcement types, menu grouping, permission rejection and stale requests.
