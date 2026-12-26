# Global Design and Settings

The dashboard links to two separate screens:

- Global Design: Header image and Background image tabs.
- Settings: Global contact email, address, mailing-list sign-up URL, Facebook URL and tagline.

Global details update the existing public preferences (`prefEmail`,
`prefMailchimpURL`, `prefFacebookURL`) and the header tagline. Clearing a link hides
its footer action. Existing footer links are retained until the first global save.
Address 1, Address 2, Town, County and Postcode update their existing preference
fields. Only nonblank lines appear in the current footer address area; an entirely
blank address hides that area. The Global page explains that blank fields are not
shown. Address text is escaped in footer and contact-page output.

## Image rules

Only published images whose files are available participate in selection. No
published background means no background; one image is always used; two or more
are selected randomly on every server-rendered page load. Header images follow
the same selection rule, with a minimum of one available published header image.

Deleting/unpublishing the last header image opens a replacement warning. The
server enforces the same rule even without JavaScript. Another published image
must be uploaded before the old last image can be removed. Image descriptions
are saved per image and used for the selected header photograph.

Uploads allow multiple JPEG, PNG and WebP files, up to 20 images per list. The
browser uploads files one at a time to stay within PHP's per-request limit. Each
file is checked as a real upload, decoded and re-encoded as WebP, with a 20 MB / 24
million pixel ceiling (subject to smaller server limits). Header images are
resized to fit 1600 pixels and backgrounds to 2560 pixels. Images are published
on upload. Removing an image removes its list entry; original/shared files are
retained. Uploads that fail to save have their newly generated files cleaned up.

The existing header and background are retained as initial entries. An explicitly
empty background list never falls back to the old background. The background
continues below the header and leaves a plain navigation lane on either side.

## Storage and deployment

Image metadata is JSON in `cms_site_settings`, in the `header` and `background`
rows; `global` records that the contact/link settings have been explicitly saved.
There is no new table. Opening Settings/Global Design initializes missing rows
without replacing existing settings. Public rendering supports legacy single
header-image settings until the first save.

Uploaded WebP files remain in `web/filestore/images/content/`, outside Git, like
other CMS media. PHP needs write access there; public files need web-server read
access. Settings use the existing preferences-management permission and CSRF
checks. Revision checks and row locks prevent stale concurrent saves, including
attempts to remove the last header from different browser windows.

## Verification

    php web/wccms/tests/global-address.php
    php web/wccms/tests/site-image-settings.php
    php web/wccms/tests/site-structure.php

These tests roll back all settings/preference changes. Actual browser tests also
cover dashboard navigation, both image tabs, multiple uploads, descriptions,
publication/deletion, replacement warnings, server enforcement, separate Global
fields and mobile layout, using a temporary account and images removed from the
libraries afterward.
