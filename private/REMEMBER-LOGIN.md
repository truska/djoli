# Seven-day CMS login

The login form offers a compact, unchecked “Stay logged in for 7 days” option.
It is hidden only while a valid seven-day login is already enabled in this
browser. Its visibility does not depend on the username field. A remembered
browser normally goes straight to the dashboard. Logging out revokes that
browser's remembered login, so the option is offered again next time.
The remembered login applies to the current browser only. The chosen sign-in
method and any enabled two-factor verification must complete before a remembered
login is issued.

A random token is stored in a Secure, HttpOnly, SameSite=Lax cookie restricted to
`/wccms/`. The database holds its SHA-256 hash, account ID, password fingerprint
and absolute expiry. HTTPS is required. Returning to the CMS restores a normal
PHP session without extending the seven-day deadline. Existing remembered
sessions are also checked against the token and current account on each request.

Logout deletes this browser's token and session. It uses a direct HTTP redirect
to the login page, works without the regular CMS page loader, and clears browser
cookies and the session even if database access or audit logging fails. Password changes, account
archiving or deletion invalidate remembered logins. Other devices remain logged
in when one browser logs out. The password itself is never stored in the cookie.

## Deployment

Deploy the changed application files. No new configuration secrets or copied
uploads are required. The `cms_remember_login` table is created on the first
successful login with the option selected, if the database account can create
tables. Existing tables only need normal read/write permissions.

Alternatively, create the table once using an account with the necessary
permissions, from the site root:

    php private/setup/20261226-remember-login.php

If creating a token fails, the normal login still succeeds and the login page
reports that seven-day login could not be enabled. The error log records a
message without credentials or token values.

## Verification

    php web/wccms/tests/remember-login.php

These tests use an in-memory SQLite database and do not touch site users. Browser
checks additionally cover the real login form, HTTPS cookie attributes, session
restoration, logout/replay, failed passwords, two-factor verification, expiry,
password changes and mobile sizing using a temporary development account.
