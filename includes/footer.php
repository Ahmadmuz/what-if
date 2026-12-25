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
        <p>Built with PHP, hand-written SVG, CSS and a small amount of plain JavaScript. No AI images, no paid services, no trackers.</p>
        <p>&copy; <?= date('Y') ?> WHAT IF?</p>
    </div>
</footer>

<?php if (!empty($extraJs)): foreach ($extraJs as $js): ?>
<script src="<?= e(asset($js)) ?>" defer></script>
<?php endforeach; endif; ?>
<?php if (!empty($inlineJs)): ?>
<script><?= $inlineJs ?></script>
<?php endif; ?>
</body>
</html>
