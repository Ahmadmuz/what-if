<?php
/**
 * WHAT IF? — scenario content.
 * Server-side content file so cPanel hosting needs no database to show the site.
 * MySQL is used only for optional timeline persistence (see api/timeline.php).
 *
 * Story fields used by the scenario engine:
 *   beats[]        short narration lines. 't' = caption text, 'i' = icon name,
 *                  'say' = optional phonetic spelling for the voice.
 *   mood           delivery style + ambience: fire | crowd | treaty | press | ending
 *   realm          who held the place at that moment (shown as a chip)
 *   figures[]      real people: name, role
 *   stats[]        sourced figures for the scene: value, label, note, est (bool)
 *   note, deeper[] the documented history, kept behind "Go deeper"
 *   sources[]      links for the facts on this scene
 *   choices[]      two decisions: label, hint, tag, icon, outcome, echo,
 *                  knowledge, routes. 'echo' is a short consequence line shown
 *                  at the ending; the engine falls back to 'outcome'.
 *   endings[]      id, min, year..., kicker, epilogue, beats, plate, compare,
 *                  consequences. 'kicker' is a short label above the title.
 *   reality[]      (Phase 5) per node and per ending: 'documented' = sourced
 *                  history, 'imagined' = what this scene invents. Shown under
 *                  the beats so history and fiction stay separate.
 *   because{}      (Phase 5) per node: earlierChoiceId => ['from','t']. One
 *                  line of fiction shown when that earlier choice was made.
 *   mapFocus{}     (Phase 5) per node and ending: ['lat','lon','k'] camera
 *                  target for the map when the scene opens.
 *   routes{}       real sea/land lanes as [lat, lon] waypoints (schematic
 *                  reconstructions of historical sailing routes; see README).
 *                  Which lanes light up depends on your choices — that overlay
 *                  is fictional.
 *   regions{}      soft "reach of the Library" zones for the alternate timeline
 *                  (fictional overlay, drawn around real areas)
 */
return [

    'cards' => [
        [
            'slug'     => 'alexandria',
            'era'      => '48 BC — today',
            'title'    => 'The Library That Never Burned',
            'question' => 'What if the Library of Alexandria had never been lost?',
            'teaser'   => 'Four decisions. Two thousand years. One archive that could have changed everything.',
            'status'   => 'playable',
            'art'      => 'library',
            'image'    => 'assets/img/history/library-alexandria-corven.jpg',
            'imageAlt' => 'Engraving of a columned reading room in the ancient Library of Alexandria, with scholars and scrolls.',
            'kind'     => 'Reconstruction · 19th century',
            'imageCap' => 'O. von Corven, <em>The Great Library of Alexandria</em>, 19th century. Engraving after an ancient description — an imagined scene, not a view from life.',
        ],
        [
            'slug'     => 'armada',
            'era'      => '1588',
            'title'    => 'The Invincible Armada',
            'question' => 'What if the Spanish Armada had reached the English shore?',
            'teaser'   => 'A storm, a fleet, and the shape of the Atlantic world.',
            'status'   => 'soon',
            'art'      => 'armada',
            'image'    => 'assets/img/history/armada-1588.jpg',
            'imageAlt' => 'Painting of English and Spanish sailing ships fighting at sea in 1588.',
            'kind'     => 'Painting · 16th century',
            'imageCap' => 'English school, <em>English Ships and the Spanish Armada, August 1588</em>. Oil on poplar panel, 16th century. Royal Museums Greenwich (BHC0262).',
        ],
        [
            'slug'     => 'rome',
            'era'      => '476 AD',
            'title'    => 'Rome Without End',
            'question' => 'What if Rome had never fallen?',
            'teaser'   => 'An empire that learned to share its power — or lost it all the same.',
            'status'   => 'soon',
            'art'      => 'rome',
            'image'    => 'assets/img/history/cole-destruction.jpg',
            'imageAlt' => 'Painting of a classical city in flames, a statue toppled in the foreground and crowds fleeing.',
            'kind'     => 'Painting · 1836',
            'imageCap' => 'Thomas Cole, <em>The Course of Empire: Destruction</em>, 1836. Oil on canvas. New-York Historical Society.',
        ],
    ],

    'alexandria' => [
        'slug'       => 'alexandria',
        'title'      => 'The Library That Never Burned',
        'question'   => 'What if the Library of Alexandria had never been lost?',
        'era'        => '48 BC — today',
        'intro'      => 'The Great Library did not end in one night. It faded — through fire, neglect and war. Here, you get the pen. Four times, history offers you a choice.',
        'maxKnowledge' => 7,
        'mapNote'    => 'Coastlines, lakes and rivers: Natural Earth 1:10m (public domain). Cities and attested places are plotted from real coordinates; places are approximate and no political borders are drawn. Sea lanes are schematic reconstructions of historical routes.',

        /* ---- Schematic sea and land lanes, as [lat, lon] waypoints (open sea
           legs kept clear of land). Rome grain lane: Alexandria → Levantine
           coast → Cyprus → Myra → Rhodes → south of Crete → Sicily → Rome.     */
        'routes' => [
            'rome' => [
                'label' => 'Rome', 'city' => 'rome', 'year' => -48,
                'via'   => [[31.28, 29.55], [32.7, 31.6], [33.8, 34.4], [34.6, 33.8], [35.4, 31.6], [36.25, 29.98], [36.2, 28.2], [34.85, 25.0], [35.9, 14.6], [37.3, 15.4], [38.2, 15.6], [39.5, 15.4], [40.5, 14.3], [41.75, 12.3]],
            ],
            'aegean' => [
                'label' => 'Aegean', 'city' => 'athens', 'year' => -48,
                'via'   => [[31.28, 29.55], [33.6, 27.9], [35.8, 28.4], [36.25, 28.25], [37.3, 25.6], [37.85, 23.7]],
            ],
            'constantinople' => [
                'label' => 'Constantinople', 'city' => 'constantinople', 'year' => 330,
                'via'   => [[31.28, 29.55], [34.6, 26.8], [36.2, 28.2], [36.6, 25.5], [38.2, 24.6], [39.6, 25.8], [40.0, 26.12], [40.05, 26.22], [40.18, 26.42], [40.42, 26.8], [40.68, 27.5], [40.95, 28.9]],
            ],
            'levant' => [
                'label' => 'Levant', 'city' => 'antioch', 'year' => -48,
                'via'   => [[31.28, 29.55], [32.6, 31.8], [33.8, 34.4], [35.2, 35.2], [36.1, 35.8], [36.2, 36.16]],
            ],
            'venice' => [
                'label' => 'Venice', 'city' => 'venice', 'year' => 1486,
                'via'   => [[31.28, 29.55], [34.6, 26.8], [36.2, 28.2], [34.85, 25.0], [36.4, 20.5], [38.2, 18.6], [40.3, 18.7], [42.4, 15.8], [45.2, 12.6]],
            ],
            'india' => [
                'label' => 'Nile and Red Sea', 'city' => '', 'year' => -48,
                'via'   => [[31.2, 29.92], [30.0, 31.1], [28.4, 30.9], [27.0, 31.2], [25.9, 32.8], [24.8, 33.9], [23.91, 35.47], [22.6, 36.6], [22.05, 37.6]],
            ],
        ],

        /* ---- Soft zones: "reach of the Library" in your thread (fictional).
           Lat, lon, radius in degrees (east–west, north–south), rotation. ---- */
        'regions' => [
            'aegyptvs'  => ['label' => 'Egypt',      'lat' => 30.6, 'lon' => 30.4, 'rx' => 2.3, 'ry' => 1.7, 'rot' => -20, 'rule' => 0, 'note' => 'Egypt — home of Alexandria. Under the Ptolemies, then a Roman province, then Eastern Roman, then Rashidun.'],
            'graecia'   => ['label' => 'Greece',     'lat' => 38.6, 'lon' => 23.0, 'rx' => 2.7, 'ry' => 2.5, 'rot' => 0,  'rule' => 2, 'note' => 'Greece — Athens and the Aegean. A centre of teaching that never fully went dark.'],
            'crete'     => ['label' => 'Crete',      'lat' => 35.2, 'lon' => 24.9, 'rx' => 2.1, 'ry' => 0.9, 'rot' => 6,  'rule' => 2, 'note' => 'Crete — the island that every east–west ship passed on the way across the Middle Sea.'],
            'italia'    => ['label' => 'Italy',      'lat' => 42.2, 'lon' => 12.8, 'rx' => 2.4, 'ry' => 2.8, 'rot' => -35, 'rule' => 3, 'note' => 'Italy — Rome, fed by the Alexandrian grain fleet.'],
            'asia'      => ['label' => 'Anatolia',   'lat' => 38.8, 'lon' => 31.0, 'rx' => 3.6, 'ry' => 2.1, 'rot' => 0,  'rule' => 4, 'note' => 'Anatolia — a land bridge between the Aegean and the cities of the East.'],
            'cyprus'    => ['label' => 'Cyprus',     'lat' => 35.1, 'lon' => 33.2, 'rx' => 1.5, 'ry' => 0.8, 'rot' => 0,  'rule' => 4, 'note' => 'Cyprus — the island that watches the eastern sea lanes.'],
            'levant'    => ['label' => 'Levant',     'lat' => 33.8, 'lon' => 36.0, 'rx' => 1.8, 'ry' => 3.2, 'rot' => 0,  'rule' => 5, 'note' => 'The Levant — Antioch, Damascus and Jerusalem, on the coast road south to Egypt.'],
            'cyrenaica' => ['label' => 'Cyrenaica',  'lat' => 32.2, 'lon' => 21.0, 'rx' => 2.8, 'ry' => 1.8, 'rot' => 0,  'rule' => 6, 'note' => 'Cyrenaica — the Greek and later Roman cities of eastern Libya, west of Egypt.'],
            'africa'    => ['label' => 'Africa',     'lat' => 36.0, 'lon' => 9.6,  'rx' => 2.4, 'ry' => 2.0, 'rot' => 0,  'rule' => 7, 'note' => 'Africa — the old Roman province around Carthage, at the far western edge of the map.'],
            'arabia'    => ['label' => 'Arabia',     'lat' => 25.2, 'lon' => 39.5, 'rx' => 4.2, 'ry' => 3.0, 'rot' => 0,  'rule' => 7, 'note' => 'Arabia — the peninsula from which the Rashidun armies came in the 7th century.'],
        ],

        /* ---- Real cities. lat/lon are modern coordinates of the ancient sites. ---- */
        'cities' => [
            ['id' => 'alexandria',     'name' => 'Alexandria',     'lat' => 31.20, 'lon' => 29.92, 'level' => 'lead',  'dx' => 13,  'dy' => 5,  'anchor' => 'start'],
            /* Rome and Venice print to the right of their dots so the 1486 camera
               (Venice to the Levant) can show both labels without cutting them. */
            ['id' => 'rome',           'name' => 'Rome',           'lat' => 41.90, 'lon' => 12.50, 'level' => 'major', 'dx' => 11,  'dy' => -6, 'anchor' => 'start'],
            ['id' => 'venice',         'name' => 'Venice',         'lat' => 45.44, 'lon' => 12.33, 'level' => 'major', 'dx' => 11,  'dy' => 4,  'anchor' => 'start'],
            ['id' => 'constantinople', 'name' => 'Constantinople', 'lat' => 41.01, 'lon' => 28.98, 'level' => 'major', 'dx' => 10,  'dy' => -6, 'anchor' => 'start'],
            ['id' => 'athens',         'name' => 'Athens',         'lat' => 37.98, 'lon' => 23.73, 'level' => 'major', 'dx' => -11, 'dy' => 13, 'anchor' => 'end'],
            /* Antioch prints to the left of its dot (over the sea) so the label stays
               inside the 642, 1486 and expanded-Alexandria camera views on phones. */
            ['id' => 'antioch',        'name' => 'Antioch',        'lat' => 36.20, 'lon' => 36.16, 'level' => 'major', 'dx' => -11, 'dy' => 4,  'anchor' => 'end'],
            ['id' => 'thessalonica',   'name' => 'Thessalonica',   'lat' => 40.64, 'lon' => 22.94, 'level' => 'minor', 'dx' => 9,   'dy' => 4,  'anchor' => 'start'],
            ['id' => 'ephesus',        'name' => 'Ephesus',        'lat' => 37.94, 'lon' => 27.34, 'level' => 'minor', 'dx' => -10, 'dy' => 5,  'anchor' => 'end'],
            ['id' => 'rhodes',         'name' => 'Rhodes',         'lat' => 36.43, 'lon' => 28.22, 'level' => 'minor', 'dx' => 10,  'dy' => 13, 'anchor' => 'start'],
            ['id' => 'damascus',       'name' => 'Damascus',       'lat' => 33.51, 'lon' => 36.29, 'level' => 'minor', 'dx' => -10, 'dy' => 15, 'anchor' => 'end'],
            ['id' => 'jerusalem',      'name' => 'Jerusalem',      'lat' => 31.78, 'lon' => 35.21, 'level' => 'minor', 'dx' => 10,  'dy' => 4,  'anchor' => 'start'],
            ['id' => 'cyrene',         'name' => 'Cyrene',         'lat' => 32.82, 'lon' => 21.86, 'level' => 'minor', 'dx' => 0,   'dy' => -9, 'anchor' => 'middle'],
        ],

        /* ---- Geographic names printed on the base map ---- */
        'seas' => [
            ['t' => 'MARE INTERNUM', 'lat' => 34.4, 'lon' => 19.0, 'size' => 'lg'],
            ['t' => 'MARE AEGAEUM',  'lat' => 38.9, 'lon' => 25.1, 'size' => 'sm'],
            ['t' => 'MARE ADRIATICUM', 'lat' => 42.7, 'lon' => 15.4, 'size' => 'sm', 'rot' => -32],
            ['t' => 'MARE LIBYCUM',  'lat' => 33.4, 'lon' => 25.4, 'size' => 'sm'],
            ['t' => 'PONTUS EUXINUS', 'lat' => 43.6, 'lon' => 33.0, 'size' => 'sm'],
        ],
        'islands' => [
            ['t' => 'Creta',   'lat' => 35.05, 'lon' => 25.0],
            ['t' => 'Cyprus',  'lat' => 35.12, 'lon' => 33.2],
            ['t' => 'Sicilia', 'lat' => 37.55, 'lon' => 14.15],
        ],
        /* River label, placed beside the Nile. */
        'riversLabel' => ['t' => 'Nilus', 'lat' => 27.6, 'lon' => 31.05],

        /* ---- Who held Alexandria (verified chronology). start/end are years
           (negative = BC). Shown as a visual strip under the map. ---- */
        'periods' => [
            ['name' => 'Ptolemaic Kingdom',   'start' => -305, 'end' => -30,  'note' => 'Founded by Ptolemy I after Alexander’s death. Alexandria was its capital; the Great Library was a royal project.'],
            ['name' => 'Roman Egypt',         'start' => -30,  'end' => 395,  'note' => 'Octavian made Egypt a Roman province in 30 BC. A prefect governed it, and its grain fleet fed Rome.'],
            ['name' => 'Eastern Roman Empire','start' => 395,  'end' => 641,  'short' => 'Eastern Roman', 'note' => 'After 395 Egypt belonged to the Eastern Roman (Byzantine) Empire. Persian armies occupied it from 619 to 629.'],
            ['name' => 'Rashidun Caliphate',  'start' => 641,  'end' => 661,  'note' => 'Arab armies under Amr ibn al-As took Alexandria in 642. The capital moved to Fustat, founded in 641.'],
            ['name' => 'Umayyad Caliphate',   'start' => 661,  'end' => 750,  'note' => 'Damascus ruled the caliphate. Alexandria stayed a provincial port.'],
            ['name' => 'Abbasid Caliphate',   'start' => 750,  'end' => 868,  'note' => 'Baghdad became the centre of learning. Alexandria was no longer a capital.'],
            ['name' => 'Tulunid dynasty',     'start' => 868,  'end' => 905,  'note' => 'Ahmad ibn Tulun made Egypt autonomous from Baghdad.'],
            ['name' => 'Abbasid restoration','start' => 905,  'end' => 935,  'note' => 'Baghdad took Egypt back under direct rule for a generation after the Tulunids fell.'],
            ['name' => 'Ikhshidid dynasty',   'start' => 935,  'end' => 969,  'note' => 'A Turkish military dynasty ruled Egypt from Fustat.'],
            ['name' => 'Fatimid Caliphate',   'start' => 969,  'end' => 1171, 'note' => 'Cairo was founded in 969 beside Fustat. The Fatimids ruled Egypt from there.'],
            ['name' => 'Ayyubid dynasty',     'start' => 1171, 'end' => 1250, 'note' => 'Saladin’s family ruled Egypt and Syria.'],
            ['name' => 'Mamluk Sultanate',    'start' => 1250, 'end' => 1517, 'note' => 'Mamluks ruled Egypt. Sultan Qaitbay began his fort in 1477, on the site of the ancient Pharos.'],
            ['name' => 'Ottoman Empire',      'start' => 1517, 'end' => 1914, 'note' => 'The Ottomans took Egypt in 1517. Alexandria remained a port under Ottoman rule.'],
            ['name' => 'Modern Egypt',        'start' => 1914, 'end' => 2100, 'note' => 'A British protectorate from 1914, then an independent kingdom from 1922 and a republic from 1953. Alexandria is again Egypt’s second city.'],
        ],

        'nodes' => [
            /* ============================ 48 BC ============================ */
            [
                'year'      => '48 BC',
                'yearShort' => '48 BC',
                'yearNum'   => -48,
                'place'     => 'Alexandria, Egypt',
                'realm'     => 'Ptolemaic Kingdom · Cleopatra VII and Ptolemy XIII',
                'mood'      => 'fire',
                'title'     => 'Fire in the Harbour',
                'beats'     => [
                    ['i' => 'flame', 't' => 'Caesar’s fleet is burning in the Great Harbour.'],
                    ['i' => 'wind',  't' => 'The wind turns east. Embers fall on the dock road — one street from the Library’s gates.'],
                    ['i' => 'clock', 't' => 'The stone walls will hold for an hour, perhaps two. The ships at the western quay sail in twenty minutes.'],
                ],
                'plate'     => [
                    'src'   => 'assets/img/history/cleopatra-tetradrachm.jpg',
                    'alt'   => 'Silver coin showing the profile head of Cleopatra VII wearing a diadem and a beaded headdress.',
                    'kind'  => 'Artefact · 50–49 BC',
                    'title' => 'Silver tetradrachm of Cleopatra VII',
                    'cap'   => 'Minted at Ascalon, in the Levant, in 50–49 BC, probably while Cleopatra was in exile there. A coin of the queen who ruled Egypt when Caesar arrived.',
                    'credit'=> 'The British Museum · Public domain · via Wikimedia Commons',
                ],
                'figures'   => [
                    ['name' => 'Julius Caesar', 'role' => 'Roman general · 100–44 BC', 'lat' => 41.9, 'lon' => 12.5],
                    ['name' => 'Cleopatra VII', 'role' => 'Queen of Egypt · 69–30 BC', 'lat' => 31.2, 'lon' => 29.92],
                ],
                'stats'     => [
                    ['value' => '300,000+', 'label' => 'people in Alexandria, c. 60 BC — free inhabitants', 'note' => 'Diodorus of Sicily, reporting what the city’s census records said (Library 17.52.6). Free residents only; modern scholars treat the figure with care.', 'est' => true],
                    ['value' => '30k–40k', 'label' => 'scrolls — one modern estimate of the Library’s holdings', 'note' => 'Berti & Costa’s modern estimate. Ancient claims range from 40,000 (Seneca) to 700,000 (Gellius and Ammianus); none is a catalogue.', 'est' => true],
                ],
                'note'      => 'In 48 BC Egypt was not a Roman province. It was still the independent Ptolemaic kingdom, caught in a civil war between Cleopatra and her brother Ptolemy XIII. Caesar backed Cleopatra and was besieged in the palace quarter.',
                'deeper'    => [
                    'Caesar wrote that he burned the ships in the harbour and the dockyards. Later writers differ: Plutarch says the great Library burned; Cassius Dio says docks and warehouses burned, with books kept there; Seneca counts 40,000 books lost.',
                    'Most historians now doubt that one fire destroyed the Library. Its decline was long: lost funding, scholars drifting away, and war.',
                    'The royal quarter was badly damaged in the fighting of the 270s AD under Aurelian. By about 392 the bishop Epiphanius described the Brucheion as waste land.',
                    'Sources differ on the year: the fighting in Alexandria ran from 48 into 47 BC.',
                ],
                'sources'   => [
                    ['t' => 'Britannica — The fate of the Library of Alexandria', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                    ['t' => 'Encyclopaedia Romana — Library of Alexandria', 'u' => 'https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/library.html'],
                    ['t' => 'Berti & Costa — The Library of Alexandria (PDF)', 'u' => 'https://static.perseus.tufts.edu/publications/Berti-Costa_Alexandria_Kentucky.pdf'],
                    ['t' => 'Bagnall — Alexandria: Library of Dreams (PDF)', 'u' => 'https://archive.nyu.edu/bitstream/2451/28263/2/D172-Alexandria%20Library%20of%20Dreams.pdf'],
                    ['t' => 'Perseus — Diodorus Siculus 17.52', 'u' => 'https://www.perseus.tufts.edu/hopper/text?doc=Diod.+17.52'],
                ],
                'mapRealm'  => [
                    ['t' => 'Ptolemaic Kingdom', 'lat' => 27.6, 'lon' => 30.6, 'size' => 'lg'],
                    ['t' => 'Roman Republic',    'lat' => 42.7, 'lon' => 12.6, 'size' => 'sm'],
                    ['t' => 'Roman Syria',       'lat' => 34.0, 'lon' => 36.0, 'size' => 'sm'],
                ],
                'mapFocus'  => ['lat' => 31.4, 'lon' => 29.92, 'k' => 1.8],
                'reality'   => [
                    'documented' => 'In 48 BC Egypt was an independent Ptolemaic kingdom, caught in a civil war between Cleopatra VII and her brother Ptolemy XIII. Caesar backed Cleopatra and was besieged in the palace quarter. He wrote that he burned the ships and dockyards. No ancient source describes this scene, and no single fire is known to have destroyed the Library.',
                    'imagined'   => 'The wind, the hour you have, the ship at the quay and both decisions are fiction. The fire of 48 BC is real; how much of the Library it reached is disputed.',
                ],
                'caption'   => 'The thread bends toward the waterfront',
                'choices'   => [
                    [
                        'id'        => 'open',
                        'image'     => 'lorrain-seaport-1648',
                        'label'     => 'Open the gates',
                        'hint'      => 'Wake the scribes. Carry the scrolls to the ships.',
                        'tag'       => 'Rescue',
                        'icon'      => 'scroll',
                        'outcome'   => 'The scrolls leave Alexandria by ship',
                        'echo'      => 'You opened the gates. Scrolls left by ship, and copies reached Rome, the Aegean and the East.',
                        'knowledge' => 2,
                        'routes'    => ['rome', 'aegean', 'india'],
                        'ripple'    => true,
                    ],
                    [
                        'id'        => 'seal',
                        'image'     => 'diagram-stone-door',
                        'label'     => 'Seal the doors',
                        'hint'      => 'Trust the stone. Let the fire burn itself out.',
                        'tag'       => 'Stone',
                        'icon'      => 'lock',
                        'outcome'   => 'The fire takes the outer wing',
                        'echo'      => 'You trusted the stone. The fire took the outer wing, and the oldest shelves were lost.',
                        'knowledge' => -1,
                        'routes'    => [],
                        'ripple'    => false,
                    ],
                ],
            ],

            /* ============================ 415 AD ============================ */
            [
                'year'      => '415 AD',
                'yearShort' => '415 AD',
                'yearNum'   => 415,
                'place'     => 'The Colonnade, Alexandria',
                'realm'     => 'Eastern Roman Empire · Emperor Theodosius II',
                'mood'      => 'crowd',
                'title'     => 'The Teacher of the Colonnade',
                'beats'     => [
                    ['i' => 'teacher', 't' => 'Hypatia teaches mathematics and astronomy beneath the Library’s colonnade.'],
                    ['i' => 'book',    't' => 'Students come from every shore to hear her.'],
                    ['i' => 'crowd',   't' => 'Today a crowd gathers at the harbour gate. They are angry. They are looking for her.'],
                    ['i' => 'clock',   't' => 'She has minutes, not hours.'],
                ],
                'plate'     => [
                    'src'   => 'assets/img/history/hypatia-mitchell.jpg',
                    'alt'   => 'Victorian painting of a woman standing by an altar, one arm raised against a column.',
                    'kind'  => 'Painting · 1885',
                    'title' => 'Charles William Mitchell, <em>Hypatia</em>',
                    'cap'   => 'Painted in 1885 — about 1,470 years after her death. An artistic imagining of Hypatia, not a portrait from life.',
                    'credit'=> 'Laing Art Gallery, Newcastle · Public domain',
                ],
                'figures'   => [
                    ['name' => 'Hypatia', 'role' => 'mathematician and teacher · c. 355–415', 'lat' => 31.2, 'lon' => 29.92],
                    ['name' => 'Cyril', 'role' => 'bishop of Alexandria · c. 376–444', 'lat' => 31.2, 'lon' => 29.92],
                ],
                'stats'     => [
                    ['value' => '200k–300k', 'label' => 'people in Alexandria in Late Antiquity — estimate', 'note' => 'Rough scholarly range for the later city. Some modern estimates for Roman Alexandria put it near 500,000; others argue it had shrunk sharply by the 7th century.', 'est' => true],
                ],
                'note'      => 'Hypatia of Alexandria was a mathematician, astronomer and teacher. In March 415 she was killed by a Christian mob led by a reader named Peter, during a feud between Bishop Cyril and the Roman prefect Orestes.',
                'deeper'    => [
                    'The earliest account, by Socrates Scholasticus, names Peter the Reader as the ringleader. It does not say Cyril ordered it. Later, hostile writers blame Cyril directly. Historians still debate his role.',
                    'The Serapeum stood in the old Egyptian quarter of Rhakotis, not in the royal quarter, and it was not the Library itself. It was demolished in 391 under Bishop Theophilus, with imperial consent. Whether it held a smaller library is disputed.',
                    'By 415 the royal quarter where the Library had stood was largely waste land, and the institution had long lost its royal funding. Hypatia’s school stood in the city; the scene above is an imagining.',
                ],
                'sources'   => [
                    ['t' => 'Encyclopaedia Romana — Hypatia of Alexandria', 'u' => 'https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/hypatia.html'],
                    ['t' => 'Britannica — Saint Theophilus of Alexandria', 'u' => 'https://www.britannica.com/biography/Saint-Theophilus-of-Alexandria'],
                    ['t' => 'UCL Digital Egypt — Roman and Byzantine Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
                    ['t' => 'Socrates Scholasticus — Ecclesiastical History 7.15', 'u' => 'https://catholiclibrary.org/library/view?docId=/Fathers-EN/SocratesScholasticus.EcclesiasticalHistory.en.html'],
                    ['t' => 'Britannica — Hypatia', 'u' => 'https://www.britannica.com/biography/Hypatia'],
                ],
                'mapRealm'  => [
                    ['t' => 'Eastern Roman Empire', 'lat' => 39.2, 'lon' => 30.8, 'size' => 'lg'],
                    ['t' => 'Western Roman Empire', 'lat' => 44.6, 'lon' => 8.6, 'size' => 'sm'],
                ],
                'mapFocus'  => ['lat' => 31.4, 'lon' => 29.92, 'k' => 1.8],
                'because'   => [
                    'open' => ['from' => '48 BC', 't' => 'Because you opened the gates in 48 BC, copies left Alexandria by ship. In this thread, some of those copies have come back to the colonnade.'],
                    'seal' => ['from' => '48 BC', 't' => 'Because you sealed the doors in 48 BC, the fire took the outer wing. In this thread, the students here work from a thinner shelf.'],
                ],
                'reality'   => [
                    'documented' => 'Hypatia was a mathematician, astronomer and teacher in Alexandria. In March 415 a Christian mob led by a reader named Peter killed her, during a feud between Bishop Cyril and the prefect Orestes. Historians still debate Cyril’s responsibility. By then the royal quarter where the Library had stood was largely waste land.',
                    'imagined'   => 'Hypatia teaching beneath a working Library colonnade, the crowd at the harbour gate and both decisions are fiction.',
                ],
                'caption'   => 'The thread bends around a life',
                'choices'   => [
                    [
                        'id'        => 'guard',
                        'image'     => 'school-of-athens-1511',
                        'label'     => 'Send the students to guard her',
                        'hint'      => 'Stand between the mob and the teacher.',
                        'tag'       => 'Shield',
                        'icon'      => 'shield',
                        'outcome'   => 'The colonnade holds',
                        'echo'      => 'Students stood in the path of the mob, and the colonnade held.',
                        'knowledge' => 1,
                        'routes'    => ['aegean'],
                        'ripple'    => true,
                    ],
                    [
                        'id'        => 'harbour',
                        'image'     => 'diagram-quiet-harbour',
                        'label'     => 'Move her to the harbour in secret',
                        'hint'      => 'Let the crowd find an empty chair. Keep her work alive in a quieter place.',
                        'tag'       => 'Exile',
                        'icon'      => 'ship',
                        'outcome'   => 'The teacher works in hiding',
                        'echo'      => 'She taught from a quiet house near the harbour, out of the crowd’s reach.',
                        'knowledge' => 0,
                        'routes'    => [],
                        'ripple'    => false,
                    ],
                ],
            ],

            /* ============================ 642 AD ============================ */
            [
                'year'      => '642 AD',
                'yearShort' => '642 AD',
                'yearNum'   => 642,
                'place'     => 'The walls of Alexandria',
                'realm'     => 'Rashidun Caliphate · Caliph Umar ibn al-Khattab',
                'mood'      => 'treaty',
                'title'     => 'The Treaty at the Gate',
                'beats'     => [
                    ['i' => 'scroll', 't' => 'A treaty was signed in November 641. The Byzantine fleet is leaving.', 'say' => 'A treaty was signed in November, six forty-one. The Byzantine fleet is leaving.'],
                    ['i' => 'ship',   't' => 'Amr ibn al-As waits outside the walls. His army is curious about the Greek books.', 'say' => 'Am-ruh ib-nul Aas waits outside the walls. His army is curious about the Greek books.'],
                    ['i' => 'key',    't' => 'A messenger brings one question: what is in there, and why should it be kept?'],
                    ['i' => 'clock',  't' => 'The scribes wait for your answer.'],
                ],
                'plate'     => [
                    'src'   => 'assets/img/history/piri-reis-alexandria.jpg',
                    'alt'   => 'Hand-drawn manuscript map of the walled city of Alexandria on the coast, with a tower on the harbour and palm trees inland.',
                    'kind'  => 'Map · composed 1521–26; this copy 17th century',
                    'title' => 'Piri Reis, <em>Map of the City of Alexandria</em>',
                    'cap'   => 'An Ottoman admiral made this map in the 1520s, about 880 years after the treaty. This manuscript copy was made in the 17th century. The city walls and the Pharos tower still stand on his map.',
                    'credit'=> 'The Walters Art Museum, W.658, fol. 302a · Public domain',
                ],
                'figures'   => [
                    ['name' => 'Amr ibn al-As', 'role' => 'Arab commander in Egypt · d. 664', 'lat' => 30.0, 'lon' => 31.2],
                    ['name' => 'Cyrus of Phasis', 'role' => 'Melkite patriarch of Alexandria · signed the treaty', 'lat' => 31.2, 'lon' => 29.92],
                ],
                'stats'     => [
                    ['value' => '8 Nov 641', 'label' => 'treaty signed at Babylon (Old Cairo)', 'note' => 'Cyrus, patriarch of Alexandria, agreed an eleven-month handover with Amr ibn al-As.', 'est' => false],
                    ['value' => 'Sept 642', 'label' => 'Arab army enters Alexandria', 'note' => 'The Byzantine fleet retook the city briefly in 645. Arab rule was final from 646.', 'est' => false],
                ],
                'note'      => 'Muslim armies took Alexandria in September 642, after a treaty signed in November 641 with Cyrus, the city’s patriarch. A Byzantine fleet briefly retook the city in 645; the Arabs held it for good from 646.',
                'deeper'    => [
                    'Egypt had been under Eastern Roman rule since 395, with a Persian (Sassanid) occupation from 619 to 629. After the conquest, the capital moved to Fustat — founded in 641 — and later to Cairo.',
                    'The story that Caliph Umar ordered the Library burned is a late legend. Its earliest mentions come in the 12th–13th centuries, about 560 years after the conquest. No source from the conquest mentions it.',
                    'The story was probably told to explain why the Library’s collection was no longer there. Its loss was far more gradual.',
                ],
                'sources'   => [
                    ['t' => 'Britannica — Egypt’s role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
                    ['t' => 'Britannica — al-Fustat', 'u' => 'https://www.britannica.com/place/al-Fustat-historical-city-Egypt'],
                    ['t' => 'Encyclopaedia Iranica — Egypt iv. Persian rule', 'u' => 'https://iranicaonline.org/articles/egypt-iv'],
                    ['t' => 'The New York Review — The Vanished Library', 'u' => 'https://www.nybooks.com/articles/1990/09/27/the-vanished-library-2/'],
                    ['t' => 'Cambridge — Egypt in the Byzantine World (excerpt, PDF)', 'u' => 'https://assets.cambridge.org/97805211/45879/excerpt/9780521145879_excerpt.pdf'],
                    ['t' => 'Claremont Coptic Encyclopedia — Arab Conquest of Egypt', 'u' => 'https://ccdl.claremont.edu/digital/collection/cce/id/183'],
                    ['t' => 'A. J. Butler — The Arab Conquest of Egypt (1902)', 'u' => 'https://ndl.ethernet.edu.et/server/api/core/bitstreams/4a2994fa-e2a2-452d-91c2-a750972a5f70/content'],
                ],
                'mapRealm'  => [
                    ['t' => 'Rashidun Caliphate',   'lat' => 29.2, 'lon' => 31.6, 'size' => 'lg'],
                    ['t' => 'Eastern Roman Empire', 'lat' => 39.4, 'lon' => 29.4, 'size' => 'sm'],
                ],
                'mapFocus'  => ['lat' => 31.7, 'lon' => 29.8, 'k' => 1.85],
                'because'   => [
                    'guard'   => ['from' => '415 AD', 't' => 'Because the students guarded Hypatia in 415, her school survived in this thread. Some of its books are among the Greek volumes Amr’s officers are asking about.'],
                    'harbour' => ['from' => '415 AD', 't' => 'Because Hypatia taught in hiding near the harbour in 415, her students now carry her books to the walls to bargain with.'],
                ],
                'reality'   => [
                    'documented' => 'Alexandria passed to the Rashidun Caliphate by treaty in November 641, and Amr ibn al-As entered the city in September 642. The story that Caliph Umar ordered the Library burned first appears in writers of the 12th and 13th centuries, about 560 years later. No source from the conquest mentions it.',
                    'imagined'   => 'The messenger’s question, the offered bargain and both decisions are fiction. A treaty, a handover and an army curious about Greek books are documented.',
                ],
                'caption'   => 'The thread crosses a border',
                'choices'   => [
                    [
                        'id'        => 'trade',
                        'image'     => 'diagram-copies-treaty',
                        'label'     => 'Offer a trade: copies for the keys',
                        'hint'      => 'Let the scribes copy every scroll in exchange for safe passage.',
                        'tag'       => 'Dialogue',
                        'icon'      => 'scales',
                        'outcome'   => 'Copies travel east and west',
                        'echo'      => 'Scribes copied the scrolls for safe passage, and the copies went east and west.',
                        'knowledge' => 2,
                        'routes'    => ['levant', 'constantinople', 'india'],
                        'ripple'    => true,
                    ],
                    [
                        'id'        => 'hide',
                        'image'     => 'piscina-mirabilis-1768',
                        'label'     => 'Hide the archive beneath the city',
                        'hint'      => 'Seal the scrolls in the cisterns. Tell the messenger there is nothing here.',
                        'tag'       => 'Hide',
                        'icon'      => 'arch',
                        'outcome'   => 'The archive goes underground',
                        'echo'      => 'You sealed the scrolls in the cisterns and told the messenger there was nothing here.',
                        'knowledge' => 0,
                        'routes'    => [],
                        'ripple'    => false,
                    ],
                ],
            ],

            /* ============================ 1486 ============================ */
            [
                'year'      => '1486',
                'yearShort' => '1486',
                'yearNum'   => 1486,
                'place'     => 'A print shop, Venice',
                'realm'     => 'Republic of Venice · Alexandria held by the Mamluk Sultanate',
                'mood'      => 'press',
                'title'     => 'The Press in Venice',
                'beats'     => [
                    ['i' => 'press',  't' => 'In Venice, Erhard Ratdolt’s press prints Euclid with movable type. His edition came out in 1482.', 'say' => 'In Venice, Air-hart Rat-dolt’s press prints Euclid with movable type. His edition came out in fourteen eighty-two.'],
                    ['i' => 'gear',   't' => 'Your scholars hold a manuscript of Hero of Alexandria: steam engines, gears, automatic doors.'],
                    ['i' => 'scroll', 't' => 'One letter could put these ideas in a thousand hands by winter.'],
                    ['i' => 'lock',   't' => 'Or the city could keep them, and build in secret.'],
                ],
                'plate'     => [
                    'src'   => 'assets/img/history/press-1511.jpg',
                    'alt'   => 'Coloured woodcut of a printing workshop: a press being pulled, a compositor setting type at the right, and a typesetter in the background.',
                    'kind'  => 'Woodcut · 1511',
                    'title' => 'A printing press in Paris',
                    'cap'   => 'Title-page woodcut from a book printed by Josse Bade, Paris, 1511 — twenty-five years after this scene. Presses like this one stood in Venice too.',
                    'credit'=> 'Public domain · via Wikimedia Commons',
                ],
                'figures'   => [
                    ['name' => 'Erhard Ratdolt', 'role' => 'printer in Venice · active 1476–1486', 'lat' => 45.44, 'lon' => 12.33],
                    ['name' => 'Hero of Alexandria', 'role' => 'engineer and mathematician · 1st century AD', 'lat' => 31.2, 'lon' => 29.92],
                    ['name' => 'Qaitbay', 'role' => 'Mamluk sultan · r. 1468–1496', 'lat' => 31.2, 'lon' => 29.92],
                ],
                'stats'     => [
                    ['value' => '3,705', 'label' => 'editions printed in Venice before 1501', 'note' => 'About one-seventh of all 15th-century printing. More than 150 presses were active in Venice by 1500. (ISTC; Swiss National Museum; The Met)', 'est' => false],
                    ['value' => '1575', 'label' => 'first printed edition of Hero’s Pneumatica (Latin)', 'note' => 'Urbino, Latin translation by Commandino. Without your thread, Hero waits until then. (Library of Congress)', 'est' => false],
                ],
                'note'      => 'Printing with movable type began in Europe with Gutenberg around 1450. Venice became its leading centre. Erhard Ratdolt printed the first edition of Euclid there in 1482 and left for Augsburg late in 1486.',
                'deeper'    => [
                    'In reality, Hero of Alexandria’s Pneumatica was not printed in the 15th century. The first edition was a Latin translation published at Urbino in 1575. An Italian edition of Pneumatica followed in 1589, printed at Ferrara in a translation by Giambattista Aleotti.',
                    'In 1486 Hero’s work survived only as Greek manuscripts in Italy and Byzantium. A manuscript reaching a Venetian press in that year is your alternate-history change.',
                    'The Mamluks ruled Egypt from 1250 to 1517. Sultan Qaitbay began his fort at Alexandria in 1477, on the site of the ancient Pharos lighthouse.',
                ],
                'sources'   => [
                    ['t' => 'Britannica — Incunabula', 'u' => 'https://www.britannica.com/topic/incunabula'],
                    ['t' => 'Swiss National Museum — Book printing in Europe', 'u' => 'https://blog.nationalmuseum.ch/en/2017/05/book-printing-in-europe-3'],
                    ['t' => 'Library of Congress — Hero, Pneumatica (1575)', 'u' => 'https://www.loc.gov/item/13024091'],
                    ['t' => 'Library of Congress — Hero, Pneumatica in Italian (Ferrara, 1589)', 'u' => 'https://www.loc.gov/item/2016658744'],
                    ['t' => 'Library of Congress — Euclid, Elements (Venice, Ratdolt, 1482)', 'u' => 'https://www.loc.gov/item/2021667076'],
                    ['t' => 'Treccani — Erhard Ratdolt', 'u' => 'https://www.treccani.it/enciclopedia/erhard-ratdolt_(Dizionario-Biografico)'],
                    ['t' => 'Met Museum — The Art of the Mamluk Period', 'u' => 'https://www.metmuseum.org/essays/the-art-of-the-mamluk-period-1250-1517'],
                ],
                'mapRealm'  => [
                    ['t' => 'Mamluk Sultanate',   'lat' => 28.6, 'lon' => 31.2, 'size' => 'lg'],
                    ['t' => 'Ottoman Empire',     'lat' => 39.4, 'lon' => 31.8, 'size' => 'lg'],
                    ['t' => 'Republic of Venice', 'lat' => 44.6, 'lon' => 16.3, 'size' => 'sm'],
                ],
                /* k 1.25 centred on lon 26 shows the whole corridor from the Venice
                   dot to the Antioch, Damascus and Jerusalem labels (visible SVG
                   x 90 to 810) on every viewport width. See docs/qa-phase6.md. */
                'mapFocus'  => ['lat' => 37.6, 'lon' => 25.4, 'k' => 1.3],
                'because'   => [
                    'trade' => ['from' => '642 AD', 't' => 'Because copies went east and west under the treaty of 642, Hero’s manuscript travelled the same road to Italy. A Venetian printer now has it.'],
                    'hide'  => ['from' => '642 AD', 't' => 'Because the archive went underground in 642 and was opened again centuries later, a Venetian scholar has now carried one manuscript north.'],
                ],
                'reality'   => [
                    'documented' => 'In 1486 Venice was Europe’s leading printing city, and Erhard Ratdolt had printed the first edition of Euclid there in 1482 before leaving for Augsburg. Hero of Alexandria’s Pneumatica was not printed until a Latin edition at Urbino in 1575, with an Italian edition at Ferrara in 1589. The Mamluks ruled Egypt, and Sultan Qaitbay began his fort on the Pharos site in 1477.',
                    'imagined'   => 'A manuscript of Hero reaching a Venetian press in 1486, and both decisions, are alternate history. Printing, Venice and Hero’s manuscripts are documented.',
                ],
                'caption'   => 'The thread reaches every hand',
                'choices'   => [
                    [
                        'id'        => 'spread',
                        'image'     => 'euclid-ratdolt-1482',
                        'label'     => 'Send the diagrams to the press',
                        'hint'      => 'Share the machines with the world. Knowledge grows when it moves.',
                        'tag'       => 'Spread',
                        'icon'      => 'press',
                        'outcome'   => 'The diagrams go to the printer',
                        'echo'      => 'Diagrams went to the printer, and the machines travelled with every copy.',
                        'knowledge' => 2,
                        'routes'    => ['venice', 'rome', 'constantinople', 'levant'],
                        'ripple'    => true,
                    ],
                    [
                        'id'        => 'keep',
                        'image'     => 'diagram-hero-aeolipile',
                        'label'     => 'Keep them for the city',
                        'hint'      => 'Build in secret. Let Alexandria hold the advantage.',
                        'tag'       => 'Guard',
                        'icon'      => 'lock',
                        'outcome'   => 'The press prints nothing',
                        'echo'      => 'The press printed nothing, and Alexandria kept its engines to itself.',
                        'knowledge' => 0,
                        'routes'    => [],
                        'ripple'    => false,
                    ],
                ],
            ],
        ],

        /* ============================ Endings ============================ */
        'endings' => [
            [
                'id'        => 'city-of-mind',
                'min'       => 5,
                'requires'  => ['open', 'spread'],
                'kicker'    => 'Ending I · The open library',
                'epilogue'  => 'You chose to share, at every turn. In this imagined thread, the books stayed on the shelf.',
                'year'      => 'Today',
                'yearShort' => 'Today',
                'yearNum'   => 2026,
                'place'     => 'Alexandria',
                'realm'     => 'Egypt',
                'mood'      => 'ending',
                'mapFocus'  => ['lat' => 35.0, 'lon' => 24.0, 'k' => 1],
                'title'     => 'The City of the Mind',
                'plate'     => [
                    'src'   => 'assets/img/history/oxyrhynchus-papyrus.jpg',
                    'alt'   => 'Scattered fragments of an ancient papyrus manuscript, covered in Greek writing, laid on a white background beside a ruler.',
                    'kind'  => 'What survives · 1st–2nd century AD',
                    'title' => 'Greek Psalms on papyrus, Oxyrhynchus (P.Oxy. LXXVII 5101)',
                    'cap'   => 'In our history, what survives of ancient books is often torn papyrus like this, dug from a rubbish mound. In your thread, the books themselves survived.',
                    'credit'=> 'Egypt Exploration Society; Sackler Library, Oxford · Public domain',
                ],
                'beats'     => [
                    ['i' => 'book',  't' => 'The Library never closed.'],
                    ['i' => 'ship',  't' => 'Its reading rooms became a university, then a press, then a network across the whole Middle Sea.'],
                    ['i' => 'gear',  't' => 'Hero’s engines were built in the 1500s. Hypatia’s name is on a school, not a tomb.'],
                    ['i' => 'star',  't' => 'Scholars still call the first reading room by its old name: the Mouseion.'],
                ],
                'note'      => 'In this fictional thread, the archive stayed open because people chose to share it. In our history, no single fire destroyed the Library. It faded over centuries as its funding and scholars left.',
                'reality'   => [
                    'documented' => 'The ancient Library’s own collection is not preserved. Its works survive only through later copies, and no single fire destroyed it. Printing reached Europe around 1450 and Hero’s Pneumatica was first printed in 1575.',
                    'imagined'   => 'Everything from “The Library never closed” onward is fiction: the continuous Library, the early printing of Hero, and the school named after Hypatia.',
                ],
                'compare'   => [
                    'real'  => 'The ancient Library’s own collection is not preserved. Its works survive only through later copies made by others.',
                    'yours' => 'The Library stayed open. Its ideas reached the press, the shipyard and the school.',
                    'bars'  => [
                        ['label' => 'Scrolls kept in the Library', 'real' => 0, 'yours' => 90],
                        ['label' => 'Kept open to readers',        'real' => 0, 'yours' => 95],
                    ],
                ],
                'consequences' => [
                    ['i' => 'press', 't' => 'Presses early',  'd' => 'Printed diagrams of Hero’s engines reach workshops across Europe.'],
                    ['i' => 'book',  't' => 'A school, not a tomb', 'd' => 'Hypatia’s mathematics is taught under her own name.'],
                    ['i' => 'ship',  't' => 'A sea of readers', 'd' => 'Copies travel with every ship, to every port that will take them.'],
                ],
                'mapRealm'  => [
                    ['t' => 'Egypt',  'lat' => 27.4, 'lon' => 30.6, 'size' => 'sm'],
                    ['t' => 'Greece', 'lat' => 39.4, 'lon' => 22.2, 'size' => 'sm'],
                    ['t' => 'Türkiye', 'lat' => 39.2, 'lon' => 33.2, 'size' => 'sm'],
                    ['t' => 'Italia', 'lat' => 43.2, 'lon' => 11.2, 'size' => 'sm'],
                    ['t' => 'Libya',  'lat' => 27.6, 'lon' => 18.0, 'size' => 'sm'],
                    ['t' => 'Syria',  'lat' => 34.8, 'lon' => 38.6, 'size' => 'sm'],
                ],
            ],
            [
                'id'        => 'fortress-of-scrolls',
                'min'       => 0,
                'requires'  => ['harbour', 'hide', 'keep'],
                'kicker'    => 'Ending II · The hidden hoard',
                'epilogue'  => 'You saved the scrolls three times and showed them to no one. A hoard is not yet a library.',
                'year'      => 'Today',
                'yearShort' => 'Today',
                'yearNum'   => 2026,
                'place'     => 'Alexandria',
                'realm'     => 'Egypt',
                'mood'      => 'ending',
                'mapFocus'  => ['lat' => 35.0, 'lon' => 24.0, 'k' => 1],
                'title'     => 'The Fortress of the Scrolls',
                'plate'     => [
                    'src'   => 'assets/img/history/oxyrhynchus-papyrus.jpg',
                    'alt'   => 'Scattered fragments of an ancient papyrus manuscript, covered in Greek writing, laid on a white background beside a ruler.',
                    'kind'  => 'What survives · 1st–2nd century AD',
                    'title' => 'Greek Psalms on papyrus, Oxyrhynchus (P.Oxy. LXXVII 5101)',
                    'cap'   => 'In our history, what survives of ancient books is often torn papyrus like this, dug from a rubbish mound. In your thread, the scrolls survive behind a hidden door — and almost nobody has read them.',
                    'credit'=> 'Egypt Exploration Society; Sackler Library, Oxford · Public domain',
                ],
                'beats'     => [
                    ['i' => 'arch',  't' => 'The scrolls survived in the cisterns, then in a vault under the walls.'],
                    ['i' => 'lock',  't' => 'No ship carried them and no printer copied them. A few keepers read them by lamplight.'],
                    ['i' => 'crowd', 't' => 'Outside, the world moved on. New engines were built from other books, or from none at all.'],
                    ['i' => 'key',   't' => 'The vault is still there. One day someone will open it, and then we will learn what it was worth.'],
                ],
                'note'      => 'This ending follows your thread alone: scrolls kept by hiding them, and never shared. A library that no one can read cannot shape the world.',
                'reality'   => [
                    'documented' => 'In our history no single fire destroyed the Library, and its collection is not preserved. Its works survive through later copies, made by people who taught and shared them.',
                    'imagined'   => 'The hidden vault, its keepers and their survival through three sieges are fiction.',
                ],
                'compare'   => [
                    'real'  => 'The Library’s learning survived only where people copied, taught and shared it.',
                    'yours' => 'The scrolls are safe, but almost no one has read them.',
                    'bars'  => [
                        ['label' => 'Scrolls kept safe',       'real' => 0, 'yours' => 92],
                        ['label' => 'Kept open to readers',    'real' => 0, 'yours' => 3],
                    ],
                ],
                'consequences' => [
                    ['i' => 'gate',    't' => 'A vault under the walls', 'd' => 'The scrolls survive three fires and three sieges.'],
                    ['i' => 'teacher', 't' => 'A hidden school', 'd' => 'A handful of keepers read and copy in secret.'],
                    ['i' => 'ship',    't' => 'No copies at sea', 'd' => 'The ideas never leave the harbour.'],
                ],
                'mapRealm'  => [
                    ['t' => 'Egypt',  'lat' => 27.4, 'lon' => 30.6, 'size' => 'sm'],
                    ['t' => 'Greece', 'lat' => 39.4, 'lon' => 22.2, 'size' => 'sm'],
                    ['t' => 'Türkiye', 'lat' => 39.2, 'lon' => 33.2, 'size' => 'sm'],
                    ['t' => 'Italia', 'lat' => 43.2, 'lon' => 11.2, 'size' => 'sm'],
                    ['t' => 'Libya',  'lat' => 27.6, 'lon' => 18.0, 'size' => 'sm'],
                    ['t' => 'Syria',  'lat' => 34.8, 'lon' => 38.6, 'size' => 'sm'],
                ],
            ],
            [
                'id'        => 'quiet-workshop',
                'min'       => 2,
                'requires'  => ['keep'],
                'kicker'    => 'Ending III · The kept flame',
                'epilogue'  => 'You kept the last machine for the city. The Library stayed open; the workshop stayed behind a closed door.',
                'year'      => 'Today',
                'yearShort' => 'Today',
                'yearNum'   => 2026,
                'place'     => 'Alexandria',
                'realm'     => 'Egypt',
                'mood'      => 'ending',
                'mapFocus'  => ['lat' => 35.0, 'lon' => 24.0, 'k' => 1],
                'title'     => 'The Quiet Workshop',
                'plate'     => [
                    'src'   => 'assets/img/history/oxyrhynchus-papyrus.jpg',
                    'alt'   => 'Scattered fragments of an ancient papyrus manuscript, covered in Greek writing, laid on a white background beside a ruler.',
                    'kind'  => 'What survives · 1st–2nd century AD',
                    'title' => 'Greek Psalms on papyrus, Oxyrhynchus (P.Oxy. LXXVII 5101)',
                    'cap'   => 'In our history, what survives of ancient books is often torn papyrus like this, dug from a rubbish mound. In your thread, the books stayed open and the last machine stayed home.',
                    'credit'=> 'Egypt Exploration Society; Sackler Library, Oxford · Public domain',
                ],
                'beats'     => [
                    ['i' => 'book',  't' => 'The Library stayed open. Scrolls were copied, borrowed and argued over.'],
                    ['i' => 'gear',  't' => 'Hero’s engines were built — but inside Alexandria, in workshops that answered to the city alone.'],
                    ['i' => 'lock',  't' => 'For a century the port held an advantage no other city could match.'],
                    ['i' => 'key',   't' => 'Then the secret leaked out the slow way, one apprentice at a time.'],
                ],
                'note'      => 'Your thread kept the Library open and kept the last invention at home. The advantage holds only while the people who share it stay in one place.',
                'reality'   => [
                    'documented' => 'Hero of Alexandria’s Pneumatica was first printed in Latin at Urbino in 1575, and an Italian edition followed at Ferrara in 1589. In our history the ancient Library itself faded as funding and scholars left.',
                    'imagined'   => 'The open Library, the secret workshop and the slow leak of its designs are fiction.',
                ],
                'compare'   => [
                    'real'  => 'Hero’s Pneumatica waited until 1575 for its first printed edition, and the ancient Library itself faded away.',
                    'yours' => 'The Library stayed open, and its engines were built in secret inside the city.',
                    'bars'  => [
                        ['label' => 'Scrolls kept in the Library', 'real' => 0, 'yours' => 75],
                        ['label' => 'Kept open to readers',        'real' => 0, 'yours' => 72],
                    ],
                ],
                'consequences' => [
                    ['i' => 'book', 't' => 'Reading rooms stay open', 'd' => 'Copies circulate inside the city, and students keep coming.'],
                    ['i' => 'gear', 't' => 'Engines, kept at home', 'd' => 'Hero’s machines are built in Alexandrian workshops, not printed.'],
                    ['i' => 'lock', 't' => 'The secret leaks slowly', 'd' => 'Apprentices carry the designs out one by one.'],
                ],
                'mapRealm'  => [
                    ['t' => 'Egypt',  'lat' => 27.4, 'lon' => 30.6, 'size' => 'sm'],
                    ['t' => 'Greece', 'lat' => 39.4, 'lon' => 22.2, 'size' => 'sm'],
                    ['t' => 'Türkiye', 'lat' => 39.2, 'lon' => 33.2, 'size' => 'sm'],
                    ['t' => 'Italia', 'lat' => 43.2, 'lon' => 11.2, 'size' => 'sm'],
                    ['t' => 'Libya',  'lat' => 27.6, 'lon' => 18.0, 'size' => 'sm'],
                    ['t' => 'Syria',  'lat' => 34.8, 'lon' => 38.6, 'size' => 'sm'],
                ],
            ],
            [
                'id'        => 'long-ember',
                'min'       => 2,
                'kicker'    => 'Ending IV · The slow flame',
                'epilogue'  => 'You saved part of the archive. Much of the rest slipped away, as it did in our history.',
                'year'      => 'Today',
                'yearShort' => 'Today',
                'yearNum'   => 2026,
                'place'     => 'Alexandria',
                'realm'     => 'Egypt',
                'mood'      => 'ending',
                'mapFocus'  => ['lat' => 35.0, 'lon' => 24.0, 'k' => 1],
                'title'     => 'The Long Ember',
                'plate'     => [
                    'src'   => 'assets/img/history/oxyrhynchus-papyrus.jpg',
                    'alt'   => 'Scattered fragments of an ancient papyrus manuscript, covered in Greek writing, laid on a white background beside a ruler.',
                    'kind'  => 'What survives · 1st–2nd century AD',
                    'title' => 'Greek Psalms on papyrus, Oxyrhynchus (P.Oxy. LXXVII 5101)',
                    'cap'   => 'In our history, what survives of ancient books is often torn papyrus like this, dug from a rubbish mound. In your thread, a few more shelves were saved.',
                    'credit'=> 'Egypt Exploration Society; Sackler Library, Oxford · Public domain',
                ],
                'beats'     => [
                    ['i' => 'flame', 't' => 'The Library survived — smaller each century, but alive.'],
                    ['i' => 'scroll', 't' => 'Some scrolls were saved. Some teachers kept working. Some copies went out and came back.'],
                    ['i' => 'ship',  't' => 'The Renaissance arrives later and slower, and Europe borrows more from the East.'],
                    ['i' => 'star',  't' => 'But Alexandria still has a reading room, and its lamp is still lit.'],
                ],
                'note'      => 'Your choices saved part of the archive, but not all of it. This ending sits close to what really happened: a slow fading, with fragments carried forward by other hands — in Byzantium, Baghdad and later Latin Europe.',
                'reality'   => [
                    'documented' => 'The ancient Library faded over centuries as royal funding ended, scholars left and war damaged the royal quarter. Its works survive through later copies made in Byzantium, Baghdad and Latin Europe.',
                    'imagined'   => 'A smaller Library that survives to today, and the delayed Renaissance, are fiction.',
                ],
                'compare'   => [
                    'real'  => 'The Library faded slowly. Its learning was carried on by other centres and by later copyists.',
                    'yours' => 'A smaller Library endures. Some of its ideas travel, centuries late.',
                    'bars'  => [
                        ['label' => 'Scrolls kept in the Library', 'real' => 0, 'yours' => 40],
                        ['label' => 'Kept open to readers',        'real' => 0, 'yours' => 55],
                    ],
                ],
                'consequences' => [
                    ['i' => 'scroll', 't' => 'Fragments saved', 'd' => 'Part of the collection survives, but each century loses more.'],
                    ['i' => 'teacher', 't' => 'Teachers carry on', 'd' => 'A few scholars keep the school alive in quieter rooms.'],
                    ['i' => 'ship',   't' => 'A slower dawn', 'd' => 'The press and new engines arrive later, borrowed from elsewhere.'],
                ],
                'mapRealm'  => [
                    ['t' => 'Egypt',  'lat' => 27.4, 'lon' => 30.6, 'size' => 'sm'],
                    ['t' => 'Greece', 'lat' => 39.4, 'lon' => 22.2, 'size' => 'sm'],
                    ['t' => 'Türkiye', 'lat' => 39.2, 'lon' => 33.2, 'size' => 'sm'],
                    ['t' => 'Italia', 'lat' => 43.2, 'lon' => 11.2, 'size' => 'sm'],
                    ['t' => 'Libya',  'lat' => 27.6, 'lon' => 18.0, 'size' => 'sm'],
                    ['t' => 'Syria',  'lat' => 34.8, 'lon' => 38.6, 'size' => 'sm'],
                ],
            ],
            [
                'id'        => 'silent-archive',
                'min'       => -99,
                'kicker'    => 'Ending V · The locked door',
                'epilogue'  => 'You kept the scrolls safe, and shut the door. A library no one can read changes nothing.',
                'year'      => 'Today',
                'yearShort' => 'Today',
                'yearNum'   => 2026,
                'place'     => 'Alexandria',
                'realm'     => 'Egypt',
                'mood'      => 'ending',
                'mapFocus'  => ['lat' => 35.0, 'lon' => 24.0, 'k' => 1],
                'title'     => 'The Silent Archive',
                'plate'     => [
                    'src'   => 'assets/img/history/oxyrhynchus-papyrus.jpg',
                    'alt'   => 'Scattered fragments of an ancient papyrus manuscript, covered in Greek writing, laid on a white background beside a ruler.',
                    'kind'  => 'What survives · 1st–2nd century AD',
                    'title' => 'Greek Psalms on papyrus, Oxyrhynchus (P.Oxy. LXXVII 5101)',
                    'cap'   => 'In our history, what survives of ancient books is often torn papyrus like this, dug from a rubbish mound. In your thread, the scrolls survive behind a locked door.',
                    'credit'=> 'Egypt Exploration Society; Sackler Library, Oxford · Public domain',
                ],
                'beats'     => [
                    ['i' => 'lock',  't' => 'The scrolls are safe. The doors are locked.'],
                    ['i' => 'arch',  't' => 'The archive survived as a tomb, guarded by people who love it and will not share it.'],
                    ['i' => 'gear',  't' => 'Outside, the world invents its own engines, its own maps — slowly, and by trial.'],
                    ['i' => 'key',   't' => 'The Library is still there, under glass, waiting for someone to open the gates.'],
                ],
                'note'      => 'Your choices protected the Library as a place, but not its ideas. A library that no one can read cannot shape the world. In our history, the Library faded as its funding and scholars left.',
                'reality'   => [
                    'documented' => 'In our history the Library’s learning survived only where people copied, taught and shared it. No single fire destroyed the Library; it faded.',
                    'imagined'   => 'A Library sealed as a guarded vault, intact to today, is fiction.',
                ],
                'compare'   => [
                    'real'  => 'The Library’s learning survived only where people copied, taught and shared it.',
                    'yours' => 'The collection is safe, but almost no one can reach it.',
                    'bars'  => [
                        ['label' => 'Scrolls kept in the Library', 'real' => 0, 'yours' => 85],
                        ['label' => 'Kept open to readers',        'real' => 0, 'yours' => 5],
                    ],
                ],
                'consequences' => [
                    ['i' => 'lock',   't' => 'A guarded vault', 'd' => 'The scrolls survive, but the door stays shut.'],
                    ['i' => 'gear',   't' => 'Others invent',   'd' => 'New engines and maps are made elsewhere, by trial and error.'],
                    ['i' => 'key',    't' => 'A locked door',   'd' => 'The Library waits for someone to turn the key.'],
                ],
                'mapRealm'  => [
                    ['t' => 'Egypt',  'lat' => 27.4, 'lon' => 30.6, 'size' => 'sm'],
                    ['t' => 'Greece', 'lat' => 39.4, 'lon' => 22.2, 'size' => 'sm'],
                    ['t' => 'Türkiye', 'lat' => 39.2, 'lon' => 33.2, 'size' => 'sm'],
                    ['t' => 'Italia', 'lat' => 43.2, 'lon' => 11.2, 'size' => 'sm'],
                    ['t' => 'Libya',  'lat' => 27.6, 'lon' => 18.0, 'size' => 'sm'],
                    ['t' => 'Syria',  'lat' => 34.8, 'lon' => 38.6, 'size' => 'sm'],
                ],
            ],
        ],
    ],
];
