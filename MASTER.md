# DJ Oli project reference

## Git repository and releases

The whole-site release checkout is `/tmp/djoli-git-release`, on branch `main`,
with origin `git@github.com:truska/djoli.git`. The running site is
`/var/www/dev-djoli.witecanvas.com` (resolved path
`/var/www/clients/client1/web13`). Its `web/` directory has no whole-site Git
metadata. `web/wccms/.git` is a separate CMS repository and is not the site
release repository.

For commits, inspect `git -C /tmp/djoli-git-release status`, review differences,
and copy only the requested files from the running site into matching paths in
the release checkout. Commit there and push `origin main`. Never include
credentials, database configuration, uploaded media, or unrelated changes.
See `/tmp/djoli-git-release/DEPLOYMENT.md` for release requirements.
The checkout is in temporary storage; if missing, locate or restore the checkout
from the documented origin rather than using the nested CMS repository.
