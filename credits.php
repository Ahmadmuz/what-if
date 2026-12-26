<?php
declare(strict_types=1);
require_once __DIR__ . '/includes/bootstrap.php';
require_once __DIR__ . '/includes/art.php';

$pageTitle = 'Credits and licences — WHAT IF?';
$active    = 'credits';
$bodyClass = 'page-credits';
$extraJs   = ['js/core.js'];
require __DIR__ . '/includes/header.php';
?>
<main id="main" class="page">
    <div class="wrap page__wrap">
        <h1 class="page__title">What this site is <br><em>made of.</em></h1>
        <p class="page__lede">Every picture on this site is a real, openly licensed historical artwork, map, object or photograph — or hand-written vector art made for the project. Nothing was generated with AI. Nothing is paid. Each asset keeps its credit here and beside the picture itself.</p>

        <div class="credit-grid">
            <section class="credit credit--wide" data-reveal>
                <h2>Typography</h2>
                <ul>
                    <li><strong>Cormorant Garamond</strong> by Christian Thalmann (Catharsis Fonts). SIL Open Font License 1.1. Files are stored locally in <code>assets/fonts/</code>.</li>
                    <li><strong>Inter</strong> by Rasmus Andersson. SIL Open Font License 1.1. Stored locally in <code>assets/fonts/</code>.</li>
                </ul>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Historical images</h2>
                <p>All pictures are in the public domain. Each one is shown whole, with its date and maker. Where a picture is a later reconstruction or an artist’s imagining, the caption says so. Files are stored in <code>assets/img/history/</code>. Every picture has a source, licence, verified date, age rating and source URL in the <a href="docs/image-register.md">image source register</a> (<code>data/image-register.php</code>); the register also lists the 480 px and 960 px display copies used on phones and small screens.</p>
                <ul>
                    <li><strong>O. von Corven, <em>The Great Library of Alexandria</em></strong>, 19th-century engraving. A reconstruction from old descriptions, not a view from life. <a href="https://commons.wikimedia.org/wiki/File:Ancientlibraryalex.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Silver tetradrachm of Cleopatra VII</strong>, minted at Ascalon, dated 50–49 BC (possibly 41–40 BC). British Museum. <a href="https://commons.wikimedia.org/wiki/File:Cleopatra_VII_tetradrachm_Ascalon_mint.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Charles William Mitchell, <em>Hypatia</em></strong>, 1885, oil on canvas. Laing Art Gallery, Newcastle. An artistic imagining, painted about 1,470 years after her death. <a href="https://commons.wikimedia.org/wiki/File:Hypatia_(Charles_William_Mitchell).jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Piri Reis, <em>Map of the City of Alexandria</em></strong>, from the <em>Kitab-i Bahriye</em> (composed 1521–26; this manuscript copy made in the 17th century), fol. 302a. The Walters Art Museum, W.658. <a href="https://art.thewalters.org/object/W.658.302A" target="_blank" rel="noopener">Walters object page</a> · <a href="https://commons.wikimedia.org/wiki/File:Piri_Reis_-_Map_of_the_City_of_Alexandria_-_Walters_W658302A_-_Full_Page.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Printing press woodcut</strong>, title page printed by Josse Bade, Paris, 1511. <a href="https://commons.wikimedia.org/wiki/File:Pseudo-Hegesippus_edited_by_Jacques_Lefevre_d_Etaples_-_Historia_de_bello_Iudaico_19_MP_Renaissance_title_page_with_Josse_Bade_printing_press_woodcut_(Paris_1511,_Polona_SD_XVI.F.1786).jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Greek Psalms on papyrus, Oxyrhynchus</strong> (P.Oxy. LXXVII 5101), 1st–2nd century AD. Egypt Exploration Society; Sackler Library, Oxford. <a href="https://www.ees.ac.uk/resource/the-oxyrhynchus-papyri-volume-lxxvii.html" target="_blank" rel="noopener">EES volume LXXVII</a> · <a href="https://commons.wikimedia.org/wiki/File:POxy_LXXVII_5101.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>English school, <em>English Ships and the Spanish Armada, August 1588</em></strong>, 16th century, oil on poplar panel. Royal Museums Greenwich, BHC0262. <a href="https://www.rmg.co.uk/collections/objects/rmgc-object-11754" target="_blank" rel="noopener">RMG object page</a> · <a href="https://commons.wikimedia.org/wiki/File:English_Ships_and_the_Spanish_Armada,_August_1588_RMG_BHC0262.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Thomas Cole, <em>The Course of Empire: Destruction</em></strong>, 1836, oil on canvas. New-York Historical Society. <a href="https://emuseum.nyhistory.org/objects/41597/the-course-of-empire-destruction" target="_blank" rel="noopener">NYHS object page</a> · <a href="https://commons.wikimedia.org/wiki/File:Cole_Thomas_The_Course_of_Empire_Destruction_1836.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Philip Galle, <em>Lighthouse of Alexandria (Pharos)</em></strong>, 1572 engraving. A later reconstruction; held in the project for future use. <a href="https://commons.wikimedia.org/wiki/File:Philip_Galle_-_Lighthouse_of_Alexandria_(Pharos_of_Alexandria)_-_1572.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Claude Lorrain, <em>Seaport with the Embarkation of the Queen of Sheba</em></strong>, 1648, oil on canvas. Used for the choice “Open the gates”. A European painter’s imagined ancient harbour, not a view of Alexandria. <a href="https://commons.wikimedia.org/wiki/File:Claude_Lorrain_-_Seaport_with_the_Embarkation_of_the_Queen_of_Sheba_-_WGA05002.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Raphael, <em>The School of Athens</em></strong>, 1509–1511, fresco. Used for the choice “Send the students to guard her”. Painted in Rome; not Alexandria and not Hypatia’s school. <a href="https://commons.wikimedia.org/wiki/File:%22The_School_of_Athens%22_by_Raffaello_Sanzio_da_Urbino.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Joan Baptista Natali and Giovanni Volpato, <em>Veduta interiore della Piscina Mirabile</em></strong>, 1768 engraving. Used for the choice “Hide the archive beneath the city”. Shows a real Roman cistern near Naples, not Alexandria. <a href="https://commons.wikimedia.org/wiki/File:Veduta_interiore_Piscina_ammirabile.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                    <li><strong>Euclid’s <em>Elements</em>, printed by Erhard Ratdolt, Venice, 25 February 1482</strong>, book page. Used for the choice “Send the diagrams to the press”. A real page from Ratdolt’s press. <a href="https://commons.wikimedia.org/wiki/File:EuclideLivreVIProp2Ratdolt1482ed.jpg" target="_blank" rel="noopener">Wikimedia Commons</a>.</li>
                </ul>
                <p>Sixteen choice pictures are <strong>original project diagrams</strong> in <code>assets/img/diagrams/</code>, labelled “Diagram · project drawing” wherever they appear: a section through the Library wall (seal the doors), a harbour plan (a quiet house), copies for safe passage (the treaty of 642), Hero’s aeolipile redrawn from his description, six for the invented modern world of Era V (the canal lock, the telegraph wire, the city of lamps, the list of names, the thinking machine and the open network), and six for the invented far future of Era VI (the keeper’s oath, the open ledger, the ring plant of light, the water ledger, the first settlement off the planet and the long memory). Three more label the plates of the finale, the three saga endings: the open thread, the kept thread and the closed record. Nineteen project diagrams in all, and no AI images. They are drawings of a choice, not pictures of a building or of the past. Age ratings: all pictures are G, except <em>English Ships and the Spanish Armada</em>, rated PG (a sea battle at a distance, no injury shown).</p>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Artwork</h2>
                <ul>
                    <li><strong>Icons, favicon and sprite</strong>: original inline SVG drawn for this project. No licence needed.</li>
                    <li><strong>Old hero and card illustrations</strong>: replaced in the design update by real historical pictures. The vector functions stay in <code>includes/art.php</code> for reuse.</li>
                    <li><strong>Choice diagrams</strong> (Phase 7): hand-written SVG for the project, no licence needed. Listed in the <a href="docs/image-register.md">image source register</a>.</li>
                </ul>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Base map</h2>
                <p>The coastlines and rivers on the story map come from <strong>Natural Earth</strong>, 1:50m physical layers (land and rivers), public domain. Files were taken from the Natural Earth mirror on GitHub: <a href="https://github.com/nvkelso/natural-earth-vector" target="_blank" rel="noopener">nvkelso/natural-earth-vector</a>. The data was clipped to the Eastern Mediterranean and drawn in code by <code>tools/build-map-data.php</code>; the result is <code>data/geo/mediterranean.php</code>.</p>
                <p>The map does <strong>not</strong> draw political borders. Real borders of these periods are disputed and cannot be checked well enough for a small site, so the map shows only real coastlines, real rivers and real cities at their true latitude and longitude. The soft golden &ldquo;reach&rdquo; zones and the glowing sea lanes are a <strong>fictional overlay</strong> for the alternate timeline. The realm label for each year comes from the standard chronology listed on each scene (Britannica, UCL Digital Egypt, Encyclopaedia Romana, Encyclopaedia Iranica, Treccani, The Met). Standard chronology is described on each scene, with links.</p>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Narration</h2>
                <p>Narration uses the <strong>speech voice built into your browser</strong> (the Web Speech API). It is a reading aid, not a professional human recording, and the interface says so. Some browsers send the text to an online voice service; if you choose a local voice, or if your browser has none, no text leaves your device. The voice list comes from your browser and operating system.</p>
                <p>The narration engine has a separate track for <strong>recorded human voice</strong>. A scene can give an audio file and sentence times; play, pause, replay, speed, sentence highlight and music ducking then work with the recording. The engine code is in <code>assets/js/narration.js</code> and the steps are in the README.</p>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Sound</h2>
                <p>All music and sound effects are <strong>synthesised live in your browser</strong> with the Web Audio API. No audio file is loaded, so there is no recording licence to track. They start only after you turn sound on. The sound design is original to this project: a library ambience, a harbour wash, fire, wind, and soft tones for each scene mood.</p>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Historical sources</h2>
                <p>Each scene has a <em>Go deeper</em> panel with its own links. The main sources used for the facts and figures in Chapter I are:</p>
                <ul>
                    <li><strong>Encyclopaedia Britannica</strong> — <a href="https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria" target="_blank" rel="noopener">The fate of the Library of Alexandria</a>, <a href="https://www.britannica.com/biography/Saint-Theophilus-of-Alexandria" target="_blank" rel="noopener">Theophilus of Alexandria</a>, <a href="https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire" target="_blank" rel="noopener">Egypt in the Byzantine Empire</a>, <a href="https://www.britannica.com/place/al-Fustat-historical-city-Egypt" target="_blank" rel="noopener">al-Fustat</a>, <a href="https://www.britannica.com/topic/incunabula" target="_blank" rel="noopener">Incunabula</a>.</li>
                    <li><strong>Encyclopaedia Romana</strong> (University of Chicago) — <a href="https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/library.html" target="_blank" rel="noopener">Library of Alexandria</a>, <a href="https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/hypatia.html" target="_blank" rel="noopener">Hypatia of Alexandria</a>.</li>
                    <li><strong>UCL Digital Egypt</strong> — <a href="https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html" target="_blank" rel="noopener">Roman and Byzantine Egypt</a>.</li>
                    <li><strong>Encyclopaedia Iranica</strong> — <a href="https://iranicaonline.org/articles/egypt-iv" target="_blank" rel="noopener">Egypt iv. Persian rule</a>.</li>
                    <li><strong>Berti &amp; Costa</strong> — <a href="https://static.perseus.tufts.edu/publications/Berti-Costa_Alexandria_Kentucky.pdf" target="_blank" rel="noopener">The Library of Alexandria</a> (PDF).</li>
                    <li><strong>Cambridge University Press</strong> — <a href="https://assets.cambridge.org/97805211/45879/excerpt/9780521145879_excerpt.pdf" target="_blank" rel="noopener">Egypt in the Byzantine World (excerpt, PDF)</a>; <strong>Claremont Coptic Encyclopedia</strong> — <a href="https://ccdl.claremont.edu/digital/collection/cce/id/183" target="_blank" rel="noopener">Arab Conquest of Egypt</a>; <strong>A. J. Butler</strong> — <em>The Arab Conquest of Egypt</em> (1902).</li>
                    <li><strong>Library of Congress</strong> — <a href="https://www.loc.gov/item/13024091" target="_blank" rel="noopener">Hero, Pneumatica (1575)</a>.</li>
                    <li><strong>Swiss National Museum</strong> — <a href="https://blog.nationalmuseum.ch/en/2017/05/book-printing-in-europe-3" target="_blank" rel="noopener">Book printing in Europe</a>.</li>
                    <li><strong>Treccani</strong> — <a href="https://www.treccani.it/enciclopedia/erhard-ratdolt_(Dizionario-Biografico)" target="_blank" rel="noopener">Erhard Ratdolt</a>.</li>
                    <li><strong>The Met</strong> — <a href="https://www.metmuseum.org/essays/the-art-of-the-mamluk-period-1250-1517" target="_blank" rel="noopener">The Art of the Mamluk Period</a>, <a href="https://www.metmuseum.org/essays/woodcut-book-illustration-in-renaissance-italy-the-first-illustrated-books" target="_blank" rel="noopener">Woodcut Book Illustration in Renaissance Italy</a>.</li>
                    <li><strong>Primary sources, read through the works above</strong> — Caesar, <em>Civil War</em> III.103–112; Plutarch, <em>Caesar</em> 49; Cassius Dio XLII.38; Seneca, <em>De Tranquillitate Animi</em> 9.5; Strabo, <em>Geography</em> XVII.1.6–10; Socrates Scholasticus, <em>Ecclesiastical History</em> VII.15 (<a href="https://catholiclibrary.org/library/view?docId=/Fathers-EN/SocratesScholasticus.EcclesiasticalHistory.en.html" target="_blank" rel="noopener">full English text</a>); Epiphanius, <em>On Weights and Measures</em> 9.52b; John of Nikiu, <em>Chronicle</em>.</li>
                    <li><strong>Reference and maps</strong> — <a href="https://www.britannica.com/biography/Hypatia" target="_blank" rel="noopener">Britannica: Hypatia</a>; <a href="https://pleiades.stoa.org/places/182618516" target="_blank" rel="noopener">Pleiades: Serapeum of Alexandria</a>; <a href="https://www.cealex.org/promotion-and-dissemination/exhibitions/the-harbours-of-alexandria/harbours-antiquity" target="_blank" rel="noopener">Centre d’Études Alexandrines: Harbours of Antiquity</a>; <a href="https://archive.nyu.edu/bitstream/2451/28263/2/D172-Alexandria%20Library%20of%20Dreams.pdf" target="_blank" rel="noopener">Roger Bagnall, Alexandria: Library of Dreams</a>; <a href="https://www.perseus.tufts.edu/hopper/text?doc=Diod.+17.52" target="_blank" rel="noopener">Perseus: Diodorus 17.52</a>; <a href="https://www.loc.gov/item/2021667076" target="_blank" rel="noopener">Library of Congress: Euclid, Elements (Venice, 1482)</a>; <a href="https://www.loc.gov/item/2016658744" target="_blank" rel="noopener">Library of Congress: Hero, Pneumatica in Italian (Ferrara, 1589)</a>.</li>
                </ul>
                <p>Every claim on the chapter is checked against these sources in <a href="docs/history-research.md">docs/history-research.md</a>, which lists each source with its URL and what it supports, including the corrections made after review. Phase 5 added a short “Documented / Imagined here” note under every scene and ending so sourced history and invented staging stay apart; the re-check is recorded in the same file.</p>
                <p>Phase 7 (The Living History Project) adds the image register, the thread model, the saved-thread endpoint <code>api/threads.php</code> and the first saved-thread tests. See the <a href="docs/phase7-plan.md">Phase 7 plan and data contract</a>, the <a href="docs/content-policy.md">content policy</a>, the <a href="docs/image-register.md">image source register</a> and the <a href="docs/qa-phase7.md">Phase 7 QA record</a>.</p>
                <p>The audit, test record and backend notes for Phase 5 are open too: <a href="docs/phase5-audit.md">audit</a>, <a href="docs/qa-phase5.md">QA record</a>, <a href="docs/backend.md">backend and database</a>. The Phase 6 production checks, including the run against a real MariaDB server, are in the <a href="docs/qa-phase6.md">Phase 6 QA record</a>. The Phase 6.1 record adds the CSRF fix, the independent security audit and the launch checks: <a href="docs/qa-phase6-1.md">Phase 6.1 QA record</a>, with the shared-hosting steps in the <a href="docs/cpanel-deployment.md">cPanel deployment checklist</a>. The design pass after it, with the Impeccable detector before and after, is in the <a href="docs/qa-phase6-2.md">Phase 6.2 QA record</a>.</p>
                <p class="credit__note">Figures in the ending comparison show documented history next to the alternate timeline. Numbers in the alternate timeline are clearly marked as fictional estimates and are not facts.</p>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Code</h2>
                <ul>
                    <li><strong>No animation library and no icon library</strong> is loaded. The prototype uses plain JavaScript, CSS and SVG.</li>
                    <li>PHP 8, HTML5 and MySQL (optional, for saving timelines).</li>
                    <li><strong>Optional accounts</strong> (<a href="account.php">account page</a>, <code>api/auth.php</code>, <code>api/runs.php</code>) use PHP sessions, <code>password_hash</code>, CSRF tokens and MySQL. They are an optional extra: the chapter plays with no database and with no JavaScript backend at all, and the static GitHub Pages copy has no accounts.</li>
                </ul>
            </section>

            <section class="credit credit--wide" data-reveal>
                <h2>Free historical assets for the next chapters</h2>
                <p>When you expand the scenarios, these sources give you art you can use legally. Always open the file page, read its licence, and copy the credit line into this page.</p>
                <ul>
                    <li><strong>Wikimedia Commons</strong> — public-domain engravings, paintings and old maps. Each file page states its licence and author. Public-domain files need no attribution, but a credit is recommended. <a href="https://commons.wikimedia.org/wiki/Commons:Reusing_content_outside_Wikimedia" target="_blank" rel="noopener">Reuse guide</a>.</li>
                    <li><strong>The Met Museum, Open Access</strong> — CC0 images of historical objects and paintings. <a href="https://www.metmuseum.org/about-the-met/policies-and-documents/open-access" target="_blank" rel="noopener">Open Access policy</a>.</li>
                    <li><strong>Smithsonian Open Access</strong> — CC0 images and records. <a href="https://www.si.edu/openaccess" target="_blank" rel="noopener">Open Access</a>.</li>
                    <li><strong>Library of Congress</strong> — free-to-use historical maps and prints; check the rights note on each item. <a href="https://www.loc.gov/free-to-use/" target="_blank" rel="noopener">Free to Use sets</a>.</li>
                    <li><strong>Old Book Illustrations</strong> — public-domain book engravings. <a href="https://www.oldbookillustrations.com/" target="_blank" rel="noopener">oldbookillustrations.com</a>.</li>
                    <li><strong>Open-source icon sets</strong>: Lucide (ISC), Tabler Icons (MIT), Phosphor (MIT). The prototype uses its own inline icons.</li>
                </ul>
                <p class="credit__note">For maps: a public-domain historical map makes a beautiful background layer. Use a simplified SVG for the interactive territory layer, or a public-domain map from Wikimedia Commons as a texture under the SVG highlights.</p>
            </section>
        </div>

        <p class="page__back"><a class="btn btn--ghost" href="index.php"><?= icon('back') ?><span>Back to the homepage</span></a></p>
    </div>
</main>
<?php require __DIR__ . '/includes/footer.php'; ?>
