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
<div class="sound" id="soundDock">
    <button type="button" class="sound__toggle" id="soundToggle" aria-pressed="false" aria-label="Turn sound on">
        <span class="sound__ic sound__ic--off" aria-hidden="true"><?= icon('sound-off') ?></span>
        <span class="sound__ic sound__ic--on" aria-hidden="true"><?= icon('sound-on') ?></span>
        <span class="sound__label" id="soundLabel">Sound off</span>
    </button>
    <button type="button" class="sound__mixbtn" id="soundMix" aria-expanded="false" aria-controls="soundPanel" aria-label="Sound settings" title="Sound settings">
        <?= icon('mix') ?>
    </button>
    <div class="sound__panel" id="soundPanel" hidden>
        <p class="sound__head">Sound</p>
        <label class="sound__slider">
            <span>Music</span>
            <input type="range" id="sndMusic" min="0" max="100" step="1" value="50">
            <output for="sndMusic" id="sndMusicOut">50</output>
        </label>
        <label class="sound__slider">
            <span>Ambience &amp; effects</span>
            <input type="range" id="sndSfx" min="0" max="100" step="1" value="65">
            <output for="sndSfx" id="sndSfxOut">65</output>
        </label>
        <button type="button" class="sound__mute" id="soundMute">Mute all sound</button>
        <p class="sound__note">Music, ambience and effects are generated live in your browser. Nothing plays until you turn sound on. Music softens while narration speaks.</p>
    </div>
</div>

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
