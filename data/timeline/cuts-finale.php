<?php
/**
 * WHAT IF? — short play text for the finale (the three saga endings).
 *
 * Same schema and rules as data/timeline/cuts.php. The original full beats stay
 * in archive_beats; notes, deeper notes and sources are untouched. The finale
 * is fiction in an invented far future and keeps its exact terms: record,
 * school, ledger, machine, keepers, open / kept / closed.
 *
 * Omitted 'result' means the UI falls back to the original echo. Every finale
 * echo is 18 words or fewer.
 */
declare(strict_types=1);

return [
    'scenes' => [
        /* ================= GOOD OUTCOME — The Open Thread ================= */
        'fn-good-morning' => [
            'caption' => 'Library of Congress reading room',
            'beats' => [
                ['t' => 'The reading ended at dawn; the lamps still burn beside two thousand years of record.'],
                ['t' => 'District readers fill the door, asking what the city will do with what it knows.'],
                ['t' => 'Three papers wait on the table for the open city’s first morning.'],
            ],
            'choices' => [
                'fn-good-morning.cabinet' => ['label' => 'Open the closed cabinet to every district'],
                'fn-good-morning.readers' => ['label' => 'Send each district a reader and ledger'],
                'fn-good-morning.bench' => ['label' => 'Seat district readers beside the keepers'],
            ],
        ],
        'fn-good-cost' => [
            'caption' => 'Diagram of the machine keeper',
            'beats' => [
                ['t' => 'The open record costs something: every draft, failed test and argument is read as it is made.'],
                ['t' => 'The keepers ask for a public wage and readers beside their drafts.'],
                ['t' => 'The clinic asks for time, and the city pays in hours and lost privacy.'],
            ],
            'choices' => [
                'fn-good-cost.wage' => ['label' => 'Pay the keepers and open every draft'],
                'fn-good-cost.bench' => ['label' => 'Let district readers see every draft'],
                'fn-good-cost.slow' => ['label' => 'Make every edit wait for a reading'],
            ],
        ],
        'fn-good-thread' => [
            'caption' => 'Renaissance ledger page, 1493–1507',
            'beats' => [
                ['t' => 'Thirteen years on, district readers sit beside the keepers, and the ledger is read as it is written.'],
                ['t' => 'The machine’s reasons are checked by people never keepers.'],
                ['t' => 'The school lost privacy, kept purpose; three plans face the next two thousand years.'],
            ],
            'choices' => [
                'fn-good-thread.districts' => ['label' => 'Give every district a reader and ledger'],
                'fn-good-thread.ship' => ['label' => 'Send ledger and readers’ bench by ship'],
                'fn-good-thread.open' => ['label' => 'Leave the last page open'],
            ],
        ],

        /* ================= MIDDLE OUTCOME — The Kept Thread ================= */
        'fn-mid-kept' => [
            'caption' => 'Compact library shelving, Leiden',
            'beats' => [
                ['t' => 'The reading ended at dawn; the school is open and the machine still answers.'],
                ['t' => 'Much was kept, but some doors stayed shut and some pipes stayed uncounted.'],
                ['t' => 'Three papers wait on the table, each about what to keep.'],
            ],
            'choices' => [
                'fn-mid-kept.ledger' => ['label' => 'Keep the ledger and read it yearly'],
                'fn-mid-kept.school' => ['label' => 'Keep the school open, charter on wall'],
                'fn-mid-kept.bench' => ['label' => 'Keep a readers’ bench in the school'],
            ],
        ],
        'fn-mid-lost' => [
            'caption' => 'Inside a waterworks riser pipe',
            'beats' => [
                ['t' => 'A middle thread is honest about its losses.'],
                ['t' => 'The school kept its record, but some streets never got water and some answers went unchecked.'],
                ['t' => 'On its day of account, the city opens the thin pages and asks what to do.'],
            ],
            'choices' => [
                'fn-mid-lost.name' => ['label' => 'Name what the city did not finish'],
                'fn-mid-lost.repair' => ['label' => 'Set a yearly day of repair'],
                'fn-mid-lost.watch' => ['label' => 'Check the machine’s answers in public'],
            ],
        ],
        'fn-mid-thread' => [
            'caption' => 'Diagram: copies for safe passage',
            'beats' => [
                ['t' => 'Twenty-four years on, the school stands and the machine still answers; the ledger is read each year.'],
                ['t' => 'The pages read are the pages that were written.'],
                ['t' => 'This middle thread carried much and left the rest; how will it cross the next two thousand years?'],
            ],
            'choices' => [
                'fn-mid-thread.keep' => ['label' => 'Keep school, city, machine and record'],
                'fn-mid-thread.share' => ['label' => 'Share what is safe; keep the rest'],
                'fn-mid-thread.open' => ['label' => 'Open the record a little wider yearly'],
            ],
        ],

        /* ================= BAD OUTCOME — The Closed Record ================= */
        'fn-bad-quiet' => [
            'caption' => 'Empty hall of an art school',
            'beats' => [
                ['t' => 'The reading ended at dawn; the keepers closed their books in the quiet hall.'],
                ['t' => 'Fewer came, though no one was turned away; the machine answered the water, rolls and record, and was right.'],
                ['t' => 'The hall stayed open, the desks empty, three notes on the keeper’s table.'],
            ],
            'choices' => [
                'fn-bad-quiet.desk' => ['label' => 'Keep the desk open one more year'],
                'fn-bad-quiet.readers' => ['label' => 'Let the machine answer; send readers home'],
                'fn-bad-quiet.keep' => ['label' => 'Close the hall to new readers'],
            ],
        ],
        'fn-bad-fewer' => [
            'caption' => 'Empty school room at Kopachi',
            'beats' => [
                ['t' => 'Each year fewer hands wrote in the ledger.'],
                ['t' => 'The machine wrote the water accounts and school rolls, and every entry was true.'],
                ['t' => 'One class still met, one keeper still walked, and the lamps were turned down row by row.'],
            ],
            'choices' => [
                'fn-bad-fewer.teacher' => ['label' => 'Teach one more class, though fewer come'],
                'fn-bad-fewer.machine' => ['label' => 'Let the machine write the day’s entry'],
                'fn-bad-fewer.leave' => ['label' => 'Leave the year’s last page empty'],
            ],
        ],
        'fn-bad-last' => [
            'caption' => 'Diagram of the closed record',
            'beats' => [
                ['t' => 'The city went quiet by degrees; lamps burned on the ring plant, and the rooms stood clean and empty.'],
                ['t' => 'The machine answered every question, but no new questions came.'],
                ['t' => 'This year one reader walked the hall and opened the ledger.'],
            ],
            'choices' => [
                'fn-bad-last.close' => ['label' => 'Close the ledger at the last entry'],
                'fn-bad-last.line' => ['label' => 'Write one more line in the old hand'],
                'fn-bad-last.lamp' => ['label' => 'Leave a lamp lit on the desk'],
            ],
        ],
    ],
];
