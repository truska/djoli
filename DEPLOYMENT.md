# DJ Oli deployment

Repository: git@github.com:truska/djoli.git

## Layout

`web/` is the public document root. `private/` is application code outside it.
Deploy them as sibling directories. Keep Git metadata outside the document root.
The whole-site snapshot includes current CMS code and required assets as ordinary
files; the development CMS's separate Git repository remains untouched. Its old
ignore rules are omitted so required images and bundled editor files are included.

## Initial live deployment

1. Confirm the live SSH host, account, website root and public hostname.
2. Back up the live application, database and media before deployment.
3. Check PHP 8 compatibility, required extensions (including PDO MySQL and GD),
   Apache rewrite support and live virtual-host configuration.
4. Deploy the application without overwriting server-managed files.
5. Provision private/database-config.php and private/master-database-config.php
   separately with live values for host, database, charset, username and password.
   The master configuration is only required for the CMS Database Admin tooling.
   Restrict access while allowing the live PHP account to read them.
6. Decide whether to use development content or retain existing live content.
   Git does not transfer CMS content. Test database imports against a staging
   database and review web/wccms/migrations/ and private/setup/ individually.
   Do not run the entire migration collection automatically.
7. Transfer web/filestore/ separately; agree how existing live uploads are handled.
   Provision web/wccms/uploadedfiles/ and its access-control file if used. Verify
   permissions allow the live PHP account to upload images.
8. Review database preferences for live URLs, email and payment settings. The
   Development banner is restricted to the development hostname.
9. Test public pages, CMS login/editing, uploads, forms, media links and the scroll
   controls on both sides before switching traffic.

## Later releases and rollback

Deploy a reviewed commit; preserve excluded configuration and media. Back up the
live database before applying only the required migrations. Retain the previous
application release and its corresponding database backup for rollback.

## Status

The initial application commit was pushed to `main`; the site owner handles live
installation and pulls. Database content, credentials and uploaded media are
provisioned separately.

For the optional seven-day CMS login, see `private/REMEMBER-LOGIN.md`. Its token
table is created automatically on first use when the application database account
has CREATE permission, or can be installed using the included CLI setup script.

For one-time email sign-in and the shared authentication screens, see
`private/EMAIL-SIGN-IN.md`. Email uses the existing PHP mail setup; the new token
table can be created automatically or through the included CLI setup script.

## Admin dashboard access

Before serving this release, run `php private/setup/20261226-dashboard-access.php`
with the live database configuration. This creates the role-permission table
without changing existing accounts or content. Missing permission rows preserve
existing feature access; Admin functions remain restricted to Admin and Tech.

Ensure the live PHP service can read deployed application files, including
`web/wccms/simple-admin.php`. Git does not preserve filesystem ACLs. The Admin
link appears after Settings at the end of the dashboard task menu.

## AI Prompts and private blog previews (28 December 2026)

Before opening AI Prompts on an installation receiving this release, run:

```sh
php web/wccms/migrations/20261228-ai-prompts.php --apply
```

This creates the empty prompt library without changing existing site content.
Admins and Tech can manage prompts; enabled users can search and copy them.
Permissions can be adjusted through Admin's menu access controls.

Private blog previews need no database migration. Editors save their blog, then
use Preview blog to inspect the saved version before publishing. Access requires
a current CMS account with blog-edit permissions; preview URLs are not public
share links. See `web/wccms/BLOG-PREVIEW.md` for the shared preview architecture.

Git does not preserve the server ACLs applied during development. Check that the
site PHP account and web server can read all new runtime files and traverse their
parent directories, including `private/CmsPreview.php`, `web/preview.php`, and
the AI Prompts PHP, CSS and JavaScript files. Use the deployment server's account
names. The development checks and accounts are documented in `web/AGENTS.md`.
