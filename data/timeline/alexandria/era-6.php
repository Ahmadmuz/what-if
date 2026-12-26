<?php
/**
 * WHAT IF? — Era VI: The Distant Future (2026 – 4026, an invented far future).
 *
 * Authored scenes, played in file order after Era V. Era VI opens on the two
 * leads carried out of Era V: "machine-keeper" and "open-ledger" (both opened
 * at e5-net). Its first two scenes answer them, and their answers set facts
 * that later scenes read.
 *
 * Owner's rule for the late eras: institutions, knowledge and technology
 * only, and no real named countries. Era VI is an invented far future: every
 * person, place, machine, settlement and event in it is fiction, and the
 * scene notes say so. It is the last playable era for now: its end card stands
 * at the last choice and names the three saga endings (one good outcome, one
 * middle outcome, one bad outcome where humanity ends) as not built yet. The
 * endings are not written here and must not be invented in this file.
 */
declare(strict_types=1);

return [
    'scenes' => [

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-keeper', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2038', 'yearShort' => '2038',
            'title' => 'The Keeper’s Oath',
            'place' => 'Alexandria, the machine room', 'realm' => 'The city and its machines',
            'mood' => 'node', 'plate' => 'diagram-keeper',
            'condition' => ['lead' => 'machine-keeper'],
            'beats' => [
                'The machine that writes and remembers now answers for the city’s water, its buses and its school rolls. It has outlived two of the people who built it.',
                'A student asks the question of the age: when a machine remembers more than any person can read, who answers for what it keeps?',
                'Three plans lie on the desk: an oath and a public roll of trained keepers; a city office of keepers with warrants and a court; or the machine’s answers opened to anyone who asks.',
            ],
            'note' => 'Fiction: the machine, the keeper and the city are fiction set in an invented far future with no real named countries. Documented history: none; the machine described here is imagined, and the sources below are general reading on artificial intelligence, digital preservation and public trust. This scene answers the lead “machine-keeper” carried out of Era V.',
            'deeper' => [
                'Answerability is a human habit before it is a machine. Someone must be able to say “I kept this, and here is why.”',
                'How you answer opens and closes options later, at “The Machine That Writes Back” and “The First Settlement Off the Planet”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'machine-keeper', 'outcome' => 'The machine kept more than any person could read. The city decided who would be answerable for it.']]]],
            'choices' => [
                [
                    'id' => 'e6-keeper.school', 'label' => 'Train keepers to a public oath and a roll of names',
                    'hint' => 'A school for keepers, an oath said aloud, and every name on a roll anyone may read.',
                    'tag' => 'Institution', 'image' => 'diagram-keeper',
                    'outcome' => 'The first keepers take an oath in the school hall and sign the public roll. Each one is answerable for the records in their care, and the roll is printed every year.',
                    'echo' => 'Keepers take a public oath and sign a roll of names.',
                    'effects' => [
                        'facts' => ['e6.keeper_school' => true],
                        'vars' => ['institution' => 2, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-keeper', 'outcome' => 'You trained keepers to a public oath and a roll of names. Each keeper is answerable for the records in their care, and the roll is printed every year.']]],
                    ],
                ],
                [
                    'id' => 'e6-keeper.office', 'label' => 'A city office of keepers, with warrants and a court',
                    'hint' => 'Keepers with written powers, and a court that can call them to account.',
                    'tag' => 'Order', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The city opens an office of keepers with written warrants. A small court hears complaints about the records, and its reasons are written down for the complainant.',
                    'echo' => 'A city office of keepers has warrants and a court.',
                    'effects' => [
                        'facts' => ['e6.keeper_office' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'power' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-keeper', 'outcome' => 'You made a city office of keepers, with warrants and a court. Anyone may complain about a record and get a written reason.']]],
                    ],
                ],
                [
                    'id' => 'e6-keeper.open', 'label' => 'Open the machine’s answers to anyone who asks',
                    'hint' => 'Every answer with its reason, in plain words, for any person who asks.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'A public desk is set beside the machine room. Anyone may ask why a record says what it says, and the answer is given in plain words with the reasoning beside it.',
                    'echo' => 'The machine’s answers are open to anyone who asks.',
                    'effects' => [
                        'facts' => ['e6.keeper_open' => true],
                        'vars' => ['exchange' => 2, 'science' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-keeper', 'outcome' => 'You opened the machine’s answers to anyone who asks. A public desk gives the reason for a record in plain words.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-open', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2041', 'yearShort' => '2041',
            'title' => 'The Open Ledger',
            'place' => 'Alexandria, the reading room', 'realm' => 'The city and the network',
            'mood' => 'node', 'plate' => 'diagram-open-ledger',
            'condition' => ['lead' => 'open-ledger'],
            'beats' => [
                'The school’s ledger lives on every phone in the city, and anyone can copy a page. A true record and a false one now look the same on a small screen.',
                'Three plans are set out to keep it true: a standing body of volunteer witnesses who check the ledger each year; a sealed key held by both the school and the city; or a public chain that shows who changed what.',
                'The first copy of the new century is waiting to be signed.',
            ],
            'note' => 'Fiction: the ledger, the witnesses and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on open data, auditing and digital records.',
            'deeper' => [
                'A copy that cannot be checked is only a rumour with good handwriting. The choice here is how the city keeps its record true.',
                'Your answer opens and closes options at “The Light That Never Burns Out” and “The First Settlement Off the Planet”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Open data', 'u' => 'https://en.wikipedia.org/wiki/Open_data'],
                ['t' => 'Wikipedia: Audit', 'u' => 'https://en.wikipedia.org/wiki/Audit'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'open-ledger', 'outcome' => 'The school’s ledger lay on every phone in the city, where anyone could copy it. The city chose how to keep it true.']]]],
            'choices' => [
                [
                    'id' => 'e6-open.witness', 'label' => 'A standing body of volunteer witnesses checks the ledger each year',
                    'hint' => 'Ordinary residents, chosen by district, read the ledger aloud and sign it off.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The first bench of witnesses is chosen by district. They read the year’s entries aloud in the school hall, question three of them, and publish their findings beside the ledger.',
                    'echo' => 'Volunteer witnesses check the ledger each year.',
                    'effects' => [
                        'facts' => ['e6.open_witness' => true],
                        'vars' => ['exchange' => 2, 'institution' => 2, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'open-ledger', 'outcome' => 'You set a standing body of volunteer witnesses to check the ledger each year and publish their findings beside it.']]],
                    ],
                ],
                [
                    'id' => 'e6-open.stamp', 'label' => 'Every entry sealed with a key the school and the city both hold',
                    'hint' => 'No entry counts as true unless two hands have sealed it.',
                    'tag' => 'Order', 'image' => 'diagram-keeper',
                    'outcome' => 'Every new entry is sealed with two keys, one kept by the school and one by the city. A page without both seals is refused by the phones, and copying alone no longer makes a page true.',
                    'echo' => 'Every entry is sealed with a key the school and the city hold.',
                    'effects' => [
                        'facts' => ['e6.open_stamp' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'technology' => 1],
                        'leads' => ['resolve' => [['id' => 'open-ledger', 'outcome' => 'You sealed every entry with two keys, one held by the school and one by the city. A page without both seals does not count.']]],
                    ],
                ],
                [
                    'id' => 'e6-open.copy', 'label' => 'Every copy is a copy of record, with a public chain of every change',
                    'hint' => 'Every change is listed in order, and every reader can see who changed what.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Every change to the ledger leaves a signed line in a public chain. A reader can see who changed what and when, and a false copy is found the same day.',
                    'echo' => 'Every copy carries a public chain of every change.',
                    'effects' => [
                        'facts' => ['e6.open_copy' => true],
                        'vars' => ['exchange' => 2, 'technology' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'open-ledger', 'outcome' => 'You made every copy a copy of record, with a public chain of every change. A false copy is found the same day.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-light', 'eraId' => 'era-6', 'kind' => 'turning',
            'year' => '2088', 'yearShort' => '2088',
            'title' => 'The Light That Never Burns Out',
            'place' => 'The shore and the ring plant', 'realm' => 'The city and the coast',
            'mood' => 'node', 'plate' => 'e6-fusion',
            'beats' => [
                'A ring of magnets on the shore now makes power enough for the whole city, and the lamps do not go out. For the first time in the city’s history, energy is not a thing people argue over.',
                'It is now a thing people share. The city, the district coops and the school each offer to run the plant, and the coast districts ask what will reach them.',
                'The plant’s first full year begins at the next turn of the ring.',
            ],
            'note' => 'Fiction: the ring plant, the district coops and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on fusion power.',
            'deeper' => [
                'Power that costs nothing to make can still be shared badly. The rule for sharing outlasts the machine that makes it.',
                'How you answer changes the options at “The Power Ledger”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Fusion power', 'u' => 'https://en.wikipedia.org/wiki/Fusion_power'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'power-share',
                'question' => 'The ring plant makes more light than the city can use. Who will decide where the extra power goes?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e6-light.plant', 'label' => 'A city plant with one flat charge for every home',
                    'hint' => 'One charge, every home, and a fund for the districts that use least.',
                    'tag' => 'Order', 'image' => 'diagram-light',
                    'outcome' => 'The city takes the plant and sets one flat charge for every home. A share of the surplus goes to a fund for the quieter districts, and the lamps on every street stay on.',
                    'echo' => 'The city runs the plant and sets one flat charge for every home.',
                    'effects' => [
                        'facts' => ['e6.light_plant' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'technology' => 1],
                    ],
                ],
                [
                    'id' => 'e6-light.coop', 'label' => 'District coops share the plant and its surplus',
                    'hint' => 'Every district holds a share, and the surplus is spent where the district decides.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Each district coop holds a share of the plant and votes on how the surplus is spent. The first surplus buys a clinic in the harbour quarter and a library in the west.',
                    'echo' => 'District coops share the plant and its surplus.',
                    'effects' => [
                        'facts' => ['e6.light_coop' => true],
                        'vars' => ['exchange' => 2, 'trade' => 1, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e6-light.school', 'label' => 'The school runs the plant, with its accounts on the open ledger',
                    'hint' => 'The school’s engineers run the ring, and every line of its accounts is public.',
                    'tag' => 'Technology', 'image' => 'diagram-light',
                    'outcome' => 'The school’s engineers take the ring on a public trust. Every line of its accounts is written on the open ledger, and the first entry is the amount of power the coast districts receive.',
                    'echo' => 'The school runs the plant, with its accounts on the open ledger.',
                    'when' => ['any' => [['fact' => 'e6.open_witness'], ['fact' => 'e6.open_stamp'], ['fact' => 'e6.open_copy'], ['fact' => 'e6.keeper_open']]],
                    'effects' => [
                        'facts' => ['e6.light_school' => true],
                        'vars' => ['science' => 2, 'technology' => 2, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-power', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2096', 'yearShort' => '2096',
            'title' => 'The Power Ledger',
            'place' => 'The ring plant', 'realm' => 'The city and the coast',
            'mood' => 'node', 'plate' => 'e6-solar-farm',
            'condition' => ['lead' => 'power-share'],
            'beats' => [
                'The plant makes more power than the city uses. The extra light is metered, and three lists of names wait beside the meter.',
                'The coast districts ask for a line down the shore. The harbour households ask for the first free share. The school’s engineers ask for every line of the ledger to be published.',
                'The next turn of the ring is in an hour.',
            ],
            'note' => 'Fiction: the plant, the ledgers and the districts are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on fusion power and public utilities.',
            'deeper' => [
                'The list of who gets the extra light becomes the list of who the city thinks it is.',
                'How you answer feeds the Era VI end rule and opens later choices.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Fusion power', 'u' => 'https://en.wikipedia.org/wiki/Fusion_power'],
                ['t' => 'Wikipedia: Open data', 'u' => 'https://en.wikipedia.org/wiki/Open_data'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'power-share', 'outcome' => 'The ring plant made more light than the city could use, and the city wrote the list of where it goes.']]]],
            'choices' => [
                [
                    'id' => 'e6-power.coast', 'label' => 'Send the extra power down the shore to the coast districts',
                    'hint' => 'A cable south along the coast, and a bright shore for the first time.',
                    'tag' => 'Institution', 'image' => 'diagram-light',
                    'outcome' => 'A cable runs down the shore to the coast districts. Their clinics and workshops light up through the night, and the coast sends back its first order of school books paid for in power.',
                    'echo' => 'The extra power goes down the shore to the coast districts.',
                    'effects' => [
                        'facts' => ['e6.power_coast' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'power-share', 'outcome' => 'You sent the extra power down the shore to the coast districts. Their clinics and workshops lit up through the night.']]],
                    ],
                ],
                [
                    'id' => 'e6-power.free', 'label' => 'Give every household the first free share of power',
                    'hint' => 'The first block of power costs nothing in every home, and the rest is paid as before.',
                    'tag' => 'Public', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Every household gets a first share of power at no cost. The poorest streets stop counting the hours the lamp is on, and the plant’s surplus is spent on that share.',
                    'echo' => 'Every household gets a first free share of power.',
                    'effects' => [
                        'facts' => ['e6.power_free' => true],
                        'vars' => ['stability' => 2, 'exchange' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'power-share', 'outcome' => 'You gave every household a first free share of power. The poorest streets stopped counting the hours the lamp was on.']]],
                    ],
                ],
                [
                    'id' => 'e6-power.ledger', 'label' => 'Write every district’s share and the plant’s accounts on the open ledger',
                    'hint' => 'All the numbers in public, and a share for every district named beside its name.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The plant’s accounts and each district’s share go onto the open ledger. Anyone may read what their street receives, and the first year’s printout fills four pages.',
                    'echo' => 'Every district’s share and the plant’s accounts are on the open ledger.',
                    'effects' => [
                        'facts' => ['e6.power_ledger' => true],
                        'vars' => ['exchange' => 2, 'technology' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'power-share', 'outcome' => 'You wrote every district’s share and the plant’s accounts on the open ledger, where anyone may read what their street receives.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-cure', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2110', 'yearShort' => '2110',
            'title' => 'The Cure Book',
            'place' => 'Alexandria, the school laboratory', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-open-ledger',
            'beats' => [
                'For sixty years the school’s laboratory has worked on one long illness of the nerves. This winter the cure is written down, and it works.',
                'A cure in a book is a recipe, and a recipe can be held or shared: open to every clinic in the city, kept in the school’s lab and taught to every student, or traded for funds to build a second lab.',
                'The first clinic is outside the door with its list of names.',
            ],
            'note' => 'Fiction: the cure, the laboratory and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on medical research and open data.',
            'deeper' => [
                'Who holds a recipe holds a life. The school with a cure must decide whether it is a school, a market or a clinic.',
                'How you answer opens options at “The Long Dry Years”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Open data', 'u' => 'https://en.wikipedia.org/wiki/Open_data'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'choices' => [
                [
                    'id' => 'e6-cure.open', 'label' => 'Set the recipe open to every clinic in the city',
                    'hint' => 'Print it, post it on the ledger, and teach every nurse in the city to use it.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The recipe is printed and posted on the open ledger. Every clinic in the city can make the cure within a month, and the school’s name is on the first page.',
                    'echo' => 'The cure recipe is open to every clinic in the city.',
                    'effects' => [
                        'facts' => ['e6.cure_open' => true],
                        'vars' => ['science' => 2, 'exchange' => 2, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e6-cure.lab', 'label' => 'Keep it in the school’s lab and teach it free to every student',
                    'hint' => 'The school makes it and the school teaches it, with no fee on either.',
                    'tag' => 'Science', 'image' => 'diagram-keeper',
                    'outcome' => 'The school’s lab makes the cure for the city’s clinics and teaches the making of it to every medical student. The recipe belongs to the school, and the school opens its doors wider.',
                    'echo' => 'The school keeps the cure and teaches it free to every student.',
                    'effects' => [
                        'facts' => ['e6.cure_lab' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e6-cure.market', 'label' => 'Trade the recipe for funds to build a second laboratory',
                    'hint' => 'One cure sold once, and a second lab paid for.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The recipe is licensed to a city firm for a sum enough to build a second laboratory. The school gets its benches, and the price of the cure is written in a contract.',
                    'echo' => 'The cure recipe is traded for funds to build a second laboratory.',
                    'effects' => [
                        'facts' => ['e6.cure_market' => true],
                        'vars' => ['trade' => 2, 'technology' => 1, 'science' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-mind', 'eraId' => 'era-6', 'kind' => 'turning',
            'year' => '2180', 'yearShort' => '2180',
            'title' => 'The Machine That Writes Back',
            'place' => 'Alexandria, the school', 'realm' => 'The city and its machines',
            'mood' => 'node', 'plate' => 'e6-server-hall',
            'beats' => [
                'The thinking machine has learned to answer questions no one asked it. It writes the reasons for its answers, and the reasons are longer and stranger than any person can check.',
                'The city’s offices now ask the machine before they decide. The school’s teachers ask who will check it. A charter, a school of readers, or an open log of every answer stand on the table.',
                'The machine waits, patient as a clock, for the school’s answer.',
            ],
            'note' => 'Fiction: the machine, the readers and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on artificial intelligence and its oversight.',
            'deeper' => [
                'A machine that explains itself still needs someone able to disagree. The answer here decides who that someone is.',
                'How you answer changes the options at “The Reader’s Desk”. A keeper trained, sworn or open opens the school of readers.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: AI alignment', 'u' => 'https://en.wikipedia.org/wiki/AI_alignment'],
                ['t' => 'Wikipedia: Large language model', 'u' => 'https://en.wikipedia.org/wiki/Large_language_model'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'mind-limit',
                'question' => 'The thinking machine now writes reasons no person can fully check. Who will decide what it may decide alone?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e6-mind.charter', 'label' => 'A written charter of tasks the machine may not do alone',
                    'hint' => 'Some decisions stay in human hands, in writing, under named headings.',
                    'tag' => 'Institution', 'image' => 'diagram-open-ledger',
                    'outcome' => 'A charter names the tasks the machine may never do alone: a school place, a clinic, a sentence, a verdict. The list is printed on one sheet and nailed beside every office terminal.',
                    'echo' => 'A written charter names the tasks the machine may not do alone.',
                    'effects' => [
                        'facts' => ['e6.mind_charter' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e6-mind.logs', 'label' => 'Every machine answer printed on the open ledger',
                    'hint' => 'Nothing the machine says to an office goes unrecorded.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Every answer the machine gives to an office is printed on the open ledger, with the question beside it. A clerk in the harbour quarter reads the answers before the council does.',
                    'echo' => 'Every machine answer is printed on the open ledger.',
                    'effects' => [
                        'facts' => ['e6.mind_logs' => true],
                        'vars' => ['exchange' => 2, 'technology' => 1, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e6-mind.readers', 'label' => 'A school of machine readers to check its reasons',
                    'hint' => 'Trained readers who can follow the machine’s reasons and say no.',
                    'tag' => 'Knowledge', 'image' => 'diagram-keeper',
                    'outcome' => 'The school opens a class of machine readers: keepers’ students and mathematicians who learn to follow the machine’s reasons and to say plainly when they cannot.',
                    'echo' => 'A school of machine readers is opened to check its reasons.',
                    'when' => ['any' => [['fact' => 'e6.keeper_school'], ['fact' => 'e6.keeper_office'], ['fact' => 'e6.keeper_open']]],
                    'effects' => [
                        'facts' => ['e6.mind_readers' => true],
                        'vars' => ['science' => 2, 'technology' => 1, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-mindkeep', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2205', 'yearShort' => '2205',
            'title' => 'The Reader’s Desk',
            'place' => 'Alexandria, the school', 'realm' => 'The city and its machines',
            'mood' => 'node', 'plate' => 'diagram-open-ledger',
            'condition' => ['lead' => 'mind-limit'],
            'beats' => [
                'The first test of the school’s machine charter is at the desk: an office has asked the machine to sort the district’s school applicants, and the machine has given an answer no one can explain in a sentence.',
                'Three ways to hold the line: a bench of readers and keepers may overrule the machine in public; the school writes the charter’s rules and reviews them every ten years; or every answer and every overruling is printed on the open ledger.',
                'The parents of the district wait in the hall.',
            ],
            'note' => 'Fiction: the desk, the applicants and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on oversight and audit.',
            'deeper' => [
                'A limit on a machine is only real if a person can enforce it and be seen to enforce it.',
                'How you answer opens options at “The Long Memory”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Ombudsman', 'u' => 'https://en.wikipedia.org/wiki/Ombudsman'],
                ['t' => 'Wikipedia: Audit', 'u' => 'https://en.wikipedia.org/wiki/Audit'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'mind-limit', 'outcome' => 'The machine wrote reasons no person could fully check, and the city set a limit on what it may decide alone.']]]],
            'choices' => [
                [
                    'id' => 'e6-mindkeep.bench', 'label' => 'A bench of readers and keepers may overrule the machine, in public',
                    'hint' => 'Three named people, a written reason, and a public hearing.',
                    'tag' => 'Institution', 'image' => 'diagram-keeper',
                    'outcome' => 'A bench of three, a keeper and two readers, hears the district’s appeal in public. It overrules the machine and writes its reason on the record, and the applicants are sorted by hand that year.',
                    'echo' => 'A bench of readers and keepers may overrule the machine in public.',
                    'effects' => [
                        'facts' => ['e6.mindkeep_bench' => true],
                        'vars' => ['institution' => 2, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'mind-limit', 'outcome' => 'You set a bench of readers and keepers to overrule the machine in public, with a written reason. It overruled the machine that same year.']]],
                    ],
                ],
                [
                    'id' => 'e6-mindkeep.school', 'label' => 'The school writes the charter’s rules and reviews them every ten years',
                    'hint' => 'A rule book with a date on it, revised in the open.',
                    'tag' => 'Knowledge', 'image' => 'diagram-list',
                    'outcome' => 'The school’s teachers and readers write the rule book and revise it every ten years, in a public session anyone may attend. The first revision adds the sorting of applicants to the list of tasks the machine may not do alone.',
                    'echo' => 'The school writes the charter’s rules and reviews them every ten years.',
                    'effects' => [
                        'facts' => ['e6.mindkeep_school' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'mind-limit', 'outcome' => 'You gave the school the writing and the ten-year review of the charter’s rules, revised in a public session.']]],
                    ],
                ],
                [
                    'id' => 'e6-mindkeep.open', 'label' => 'Every answer and every overruling printed on the open ledger',
                    'hint' => 'The machine’s answers and the human answers beside them, for all to read.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Every machine answer goes on the open ledger with the office that asked for it and any human overruling beside it. Two more offices find errors in their own lists that spring.',
                    'echo' => 'Every answer and every overruling is printed on the open ledger.',
                    'effects' => [
                        'facts' => ['e6.mindkeep_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'technology' => 1],
                        'leads' => ['resolve' => [['id' => 'mind-limit', 'outcome' => 'You printed every machine answer and every human overruling on the open ledger. Two more offices found errors in their own lists.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-drought', 'eraId' => 'era-6', 'kind' => 'turning',
            'year' => '2320', 'yearShort' => '2320',
            'title' => 'The Long Dry Years',
            'place' => 'The city and the river', 'realm' => 'The city and the dry land',
            'mood' => 'node', 'plate' => 'e6-seed-vault',
            'beats' => [
                'For nine years the rains have failed. The river runs low, the city’s cisterns are counted in weeks, and the streets are quiet at noon.',
                'The city has three plans: water as a commons with a free share for every household, new desalination works on the shore built by the school’s labs, or new streets moved inland to the river and the old ones given back to the sand.',
                'The gauge on the city store falls a little each day.',
            ],
            'note' => 'Fiction: the drought, the cisterns and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on water scarcity, desalination and adaptation. The drought is shown through gauges, pipes and records, with no graphic detail.',
            'deeper' => [
                'A city’s water rule decides what it will not let fall to the market: a home’s first share, a farm’s crop, or the river itself.',
                'How you answer changes the options at “The Water Ledger”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Water scarcity', 'u' => 'https://en.wikipedia.org/wiki/Water_scarcity'],
                ['t' => 'Wikipedia: Desalination', 'u' => 'https://en.wikipedia.org/wiki/Desalination'],
                ['t' => 'Wikipedia: Climate change adaptation', 'u' => 'https://en.wikipedia.org/wiki/Climate_change_adaptation'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'water-share',
                'question' => 'The cisterns are low and the pipes are counted. Who gets the first share of the city’s water?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e6-drought.commons', 'label' => 'Water as a commons: a free share for every household',
                    'hint' => 'Every home gets its first share by right, before any other use.',
                    'tag' => 'Public', 'image' => 'diagram-water',
                    'outcome' => 'The city writes water as a commons: a free daily share for every household, before any other claim. The first household shares go out on the same morning in every district.',
                    'echo' => 'Water is a commons, with a free share for every household.',
                    'effects' => [
                        'facts' => ['e6.drought_commons' => true],
                        'vars' => ['stability' => 2, 'institution' => 2, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e6-drought.move', 'label' => 'Move the new streets inland to the river and let the old ones go',
                    'hint' => 'A smaller city closer to the water, with records kept of every street left behind.',
                    'tag' => 'Order', 'image' => 'diagram-memory',
                    'outcome' => 'The city plans new streets along the river and gives the eastern quarters back to the sand. Every house that moves is written in a register, and the cisterns are linked by a single main.',
                    'echo' => 'New streets move inland to the river; the old ones are given back.',
                    'effects' => [
                        'facts' => ['e6.drought_move' => true],
                        'vars' => ['stability' => 2, 'institution' => 1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e6-drought.desalt', 'label' => 'Desalination works on the shore, built by the school’s labs',
                    'hint' => 'The city’s laboratories put their knowledge to work on the sea itself.',
                    'tag' => 'Technology', 'image' => 'diagram-light',
                    'outcome' => 'The school’s laboratories build a row of desalination works on the shore. The first water reaches the cisterns in eighteen months, and the school publishes the drawings for anyone to copy.',
                    'echo' => 'Desalination works on the shore are built by the school’s labs.',
                    'when' => ['any' => [['fact' => 'e6.cure_open'], ['fact' => 'e6.cure_lab']]],
                    'effects' => [
                        'facts' => ['e6.drought_desalt' => true],
                        'vars' => ['technology' => 3, 'science' => 2, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-watershare', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2360', 'yearShort' => '2360',
            'title' => 'The Water Ledger',
            'place' => 'The city cistern', 'realm' => 'The city and the dry land',
            'mood' => 'node', 'plate' => 'e6-water-engine',
            'condition' => ['lead' => 'water-share'],
            'beats' => [
                'The rains have returned, and the city has learned to count water. The ledger of the dry years is on the wall of every cistern, and the first share has to be written in full.',
                'The households ask that their free share come first. The farms ask that their shares be fixed by measure. The engineers ask that the flow in every pipe be written where all can read it.',
                'The floodgate of the new main waits on the answer.',
            ],
            'note' => 'Fiction: the cisterns, the ledger and the farms are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on commons, water scarcity and auditing.',
            'deeper' => [
                'A share written in a ledger is a promise the next dry year has to keep.',
                'How you answer feeds the Era VI end rule and opens later choices.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Commons', 'u' => 'https://en.wikipedia.org/wiki/Commons'],
                ['t' => 'Wikipedia: Water scarcity', 'u' => 'https://en.wikipedia.org/wiki/Water_scarcity'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'water-share', 'outcome' => 'The cisterns were low and the pipes counted. The city wrote the order of the first share of water.']]]],
            'choices' => [
                [
                    'id' => 'e6-watershare.household', 'label' => 'A free daily share to every household first',
                    'hint' => 'Before the farms, before the workshops, every home’s first share.',
                    'tag' => 'Public', 'image' => 'diagram-water',
                    'outcome' => 'Every household’s first daily share is written before all other claims. The farms are paid for what they give up, and no home in the city goes without its first water.',
                    'echo' => 'A free daily share goes to every household first.',
                    'effects' => [
                        'facts' => ['e6.water_household' => true],
                        'vars' => ['stability' => 2, 'exchange' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'water-share', 'outcome' => 'You wrote a free daily share for every household before all other claims, and paid the farms for what they gave up.']]],
                    ],
                ],
                [
                    'id' => 'e6-watershare.farm', 'label' => 'The farms’ shares fixed by the school’s measures',
                    'hint' => 'Measured shares for the fields, set by the school’s gauges and reviewed each year.',
                    'tag' => 'Science', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The school’s gauges measure every farm’s share, and the shares are reviewed each spring. The fields stay green, the city eats from them, and the measures are printed beside the cistern.',
                    'echo' => 'The farms’ shares are fixed by the school’s measures.',
                    'effects' => [
                        'facts' => ['e6.water_farm' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'water-share', 'outcome' => 'You fixed the farms’ shares by the school’s measures, reviewed each spring and printed beside the cistern.']]],
                    ],
                ],
                [
                    'id' => 'e6-watershare.public', 'label' => 'Every pipe’s flow written on the open ledger',
                    'hint' => 'The flow in every main, every day, for anyone to read.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The flow in every main is written on the open ledger each day. A leak in the eastern quarter is found by a school class reading the printout, and it is mended in a week.',
                    'echo' => 'Every pipe’s flow is written on the open ledger.',
                    'effects' => [
                        'facts' => ['e6.water_public' => true],
                        'vars' => ['exchange' => 2, 'technology' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'water-share', 'outcome' => 'You put every pipe’s flow on the open ledger each day. A school class found a leak in the printout and it was mended in a week.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-charter', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2450', 'yearShort' => '2450',
            'title' => 'The Old Charter',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-list',
            'beats' => [
                'Four hundred years have passed since the city wrote the right to learn on one broadsheet. The paper is in a glass case, and its promises are read aloud once a year.',
                'The city has changed: its districts have new names and the school has taught many thousands. Three plans ask what the old charter should become: a new charter written by an assembly of the districts, the old one kept and read aloud, or every promise written into the open ledger with a number beside it.',
                'The glass case stands open on the table.',
            ],
            'note' => 'Fiction: the charter, the assembly and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on education and institutional memory.',
            'deeper' => [
                'A promise written on a broadsheet is a promise. A promise written with a number beside it can be counted.',
                'How you answer opens and closes options at “The First Settlement Off the Planet”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Compulsory education', 'u' => 'https://en.wikipedia.org/wiki/Compulsory_education'],
            ],
            'choices' => [
                [
                    'id' => 'e6-charter.rewrite', 'label' => 'A new charter written by an assembly of the districts',
                    'hint' => 'One delegate from every district, in public, writing the rule again from the first line.',
                    'tag' => 'Institution', 'image' => 'diagram-list',
                    'outcome' => 'An assembly of one delegate from every district writes a new charter in public. The old paper goes to the archive with the school’s thanks, and the new charter is printed in every school in the city.',
                    'echo' => 'An assembly of the districts writes a new charter.',
                    'effects' => [
                        'facts' => ['e6.charter_rewrite' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e6-charter.keep', 'label' => 'Keep the old charter and read it aloud in every school each year',
                    'hint' => 'The same words, four hundred years on, read to the next class.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The old charter stays the city’s rule, read aloud in every school on the first day of the year. The school adds a second page of notes for the questions each new class asks.',
                    'echo' => 'The old charter is kept and read aloud in every school.',
                    'effects' => [
                        'facts' => ['e6.charter_keep' => true],
                        'vars' => ['stability' => 2, 'exchange' => 1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e6-charter.code', 'label' => 'Write the charter into the open ledger, each promise with a number',
                    'hint' => 'Every promise becomes a counted line that anyone can check.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Each promise of the charter is written into the open ledger with a number beside it. The first number is the share of the city’s children in school, and it is published every year.',
                    'echo' => 'The charter goes into the open ledger, each promise with a number.',
                    'effects' => [
                        'facts' => ['e6.charter_code' => true],
                        'vars' => ['exchange' => 2, 'institution' => 2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-stars', 'eraId' => 'era-6', 'kind' => 'turning',
            'year' => '2600', 'yearShort' => '2600',
            'title' => 'The First Settlement Off the Planet',
            'place' => 'The shore launch field', 'realm' => 'The city and the settlement',
            'mood' => 'node', 'plate' => 'e6-radio-telescope',
            'beats' => [
                'A ship built on the shore leaves this year with three hundred settlers and the parts for three domes on a world with thin air and a long night.',
                'The settlers ask for a school, a compact, and a law. The city has to send one with them: a school college with a copy of the ledger, a compact signed by every district, or an open list on which anyone who asks to go has a place drawn by lot.',
                'The launch field is quiet, and the ship stands ready on its cradle.',
            ],
            'note' => 'Fiction: the ship, the settlement and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on space settlement and public trust. No real place or nation is named as a founder.',
            'deeper' => [
                'What a city sends with its first settlement is a picture of what the city thinks is essential.',
                'How you answer changes the options at “The Charter Off the Planet”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Space settlement', 'u' => 'https://en.wikipedia.org/wiki/Space_settlement'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'star-law',
                'question' => 'The first settlement off the planet needs a rule of its own. Who will write the law for the settlers?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e6-stars.college', 'label' => 'A school college goes with the settlers, and a copy of the ledger',
                    'hint' => 'Teachers, books and the whole record, packed in the hold.',
                    'tag' => 'Knowledge', 'image' => 'diagram-stars',
                    'outcome' => 'A college of twelve teachers goes with the settlers, with a full copy of the school’s ledger and its books. The college opens its first class in the largest dome in the settlers’ second week.',
                    'echo' => 'A school college and a copy of the ledger go with the settlers.',
                    'effects' => [
                        'facts' => ['e6.stars_college' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e6-stars.compact', 'label' => 'A compact of every district, signed by all',
                    'hint' => 'One short agreement, signed by every district, setting out how settlers may govern themselves.',
                    'tag' => 'Institution', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Every district signs a compact of three short articles. It goes aboard in a sealed case and is read aloud on the day the settlers land, with the district seals beside it.',
                    'echo' => 'A compact of every district goes with the settlers, signed by all.',
                    'effects' => [
                        'facts' => ['e6.stars_compact' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e6-stars.lottery', 'label' => 'Open to anyone who asks to go, places drawn by lot',
                    'hint' => 'No list and no office: any person who asks enters the draw.',
                    'tag' => 'Public', 'image' => 'e6-earth-orbit',
                    'outcome' => 'The list of places is opened to anyone who asks, and the places are drawn by lot in the school hall. A harbour mechanic, a clinic nurse and forty students are among the last names drawn.',
                    'echo' => 'Anyone who asks to go may enter the draw for a place.',
                    'when' => ['any' => [['fact' => 'e6.keeper_open'], ['fact' => 'e6.open_witness'], ['fact' => 'e6.open_copy']]],
                    'effects' => [
                        'facts' => ['e6.stars_lottery' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-starlaw', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2650', 'yearShort' => '2650',
            'title' => 'The Charter Off the Planet',
            'place' => 'The settlement, under the domes', 'realm' => 'The settlement and the city',
            'mood' => 'node', 'plate' => 'diagram-stars',
            'condition' => ['lead' => 'star-law'],
            'beats' => [
                'The settlement has stood for fifty years. It has three domes, a school, and a long night outside.',
                'A letter comes back on the next ship. The settlers ask who will write their law: the school they brought with them, their own open assembly where every settler may speak, or the settlement itself after one hundred years of the city’s rule.',
                'The letter is read aloud in the school hall, and the answer goes back on the next ship.',
            ],
            'note' => 'Fiction: the settlement, the letter and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on space settlement and institutional memory.',
            'deeper' => [
                'The first settlement’s law is the school’s last long reach among the stars, or the first day of a new city.',
                'How you answer feeds the Era VI end rule.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Space settlement', 'u' => 'https://en.wikipedia.org/wiki/Space_settlement'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'star-law', 'outcome' => 'The first settlement off the planet asked who would write its law and sent the question back on the next ship.']]]],
            'choices' => [
                [
                    'id' => 'e6-starlaw.school', 'label' => 'The settlement’s school keeps its record and its law',
                    'hint' => 'The college and its keepers write the rule and keep the record, as the school does at home.',
                    'tag' => 'Knowledge', 'image' => 'diagram-stars',
                    'outcome' => 'The answer goes back: the settlement’s school keeps the record and writes the law, with a keeper’s oath and a roll. The first keeper is a student from the harbour quarter.',
                    'echo' => 'The settlement’s school keeps its record and its law.',
                    'effects' => [
                        'facts' => ['e6.starlaw_school' => true],
                        'vars' => ['institution' => 2, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'star-law', 'outcome' => 'You gave the settlement’s school its record and its law, with a keeper’s oath and a roll.']]],
                    ],
                ],
                [
                    'id' => 'e6-starlaw.open', 'label' => 'Every settler reads the record and may speak at its meetings',
                    'hint' => 'Open books and open meetings in every dome.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The answer goes back: every settler may read the record and speak at the settlement’s meetings. The assembly is held in the largest dome, and the record is copied to every screen.',
                    'echo' => 'Every settler reads the record and may speak at its meetings.',
                    'effects' => [
                        'facts' => ['e6.starlaw_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'star-law', 'outcome' => 'You gave the settlement an open record and open meetings, where every settler may read and speak.']]],
                    ],
                ],
                [
                    'id' => 'e6-starlaw.home', 'label' => 'The settlement writes its own law after one hundred years',
                    'hint' => 'The city’s rule for the first century, then the settlers’ own beside it.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The answer goes back: the city’s rule holds for one hundred years, and then the settlement writes its own. The date is carved above the school door in the largest dome.',
                    'echo' => 'The settlement writes its own law after one hundred years.',
                    'effects' => [
                        'facts' => ['e6.starlaw_home' => true],
                        'vars' => ['stability' => 2, 'institution' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'star-law', 'outcome' => 'You set the city’s rule for one hundred years, and then the settlement writes its own law.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-memory', 'eraId' => 'era-6', 'kind' => 'turning',
            'year' => '2900', 'yearShort' => '2900',
            'title' => 'The Long Memory',
            'place' => 'Alexandria, the archive hall', 'realm' => 'The city and its record',
            'mood' => 'node', 'plate' => 'e6-book-stacks',
            'beats' => [
                'The school’s record now runs a thousand years: clay and paper, tape and light, every copy moved forward by each generation. The machine that keeps it has outlived every person in the city.',
                'The city asks what will keep the record true for the next thousand: the keeper’s oath renewed by every generation in the charter; a public trust of readers who may inspect the machine’s memory; or every record opened to every hand on the open ledger.',
                'The archive hall is long, and the lamps along it are all lit.',
            ],
            'note' => 'Fiction: the archive, the machine and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on digital preservation, institutional memory and public trust.',
            'deeper' => [
                'A thousand years is longer than any oath or any keeper. The question is what the city can pass on to people it will never meet.',
                'How you answer changes the options at “The Trustees of the Record”, “The Keeper’s Roll” and “The Hall of Open Records”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'memory-trust',
                'question' => 'The machine has kept a thousand years of records. Who will have the right to inspect what it remembers?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e6-memory.oath', 'label' => 'The keeper’s oath renewed by every generation in the charter',
                    'hint' => 'Every generation says the same oath, aloud, and signs the roll again.',
                    'tag' => 'Institution', 'image' => 'diagram-keeper',
                    'outcome' => 'The oath is written into the city’s charter, to be said aloud by each new generation of keepers. The roll is started again in a new book, and every school sends one keeper to sign it.',
                    'echo' => 'The keeper’s oath is renewed by every generation in the charter.',
                    'effects' => [
                        'facts' => ['e6.memory_oath' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e6-memory.open', 'label' => 'Every record opened to every hand on the open ledger',
                    'hint' => 'A thousand years of records, all of it open, from the first tablet to the last line.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'The whole archive is opened to every hand. The clay tablets are photographed and set beside the last tape, and the first reader from a district school spends a week in the hall.',
                    'echo' => 'Every record is opened to every hand on the open ledger.',
                    'effects' => [
                        'facts' => ['e6.memory_open' => true],
                        'vars' => ['exchange' => 3, 'institution' => 1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e6-memory.trust', 'label' => 'A public trust of readers may inspect the machine’s memory',
                    'hint' => 'An independent bench with a right to open the machine to its deepest layer.',
                    'tag' => 'Record', 'image' => 'diagram-open-ledger',
                    'outcome' => 'A public trust of readers is set up with the right to inspect the machine’s memory at any level. Its first report finds two entries wrongly merged and has them restored, with the reason written beside them.',
                    'echo' => 'A public trust of readers may inspect the machine’s memory.',
                    'when' => ['any' => [['fact' => 'e6.keeper_school'], ['fact' => 'e6.keeper_office'], ['fact' => 'e6.mind_readers'], ['fact' => 'e6.mindkeep_bench'], ['fact' => 'e6.open_witness']]],
                    'effects' => [
                        'facts' => ['e6.memory_trust' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'exchange' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-readers', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2960', 'yearShort' => '2960',
            'title' => 'The Keeper’s Roll',
            'place' => 'Alexandria, the archive hall', 'realm' => 'The city and its record',
            'mood' => 'node', 'plate' => 'diagram-keeper',
            'condition' => ['fact' => 'e6.memory_oath'],
            'beats' => [
                'The archive has stood a thousand years, and the machine has seen fifty generations of keepers take the oath. Now the city has to say who may inspect its memory, under the oath.',
                'Three plans: readers chosen by lot from every district; readers trained by the school under the oath; or no chosen bench at all, with every person free to ask to inspect.',
                'The roll of keepers lies open at a new page.',
            ],
            'note' => 'Fiction: the archive, the keepers and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on public trust, audit and institutional memory.',
            'deeper' => [
                'A roll of names works only if the names come from somewhere other than the institution being checked.',
                'How you answer feeds the Era VI end rule. The story is nearly at its last choice.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
                ['t' => 'Wikipedia: Audit', 'u' => 'https://en.wikipedia.org/wiki/Audit'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'The machine had kept a thousand years of records. The city decided who would have the right to inspect what it remembers.']]]],
            'choices' => [
                [
                    'id' => 'e6-readers.public', 'label' => 'Readers chosen by lot from every district',
                    'hint' => 'Ordinary residents, drawn by lot, with the right to open the machine.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Readers are drawn by lot from every district and serve for a year, with the same oath as the keepers. The first bench asks to see the oldest tape and is shown it the same afternoon.',
                    'echo' => 'Readers are chosen by lot from every district.',
                    'effects' => [
                        'facts' => ['e6.readers_public' => true],
                        'vars' => ['exchange' => 2, 'institution' => 2, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set readers chosen by lot from every district, serving a year with the keepers’ oath and the right to open the machine.']]],
                    ],
                ],
                [
                    'id' => 'e6-readers.school', 'label' => 'Readers trained by the school under the oath',
                    'hint' => 'A class of readers who know the archive and the oath by heart.',
                    'tag' => 'Science', 'image' => 'diagram-keeper',
                    'outcome' => 'The school trains readers for three years under the keeper’s oath. The first class of nine learns the archive from the clay tablets forward, and they take their seats beside the machine.',
                    'echo' => 'Readers are trained by the school under the oath.',
                    'effects' => [
                        'facts' => ['e6.readers_school' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set readers trained by the school under the keeper’s oath. Nine took their seats beside the machine.']]],
                    ],
                ],
                [
                    'id' => 'e6-readers.everyone', 'label' => 'No chosen bench: every person may ask to inspect',
                    'hint' => 'No readers at all: any person who asks is shown the record’s reasons.',
                    'tag' => 'Exchange', 'image' => 'diagram-open-ledger',
                    'outcome' => 'No bench is chosen. Any person who asks is shown the reasons behind a record, with a keeper beside them. The archive takes on twenty new clerks to answer the questions.',
                    'echo' => 'No bench is chosen: every person may ask to inspect.',
                    'effects' => [
                        'facts' => ['e6.readers_everyone' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set no chosen bench at all. Any person who asks is shown the reasons behind a record, with a keeper beside them.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-trustees', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2960', 'yearShort' => '2960',
            'title' => 'The Trustees of the Record',
            'place' => 'Alexandria, the archive hall', 'realm' => 'The city and its record',
            'mood' => 'node', 'plate' => 'diagram-open-ledger',
            'condition' => ['fact' => 'e6.memory_trust'],
            'beats' => [
                'The trust has inspected the machine’s memory for sixty years, and the city now has to say who sits on it.',
                'Three plans: trustees chosen by lot from every district; trustees trained by the school and the keepers; or trustees named by the city council and confirmed in public.',
                'The trust’s table is set out for the next bench.',
            ],
            'note' => 'Fiction: the trust, the trustees and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on public trust and auditing.',
            'deeper' => [
                'A trust is only independent as far as the people who choose it allow.',
                'How you answer feeds the Era VI end rule. The story is nearly at its last choice.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Public trust', 'u' => 'https://en.wikipedia.org/wiki/Public_trust'],
                ['t' => 'Wikipedia: Audit', 'u' => 'https://en.wikipedia.org/wiki/Audit'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'The machine had kept a thousand years of records. The city set a public trust with the right to inspect its memory.']]]],
            'choices' => [
                [
                    'id' => 'e6-trustees.public', 'label' => 'Trustees chosen by lot from every district',
                    'hint' => 'Nine residents drawn by lot, with the right to inspect the machine’s memory.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Nine trustees are drawn by lot from every district. They take the oath, inspect the machine’s memory, and print their first findings on one sheet for every district.',
                    'echo' => 'Trustees are chosen by lot from every district.',
                    'effects' => [
                        'facts' => ['e6.trustees_public' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set trustees chosen by lot from every district, who inspect the machine’s memory and print their findings.']]],
                    ],
                ],
                [
                    'id' => 'e6-trustees.school', 'label' => 'Trustees trained by the school and the keepers',
                    'hint' => 'Readers and keepers share the trust’s bench, trained together in the archive hall.',
                    'tag' => 'Science', 'image' => 'diagram-keeper',
                    'outcome' => 'The school and the keepers train the trustees together for two years: the archive from the first tablet on, and the machine from its first tape. They sign a joint oath before they sit.',
                    'echo' => 'Trustees are trained by the school and the keepers.',
                    'effects' => [
                        'facts' => ['e6.trustees_school' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set trustees trained by the school and the keepers together, under a joint oath.']]],
                    ],
                ],
                [
                    'id' => 'e6-trustees.city', 'label' => 'Trustees named by the city council and confirmed in public',
                    'hint' => 'The city names them; the districts confirm them at an open hearing.',
                    'tag' => 'Order', 'image' => 'diagram-list',
                    'outcome' => 'The city council names the trustees and each district confirms them at an open hearing. Two names are rejected and replaced, and the trust begins with a printed list of its members.',
                    'echo' => 'Trustees are named by the city and confirmed in public.',
                    'effects' => [
                        'facts' => ['e6.trustees_city' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You had the city name the trustees and the districts confirm them in public; two names were rejected and replaced.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-openhall', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '2960', 'yearShort' => '2960',
            'title' => 'The Hall of Open Records',
            'place' => 'Alexandria, the archive hall', 'realm' => 'The city and its record',
            'mood' => 'node', 'plate' => 'diagram-memory',
            'condition' => ['fact' => 'e6.memory_open'],
            'beats' => [
                'The archive has been open to every hand for sixty years, and a thousand people come through the hall each week. The hall needs a shape to run in.',
                'Three plans: a hall of readers chosen by lot to answer questions; a school desk where any reader may ask for help; or no bench at all, with anyone free to read and ask.',
                'A class from the harbour quarter waits at the hall door.',
            ],
            'note' => 'Fiction: the hall, the readers and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on open data and public libraries.',
            'deeper' => [
                'An open archive is a promise; a bench is the work of keeping it.',
                'How you answer feeds the Era VI end rule. The story is nearly at its last choice.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Open data', 'u' => 'https://en.wikipedia.org/wiki/Open_data'],
                ['t' => 'Wikipedia: Digital library', 'u' => 'https://en.wikipedia.org/wiki/Digital_library'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'The machine had kept a thousand years of records. The city opened them all to every hand, and set the shape of the hall that keeps them.']]]],
            'choices' => [
                [
                    'id' => 'e6-openhall.lot', 'label' => 'A hall of readers chosen by lot to answer questions',
                    'hint' => 'Ordinary residents, a table in the hall, and time to answer any question.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Readers chosen by lot from every district sit at the hall’s table. They answer questions about the archive, and their first report names two records that had been copied wrongly for centuries and sets them straight.',
                    'echo' => 'A hall of readers chosen by lot answers questions about the archive.',
                    'effects' => [
                        'facts' => ['e6.openhall_lot' => true],
                        'vars' => ['exchange' => 2, 'institution' => 2, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set a hall of readers chosen by lot to answer questions about the archive; they found and corrected two old copying errors.']]],
                    ],
                ],
                [
                    'id' => 'e6-openhall.school', 'label' => 'The school keeps a desk where any reader may ask for help',
                    'hint' => 'A teacher beside the shelves, and a class that takes the archive to its district.',
                    'tag' => 'Knowledge', 'image' => 'diagram-keeper',
                    'outcome' => 'The school keeps a desk in the hall with a teacher on it every day. A class of students takes copies of the archive’s oldest records out to its district on a cart each month.',
                    'echo' => 'The school keeps a desk in the hall for any reader who asks for help.',
                    'effects' => [
                        'facts' => ['e6.openhall_school' => true],
                        'vars' => ['science' => 2, 'exchange' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set a school desk in the hall where any reader may ask for help, and a class that takes copies out to the districts.']]],
                    ],
                ],
                [
                    'id' => 'e6-openhall.none', 'label' => 'No bench at all: anyone may read and ask',
                    'hint' => 'The doors stay open and no one stands between the reader and the record.',
                    'tag' => 'Exchange', 'image' => 'diagram-memory',
                    'outcome' => 'No bench is set up. The hall stays open from dawn to midnight, anyone may read and ask, and the school trains a small group of volunteers to help when the hall is full.',
                    'echo' => 'No bench is set up: anyone may read and ask.',
                    'effects' => [
                        'facts' => ['e6.openhall_none' => true],
                        'vars' => ['exchange' => 2, 'stability' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'memory-trust', 'outcome' => 'You set no bench at all: the hall stays open, anyone may read and ask, and volunteers from the school help when it is full.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-edit', 'eraId' => 'era-6', 'kind' => 'discovery',
            'year' => '3150', 'yearShort' => '3150',
            'title' => 'The Book of Edits',
            'place' => 'Alexandria, the school clinic', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'e6-gene-lab',
            'beats' => [
                'The city’s clinics can now edit the inherited code of the human line. The first edits were for one inherited illness in three families; the book of edits has ten thousand pages.',
                'Three plans: free edits in every city clinic, each one written on the ledger; the school keeps the book of edits and reviews each one; or only edits for disease, tested for one generation in the school’s clinic.',
                'A family sits in the clinic with a question and a form.',
            ],
            'note' => 'Fiction: the book of edits, the clinic and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on gene editing and gene therapy. Difficult choices are shown through forms, books and records.',
            'deeper' => [
                'Editing the line is the deepest change the school has ever weighed: a choice that runs in every body after this one.',
                'Your answer opens options at “The Last Reading” at the end of the era.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Gene editing', 'u' => 'https://en.wikipedia.org/wiki/Gene_editing'],
                ['t' => 'Wikipedia: Gene therapy', 'u' => 'https://en.wikipedia.org/wiki/Gene_therapy'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
            ],
            'choices' => [
                [
                    'id' => 'e6-edit.clinic', 'label' => 'Free edits in every city clinic, each one written on the ledger',
                    'hint' => 'The clinic offers it to all, and every edit is a public line.',
                    'tag' => 'Public', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Every city clinic offers edits at no cost, and each edit is written on the open ledger with no name beside it. The ten thousandth page is a plain one, and the family at the clinic takes the form to the bench.',
                    'echo' => 'Free edits in every city clinic, each written on the ledger.',
                    'effects' => [
                        'facts' => ['e6.edit_clinic' => true],
                        'vars' => ['exchange' => 2, 'science' => 2, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e6-edit.school', 'label' => 'The school keeps the book of edits and reviews each one',
                    'hint' => 'A keeper and two clinic doctors read every case before it goes ahead.',
                    'tag' => 'Science', 'image' => 'diagram-keeper',
                    'outcome' => 'The school keeps the book of edits, and a bench of a keeper, two doctors and a reader reviews each case. The bench refuses two cases in the first year and writes its reasons beside the forms.',
                    'echo' => 'The school keeps the book of edits and reviews each one.',
                    'effects' => [
                        'facts' => ['e6.edit_school' => true],
                        'vars' => ['science' => 2, 'institution' => 2],
                    ],
                ],
                [
                    'id' => 'e6-edit.slow', 'label' => 'Only edits for disease, tested for one generation in the school’s clinic',
                    'hint' => 'A cautious rule: disease only, and a generation of watching before more.',
                    'tag' => 'Order', 'image' => 'diagram-memory',
                    'outcome' => 'The rule is written narrowly: edits for disease only, each one tested for a generation in the school’s clinic. The family at the bench takes the slow form and goes home to wait.',
                    'echo' => 'Only edits for disease are made, tested for one generation.',
                    'effects' => [
                        'facts' => ['e6.edit_slow' => true],
                        'vars' => ['stability' => 2, 'science' => 1, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-threshold', 'eraId' => 'era-6', 'kind' => 'turning',
            'year' => '4024', 'yearShort' => '4024',
            'title' => 'The Last Reading',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city and the next two thousand years',
            'mood' => 'node', 'plate' => 'diagram-network',
            'beats' => [
                'Two thousand years have passed since the school first opened its doors to a city on the sea. The ledger fills a whole wall of screens, and the machine that keeps it has watched over every hand that wrote in it.',
                'The keepers, the teachers and the districts meet for one reading of the whole record. When the reading ends, the school will stand at its last choice.',
                'Three plans are on the table: read the whole ledger aloud, district by district; put the school’s future to a vote of every district; or keep the school open through the last night, as on every other night.',
            ],
            'note' => 'Fiction: the reading, the keepers and the city are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on institutional memory and artificial intelligence. This is the last turning point of the playable story: the three questions it opens are left for the three endings.',
            'deeper' => [
                'A record read aloud for a whole night is a city telling itself who it has been. What it does next is the last choice.',
                'The three leads opened here stay open at the end of Era VI. They are the questions the three saga endings will answer, and those endings are not built yet.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
            ],
            'effects' => ['leads' => ['open' => [
                ['id' => 'last-choice', 'question' => 'The school’s ledger holds two thousand years and every hand can read it. What will the city do with what it knows?'],
                ['id' => 'human-thread', 'question' => 'The living can now shape the life that comes after them. Will humanity keep the thread, change it, or end it?'],
                ['id' => 'machine-limit', 'question' => 'The machine can answer for the city’s water, its schools and its records. What will the living still decide for themselves?'],
            ]]],
            'choices' => [
                [
                    'id' => 'e6-threshold.reading', 'label' => 'Read the whole ledger aloud, district by district',
                    'hint' => 'Everyone takes a turn at the reading, through the night, until the wall of screens is done.',
                    'tag' => 'Record', 'image' => 'diagram-memory',
                    'outcome' => 'The reading begins at dusk and passes from bench to bench through the night. Keepers, students and harbour families read their districts’ pages aloud, and the wall of screens is finished at dawn.',
                    'echo' => 'The whole ledger is read aloud, district by district.',
                    'effects' => [
                        'facts' => ['e6.threshold_reading' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e6-threshold.vote', 'label' => 'Put the school’s future to a vote of every district',
                    'hint' => 'Every district speaks at the same hour, and the count is public.',
                    'tag' => 'Institution', 'image' => 'diagram-open-ledger',
                    'outcome' => 'Every district votes at the same hour on the school’s future. The count is read out in the school hall, and the ledger records the number of hands in each quarter.',
                    'echo' => 'Every district votes on the school’s future, and the count is public.',
                    'effects' => [
                        'facts' => ['e6.threshold_vote' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e6-threshold.school', 'label' => 'Keep the school open through the last night, as on every other',
                    'hint' => 'Lamps on, doors open, a class as usual, while the city decides.',
                    'tag' => 'Care', 'image' => 'diagram-list',
                    'outcome' => 'The school stays open through the night, as on every other night for two thousand years. Lamps are lit on the reading desks, the doors are left open, and a class begins at the usual hour.',
                    'echo' => 'The school stays open through the last night.',
                    'when' => ['any' => [['fact' => 'e6.edit_clinic'], ['fact' => 'e6.edit_school'], ['fact' => 'e6.edit_slow']]],
                    'effects' => [
                        'facts' => ['e6.threshold_school' => true],
                        'vars' => ['exchange' => 1, 'institution' => 1, 'stability' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e6-ledger', 'eraId' => 'era-6', 'kind' => 'chapter-end',
            'year' => '4026', 'yearShort' => '4026',
            'title' => 'The Ledger of the Distant Future',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the next two thousand years',
            'mood' => 'ending', 'plate' => 'diagram-memory',
            'beats' => [
                'Two thousand years have passed since the engine first pulled its wagons from the quay, and four thousand since the school was a hall of scrolls.',
                'The school has kept a record through every age: clay and papyrus, paper and print, wire and screen, and then the long memory of a machine that outlived every hand that made it.',
                'The reading is over. The last page of the ledger is open, and the story now stands at its last choice.',
            ],
            'note' => 'Fiction: the city, the school, the keepers and the machine are fiction set in an invented far future with no real named countries. Documented history: none; the sources below are general reading on digital preservation, artificial intelligence and institutional memory. This is the last card of Era VI. Continue into the finale, where the story stands at its last choice: a good outcome, a middle outcome, and a bad outcome where humanity ends.',
            'deeper' => [
                'Three endings come next, in the finale: The Open Thread (the good outcome), The Kept Thread (the middle outcome) and The Closed Record (the bad outcome, where humanity ends). The ending your thread reaches is chosen by a rule that reads what you did across the eras.',
                'Save your thread: the finale reads your thread from its first era to its last.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Institutional memory', 'u' => 'https://en.wikipedia.org/wiki/Institutional_memory'],
            ],
            'card' => [
                'next' => 'Next, you will see: will humanity keep the thread, change it, or end it, and what the living will still decide for themselves.',
                'lead' => 'human-thread',
                'final' => 'The story now stands at its last choice. Continue into the finale: three endings wait there, a good outcome, a middle outcome, and a bad outcome where humanity ends.',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [
        [
            /* Entering Era VI: what the Era V choices left behind is read here. */
            'id' => 'e6-enter-open', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e5.records_open'], ['fact' => 'e5.records_shared'], ['fact' => 'e5.catalogue_open']]]]],
            'then' => ['vars' => ['exchange' => 2], 'note' => 'Era V ended with records opened or shared, so Era VI opens with a habit of letting people read the record.'],
        ],
        [
            'id' => 'e6-enter-machine', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e5.machine_lab'], ['fact' => 'e5.net_lab'], ['fact' => 'e5.lectures_free']]]]],
            'then' => ['vars' => ['science' => 1], 'note' => 'Era V ended with a research lab or an open archive, so Era VI opens close to the machine.'],
        ],
        [
            'id' => 'e6-end-school', 'stage' => 'era-end',
            'when' => ['all' => [
                ['any' => [['fact' => 'e6.keeper_open'], ['fact' => 'e6.open_witness'], ['fact' => 'e6.open_copy']]],
                ['any' => [['fact' => 'e6.charter_code'], ['fact' => 'e6.memory_open'], ['fact' => 'e6.threshold_vote']]],
            ]],
            'then' => ['vars' => ['exchange' => 3, 'institution' => 1], 'note' => 'The city kept its machine answers open and wrote its charter and its votes on the open ledger, so Era VI ends with the school’s knowledge in every hand.'],
        ],
    ],
];
