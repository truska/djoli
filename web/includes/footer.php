<?php
require_once __DIR__.'/../../private/SiteHeaderSettings.php';
$footerGlobals=siteGlobalSettings($conn,$prefs);
$footerAddressLines=siteGlobalAddressLines($footerGlobals);

// The previous footer is preserved as footer-original.php.
$footerBase = rtrim((string)($baseURL ?? ''), '/');
$footerEscape = static fn($value) => htmlspecialchars((string)$value, ENT_QUOTES, 'UTF-8');
$footerPolicySlug = DB::run($conn, 'SELECT slug FROM pages WHERE id=? AND archived=0', [16])->fetchColumn();
$footerPolicyUrl = $footerBase.'/'.ltrim($footerPolicySlug ?: 'site-policy', '/');
$footerLinks = DB::run($conn, "SELECT m.title, p.slug FROM menu m JOIN pages p ON p.id=m.page AND p.showonweb='Yes' WHERE m.showonweb='Yes' AND m.footercol='1' ORDER BY m.menu")->fetchAll(PDO::FETCH_ASSOC);
require_once __DIR__.'/../../private/FooterReview.php';
// Keep the original eligibility and random selection; shorten the footer preview.
$footerReview = DB::run($conn, "SELECT * FROM `testimonial` WHERE `showonweb` = 'Yes' AND `archived` = '0' ORDER BY RAND( ) LIMIT 1")->fetch(PDO::FETCH_ASSOC);
$footerReviewText = $footerReview ? footerReviewExcerpt($footerReview) : '';
?>
<footer class="feature-footer" aria-label="Site footer">
    <div class="feature-footer-main">
        <div class="container feature-footer-content">
            <div class="feature-footer-grid">
                <div class="feature-footer-contact">
                    <p class="feature-footer-label"><?= $footerEscape(getCompanyName($prefs)) ?></p>
                    <h2>Keep in touch<span aria-hidden="true">.</span></h2>
                    <?php if($footerAddressLines): ?><div class="feature-footer-address"><?= implode('<br>',array_map($footerEscape,$footerAddressLines)) ?></div><?php endif; ?>
                    <div class="feature-footer-contact-links">
                        <?php if (getTel1($prefs)): ?><a href="tel:<?= $footerEscape(getTel1Int($prefs)) ?>"><?= $footerEscape(getTel1($prefs)) ?></a><?php endif; ?>
                        <?php if (getEmail($prefs)): ?><a href="mailto:<?= $footerEscape(getEmail($prefs)) ?>"><?= $footerEscape(getEmail($prefs)) ?></a><?php endif; ?>
                    </div>
                    <?php if($footerGlobals['signup_url']!==''): ?><a class="feature-footer-signup" href="<?= $footerEscape($footerGlobals['signup_url']) ?>">Sign up to our mailing list <span aria-hidden="true">↗</span></a><?php endif; ?>
                    <?php if($footerGlobals['facebook_url']!==''): ?><div class="feature-footer-social"><span>Join us:</span> <a href="<?= $footerEscape($footerGlobals['facebook_url']) ?>" target="_blank" rel="noopener noreferrer">Facebook <span aria-hidden="true">↗</span><span class="visually-hidden"> (opens in a new tab)</span></a></div><?php endif; ?>
                </div>
                <?php if ($footerReview): ?>
                <section class="feature-footer-review" aria-labelledby="footer-review-title">
                    <div class="feature-footer-review-top"><h2 id="footer-review-title">Review</h2><span class="feature-footer-quote" aria-hidden="true">“</span></div>
                    <blockquote><div class="feature-footer-review-text"><?= $footerEscape($footerReviewText) ?></div><cite><?= $footerEscape($footerReview['from']) ?></cite></blockquote>
                    <div class="feature-footer-review-links">
                        <a href="<?= $footerEscape($footerBase.'/dj-oli-review/'.(int)$footerReview['id']) ?>">Read full review <span aria-hidden="true">↗</span></a>
                        <a href="<?= $footerEscape($footerBase.'/review-index') ?>">More reviews <span aria-hidden="true">→</span></a>
                    </div>
                </section>
                <?php endif; ?>
            </div>
            <?php if ($footerLinks): ?>
            <nav class="feature-footer-nav" aria-label="Footer navigation">
                <?php foreach ($footerLinks as $footerLink): if (trim((string)$footerLink['slug'], '/') === 'signup') continue; ?><a href="<?= $footerEscape($footerBase.'/'.$footerLink['slug']) ?>"><?= $footerEscape($footerLink['title']) ?><span aria-hidden="true">↗</span></a><?php endforeach; ?>
            </nav>
            <?php endif; ?>
        </div>
    </div>
    <div class="feature-footer-bottom">
        <div class="container feature-footer-credits">
            <div class="feature-footer-copyright">Copyright &copy; DJ Oli 2015 – <?= date('Y') ?><br><a class="site-policy-link" href="<?= $footerEscape($footerPolicyUrl) ?>">Privacy &amp; Website Policies</a> <span aria-hidden="true">|</span> <a class="site-policy-link" href="<?= $footerEscape($footerPolicyUrl.'#cookies-and-similar-technologies') ?>">Cookie Policy</a></div>
            <?php include __DIR__.'/cookie-settings.php'; $siteCookieSettingsRendered = true; ?>
            <div class="feature-footer-acknowledgements">
                <a href="https://www.truska.com" target="_blank" rel="noopener noreferrer">Web Hosting by truska.com<span class="visually-hidden"> (opens in a new tab)</span></a><br>
                Site supported by: <a href="https://www.magictoolbox.com/m" target="_blank" rel="noopener noreferrer">MagicToolBox<span class="visually-hidden"> (opens in a new tab)</span></a>
            </div>
        </div>
    </div>
</footer>
