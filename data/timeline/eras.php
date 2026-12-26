<?php
/**
 * WHAT IF? — The Living History Project: era registry and shared vocabulary.
 *
 * One record per historical era. Era I is live: its opening is Chapter I, the
 * four existing decisions in data/scenarios.php (see legacy.php). Eras II and
 * III are planned and will be authored as data/timeline/alexandria/era-2.php
 * and era-3.php (Stage 5, waiting for the owner's answer on depth). Eras IV to
 * VI are designed outlines only.
 *
 * A new era needs a new data file and one row here. The engine, the API and
 * the templates read this file; they do not hard-code era names or years.
 *
 * Scene record (when authored), all keys required unless marked:
 *   id, era, kind ('turning' | 'discovery' | 'chapter-end'), year, yearShort,
 *   yearNum, title, place, realm, beats[], plate, choices[] or examine,
 *   condition? (rule), next? (scene id)
 * Choice record: id ('<sceneId>.<short>'), label, hint, tag, icon, image
 *   (register id), outcome, echo, effects {vars, facts, world}, when? (rule)
 * Rule: {id, when: {all:[cond], any:[cond]}, then: {facts, vars, world, note}}
 * Condition: {fact: '<fact id>'} | {var: '<var>', gte|gt|lte|lt: number}
 */
declare(strict_types=1);

return [
    'slug' => 'alexandria',
    'vars' => [
        'science'     => 'Scientific development: mathematics, astronomy, medicine, engineering.',
        'stability'   => 'Political stability: how well the city and its rulers hold together.',
        'institution' => 'Institutional influence: how far the Library and its schools shape public life.',
        'trade'       => 'Trade and economic development: harbours, routes, workshops.',
        'exchange'    => 'Cultural exchange: how freely people, books and ideas move.',
        'technology'  => 'Technological development: instruments, engines, printing, machines.',
        'power'       => 'Regional power: who can decide what happens in the Eastern Mediterranean.',
    ],
    'facts' => [
        'archive.copied_out'      => 'In this thread, copies of the scrolls left Alexandria by ship in 48 BC.',
        'archive.outer_wing_lost' => 'In this thread, the fire of 48 BC took the outer wing of the Library.',
        'school.kept_open'        => 'In this thread, the students guarded Hypatia and her school stayed open in 415 AD.',
        'school.in_hiding'        => 'In this thread, Hypatia moved to a quiet house near the harbour and taught in hiding.',
        'archive.copied_east'     => 'In this thread, scribes copied the scrolls for safe passage in 642.',
        'archive.hidden'          => 'In this thread, the archive went underground beneath the city in 642.',
        'press.shared'            => 'In this thread, Hero’s diagrams went to the Venetian press in 1486.',
        'press.held'              => 'In this thread, the diagrams stayed with the city.',
        'library.survived'        => 'Chapter I ending: the Library itself carried on, in some form, to today.',
        'library.open'            => 'Chapter I ending: the Library stayed open to readers.',
        'library.faded'           => 'Chapter I ending: the Library faded as it did in our history.',
        'library.sealed'          => 'Chapter I ending: the collection was kept safe under lock, unread.',
        'workshop.secret'         => 'Chapter I ending: Hero’s engines were built in secret inside Alexandria.',
    ],

    /* Era I is live through Chapter I. Eras II and III are planned for Stage 5.
       Eras IV to VI are outlines: names, span and themes only, as agreed with the lead. */
    'eras' => [
        [
            'id' => 'era-1', 'numeral' => 'I', 'title' => 'The Ancient World',
            'from' => -48, 'to' => 400, 'span' => '48 BC – 400 AD', 'status' => 'live',
            'blurb' => 'The Library’s survival, its scholars, its political alliances, and the first copies that travel.',
            'opening' => 'chapter-1', 'scenes' => [], 'next' => 'era-2',
        ],
        [
            'id' => 'era-2', 'numeral' => 'II', 'title' => 'The Transforming Mediterranean',
            'from' => 400, 'to' => 1000, 'span' => '400 – 1000 AD', 'status' => 'planned',
            'blurb' => 'Successor states, changing political powers, scientific competition, religious and cultural change.',
            'scenes' => [], 'next' => 'era-3',
            'outline' => 'Five scenes are planned: two turning points and three optional discoveries. They read the facts set by Chapter I.',
        ],
        [
            'id' => 'era-3', 'numeral' => 'III', 'title' => 'The Medieval World',
            'from' => 1000, 'to' => 1450, 'span' => '1000 – 1450 AD', 'status' => 'planned',
            'blurb' => 'New centres of knowledge, expanding trade networks, new technologies and institutional change.',
            'scenes' => [], 'next' => 'era-4',
            'outline' => 'Five scenes are planned: two turning points and three optional discoveries.',
        ],
        [
            'id' => 'era-4', 'numeral' => 'IV', 'title' => 'The Age of Global Transformation',
            'from' => 1450, 'to' => 1850, 'span' => '1450 – 1850', 'status' => 'outline',
            'blurb' => 'Exploration, industrialisation, scientific revolutions and new political systems.',
            'scenes' => [], 'next' => 'era-5', 'outline' => 'Designed outline. Content is built after Eras I to III are complete.',
        ],
        [
            'id' => 'era-5', 'numeral' => 'V', 'title' => 'The Modern World',
            'from' => 1850, 'to' => 2026, 'span' => '1850 – today', 'status' => 'outline',
            'blurb' => 'Global powers, industrial and technological competition, new economic systems, modern institutions.',
            'scenes' => [], 'next' => 'era-6', 'outline' => 'Designed outline. Content is built after Eras I to III are complete.',
        ],
        [
            'id' => 'era-6', 'numeral' => 'VI', 'title' => 'The Distant Future',
            'from' => 2026, 'to' => 4026, 'span' => 'the next two thousand years', 'status' => 'outline',
            'blurb' => 'Institutions, knowledge and technology after thousands of years of accumulated decisions. No predictions about real named countries.',
            'scenes' => [], 'next' => null, 'outline' => 'Designed outline. Institutions, knowledge and technology only.',
        ],
    ],
];
