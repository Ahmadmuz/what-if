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

        /* Era I authored scenes (era-1.php). Each fact is set or read later. */
        'e1.rebuilt_public'       => 'Era I: a public reading room was rebuilt first after the fire of 48 BC.',
        'e1.copies_catalogued'    => 'Era I: every surviving scroll was catalogued before rebuilding.',
        'e1.harbour_funded'       => 'Era I: the harbour dues went to the fleet, not the Library.',
        'e1.dock_rebuilt'         => 'Era I: the harbour dues rebuilt the Pharos landing and the docks.',
        'e1.dock_scribes'         => 'Era I: the harbour office hired scribes to keep its manifests.',
        'e1.manifest_found'       => 'Era I: the crates missing from the harbour manifest were opened.',
        'e1.manifest_sealed'      => 'Era I: the crates missing from the manifest stayed sealed and logged.',
        'e1.roman_patronage'      => 'Era I: the school accepted Roman patronage in 30 BC.',
        'e1.school_independent'   => 'Era I: the school refused the oath and stayed independent.',
        'e1.school_annexed'       => 'Era I: the school moved into the palace quarter.',
        'e1.rival_paid'           => 'Era I: the rival school was paid to stay quiet.',
        'e1.rival_merged'         => 'Era I: the rival school merged back into one school.',
        'e1.instruments_taught'   => 'Era I: Hero’s drawing was copied for every school.',
        'e1.instruments_built'    => 'Era I: Hero’s steam device was built in brass in Alexandria.',
        'e1.instruments_sold'     => 'Era I: Hero’s drawing was sold to the guild.',
        'e1.market_open'          => 'Era I: anyone may copy books from the Library for a check fee.',
        'e1.market_guild'         => 'Era I: the scribes’ guild runs the copy market.',
        'e1.heir_college'         => 'Era I: a scholar’s house was left to a college of teachers.',
        'e1.heir_city'            => 'Era I: a scholar’s house was left to the city and opened to readers.',
        'e1.fever_closed'         => 'Era I: the school closed during the fever.',
        'e1.fever_hospital'       => 'Era I: the school opened as a fever hospital.',
        'e1.fever_copied'         => 'Era I: scribes kept copying through the fever.',
        'e1.line_stone'           => 'Era I: the Library was rebuilt in stone after 272 AD.',
        'e1.line_serapeum'        => 'Era I: the archive moved to the Serapeum after 272 AD.',
        'e1.line_harbour'         => 'Era I: the scrolls were split among harbour strongrooms after 272 AD.',
        'e1.caravan_contract'     => 'Era I: certified copies went east under contract.',
        'e1.caravan_open'         => 'Era I: copies went east freely with no fee.',
        'e1.caravan_diagrams'     => 'Era I: Hero’s drawings travelled east with the caravan.',
        'e1.edict_duplicates'     => 'Era I: duplicate copies were handed to the magistrate in 303 AD.',
        'e1.edict_hidden'         => 'Era I: the shelves were hidden behind a false wall in 303 AD.',
        'e1.edict_bargained'      => 'Era I: a full list of books taken was agreed with the magistrate.',
        'e1.list_published'       => 'Era I: the list of returns was published on the school door.',
        'e1.list_copied'          => 'Era I: missing books were copied back onto the shelves.',
        'e1.list_hidden_revealed' => 'Era I: the bishop was shown the books the false wall hid.',
        'e1.tide_restored'        => 'Era I: the harbour shelves were restored after the tsunami of 365 AD.',
        'e1.tide_moved'           => 'Era I: the books moved uphill after the tsunami of 365 AD.',
        'e1.serapeum_saved'       => 'Era I: the Serapeum’s shelves were carried out before the workmen came in 391 AD.',
        'e1.serapeum_given'       => 'Era I: the Serapeum was let go and the school kept teaching.',
        'e1.serapeum_protest'     => 'Era I: a protest against the demolition was entered in the record.',
        'e1.crate_opened'         => 'Era I: the crate with no sender was opened and listed.',
        'e1.crate_listed'         => 'Era I: the sealed-room list was read against the crate list.',
        'e1.crate_returned'       => 'Era I: the crate with no sender was sent back unopened.',
        'e1.students_lodged'      => 'Era I: Hypatia’s students lodged beside the old archive.',
        'e1.students_east'        => 'Era I: Hypatia’s students were sent east with letters.',
        'e1.students_copy'        => 'Era I: Hypatia’s students copied the worn scrolls.',

        /* Era II authored scenes (era-2.php). Each fact is set or read later. */
        'e2.students_gathered'    => 'Era II: Hypatia’s students gathered into one school with no head.',
        'e2.students_home'        => 'Era II: letters and lodging brought the students home.',
        'e2.students_east'        => 'Era II: the students stayed in the East and wrote back each year.',
        'e2.crate_kept'           => 'Era II: the school accepted the crate from the East.',
        'e2.crate_refused'        => 'Era II: the school sent the crate from the East back.',
        'e2.crate_copied'         => 'Era II: the school copied the crate and sent the copy back east.',
        'e2.grammar_greek'        => 'Era II: the school teaches in Greek only.',
        'e2.grammar_both'         => 'Era II: the school teaches in Greek and in the town language.',
        'e2.grammar_east'         => 'Era II: a short grammar was written for eastern readers.',
        'e2.chalcedon'            => 'Era II: the see of Alexandria signed the council’s formula of 451.',
        'e2.egyptian'             => 'Era II: the see of Alexandria kept the Egyptian formula.',
        'e2.neutral'              => 'Era II: the school stayed neutral in the split over the council.',
        'e2.chair_accepted'       => 'Era II: the school accepted the governor’s law chair.',
        'e2.chair_refused'        => 'Era II: the school refused the governor’s law chair.',
        'e2.desert_scribes'       => 'Era II: school scribes learned the desert hand and started a second scriptorium.',
        'e2.desert_school'        => 'Era II: a winter school opened for the desert monks in the city.',
        'e2.bench_open'           => 'Era II: the school kept one bench open to both parties.',
        'e2.bench_split'          => 'Era II: the two parties used the hall on separate days.',
        'e2.medicine_book'        => 'Era II: a doctor’s notes became one handbook.',
        'e2.medicine_school'      => 'Era II: a hospital school opened with beds for patients.',
        'e2.medicine_east'        => 'Era II: two trained doctors went out to the towns in the East.',
        'e2.plague_closed'        => 'Era II: the school closed during the Justinianic fever.',
        'e2.plague_hospital'      => 'Era II: the school opened as a fever hospital in 542.',
        'e2.plague_copy'          => 'Era II: scribes copied outside the walls through the fever.',
        'e2.siege_hidden'         => 'Era II: the scrolls were hidden in the cisterns under Persian rule.',
        'e2.siege_treaty'         => 'Era II: the school signed a treaty and stayed open under Persian rule.',
        'e2.siege_moved'          => 'Era II: teachers and rare books moved to country estates.',
        'e2.ledger_checked'       => 'Era II: the school checked the Persian ledger against its own list.',
        'e2.ledger_bought'        => 'Era II: the school bought the Persian ledger from the clerk’s family.',
        'e2.ledger_left'          => 'Era II: the Persian ledger stayed in the harbour office.',
        'e2.paper_mill'           => 'Era II: a paper workshop opened in Alexandria.',
        'e2.paper_east'           => 'Era II: two copyists went east to learn paper-making.',
        'e2.paper_parchment'      => 'Era II: the school kept parchment and bought paper from caravans.',
        'e2.paper_scriptorium'    => 'Era II: the school copied its library onto paper.',
        'e2.paper_market'         => 'Era II: the school sold paper copies at the market.',
        'e2.paper_vellum'         => 'Era II: paper for drafts, parchment for master copies.',
        'e2.baghdad_join'         => 'Era II: two teachers joined the House of Wisdom in Baghdad.',
        'e2.baghdad_books'        => 'Era II: the school sent books east to Baghdad.',
        'e2.baghdad_host'         => 'Era II: Alexandria hosted a translation room for the Baghdad house.',
        'e2.translators_teacher'  => 'Era II: a doctor carried the Greek manual to Baghdad and read it aloud.',
        'e2.translators_list'     => 'Era II: a glossary of hard terms went to Baghdad.',
        'e2.translators_students' => 'Era II: students went to learn Arabic and translate at home.',
        'e2.translate_contract'   => 'Era II: the school signed a contract for fifty Arabic copies.',
        'e2.translate_lend'       => 'Era II: the masters were lent out and every copy checked.',
        'e2.translate_school'     => 'Era II: scribes were trained in Greek and Arabic.',
        'e2.cairo_move'           => 'Era II: the school moved to Cairo beside al-Azhar.',
        'e2.cairo_branch'         => 'Era II: a Cairo branch opened and Alexandria stayed.',
        'e2.cairo_stay'           => 'Era II: the school stayed in Alexandria, free of the court.',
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
            'from' => 400, 'to' => 1000, 'span' => '400 – 1000 AD', 'status' => 'live',
            'blurb' => 'Successor states, changing political powers, scientific competition, religious and cultural change. The school’s students, the Persian count and the paper road.',
            'scenes' => [], 'next' => 'era-3',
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
