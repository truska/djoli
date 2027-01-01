# Project rules

## Required permissions for every new frontend or admin page

Apply this rule to all new or replaced runtime files: frontend and admin PHP
pages, includes, controllers, CSS, JavaScript, images and other assets.

1. Before marking work complete, ensure the PHP/site account `web13` and web
   server account `www-data` can read every new runtime file and traverse its
   parent directories. Follow working neighbouring files. Preserve ownership
   and existing ACL entries; do not use world-writable permissions.
2. Check effective ACL permissions with `getfacl`. Do not assume new files
   inherit working permissions: this project's default ACLs may omit the server
   accounts, and restrictive creation modes or replacements can mask access.
3. For each new runtime file that needs server read access, apply:
   `setfacl -m u:web13:r,u:www-data:r <file>`
4. For each new web directory, ensure both accounts have read/traverse access:
   `setfacl -m u:web13:rx,u:www-data:rx <directory>`
   Check its parent directories too. Limit changes to the files and directories
   required by the task; do not recursively alter unrelated permissions.
5. Verify the actual HTTP page and its supporting assets, as well as syntax and
   functional checks. For an authenticated admin page, check the signed-in page;
   an unauthenticated redirect only verifies the login gate. Inspect the site's
   error log when investigating HTTP 500 responses or permission failures.
6. Apply the same checks to any newly required runtime files outside the web
   root, without granting access to unrelated private files or secrets.

These instructions cover this entire web tree, including `wccms/`. Use the site's
configured URL and port for HTTP checks (the current dev site uses port 28086).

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

The master project reference is `/tmp/djoli-git-release/MASTER.md`.
