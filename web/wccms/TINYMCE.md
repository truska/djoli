# TinyMCE deployment

All admin editors load the self-hosted TinyMCE 6.8.6 package from `/wccms/js/tinymce-6.8.6/tinymce.min.js` through `include/header-code.php`.

The complete package includes community plugins, themes, skins and icons, which load from the same directory. The package is distributed under the included MIT license. Source: the official `tinymce` npm package, version `6.8.6`; its archive integrity was checked against the npm registry metadata before installation.

Tiny Cloud and the `prefTinyMCE` API-key preference are not used by this loader. No Tiny Cloud domain registration is required. Existing menu, toolbar, height and plugin preferences still configure the traditional editor; the simplified section editor retains its own reduced toolbar.

When upgrading, install the new package in a new versioned directory, preserve its license files, test both editor configurations, and change the single shared loader path. Assets are maintained on this server rather than updated automatically by Tiny Cloud.
