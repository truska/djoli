<?php
require_once __DIR__.'/../../private/DevelopmentBanner.php';
renderDevelopmentBanner();
include __DIR__.'/inc-guestlogin.php';
$userData = $USER->getUser();
$userid = $userData['id'];
$orderno = $USER->getOrderNo();
if ($USER->getIsGuest()) {
    $hideheader1 = "style='display:none';";
    $showheader = '';
    $userfname = $userlname = '';
} else {
    $hideheader1 = '';
    $showheader = "style='display:none';";
    $userfname = $userData['firstname'];
    $userlname = $userData['surname'];
}
$headerBase = rtrim((string)$baseURL, '/');
$headerEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
require_once __DIR__.'/../../private/SiteHeaderSettings.php';
$siteHeader = siteHeaderSettings($conn);
$headerImage = sitePickImage($siteHeader);
$profileimage = $headerImage['file'] ?? 'dj-oli-header-profile-a.jpg';
$headerImageDescription = $headerImage['alt'] ?? '';
?>
<header class="feature-header">
    <a class="feature-header-skip" href="#site-main-content">Skip to content</a>
    <div class="feature-header-masthead">
        <div class="container feature-header-top">
            <div class="feature-header-brand">
                <a class="feature-header-home" href="<?= $headerEscape($headerBase.'/') ?>" aria-label="<?= $headerEscape(getCompanyName($prefs).' home') ?>">
                    <img src="<?= $headerEscape($headerBase.'/filestore/images/logos/'.getLogo($prefs)) ?>" alt="<?= $headerEscape(getCompanyName($prefs)) ?>" width="500" height="181" fetchpriority="high">
                </a>
                <?php if ($siteHeader['tagline'] !== ''): ?><p class="feature-header-message"><?= $headerEscape($siteHeader['tagline']) ?><?php if (!preg_match('/[.!?…]$/u', $siteHeader['tagline'])): ?><span aria-hidden="true">.</span><?php endif; ?></p><?php endif; ?>
                <?php if (getEmail($prefs)): ?><a class="feature-header-email" href="mailto:<?= $headerEscape(getEmail($prefs)) ?>"><?= $headerEscape(getEmail($prefs)) ?><span aria-hidden="true">↗</span></a><?php endif; ?>
            </div>
            <div class="feature-header-portrait">
                <img src="<?= $headerEscape($headerBase.'/filestore/images/content/'.rawurlencode($profileimage)) ?>" alt="<?= $headerEscape($headerImageDescription ?: getCompanyName($prefs)) ?>" width="600" height="400">
            </div>
        </div>
    </div>
    <div class="feature-header-navigation">
        <div class="container"><?php include __DIR__.'/header-menu.php'; ?></div>
    </div>
</header>
<?php include __DIR__.'/announcement.php'; ?>
<div id="site-main-content" tabindex="-1"></div>
