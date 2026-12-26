# Email sign-in

Users can enter their account email and choose Email sign-in below the main
password Sign in button. Forgotten password sits beside it and opens a reset
request dialog. Password sign-in remains available.

Email sign-in uses the site's existing PHP mail delivery and `prefManagerEmail`
as the sender. The request page always gives the same acknowledgement for known,
unknown, archived and throttled accounts. A link expires after 15 minutes, works
once, and is invalidated by a newer request, password change, account archiving
or deletion. Requests are limited to one per account per minute and five per
request IP in 15 minutes. Only a hash of the random token is stored.

Opening an email link stages it in the browser session and immediately redirects
to a clean URL. It does not sign in or consume the token. Continue submits a
CSRF-protected form to claim it; this prevents normal email scanner GET requests
from using the link. Email links must be treated as private credentials.

The seven-day option applies to the browser that opens and confirms the link.
If the site's email two-factor setting is enabled, its code is still required
before a session or remembered login is granted.

## Deployment

The `cms_login_link` table is created automatically on first request if the
application account can create tables. Otherwise install it once with:

    php private/setup/20261226-login-links.php

New code files must be readable by the PHP account. Public CSS must also be
readable by the web server. There are no new credentials to configure.

The current HTTPS hostname must match a configured `prefSiteUrl`, `prefURL` or
`prefDomain` hostname, or one of the development/staging names explicitly allowed
in `CmsLoginLink::trustedOrigin`. This prevents untrusted Host headers from
placing a different hostname in the sign-in email. Nonstandard development ports
are preserved. Update site URL preferences for a differently named staging host.

Mail failures are logged without addresses or token values. The public message
remains generic; check the existing mail setup if delivery does not arrive.

## Verification

    php web/wccms/tests/login-links.php
    php web/wccms/tests/remember-login.php

The link tests use SQLite and a captured-mail callback; no email is sent. Actual
Apache/browser tests additionally cover desktop/mobile layouts, request messages,
confirmation, expiry, replay, CSRF rejection, remembered sessions, logout, reset
dialog and invalid reset links using a temporary account, removed afterward.
