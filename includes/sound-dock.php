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
