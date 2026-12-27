<?php
/**
 * WHAT IF? — short play text for Era VI: The Distant Future.
 *
 * Same schema as data/timeline/cuts.php. The full original beats stay in
 * archive_beats; notes, deeper notes and sources are untouched. Choice keys
 * are the real timeline choice ids. Results are omitted because every
 * existing echo is already 18 words or fewer.
 */
declare(strict_types=1);

return [
    'scenes' => [
        'e6-keeper' => [
            'caption' => 'Diagram of the machine keeper',
            'beats' => [
                ['t' => 'The city’s machine answers for its water, buses and school rolls.'],
                ['t' => 'A student asks who answers for what it keeps.'],
                ['t' => 'Three plans: a sworn public roll of keepers, a city office with a court, or open answers.'],
            ],
            'choices' => [
                'e6-keeper.school' => ['label' => 'Public oath and roll of keepers'],
                'e6-keeper.office' => ['label' => 'City office of keepers and a court'],
                'e6-keeper.open' => ['label' => 'Open machine answers to anyone'],
            ],
        ],
        'e6-open' => [
            'caption' => 'Diagram of the open ledger',
            'beats' => [
                ['t' => 'The school’s ledger lives on every phone; true and false pages look alike.'],
                ['t' => 'Three plans: volunteer witnesses, sealed keys held by school and city, or a public chain of changes.'],
                ['t' => 'The century’s first copy waits for a signature.'],
            ],
            'choices' => [
                'e6-open.witness' => ['label' => 'Volunteer witnesses check the ledger yearly'],
                'e6-open.stamp' => ['label' => 'School and city seal every entry'],
                'e6-open.copy' => ['label' => 'Public chain logs every ledger change'],
            ],
        ],
        'e6-light' => [
            'caption' => 'The WEST fusion experiment hall',
            'beats' => [
                ['t' => 'A ring of magnets on the shore powers the whole city.'],
                ['t' => 'City, district coops and school each offer to run the plant.'],
                ['t' => 'Its first full year begins at the next turn.'],
            ],
            'choices' => [
                'e6-light.plant' => ['label' => 'City plant with one flat charge'],
                'e6-light.coop' => ['label' => 'District coops share plant and surplus'],
                'e6-light.school' => ['label' => 'School runs the plant, open accounts'],
            ],
        ],
        'e6-power' => [
            'caption' => 'Solar panels beside a hydroelectric plant',
            'beats' => [
                ['t' => 'The plant makes more power than the city uses.'],
                ['t' => 'Coast districts want a shore line, households a free share, engineers open accounts.'],
                ['t' => 'The ring turns again in an hour.'],
            ],
            'choices' => [
                'e6-power.coast' => ['label' => 'Send extra power to the coast'],
                'e6-power.free' => ['label' => 'Free first power share per household'],
                'e6-power.ledger' => ['label' => 'Put every district’s share on ledger'],
            ],
        ],
        'e6-cure' => [
            'caption' => 'Diagram of the open ledger',
            'beats' => [
                ['t' => 'After sixty years, the school’s lab writes down a cure for nerve illness.'],
                ['t' => 'It can be shared with every clinic, kept and taught free, or traded for a second lab.'],
                ['t' => 'The first clinic waits outside.'],
            ],
            'choices' => [
                'e6-cure.open' => ['label' => 'Open the cure to every clinic'],
                'e6-cure.lab' => ['label' => 'Keep cure, teach students free'],
                'e6-cure.market' => ['label' => 'Trade cure for a second laboratory'],
            ],
        ],
        'e6-mind' => [
            'caption' => 'Server racks in a data centre',
            'beats' => [
                ['t' => 'The thinking machine writes reasons longer than any person can check.'],
                ['t' => 'Offices ask it before deciding; teachers ask who will check it.'],
                ['t' => 'A charter, machine readers, or an open log of answers await.'],
            ],
            'choices' => [
                'e6-mind.charter' => ['label' => 'Written charter limiting machine decisions'],
                'e6-mind.logs' => ['label' => 'Print every machine answer on ledger'],
                'e6-mind.readers' => ['label' => 'School of readers to check reasons'],
            ],
        ],
        'e6-mindkeep' => [
            'caption' => 'Diagram of the open ledger',
            'beats' => [
                ['t' => 'The machine sorted school applicants; nobody can explain its answer.'],
                ['t' => 'Options: a public bench may overrule it, school rules reviewed every ten years, or every answer and overruling on the open ledger.'],
                ['t' => 'Parents wait in the hall.'],
            ],
            'choices' => [
                'e6-mindkeep.bench' => ['label' => 'Public bench may overrule the machine'],
                'e6-mindkeep.school' => ['label' => 'School reviews charter rules every decade'],
                'e6-mindkeep.open' => ['label' => 'Print answers and overrulings on ledger'],
            ],
        ],
        'e6-drought' => [
            'caption' => 'Seed boxes in the Svalbard vault',
            'beats' => [
                ['t' => 'For nine years rain has failed; the river is low and cisterns hold weeks of water.'],
                ['t' => 'The city can make water a commons, build school-lab desalination works, or move new streets inland.'],
                ['t' => 'The cistern gauge falls daily.'],
            ],
            'choices' => [
                'e6-drought.commons' => ['label' => 'Free water share for every household'],
                'e6-drought.move' => ['label' => 'Move new streets inland to river'],
                'e6-drought.desalt' => ['label' => 'School labs build shore desalination works'],
            ],
        ],
        'e6-watershare' => [
            'caption' => 'Leavitt pumping engine at Chestnut Hill',
            'beats' => [
                ['t' => 'The rains have returned, and every cistern displays the dry-year ledger.'],
                ['t' => 'Households want their free share first, farms want measured shares, engineers want every pipe’s flow public.'],
                ['t' => 'The new main’s floodgate waits.'],
            ],
            'choices' => [
                'e6-watershare.household' => ['label' => 'Free daily household share comes first'],
                'e6-watershare.farm' => ['label' => 'Fix farm shares by school measures'],
                'e6-watershare.public' => ['label' => 'Publish every pipe’s flow daily'],
            ],
        ],
        'e6-charter' => [
            'caption' => 'Diagram of the list of names',
            'beats' => [
                ['t' => 'For four hundred years the city’s right to learn has sat in a glass case, read aloud yearly.'],
                ['t' => 'Districts may write a new charter, keep the old one, or write each promise on the open ledger with a number.'],
                ['t' => 'The case now lies open.'],
            ],
            'choices' => [
                'e6-charter.rewrite' => ['label' => 'District assembly writes a new charter'],
                'e6-charter.keep' => ['label' => 'Keep old charter, read it yearly'],
                'e6-charter.code' => ['label' => 'Charter promises as numbered ledger lines'],
            ],
        ],
        'e6-stars' => [
            'caption' => 'The Effelsberg 100-metre radio telescope',
            'beats' => [
                ['t' => 'A ship leaves this year with three hundred settlers and parts for three domes.'],
                ['t' => 'They ask for a school college and ledger copy, a signed compact of every district, or places drawn by lot.'],
                ['t' => 'The ship waits on its cradle.'],
            ],
            'choices' => [
                'e6-stars.college' => ['label' => 'Send a school college and ledger'],
                'e6-stars.compact' => ['label' => 'Send a compact signed by districts'],
                'e6-stars.lottery' => ['label' => 'Open places, drawn by lot'],
            ],
        ],
        'e6-starlaw' => [
            'caption' => 'Diagram of the first settlement',
            'beats' => [
                ['t' => 'Fifty years on, the settlement has three domes, a school and a long night.'],
                ['t' => 'Settlers ask who writes their law: their school, their own open assembly, or the settlement after a century of city rule.'],
                ['t' => 'The reply sails on the next ship.'],
            ],
            'choices' => [
                'e6-starlaw.school' => ['label' => 'Settlement school keeps record and law'],
                'e6-starlaw.open' => ['label' => 'Settlers read record, speak freely'],
                'e6-starlaw.home' => ['label' => 'Settlement writes law after a century'],
            ],
        ],
        'e6-memory' => [
            'caption' => 'Book stacks in a public library',
            'beats' => [
                ['t' => 'The record now runs a thousand years, moved forward by each generation; the machine has outlived everyone in the city.'],
                ['t' => 'Three plans: renew the keeper’s oath in the charter, a public trust to inspect the machine, or open every record on the ledger.'],
                ['t' => 'The archive lamps are lit.'],
            ],
            'choices' => [
                'e6-memory.oath' => ['label' => 'Renew the keeper’s oath each generation'],
                'e6-memory.open' => ['label' => 'Open every record on the ledger'],
                'e6-memory.trust' => ['label' => 'Public trust inspects the machine’s memory'],
            ],
        ],
        'e6-readers' => [
            'caption' => 'Diagram of the machine keeper',
            'beats' => [
                ['t' => 'The archive has stood a thousand years, and fifty generations of keepers have sworn the oath.'],
                ['t' => 'Who may inspect the machine’s memory: readers chosen by lot, readers trained by the school, or anyone who asks?'],
                ['t' => 'A new page waits on the roll.'],
            ],
            'choices' => [
                'e6-readers.public' => ['label' => 'Readers chosen by lot, every district'],
                'e6-readers.school' => ['label' => 'School trains readers under the oath'],
                'e6-readers.everyone' => ['label' => 'No bench; anyone may ask to inspect'],
            ],
        ],
        'e6-trustees' => [
            'caption' => 'Diagram of the open ledger',
            'beats' => [
                ['t' => 'The trust has inspected the machine’s memory for sixty years; the city must now choose its members.'],
                ['t' => 'Trustees may be drawn by lot from every district, trained by school and keepers, or named by council and confirmed publicly.'],
                ['t' => 'The table is set for the next bench.'],
            ],
            'choices' => [
                'e6-trustees.public' => ['label' => 'Trustees chosen by lot, every district'],
                'e6-trustees.school' => ['label' => 'School and keepers train the trustees'],
                'e6-trustees.city' => ['label' => 'Council names trustees, confirmed publicly'],
            ],
        ],
        'e6-openhall' => [
            'caption' => 'Diagram of the long memory',
            'beats' => [
                ['t' => 'The open archive draws a thousand people a week, and the hall needs a shape.'],
                ['t' => 'Plans: readers chosen by lot to answer questions, a school help desk, or no bench with anyone free to read and ask.'],
                ['t' => 'A harbour class waits at the door.'],
            ],
            'choices' => [
                'e6-openhall.lot' => ['label' => 'Readers chosen by lot answer questions'],
                'e6-openhall.school' => ['label' => 'School keeps a desk for readers'],
                'e6-openhall.none' => ['label' => 'No bench, open reading and questions'],
            ],
        ],
        'e6-edit' => [
            'caption' => 'Benchtop DNA sequencers in a laboratory',
            'beats' => [
                ['t' => 'City clinics can now edit inherited human code; the book of edits has ten thousand pages.'],
                ['t' => 'Options: free clinic edits logged on the ledger, school review of each edit, or disease-only edits tested for one generation.'],
                ['t' => 'A family waits with a question.'],
            ],
            'choices' => [
                'e6-edit.clinic' => ['label' => 'Free clinic edits, all on ledger'],
                'e6-edit.school' => ['label' => 'School keeps the book, reviews edits'],
                'e6-edit.slow' => ['label' => 'Disease-only edits, tested one generation'],
            ],
        ],
        'e6-threshold' => [
            'caption' => 'Diagram of the open network',
            'beats' => [
                ['t' => 'Two thousand years after the school opened, its ledger fills a wall of screens.'],
                ['t' => 'Keepers, teachers and districts meet to read the whole record.'],
                ['t' => 'Plans: read it aloud district by district, vote on the school’s future, or stay open through the last night.'],
            ],
            'choices' => [
                'e6-threshold.reading' => ['label' => 'Read ledger aloud, district by district'],
                'e6-threshold.vote' => ['label' => 'Vote on the school’s future'],
                'e6-threshold.school' => ['label' => 'Keep the school open all night'],
            ],
        ],
        'e6-ledger' => [
            'caption' => 'Diagram of the long memory',
            'beats' => [
                ['t' => 'Two thousand years since the engine pulled wagons from the quay; four thousand since the school was a hall of scrolls.'],
                ['t' => 'Clay, papyrus, paper, print, wire, screen and the long memory of a machine kept the record.'],
                ['t' => 'The last page is open; the story faces its last choice.'],
            ],
            'choices' => [],
        ],
    ],
];
