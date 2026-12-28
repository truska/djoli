<!-- Analytics is loaded by the consent controller only after an explicit opt-in. -->
<?php
if (class_exists('CmsPreview', false) && CmsPreview::active()) { return; }
$analyticsId = trim((string)($prefs['prefGoogleAnalyticsCode'] ?? ''));
if (($prefs['prefGoogleAnalyticsOn'] ?? '') === 'Yes' && preg_match('/^(?:G|GT|UA)-[A-Z0-9-]+$/i', $analyticsId)):
?>
<script id="site-analytics-config" type="application/json"><?= json_encode(['id' => $analyticsId], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?></script>
<?php endif; ?>
