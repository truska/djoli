<section id="site-cookie-banner" class="site-cookie-banner" aria-labelledby="site-cookie-title" aria-describedby="site-cookie-description" hidden>
    <div class="site-cookie-content">
        <h2 id="site-cookie-title" tabindex="-1">Your cookie choices</h2>
        <p id="site-cookie-description">Essential cookies keep this site working. Optional analytics helps us understand how it is used. Your choice is saved for 365 days.</p>
        <div class="site-cookie-actions">
            <button type="button" data-cookie-choice="accepted">Accept optional cookies</button>
            <button type="button" data-cookie-choice="rejected">Reject optional cookies</button>
        </div>
        <p id="site-cookie-storage-message" role="status"></p>
    </div>
</section>
<?php if (empty($siteCookieSettingsRendered)) { include __DIR__.'/cookie-settings.php'; } ?>
