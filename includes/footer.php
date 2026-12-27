<?php
/** Shared page footer. Optional: $extraJs (array of asset paths), $inlineJs (string). */
?>
<footer class="site-foot">
    <div class="site-foot__inner">
        <div class="site-foot__brand">
            <p class="site-foot__word">WHAT IF<span>?</span></p>
            <p class="site-foot__line">History gave you one line. Here you can pull another.</p>
        </div>
        <div class="site-foot__cols">
            <nav class="site-foot__nav" aria-label="Footer">
                <p class="site-foot__h">Read</p>
                <a href="index.php#chapters">The chapter</a>
                <a href="scenario.php?slug=alexandria">Play the chapter</a>
                <a href="read.php?slug=alexandria">Read the chapter</a>
                <a href="index.php#method">How a chapter works</a>
            </nav>
            <div class="site-foot__col">
                <p class="site-foot__h">About</p>
                <a href="credits.php">Sources, images and licences</a>
                <?php if (!whatif_is_static()): ?>
                    <a href="account.php">Account and saved threads</a>
                    <a href="leaderboard.php">Leaderboard</a>
                <?php endif; ?>
                <p class="site-foot__note">Every scene carries its own history notes and sources. Images are public-domain artworks, maps and objects. Nothing here is made with AI images, paid services or trackers.<?php if (whatif_is_static()): ?> Accounts, the leaderboard and the admin pages need the full site with the database.<?php endif; ?></p>
            </div>
        </div>
    </div>
    <div class="site-foot__fine">
        <p>Built with PHP, hand-written SVG, CSS and plain JavaScript. Sound and voice narration are made in your browser and start only when you ask.</p>
        <p class="site-foot__end"><a href="#main">Back to top</a> <span aria-hidden="true">·</span> &copy; <?= date('Y') ?> WHAT IF?</p>
    </div>
</footer>

<!-- ============ SOUND DOCK ============ -->
<?php if (empty($hideSoundDock)): ?>
<?php require __DIR__ . '/sound-dock.php'; ?>
<?php endif; ?>

<!-- Sound engine first: scenario.js reads window.WhatifSound when it loads
     (mood changes and narration ducking depend on it being there already). -->
<script src="<?= e(asset('js/sound.js')) ?>" defer></script>
<script src="<?= e(asset('js/visual.js')) ?>" defer></script>
<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<script src="<?= e(asset($js)) ?>" defer></script>
<?php endforeach; endif; ?>
<?php if (!empty($inlineJs)): ?>
<script><?= $inlineJs ?></script>
<?php endif; ?>
</body>
</html>
