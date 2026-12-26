# New CMS access and Tech-only legacy tools

User and Admin accounts use only the new CMS. They do not receive the legacy
sidebar, its menu toggle, or the dashboard Welcome/Stats panels. The dashboard
shows the existing content tasks. Menu, Global Design and Settings each use
`CmsAccess::allowed()` for dashboard visibility, direct requests and saves. An
explicit role rule grants or denies only that feature; an absent rule falls back
to the existing preferences-management permission. Menu archive controls and
submissions use the same Menu rule. Tech retains full access, including recovery
from saved denials. Admin functions remain restricted to Admin and Tech. No
existing account roles are changed.

Active Tech accounts retain the legacy sidebar, dashboard panels and old tools.
Legacy access requires the exact Tech role, rather than merely a numeric level.

## Direct requests

`web/wccms/.htaccess` leaves the named new CMS endpoints alone and sends other
PHP requests to `tech-access.php`, including nested legacy scripts and path-info
requests. The gateway validates the target within the CMS directory, restores
the original script context and relative-include directory, and bootstraps the
request before running old code. Direct gateway requests are not served.

`private/CmsAccess.php` also enforces the rule from the shared bootstrap for
legacy scripts that load it directly. Authenticated non-Tech GET/HEAD requests
return to the new dashboard. Anonymous requests return to sign-in. Legacy POST
requests are rejected with 403 before the old handler executes; AJAX receives a
JSON error. New authentication, logout, email-link and image-upload endpoints
remain available under their existing checks.

Deploy both Apache rule files (`web/.htaccess` and `web/wccms/.htaccess`). The
parent rule retains HTTPS handling and lets the CMS handle its own routes.
Other web servers require equivalent gateway routing for legacy PHP files.

Future new CMS PHP endpoints must be added to both `CmsAccess::newRoutes()` and
the Apache allowlist. The regression test checks that the lists agree.

## Verification

    php web/wccms/tests/cms-access.php
    php web/wccms/tests/settings-access.php

Actual Apache/browser tests use a temporary account for Tech, Admin and User,
then remove it. They verify sidebar/dashboard visibility, new editor tabs,
legacy direct/nested/path-info URLs, blocked legacy submissions, retained Tech
access and desktop/mobile layout. Existing accounts remain unchanged.
