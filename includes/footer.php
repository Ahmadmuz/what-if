<?php
/** Shared page footer. Optional: $extraJs (array of asset paths), $inlineJs (string). */
?>
<footer class="site-foot">
    <div class="site-foot__inner">
        <div class="site-foot__brand">
            <p class="site-foot__word">WHAT IF<span>?</span></p>
            <p class="site-foot__line">History gave you one line. Here you can pull another.</p>
        </div>
        <nav class="site-foot__nav" aria-label="Footer">
            <a href="index.php#scenarios">Scenarios</a>
            <a href="scenario.php?slug=alexandria">The Library That Never Burned</a>
            <a href="index.php#how">How it works</a>
            <a href="credits.php">Credits and licences</a>
        </nav>
    </div>
    <div class="site-foot__fine">
        <p>Built with PHP, hand-written SVG, CSS and a small amount of plain JavaScript. No AI images, no paid services, no trackers. Sound and narration are generated in your browser and start only when you ask.</p>
        <p>&copy; <?= date('Y') ?> WHAT IF?</p>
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

<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<script src="<?= e(asset($js)) ?>" defer></script>
<?php endforeach; endif; ?>
<script src="<?= e(asset('js/sound.js')) ?>" defer></script>
<?php if (!empty($inlineJs)): ?>
<script><?= $inlineJs ?></script>
<?php endif; ?>
</body>
</html>
