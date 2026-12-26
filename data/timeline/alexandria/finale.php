<?php
/**
 * WHAT IF? — The finale: the three saga endings of Era VI (after 4026).
 *
 * Three routes, one per ending, chosen by a rule that reads the thread at the
 * last card of "The Ledger of the Distant Future" (era-6, scene e6-ledger).
 * They answer the three leads left open at the end of Era VI: last-choice,
 * human-thread and machine-limit.
 *
 *   1. finale-good   "The Open Thread"   (the good outcome)
 *   2. finale-middle "The Kept Thread"   (the middle outcome, the default)
 *   3. finale-bad    "The Closed Record" (the bad outcome: humanity ends)
 *
 * The rule (evaluated by finaleRoute() in assets/js/timeline.js, in the order
 * good, bad, middle; each route's `when` is shown in docs/phase7-plan.md 9.7):
 *   - good   when the thread kept the machine open, kept the record in public
 *            hands, shared the commons, counted its charter or read its ledger,
 *            gave knowledge away in Era V, shared the press or the school in
 *            Era IV, and has technology >= 44 and stability >= 43;
 *   - bad    when the record stayed in a few hands, a small bench read it, the
 *            old forms were kept, and trade < 50;
 *   - middle otherwise (its `when` is explicitly "neither the good nor the bad
 *            rule").
 * Every route's `when` also reads the open leads: last-choice (good), human-thread
 * (bad), machine-limit (middle).
 * Tie-break: if a thread matches both the good and the bad rule, the route is
 * picked by the answered-lead count: 44 or more answered leads -> good, fewer
 * -> bad (care is rewarded).
 *
 * Each route is an authored sequence of four scenes (three playable scenes and
 * its own end card), played through the same engine as the eras. Each scene
 * note starts "Fiction:": this is an invented far future with no real named
 * countries. The bad route ends humanity with restraint: a ledger, a lamp,
 * empty rooms, fewer hands each year, an unfinished entry and the last reader.
 * No person is named as dying and nothing graphic is shown.
 */
declare(strict_types=1);

$any = static function (array $facts): array {
    $out = [];
    foreach ($facts as $f) {
        $out[] = ['fact' => $f];
    }
    return ['any' => $out];
};

/* The good rule: care carried through Eras IV, V and VI. */
$goodWhen = ['all' => [
    $any(['e6.keeper_open', 'e6.open_witness', 'e6.open_copy', 'e6.mindkeep_open']),
    $any(['e6.memory_open', 'e6.readers_public', 'e6.openhall_lot', 'e6.trustees_public']),
    $any(['e6.water_household', 'e6.power_free', 'e6.edit_clinic']),
    $any(['e6.charter_code', 'e6.threshold_reading', 'e6.threshold_vote']),
    $any(['e5.records_open', 'e5.records_shared', 'e5.lectures_free', 'e5.catalogue_open']),
    $any(['e4.press_texts', 'e4.press_drawings', 'e4.bulaq_handed', 'e4.bulaq_branch', 'e4.type_own', 'e4.catalogue_printed', 'e4.atlas_taught']),
    ['var' => 'technology', 'gte' => 44],
    ['var' => 'stability', 'gte' => 43],
    ['lead' => 'last-choice'],
]];

/* The bad rule: the record shut in a few hands and the city pulling back. */
$badWhen = ['all' => [
    $any(['e6.memory_oath', 'e6.keeper_office', 'e6.open_stamp']),
    $any(['e6.readers_school', 'e6.trustees_city', 'e6.openhall_school', 'e6.trustees_school']),
    $any(['e6.charter_keep', 'e6.threshold_school', 'e6.starlaw_home', 'e6.edit_slow']),
    ['var' => 'trade', 'lt' => 50],
    ['lead' => 'human-thread'],
]];

/* The middle rule: neither the good nor the bad rule. Written out so every
   ending has its own rule, not a fall-through. */
$middleWhen = ['all' => [
    ['lead' => 'machine-limit'],
    ['not' => [$goodWhen, $badWhen]],
]];

$fictionKeeper = 'Fiction: an invented far future with no real named countries; the school, the keepers, the machine and the city are fiction. Documented history: none; the sources are general reading only.';

return [
    'id' => 'finale',
    'numeral' => 'Finale',
    'title' => 'The Last Choice',
    'span' => 'after 4026',
    'blurb' => 'Three endings to the thread that crossed six eras: the good outcome, the middle outcome, and the bad outcome where humanity ends. Each route is chosen by a rule that reads the thread.',
    'tieBreak' => ['answered' => 44, 'preferMore' => 'finale-good', 'preferFewer' => 'finale-bad'],
    'routes' => [
        [
            'id' => 'finale-good', 'outcome' => 'good', 'label' => 'The good outcome',
            'title' => 'The Open Thread',
            'tagline' => 'The thread stayed open, and the city paid for it.',
            'summary' => 'The record was kept in every hand, the machine’s reasons were checked in public, and the school gave up its privacy to do it.',
            'when' => $goodWhen,
            'facts' => ['fn.route_good' => true],
        ],
        [
            'id' => 'finale-bad', 'outcome' => 'bad', 'label' => 'The bad outcome',
            'title' => 'The Closed Record',
            'tagline' => 'The record was kept, and the people who made it ended.',
            'summary' => 'The record stayed in a few hands, the machine answered alone, and each year fewer people came to read and write. Humanity ended quietly, and the record remains.',
            'when' => $badWhen,
            'facts' => ['fn.route_bad' => true],
        ],
        [
            'id' => 'finale-middle', 'outcome' => 'middle', 'label' => 'The middle outcome',
            'title' => 'The Kept Thread',
            'tagline' => 'Much was kept. Some things were left behind.',
            'summary' => 'The school, the machine and the ledger carried on. Some doors stayed shut and some losses went unrepaired, and the city kept what it had.',
            'when' => $middleWhen,
            'facts' => ['fn.route_middle' => true],
        ],
    ],
    'scenes' => [

        /* ================================================================== */
        /* THE GOOD OUTCOME: The Open Thread                                   */
        /* ================================================================== */
        [
            'id' => 'fn-good-morning', 'eraId' => 'finale', 'kind' => 'turning',
            'year' => '4026', 'yearShort' => '4026',
            'title' => 'The Morning After the Reading',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'fin-reading-room',
            'condition' => ['fact' => 'fn.route_good'],
            'beats' => [
                'The reading ended at dawn. The lamps along the hall are still lit, and the wall of screens holds two thousand years of the school’s record.',
                'The districts have sent their readers to the school door. They ask one question: what will the city do with what it knows?',
                'You kept the thread open, and the school answered openly. The first morning of the open city begins with three papers on the table.',
            ],
            'note' => 'Fiction: the reading, the readers and the school are fiction set in an invented far future with no real named countries. This is the first scene of the good outcome. Documented history: none; the sources are general reading on open data and public trust.',
            'deeper' => [
                'The good route is chosen at the last card by a rule that reads your thread: open answers to the machine, the record in public hands, the commons shared, and knowledge given away in Eras IV and V.',
                'The open city is not free. Its cost is named in the next scene, and it comes from what you chose earlier.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Open data', 'u' => 'https://en.wikipedia.org/wiki/Open_data'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-good-morning.cabinet', 'label' => 'Open the school’s last closed cabinet to every district',
                    'hint' => 'Every draft, every letter, every corrected page: copied and sent out.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The cabinet is opened in front of the district readers. Its papers are copied through the night, and by the second morning every district has a shelf of its own.',
                    'echo' => 'The school’s last closed cabinet is opened to every district.',
                    'effects' => [
                        'facts' => ['fn.good_cabinet' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You opened the school’s last closed cabinet to every district. The record will be read, copied and argued over by every hand in the city.']]],
                    ],
                ],
                [
                    'id' => 'fn-good-morning.readers', 'label' => 'Send a reader and a copy of the ledger to every district school',
                    'hint' => 'One trained reader and one full copy, in every quarter of the city.',
                    'tag' => 'Knowledge', 'image' => 'fin-reading-tables',
                    'outcome' => 'A reader and a full copy of the ledger leave for each district school. The record leaves the hall and lives in every quarter, on shelves the school does not own.',
                    'echo' => 'A reader and a copy of the ledger go to every district school.',
                    'effects' => [
                        'facts' => ['fn.good_readers' => true],
                        'vars' => ['exchange' => 1, 'science' => 2],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You sent a reader and a copy of the ledger to every district school. The record leaves the hall and lives in every quarter.']]],
                    ],
                ],
                [
                    'id' => 'fn-good-morning.bench', 'label' => 'Seat a bench of district readers beside the keepers',
                    'hint' => 'People chosen by their own districts, with a right to see the record and ask.',
                    'tag' => 'Institution', 'image' => 'diagram-keeper',
                    'outcome' => 'A bench of district readers takes its seats beside the keepers. The people who read the record now help to keep it, and their names are printed with the keepers’ names.',
                    'echo' => 'A bench of district readers is seated beside the keepers.',
                    'effects' => [
                        'facts' => ['fn.good_bench_seat' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You seated a bench of district readers beside the keepers. The people who read the record now help to keep it.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-good-cost', 'eraId' => 'finale', 'kind' => 'discovery',
            'year' => '4033', 'yearShort' => '4033',
            'title' => 'The Price of the Open Door',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'diagram-keeper',
            'condition' => ['fact' => 'fn.route_good'],
            'beats' => [
                'An open record costs something. The school’s work is now read as it is made: every draft, every failed test and every argument among the keepers.',
                'The keepers ask for a public wage and a bench that may see their drafts. The clinic asks for time: each edit waits for a public reading.',
                'The good outcome is not free. It is paid for in the one thing the school kept for itself, its privacy, and in the hours the city gives to reading.',
            ],
            'note' => 'Fiction: the keepers, the clinic and the school are fiction set in an invented far future with no real named countries. This is the scene of the good outcome that names its cost. Documented history: none; the sources are general reading on institutional memory and auditing.',
            'deeper' => [
                'The cost is the cost of the choices that brought you here: the record you opened in Era VI, and the knowledge you gave away in Eras IV and V.',
                'A good ending is not a victory parade. It is a bill that the city agrees to pay every year.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Audit', 'u' => 'https://en.wikipedia.org/wiki/Audit'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-good-cost.wage', 'label' => 'Pay the keepers a public wage and let the school’s work be read as it is made',
                    'hint' => 'The school keeps its keepers, and gives up its privacy.',
                    'tag' => 'Institution', 'image' => 'diagram-keeper',
                    'outcome' => 'The keepers are paid from the public purse, and their drafts are set on the open ledger as they are written. The school keeps its keepers and gives up its privacy. The price is read aloud with the year’s accounts.',
                    'echo' => 'The keepers are paid a public wage, and the school’s work is read as it is made.',
                    'effects' => [
                        'facts' => ['fn.good_wage' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You paid the keepers a public wage and let the school’s work be read as it is made. The cost of the open record is named on every page.']]],
                    ],
                ],
                [
                    'id' => 'fn-good-cost.bench', 'label' => 'Let the districts’ readers see every draft and every failed test',
                    'hint' => 'Nothing is kept for the school’s eyes alone: the mistakes are public too.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The district readers are given the drafts, the failed tests and the arguments. The school keeps no private room. It loses its privacy, and it keeps the trust of the people who read its work.',
                    'echo' => 'Every draft and every failed test is open to the district readers.',
                    'effects' => [
                        'facts' => ['fn.good_bench' => true],
                        'vars' => ['exchange' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You opened every draft and every failed test to the districts’ readers. The school keeps no private room.']]],
                    ],
                ],
                [
                    'id' => 'fn-good-cost.slow', 'label' => 'Make every edit wait for one public reading before it is made',
                    'hint' => 'Slower medicine, and nothing changed in the dark.',
                    'tag' => 'Care', 'image' => 'diagram-memory',
                    'outcome' => 'Every edit to the human line waits for one public reading at the clinic bench. The clinic is slower. A family waits a month where it once waited a week, and nothing is changed in private.',
                    'echo' => 'Every edit waits for one public reading before it is made.',
                    'when' => ['any' => [['fact' => 'e6.mind_readers'], ['fact' => 'e6.mindkeep_bench'], ['fact' => 'e6.keeper_open']]],
                    'effects' => [
                        'facts' => ['fn.good_slow' => true],
                        'vars' => ['science' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You made every edit wait for one public reading. The clinic is slower, and nothing is changed in private.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-good-thread', 'eraId' => 'finale', 'kind' => 'turning',
            'year' => '4039', 'yearShort' => '4039',
            'title' => 'The Thread Goes On',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'fin-ledger-page',
            'condition' => ['fact' => 'fn.route_good'],
            'beats' => [
                'Thirteen years on, the district readers sit in the hall beside the keepers. The ledger is read as it is written, and the machine’s reasons are checked by people who were never keepers.',
                'The school has lost its privacy and kept its purpose. The city asks how the open thread will cross the next two thousand years.',
                'Three plans are on the table for the long future.',
            ],
            'note' => 'Fiction: the readers, the school and the city are fiction set in an invented far future with no real named countries. This is the third scene of the good outcome. Documented history: none; the sources are general reading on space settlement and artificial intelligence.',
            'deeper' => [
                'The good outcome keeps the thread open by spreading the right to read and to check. That is the answer it gives to the three leads.',
                'What the living still decide for themselves is settled here: the machine answers, and people answer it back.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Space settlement', 'u' => 'https://en.wikipedia.org/wiki/Space_settlement'],
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-good-thread.districts', 'label' => 'Every district keeps a reader and a copy of the ledger into the next age',
                    'hint' => 'The open thread is written into the city’s rule, quarter by quarter.',
                    'tag' => 'Institution', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The city writes a reader and a full copy of the ledger into every district’s rule, for the next age and the ones after. The machine’s answers are checked by people who live where those answers land.',
                    'echo' => 'Every district keeps a reader and a copy of the ledger into the next age.',
                    'effects' => [
                        'facts' => ['fn.good_districts' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You set a reader and a copy of the ledger in every district. The machine’s answers are checked by people who live where they land.']]],
                    ],
                ],
                [
                    'id' => 'fn-good-thread.ship', 'label' => 'Send the open ledger and a readers’ bench with the next ship',
                    'hint' => 'The settlers take the open habit with them, not only the machine.',
                    'tag' => 'Knowledge', 'image' => 'diagram-stars',
                    'outcome' => 'The next ship carries the open ledger and a bench of district readers. The settlers will argue with the machine in their own hall, with a copy of the record in their own hands.',
                    'echo' => 'The open ledger and a readers’ bench sail with the next ship.',
                    'when' => ['any' => [['fact' => 'e6.stars_college'], ['fact' => 'e6.stars_compact'], ['fact' => 'e6.stars_lottery']]],
                    'effects' => [
                        'facts' => ['fn.good_ship' => true],
                        'vars' => ['exchange' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You sent the open ledger and a readers’ bench with the next ship. The settlers will argue with the machine in their own hall.']]],
                    ],
                ],
                [
                    'id' => 'fn-good-thread.open', 'label' => 'Leave the last page open for the next hand',
                    'hint' => 'No final page, no last word: the record goes on being written.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The wall of screens keeps a blank last page at its end. It is left open for the next hand. The living will still read, write and decide for themselves.',
                    'echo' => 'The last page is left open for the next hand.',
                    'effects' => [
                        'facts' => ['fn.good_open_page' => true],
                        'vars' => ['exchange' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You left the last page open for the next hand. The living will still decide for themselves.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-good-end', 'eraId' => 'finale', 'kind' => 'chapter-end',
            'year' => '4040', 'yearShort' => '4040',
            'title' => 'The Open Thread',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'ending', 'plate' => 'diagram-finale-open',
            'condition' => ['fact' => 'fn.route_good'],
            'beats' => [
                'The readers sit beside the keepers, and the ledger is read as it is written. The machine’s reasons are printed in plain words, and the districts check them in the open.',
                'The school gave up its privacy to make this hold. The price is read aloud with the year’s accounts, and the city agrees to pay it again.',
                'The last page is open. The thread does not end here; it passes to hands that are not yet born.',
            ],
            'note' => 'Fiction: the readers, the school and the city are fiction set in an invented far future with no real named countries. This is the end card of the good outcome, The Open Thread. Documented history: none; the sources are general reading on open data, digital preservation and public trust.',
            'deeper' => [
                'This is the good outcome. It cost the school its privacy, as the previous scenes named, and it honours the open choices you made in Eras IV, V and VI.',
                'Three endings exist: this one, a middle outcome called The Kept Thread, and a bad outcome where humanity ends called The Closed Record. Your thread reached this one by its own rule.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Open data', 'u' => 'https://en.wikipedia.org/wiki/Open_data'],
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'effects' => ['leads' => ['resolve' => [
                ['id' => 'last-choice', 'outcome' => 'The city kept what the school knows in every hand, and the record is read as it is written.'],
                ['id' => 'human-thread', 'outcome' => 'The living kept the thread and changed it in the open. The school paid for it with its privacy.'],
                ['id' => 'machine-limit', 'outcome' => 'The machine answers, and the living still decide for themselves.'],
            ]]],
            'card' => [
                'closing' => 'The city kept the thread and paid for it. The school’s work is read as it is made, and the record lies open to every hand.',
            ],
            'choices' => [],
        ],

        /* ================================================================== */
        /* THE MIDDLE OUTCOME: The Kept Thread                                 */
        /* ================================================================== */
        [
            'id' => 'fn-mid-kept', 'eraId' => 'finale', 'kind' => 'turning',
            'year' => '4026', 'yearShort' => '4026',
            'title' => 'What Was Kept',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'fin-compact-shelving',
            'condition' => ['fact' => 'fn.route_middle'],
            'beats' => [
                'The reading ended at dawn, and the city went back to its work. The school is open, the lamps are lit, and the machine still answers for the water and the rolls.',
                'Much was kept. Not everything was carried: some doors stayed shut, some pipes stayed uncounted, and some questions were left for later.',
                'Three papers wait on the table, each about what to keep.',
            ],
            'note' => 'Fiction: the reading, the school and the city are fiction set in an invented far future with no real named countries. This is the first scene of the middle outcome. Documented history: none; the sources are general reading on institutional memory and public trust.',
            'deeper' => [
                'The middle route is the default. It is chosen when a thread matches neither the good rule nor the bad rule.',
                'A middle thread kept the school, the machine and the ledger. It is honest about what it did not carry.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-mid-kept.ledger', 'label' => 'Keep the ledger as it is, and read it aloud every year',
                    'hint' => 'The same record, the same hall, the same yearly reading.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The ledger stays as it is, and the city reads it aloud each year in the school hall. What the city knows stays where it has always been: in the hall, in its keepers’ hands.',
                    'echo' => 'The ledger is kept as it is and read aloud every year.',
                    'effects' => [
                        'facts' => ['fn.mid_ledger' => true],
                        'vars' => ['institution' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You kept the ledger as it is and read it aloud every year. What the city knows stays where it has always been: in the hall, in its keepers’ hands.']]],
                    ],
                ],
                [
                    'id' => 'fn-mid-kept.school', 'label' => 'Keep the school’s doors open and its old charter on the wall',
                    'hint' => 'The school goes on teaching, and the old words stay in their case.',
                    'tag' => 'Institution', 'image' => 'diagram-list',
                    'outcome' => 'The school keeps its doors open and its old charter on the wall. The classes go on, the yearly reading goes on, and the city knows what it has always known.',
                    'echo' => 'The school’s doors stay open and its old charter stays on the wall.',
                    'effects' => [
                        'facts' => ['fn.mid_school' => true],
                        'vars' => ['institution' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You kept the school’s doors open and its old charter on the wall. The city knows what it has always known.']]],
                    ],
                ],
                [
                    'id' => 'fn-mid-kept.bench', 'label' => 'Keep a bench of readers in the school, not in every district',
                    'hint' => 'The record is guarded in one room, by people the school trusts.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'A bench of readers sits in the school hall and guards the record in one room. It is more than the keepers alone, and less than every district.',
                    'echo' => 'A bench of readers keeps the record in the school, not in every district.',
                    'effects' => [
                        'facts' => ['fn.mid_bench' => true],
                        'vars' => ['science' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You kept a bench of readers in the school, not in every district. The record is guarded in one room.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-mid-lost', 'eraId' => 'finale', 'kind' => 'discovery',
            'year' => '4035', 'yearShort' => '4035',
            'title' => 'What Was Lost',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'fin-waterworks',
            'condition' => ['fact' => 'fn.route_middle'],
            'beats' => [
                'A middle thread is honest about its losses. The school kept its record, and some streets never got their first share of water. The machine kept answering, and some of its answers were never checked.',
                'The city holds a day of account in the hall. The ledger is opened at the pages that were left thin.',
                'Three ways to say what was lost, and what the city will do about it.',
            ],
            'note' => 'Fiction: the day of account, the school and the city are fiction set in an invented far future with no real named countries. This is the second scene of the middle outcome: what was kept and what was lost. Documented history: none; the sources are general reading on water scarcity and audit. Nothing graphic is shown.',
            'deeper' => [
                'The middle outcome keeps much and loses some. This scene names the loss instead of hiding it.',
                'A middle thread is not a failed good thread. It is the most common thread, and it is judged by what it does with what it has.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Water scarcity', 'u' => 'https://en.wikipedia.org/wiki/Water_scarcity'],
                ['t' => 'Wikipedia: Audit', 'u' => 'https://en.wikipedia.org/wiki/Audit'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-mid-lost.name', 'label' => 'Name in the record what the city did not finish',
                    'hint' => 'The gaps are written beside the record, where the next reader will find them.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The city writes a page of what it did not finish and binds it into the ledger: the uncounted pipes, the shut doors and the unchecked answers. The thread goes on with its gaps written beside it.',
                    'echo' => 'The record names what the city did not finish.',
                    'effects' => [
                        'facts' => ['fn.mid_name' => true],
                        'vars' => ['exchange' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You named in the record what the city did not finish. The thread goes on with its gaps written beside it.']]],
                    ],
                ],
                [
                    'id' => 'fn-mid-lost.repair', 'label' => 'Set a yearly day of repair for the pipes and shelves that were let go',
                    'hint' => 'One day a year, every district mends what was left thin.',
                    'tag' => 'Care', 'image' => 'diagram-water',
                    'outcome' => 'The city sets one day a year for repair. Masons and pipe-layers go out with the readers. Some of the gap is mended, and some of it stays, and the day is kept in the record.',
                    'echo' => 'A yearly day of repair tends the pipes and shelves that were let go.',
                    'effects' => [
                        'facts' => ['fn.mid_repair' => true],
                        'vars' => ['stability' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You set a yearly day of repair for the pipes and shelves that were let go. Some of the gap was mended, and some of it stayed.']]],
                    ],
                ],
                [
                    'id' => 'fn-mid-lost.watch', 'label' => 'Check the machine’s answers one office at a time, in the open',
                    'hint' => 'A slow watch, office by office, printed where all can read it.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'A small watch of readers checks the machine’s answers one office at a time. The reports are printed where all can read them. The machine keeps answering, and the city keeps it in sight.',
                    'echo' => 'A slow watch checks the machine’s answers one office at a time.',
                    'effects' => [
                        'facts' => ['fn.mid_watch' => true],
                        'vars' => ['exchange' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You set a watch on the machine’s answers, one office at a time. The city keeps what it has and checks it slowly.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-mid-thread', 'eraId' => 'finale', 'kind' => 'turning',
            'year' => '4050', 'yearShort' => '4050',
            'title' => 'The Thread Held',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'diagram-copies-treaty',
            'condition' => ['fact' => 'fn.route_middle'],
            'beats' => [
                'Twenty-four years on, the school still stands. The machine still answers. The ledger is read each year, and the pages read are the pages that were written.',
                'A middle thread is neither a victory nor an end. It is a city that carried much of what it was given and left the rest for later.',
                'How will this thread cross the next two thousand years?',
            ],
            'note' => 'Fiction: the school, the machine and the city are fiction set in an invented far future with no real named countries. This is the third scene of the middle outcome. Documented history: none; the sources are general reading on institutional memory and artificial intelligence.',
            'deeper' => [
                'The middle outcome answers the three leads plainly: the city keeps what it has, and the living still decide, slowly.',
                'It is the most likely ending, because most threads keep some doors open and leave others shut.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-mid-thread.keep', 'label' => 'Keep the thread as it is: a school, a city, a machine, and a record',
                    'hint' => 'Change nothing in a hurry. Read the ledger each year.',
                    'tag' => 'Order', 'image' => 'diagram-memory',
                    'outcome' => 'The city keeps the thread as it is: a school, a city, a machine and a record. What the living still decide is what they have always decided, slowly, in the hall, each year.',
                    'echo' => 'The thread is kept as it is: a school, a city, a machine and a record.',
                    'effects' => [
                        'facts' => ['fn.mid_keep' => true],
                        'vars' => ['institution' => 2],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You kept the thread as it is: a school, a city, a machine, and a record. What the living still decide is what they have always decided, slowly.']]],
                    ],
                ],
                [
                    'id' => 'fn-mid-thread.share', 'label' => 'Share the parts that are safe to share, and keep the rest',
                    'hint' => 'The school opens what it can vouch for, and holds the rest a while longer.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The school shares the parts of its record it can vouch for and keeps the rest a while longer. The machine answers, and people still choose what to ask it.',
                    'echo' => 'The safe parts are shared; the rest is kept a while longer.',
                    'effects' => [
                        'facts' => ['fn.mid_share' => true],
                        'vars' => ['exchange' => 2],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You shared the parts that were safe to share and kept the rest. The machine answers, and people still choose what to ask.']]],
                    ],
                ],
                [
                    'id' => 'fn-mid-thread.open', 'label' => 'Open the record a little wider each year',
                    'hint' => 'Not all at once: a little more open, year after year.',
                    'tag' => 'Record', 'image' => 'diagram-list',
                    'outcome' => 'The school opens its record a little wider each year: one shelf, one office, one answer at a time. The thread moves slowly, and it moves in the light.',
                    'echo' => 'The record opens a little wider each year.',
                    'when' => ['any' => [['fact' => 'e6.openhall_lot'], ['fact' => 'e6.memory_open'], ['fact' => 'e6.mind_readers'], ['fact' => 'e6.edit_clinic']]],
                    'effects' => [
                        'facts' => ['fn.mid_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You opened the record a little wider each year. The thread moves slowly, and it moves in the light.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-mid-end', 'eraId' => 'finale', 'kind' => 'chapter-end',
            'year' => '4051', 'yearShort' => '4051',
            'title' => 'The Kept Thread',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the next two thousand years',
            'mood' => 'ending', 'plate' => 'diagram-finale-kept',
            'condition' => ['fact' => 'fn.route_middle'],
            'beats' => [
                'The school still stands. The machine still answers for the water and the rolls, and the ledger is read aloud each year in the hall.',
                'Much was kept: the school, the machine and the record. Some doors stayed shut, some pipes stayed uncounted, and some questions were left for later.',
                'The thread is held, not finished. It passes on with a knot in it and a few loose ends.',
            ],
            'note' => 'Fiction: the school, the machine and the city are fiction set in an invented far future with no real named countries. This is the end card of the middle outcome, The Kept Thread. Documented history: none; the sources are general reading on institutional memory and digital preservation.',
            'deeper' => [
                'This is the middle outcome, the most common one. It names what was kept and what was lost.',
                'Three endings exist: this one, a good outcome called The Open Thread, and a bad outcome where humanity ends called The Closed Record. Your thread reached this one by its own rule.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
            ],
            'effects' => ['leads' => ['resolve' => [
                ['id' => 'last-choice', 'outcome' => 'The city kept what the school knows where it was, in the hall, and read it aloud each year.'],
                ['id' => 'human-thread', 'outcome' => 'The living kept the thread and left some of it for later.'],
                ['id' => 'machine-limit', 'outcome' => 'The machine answers; the living still decide, slowly, in the hall.'],
            ]]],
            'card' => [
                'closing' => 'The thread was kept, not finished. Much was carried on, the school, the machine and the record, and some things were left behind.',
            ],
            'choices' => [],
        ],

        /* ================================================================== */
        /* THE BAD OUTCOME: The Closed Record                                  */
        /* ================================================================== */
        [
            'id' => 'fn-bad-quiet', 'eraId' => 'finale', 'kind' => 'turning',
            'year' => '4026', 'yearShort' => '4026',
            'title' => 'The Quiet Hall',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'fin-abandoned-hall',
            'condition' => ['fact' => 'fn.route_bad'],
            'beats' => [
                'The reading ended at dawn, and the hall was quiet. The keepers closed their books. The machine answered the morning’s questions before anyone had asked them.',
                'No one was turned away. Fewer came. The machine answered for the water, the school rolls and the record, and its answers were right.',
                'The hall stood open. The desks were empty. Three notes lay on the keeper’s table.',
            ],
            'note' => 'Fiction: the hall, the keepers and the machine are fiction set in an invented far future with no real named countries. This is the first scene of the bad outcome, shown with restraint through empty desks and records; no person is named as dying and nothing graphic is shown. Documented history: none; the sources are general reading on artificial intelligence and institutional memory.',
            'deeper' => [
                'The bad route is chosen at the last card by a rule that reads your thread: the record kept in a few hands, a small bench of readers, the old forms kept, and trade below 50.',
                'It is shown the way the rest of the game shows loss: through a ledger, a lamp, empty rooms and fewer hands each year.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-bad-quiet.desk', 'label' => 'Keep the desk open one more year',
                    'hint' => 'One keeper, one desk, the doors open, in case anyone comes.',
                    'tag' => 'Care', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The desk stays open one more year, with a keeper behind it and the doors unbarred. Fewer hands come to the record. The machine answers where they used to ask.',
                    'echo' => 'The desk stays open one more year.',
                    'effects' => [
                        'facts' => ['fn.bad_desk' => true],
                        'vars' => ['institution' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You kept the desk open one more year. Fewer hands came to the record, and the machine answered where they used to ask.']]],
                    ],
                ],
                [
                    'id' => 'fn-bad-quiet.readers', 'label' => 'Let the machine answer for the school, and send the readers home',
                    'hint' => 'The answers are right. The readers are thanked and sent home.',
                    'tag' => 'Technology', 'image' => 'diagram-keeper',
                    'outcome' => 'The machine is given the school’s questions. The readers are thanked and sent home. The record is kept, and no one reads it.',
                    'echo' => 'The machine answers for the school, and the readers go home.',
                    'effects' => [
                        'facts' => ['fn.bad_readers' => true],
                        'vars' => ['science' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You let the machine answer for the school and sent the readers home. The record was kept, and no one read it.']]],
                    ],
                ],
                [
                    'id' => 'fn-bad-quiet.keep', 'label' => 'Close the hall to new readers and keep the record as it is',
                    'hint' => 'No new readers: the record is kept exactly as it was left.',
                    'tag' => 'Order', 'image' => 'diagram-memory',
                    'outcome' => 'The hall is closed to new readers, and the record is kept exactly as it was left. The last entry waits for a hand. For a while the keepers still come.',
                    'echo' => 'The hall is closed to new readers, and the record is kept as it is.',
                    'effects' => [
                        'facts' => ['fn.bad_closed' => true],
                        'vars' => ['institution' => 1],
                        'leads' => ['resolve' => [['id' => 'last-choice', 'outcome' => 'You closed the hall to new readers and kept the record as it is. The last entry waited for a hand.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-bad-fewer', 'eraId' => 'finale', 'kind' => 'discovery',
            'year' => '4031', 'yearShort' => '4031',
            'title' => 'Fewer Hands',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'fin-empty-classroom',
            'condition' => ['fact' => 'fn.route_bad'],
            'beats' => [
                'Each year fewer hands wrote in the ledger. The machine wrote the water accounts and the school rolls, and the entries were true.',
                'One class still met in the school. One keeper still walked the hall. The lamps along the shelves were turned down, one row at a time.',
                'Three small things were left for a person to do.',
            ],
            'note' => 'Fiction: the school, the ledger and the machine are fiction set in an invented far future with no real named countries. This is the second scene of the bad outcome, told through records and empty rooms; no person is named as dying and nothing graphic is shown. Documented history: none; the sources are general reading on digital preservation and institutional memory.',
            'deeper' => [
                'The bad outcome does not arrive in a single day. It arrives as fewer hands each year, and a machine that answers correctly into the quiet.',
                'The story keeps its restraint here: a ledger, a class, a lamp, and the choice of what one person still does.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-bad-fewer.teacher', 'label' => 'Teach one class more, though fewer come',
                    'hint' => 'One class, in the old room, for whoever comes.',
                    'tag' => 'Knowledge', 'image' => 'diagram-list',
                    'outcome' => 'One class is taught in the old room, though fewer come each term. The last class learns the ledger by heart. The school door is left unlocked for them.',
                    'echo' => 'One more class is taught, though fewer come.',
                    'effects' => [
                        'facts' => ['fn.bad_teacher' => true],
                        'vars' => ['science' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You taught one class more, though fewer came. The last class learned the ledger by heart.']]],
                    ],
                ],
                [
                    'id' => 'fn-bad-fewer.machine', 'label' => 'Let the machine write the day’s entry, in its own hand',
                    'hint' => 'The record goes on, written by the machine, and it is accurate.',
                    'tag' => 'Technology', 'image' => 'diagram-keeper',
                    'outcome' => 'The machine writes the day’s entry in its own hand. The entries are accurate and complete. The record goes on, in a hand that is not a person’s, and no one signs it.',
                    'echo' => 'The machine writes the day’s entry in its own hand.',
                    'effects' => [
                        'facts' => ['fn.bad_machine' => true],
                        'vars' => ['science' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You let the machine write the day’s entry in its own hand. The record went on, in a hand that was not a person’s.']]],
                    ],
                ],
                [
                    'id' => 'fn-bad-fewer.leave', 'label' => 'Leave the last page of the year empty',
                    'hint' => 'No entry for this year: there is no one left to write it.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The last page of the year is left empty. Nothing is missing from the record. There is simply no one left to write it, and the page stays clean.',
                    'echo' => 'The last page of the year is left empty.',
                    'effects' => [
                        'facts' => ['fn.bad_leave' => true],
                        'vars' => ['exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'human-thread', 'outcome' => 'You left the last page of the year empty. Nothing was missing from the record. There was simply no one left to write it.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-bad-last', 'eraId' => 'finale', 'kind' => 'turning',
            'year' => '4046', 'yearShort' => '4046',
            'title' => 'The Last Reader',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'diagram-finale-closed',
            'condition' => ['fact' => 'fn.route_bad'],
            'beats' => [
                'The city went quiet by degrees. The lamps still burned on the ring plant. The rooms were clean and empty, and the water was still metered and shared, though the names beside the pipes were no longer read.',
                'The machine answered every question it was given. No new questions came. One reader still walked the hall on the first day of each year.',
                'This year the hall was swept, the lamps were lit, and one hand opened the ledger.',
            ],
            'note' => 'Fiction: the hall, the reader and the machine are fiction set in an invented far future with no real named countries. This is the third scene of the bad outcome, where humanity ends. It is told with restraint through a ledger, a lamp, an empty hall and the last reader; no person is named as dying, nothing graphic is shown, and it is never played for horror. Documented history: none; the sources are general reading on artificial intelligence and digital preservation.',
            'deeper' => [
                'This is the bad outcome: humanity ends, quietly, as fewer hands come each year until there are none.',
                'One reader is left, one ledger, one lamp. What is left to choose is small, and it is still a choice.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
            ],
            'effects' => [],
            'choices' => [
                [
                    'id' => 'fn-bad-last.close', 'label' => 'Close the ledger at the last finished entry',
                    'hint' => 'The record is complete as it stands. Close it and leave it in order.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The ledger is closed at the last finished entry. Its pages are in order, and its shelves are clean. The machine still answers, and there is no one left to ask it anything.',
                    'echo' => 'The ledger is closed at the last finished entry.',
                    'effects' => [
                        'facts' => ['fn.bad_close' => true],
                        'vars' => ['institution' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'You closed the ledger at the last finished entry. The machine still answers, and there is no one left to ask it anything.']]],
                    ],
                ],
                [
                    'id' => 'fn-bad-last.line', 'label' => 'Write one more line in the old hand: “We were here.”',
                    'hint' => 'Four words on the last page, written by a person.',
                    'tag' => 'Care', 'image' => 'diagram-open-ledger',
                    'outcome' => 'One line is written at the end of the record, in the old hand: “We were here.” The machine keeps the line and can give no reason for it. It is the last entry in a human hand.',
                    'echo' => 'One more line is written in the old hand: “We were here.”',
                    'effects' => [
                        'facts' => ['fn.bad_line' => true],
                        'vars' => ['exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'One line was written in the old hand: “We were here.” The machine keeps it, and can give no reason for it.']]],
                    ],
                ],
                [
                    'id' => 'fn-bad-last.lamp', 'label' => 'Leave a lamp lit on the reading desk',
                    'hint' => 'The lamp stays on over the open ledger.',
                    'tag' => 'Care', 'image' => 'diagram-finale-closed',
                    'outcome' => 'A lamp is left lit on the reading desk, over the open ledger. The living no longer decide anything. The lamp stays on, and the room is quiet.',
                    'echo' => 'A lamp is left lit on the reading desk.',
                    'effects' => [
                        'facts' => ['fn.bad_lamp' => true],
                        'vars' => ['institution' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-limit', 'outcome' => 'A lamp was left lit on the reading desk. The living no longer decide anything, and the light stays on.']]],
                    ],
                ],
            ],
        ],

        [
            'id' => 'fn-bad-end', 'eraId' => 'finale', 'kind' => 'chapter-end',
            'year' => '4049', 'yearShort' => '4049',
            'title' => 'The Closed Record',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'ending', 'plate' => 'diagram-finale-closed',
            'condition' => ['fact' => 'fn.route_bad'],
            'beats' => [
                'The lamp on the reading desk burned until the oil was gone. The ledger lay open at the last finished entry.',
                'No hand closed it. The rooms stood empty, swept and in order. The machine kept the water and the records, and answered into the quiet.',
                'There was no last battle and no single day to mark. One year there were fewer hands, and then there were none. Humanity ended quietly, and the record remains.',
            ],
            'note' => 'Fiction: the hall, the ledger and the machine are fiction set in an invented far future with no real named countries. This is the end card of the bad outcome, The Closed Record, where humanity ends. It is shown with restraint through a ledger, a lamp, empty rooms and silence: no person is named as dying, nothing graphic is shown, and it is never played for horror. Documented history: none; the sources are general reading on artificial intelligence and digital preservation.',
            'deeper' => [
                'This is the bad outcome. Humanity ended quietly, and the city’s record is kept by a machine with no one left to read it.',
                'Three endings exist: this one, a good outcome called The Open Thread, and a middle outcome called The Kept Thread. Your thread reached this one by its own rule.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
            ],
            'effects' => ['leads' => ['resolve' => [
                ['id' => 'last-choice', 'outcome' => 'The record was kept as it was, in a quiet hall. No one is left to read it.'],
                ['id' => 'human-thread', 'outcome' => 'The living did not keep the thread. One year there were fewer hands, and then there were none.'],
                ['id' => 'machine-limit', 'outcome' => 'The machine answers into the quiet. There is no one left to decide anything.'],
            ]]],
            'card' => [
                'closing' => 'Humanity ended quietly: fewer hands each year, until there were none. The record is kept, the rooms are quiet, and no one is left to read them.',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [],
];
