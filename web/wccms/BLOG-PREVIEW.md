# Private content previews

Blog editors have a **Preview blog** link. Save changes first: previews render
saved content and saved images, including unpublished blogs, in the normal site
layout. New blogs must be saved once before a preview link is available.

`/preview.php?type=blog&id=...` checks the current CMS session, active account,
dashboard feature permission and existing blog-edit permission on every request.
The URL alone does not grant access. Archived or missing blogs cannot be
previewed. Opening a preview does not save, publish or change the blog.

Previews send private/no-store caching headers, noindex headers and metadata,
and a no-referrer policy. They display a private-preview banner and omit the
analytics configuration. Public listings and ordinary detail URLs retain their
published-only filters.

`private/CmsPreview.php` is the shared access and request-context service. The
explicit target registry currently supports blogs. When adding page or content
previews, add the appropriate permission and route adapter there, then connect
that type's renderer to `CmsPreview::record`. Keep bypasses limited to the exact
authorised target in the current request. Never add a global draft-visibility
session flag, public preview token, or arbitrary template/table URL parameter.

Verification:

- `php web/wccms/tests/blog-preview.php` (fixtures are rolled back)
- Existing blog editing, stage-layout and related-blog tests
- Signed-in HTTP rendering and browser popup checks; signed-out, disabled and
  revoked accounts denied; no-store/noindex headers; normal public URL hides draft
- Check server read ACLs for every added runtime file, following `web/AGENTS.md`
