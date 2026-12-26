<?php
/**
 * WHAT IF? — Era V: The Modern World (1850 – today, an invented future).
 *
 * Authored scenes, played in file order after Era IV. Era V opens on the two
 * leads carried out of Era IV: "steam-road" and "school-charter" (both opened
 * at e4-bulaq). Its first two scenes answer them, and their answers set facts
 * that later scenes read.
 *
 * Owner's rule for the late eras: institutions, knowledge and technology
 * only, and no real named countries. Era V is an invented modern world: the
 * city, its schools, its companies, its wars and its charters are fiction.
 * Real technologies (the telegraph, electric light, the computer, the
 * network) are the documented frame and are named as such in each note.
 *
 * Scene and choice fields follow era-1.php (see the header there).
 */
declare(strict_types=1);

return [
    'scenes' => [

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-road', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1858', 'yearShort' => '1858',
            'title' => 'The Engine on the Quay',
            'place' => 'Alexandria, the quay', 'realm' => 'The city and the road to the canal',
            'mood' => 'node', 'plate' => 'diagram-canal-lock',
            'condition' => ['lead' => 'steam-road'],
            'beats' => [
                'The steam engine from the crate now stands on rails at the quay. It pulls four wagons of grain and cotton to the canal in half a day, and the camels that did the work stand idle.',
                'The old sea road is changing. Freight goes by rail to the canal and by steamer past it. The shippers, the harbour pilots and the ruler’s agents each have a plan for the engine.',
                'The school holds the drawings of the engine and two of the men who can run it. The city waits to see who will own the road.',
            ],
            'note' => 'Fiction: the engine, the rail line and the school’s part in them are fiction set in an invented modern city. Documented history: steam railways and the Suez Canal (opened 1869) changed freight and travel in the nineteenth century. This scene answers the lead “steam-road” carried out of Era IV.',
            'deeper' => [
                'A road is a choice about who pays for it and who is left beside it. The engine will run on whatever line you choose now.',
                'How you answer opens a third option at “The Canal at the Isthmus”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Steam engine', 'u' => 'https://en.wikipedia.org/wiki/Steam_engine'],
                ['t' => 'Wikipedia: Suez Canal', 'u' => 'https://en.wikipedia.org/wiki/Suez_Canal'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'steam-road', 'outcome' => 'The steam engine on the quay asked who would own and drive the new road to the canal. The school gave its answer.']]]],
            'choices' => [
                [
                    'id' => 'e5-road.rail', 'label' => 'Lay a rail line from the quay to the canal',
                    'hint' => 'The school’s engineers plan the line, and the city pays for it.',
                    'tag' => 'Technology', 'image' => 'diagram-canal-lock',
                    'outcome' => 'The school’s surveyors stake out the line along the old camel track. The first train reaches the canal in an hour and ten minutes, and the city writes the timetable on a board at the quay.',
                    'echo' => 'A rail line runs from the quay to the canal.',
                    'effects' => [
                        'facts' => ['e5.road_rail' => true],
                        'vars' => ['technology' => 3, 'institution' => 2, 'trade' => 2],
                        'leads' => ['resolve' => [['id' => 'steam-road', 'outcome' => 'You laid a rail line from the quay to the canal, planned by the school’s engineers. The engine now runs on public track, and the school knows every sleeper on it.']]],
                    ],
                ],
                [
                    'id' => 'e5-road.company', 'label' => 'Give the engine to a company for a share of the freight',
                    'hint' => 'Private money, quick tracks, and a share in every load.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A company of shippers buys the engine and lays the track in a year. The school holds shares and a seat on the board, and the camels are sold at the market.',
                    'echo' => 'A company owns the engine and the school holds shares.',
                    'effects' => [
                        'facts' => ['e5.road_company' => true],
                        'vars' => ['trade' => 3, 'technology' => 1, 'exchange' => 2],
                        'leads' => ['resolve' => [['id' => 'steam-road', 'outcome' => 'You gave the engine to a company of shippers for a share of the freight. The track was laid in a year, and the school’s name is on the shares.']]],
                    ],
                ],
                [
                    'id' => 'e5-road.public', 'label' => 'Run the engine and the road as public works for the city',
                    'hint' => 'No shares. The harbour board owns the engine and sets the fares.',
                    'tag' => 'Order', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The harbour board takes the engine and the track as public works. Fares are posted at the quay, and the school trains the drivers as a public service.',
                    'echo' => 'The city owns the engine and the road as public works.',
                    'effects' => [
                        'facts' => ['e5.road_public' => true],
                        'vars' => ['stability' => 2, 'institution' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'steam-road', 'outcome' => 'You made the engine and the road public works of the city. The harbour board owns them, the fares are posted, and the school trains the drivers.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-list', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1860', 'yearShort' => '1860',
            'title' => 'The List of Names',
            'place' => 'Alexandria, the school hall', 'realm' => 'The schools of the city',
            'mood' => 'node', 'plate' => 'diagram-list',
            'condition' => ['lead' => 'school-charter'],
            'beats' => [
                'The new schools teach by a printed course and a public examination. Their doors are open, and one list on the wall decides who may enter.',
                'The city has not agreed who writes it. The schoolmasters hold the examination papers, the schools office holds the district rolls, and the guilds hold the workshops where the young people work.',
                'The list hangs blank in the hall. Every family in the city is watching the pen.',
            ],
            'note' => 'Fiction: the list, the dispute and the school are fiction. Documented history: public examinations and state school systems spread in the nineteenth and twentieth centuries, and who writes the entrance rules has been argued over ever since. This scene answers the lead “school-charter” carried out of Era IV.',
            'deeper' => [
                'Who writes the list decides what a family must own to be admitted: years of study, a district address, or a trade already in the family.',
                'Your answer opens and closes options at “The Right to Learn”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Examination', 'u' => 'https://en.wikipedia.org/wiki/Examination'],
                ['t' => 'Wikipedia: Compulsory education', 'u' => 'https://en.wikipedia.org/wiki/Compulsory_education'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'school-charter', 'outcome' => 'The charter left one list to decide who may enter the new schools. The city argued over whose pen would write it.']]]],
            'choices' => [
                [
                    'id' => 'e5-list.exam', 'label' => 'Let the schoolmasters write the list by examination',
                    'hint' => 'One paper, sat under the same clock, for every child.',
                    'tag' => 'Knowledge', 'image' => 'diagram-list',
                    'outcome' => 'The schoolmasters print one paper and set one clock. The first list is short, and the families who cannot spare a child from work say so at the school door.',
                    'echo' => 'The schoolmasters write the list by examination.',
                    'effects' => [
                        'facts' => ['e5.list_exam' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'school-charter', 'outcome' => 'You let the schoolmasters write the list by examination. One paper and one clock for every child in the city.']]],
                    ],
                ],
                [
                    'id' => 'e5-list.office', 'label' => 'Let the schools office write the list by district roll',
                    'hint' => 'Every child in a district gets a place in that district’s school.',
                    'tag' => 'Institution', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Clerks copy the district rolls and each quarter gets its own places. The list is long and plain, and the schoolmasters complain that the rolls do not know who can read.',
                    'echo' => 'The schools office writes the list by district roll.',
                    'effects' => [
                        'facts' => ['e5.list_office' => true],
                        'vars' => ['stability' => 2, 'institution' => 2, 'power' => 1],
                        'leads' => ['resolve' => [['id' => 'school-charter', 'outcome' => 'You let the schools office write the list by district roll. Every quarter of the city got its own places.']]],
                    ],
                ],
                [
                    'id' => 'e5-list.guild', 'label' => 'Let the guilds write the list by workshop and trade',
                    'hint' => 'A place for the children of the workshops and a trade at the end.',
                    'tag' => 'Trade', 'image' => 'diagram-telegraph',
                    'outcome' => 'The guilds write the list beside the workshop rolls. Young people keep their half-day at the bench and sit the class in the evening, and the school’s timetable is redrawn.',
                    'echo' => 'The guilds write the list by workshop and trade.',
                    'effects' => [
                        'facts' => ['e5.list_guild' => true],
                        'vars' => ['trade' => 2, 'institution' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'school-charter', 'outcome' => 'You let the guilds write the list by workshop and trade. Half-day at the bench, evening class at the school.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-wire', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1866', 'yearShort' => '1866',
            'title' => 'The Wire to the Harbour',
            'place' => 'The harbour and the school roof', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-telegraph',
            'beats' => [
                'A line of poles now runs from the harbour office to the school roof, with one copper wire strung between them. A message crosses the city in a minute instead of a day.',
                'The operator lets a student press the key. The code is short and long marks, tapped out in a rhythm.',
                'Three people want the wire: the harbour office, the message company, and the school’s own class of would-be operators.',
            ],
            'note' => 'Fiction: the wire, the operator and the school are fiction. Documented history: electric telegraph networks spread from the 1840s, and submarine telegraph cables linked ports across the seas by the 1870s.',
            'deeper' => [
                'A wire is only useful if someone can read it. Teaching the code builds a skill that outlasts the poles.',
                'Teaching operators opens the school’s route at “The City of Lamps”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Electrical telegraph', 'u' => 'https://en.wikipedia.org/wiki/Electrical_telegraph'],
                ['t' => 'Wikipedia: Telegraphy', 'u' => 'https://en.wikipedia.org/wiki/Telegraphy'],
            ],
            'choices' => [
                [
                    'id' => 'e5-wire.harbour', 'label' => 'Run the first line from the harbour office to the custom quay',
                    'hint' => 'A message from the harbour reaches the quay before a skiff does.',
                    'tag' => 'Trade', 'image' => 'diagram-telegraph',
                    'outcome' => 'The harbour office pays for the line and the quay gets the first message: a ship due at noon. The customs clerks learn the code in a week.',
                    'echo' => 'The first wire runs from the harbour office to the custom quay.',
                    'effects' => [
                        'facts' => ['e5.wire_harbour' => true],
                        'vars' => ['trade' => 2, 'technology' => 1, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e5-wire.school', 'label' => 'Teach operators to read and send the key’s code',
                    'hint' => 'No line of our own. A class that can work any line.',
                    'tag' => 'Teaching', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Twelve students sit at a practice key on a tin wire across the room. By the winter they take posts in the harbour office and the message company, and the school’s name is on the trade list.',
                    'echo' => 'The school teaches operators the code.',
                    'effects' => [
                        'facts' => ['e5.wire_school' => true],
                        'vars' => ['science' => 1, 'technology' => 2, 'exchange' => 2],
                    ],
                ],
                [
                    'id' => 'e5-wire.leased', 'label' => 'Lease the wire to a message company for a yearly fee',
                    'hint' => 'A steady sum on the school’s books and a company at the key.',
                    'tag' => 'Exchange', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The message company signs a lease and pays the school each year. The wire hums day and night, and the school’s pigeon loft is sold off.',
                    'echo' => 'The wire is leased to a message company.',
                    'effects' => [
                        'facts' => ['e5.wire_leased' => true],
                        'vars' => ['trade' => 2, 'power' => 1, 'exchange' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-canal', 'eraId' => 'era-5', 'kind' => 'turning',
            'year' => '1869', 'yearShort' => '1869',
            'title' => 'The Canal at the Isthmus',
            'place' => 'The isthmus and the quay', 'realm' => 'The city and the canal',
            'mood' => 'node', 'plate' => 'diagram-canal-lock',
            'beats' => [
                'After ten years of digging, the canal is open. Ships pass from sea to sea without unloading at the quay, and the freight of the harbour is counted in a new way.',
                'The canal company needs lock-keepers, draughtsmen and clerks. The school’s surveyors already know the ground. Everyone wants the school’s maps, and only some want the school at the gate.',
                'The school has one term to decide what its part in the canal will be.',
            ],
            'note' => 'Fiction: the school, the canal company and the freight office are fiction. Documented history: the Suez Canal opened in 1869 and changed the route for trade between the seas; locks, dredgers and steam tugs made it work.',
            'deeper' => [
                'A canal is a gate on the trade of a whole sea. Whoever keeps the gate keeps a share of what passes through.',
                'How you answer changes the options at “The Freight Ledger”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Suez Canal', 'u' => 'https://en.wikipedia.org/wiki/Suez_Canal'],
                ['t' => 'Wikipedia: Canal lock', 'u' => 'https://en.wikipedia.org/wiki/Canal_lock'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'canal-freight',
                'question' => 'The canal now carries the sea trade past the quay. The school’s maps and clerks are at its gate. Who will write the freight ledger?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e5-canal.locks', 'label' => 'Open a school of locks and engines at the canal',
                    'hint' => 'A workshop and a classroom beside the lock gates.',
                    'tag' => 'Technology', 'image' => 'diagram-canal-lock',
                    'outcome' => 'The school rents a stone house by the lock and opens its doors. Students from the quay and the workshops learn to keep the gates, the pumps and the steam tug in order.',
                    'echo' => 'A school of locks and engines opens at the canal.',
                    'when' => ['any' => [['fact' => 'e5.road_rail'], ['fact' => 'e5.road_company']]],
                    'effects' => [
                        'facts' => ['e5.canal_locks' => true],
                        'vars' => ['technology' => 3, 'science' => 2, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e5-canal.office', 'label' => 'Take the freight clerk’s desk at the canal company',
                    'hint' => 'The school’s clerks keep the ledger of what passes through.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The canal company gives the school a room beside its freight office. The school’s clerks record every cargo, every fee and every ship that passes, and the ledger is written in the school’s clear hand.',
                    'echo' => 'The school’s clerks keep the canal freight ledger.',
                    'effects' => [
                        'facts' => ['e5.canal_office' => true],
                        'vars' => ['trade' => 2, 'institution' => 1, 'exchange' => 2],
                    ],
                ],
                [
                    'id' => 'e5-canal.maps', 'label' => 'Keep the school out: sell its survey maps and stay',
                    'hint' => 'A price for the maps, and no desk at the gate.',
                    'tag' => 'Independence', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The company buys the school’s maps of the isthmus and the Delta coast. The school takes the money, keeps to its own benches, and hears the canal traffic from the harbour.',
                    'echo' => 'The school sells its survey maps and stays out of the canal.',
                    'effects' => [
                        'facts' => ['e5.canal_maps' => true],
                        'vars' => ['trade' => 1, 'stability' => 2, 'science' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-freight', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1875', 'yearShort' => '1875',
            'title' => 'The Freight Ledger',
            'place' => 'The canal office', 'realm' => 'The city and the canal',
            'mood' => 'node', 'plate' => 'diagram-copies-treaty',
            'condition' => ['lead' => 'canal-freight'],
            'beats' => [
                'The freight ledger lies open on the desk: every ship, every cargo, every fee on the canal. Only the clerks at the gate can read it, and only they know what a load really costs.',
                'The shippers’ guild asks to see the ledger. A city engineer asks for the dues to be pooled with the water fund. A teacher asks to print the rates on one sheet for every quay.',
                'The canal company leaves the choice to the school, whose hand wrote the ledger.',
            ],
            'note' => 'Fiction: the ledger, the guild and the school’s hand in it are fiction. Documented history: canal dues and harbour tariffs were administered by companies and boards, and printed tariffs and open freight tables became a public matter in the late nineteenth century.',
            'deeper' => [
                'A ledger kept behind one desk is a private power. A ledger printed and posted is a public rule.',
                'How you answer changes the options at “The Right to Learn”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Suez Canal', 'u' => 'https://en.wikipedia.org/wiki/Suez_Canal'],
                ['t' => 'Wikipedia: Trade', 'u' => 'https://en.wikipedia.org/wiki/Trade'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'canal-freight', 'outcome' => 'The canal carried the sea trade past the quay, and the school had a hand in the freight ledger. The ledger was opened its own way.']]]],
            'choices' => [
                [
                    'id' => 'e5-freight.open', 'label' => 'Print the freight rates on one sheet for every quay',
                    'hint' => 'What a load costs, printed and posted where all can read it.',
                    'tag' => 'Public', 'image' => 'diagram-list',
                    'outcome' => 'The rates go up on every quay the next week. Shippers compare them, the company lowers two fees, and the guild calls it a fair ledger.',
                    'echo' => 'The freight rates are printed and posted on every quay.',
                    'effects' => [
                        'facts' => ['e5.freight_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'canal-freight', 'outcome' => 'You printed the canal freight rates on one sheet for every quay. What a load cost became public.']]],
                    ],
                ],
                [
                    'id' => 'e5-freight.share', 'label' => 'Share the ledger with the shippers’ guild',
                    'hint' => 'One copy for the school, one copy for the guild, one fee list agreed together.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The guild’s secretary sits beside the school’s clerk, and the two write the fee list together. The guild keeps a copy, and disputes go to a joint bench.',
                    'echo' => 'The freight ledger is shared with the shippers’ guild.',
                    'effects' => [
                        'facts' => ['e5.freight_share' => true],
                        'vars' => ['trade' => 2, 'exchange' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'canal-freight', 'outcome' => 'You shared the freight ledger with the shippers’ guild. School clerk and guild secretary wrote the fee list together.']]],
                    ],
                ],
                [
                    'id' => 'e5-freight.pool', 'label' => 'Pool the canal dues with the city’s water fund',
                    'hint' => 'Canal fees pay for the pipes and the fountains.',
                    'tag' => 'Institution', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The dues are pooled with the water fund. Two new mains reach the eastern quarters, and the city starts to think of the canal as its own purse.',
                    'echo' => 'The canal dues are pooled with the water fund.',
                    'effects' => [
                        'facts' => ['e5.freight_pool' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'canal-freight', 'outcome' => 'You pooled the canal dues with the city’s water fund. Canal fees paid for pipes and fountains.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-lamp', 'eraId' => 'era-5', 'kind' => 'turning',
            'year' => '1886', 'yearShort' => '1886',
            'title' => 'The City of Lamps',
            'place' => 'The quay and the station house', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-lamp',
            'beats' => [
                'A dynamo turns in a stone station house by the harbour, and a row of arc lamps lights the quay at night. The dark the city has known for a thousand years ends.',
                'Three plans lie on the table: the school builds the dynamo and trains the wiremen; a private company builds the station and the school buys shares; the harbour board runs it for the city.',
                'Who owns the wire will decide who sits in the light and who pays for it.',
            ],
            'note' => 'Fiction: the station, the company and the school’s part are fiction. Documented history: dynamos, arc lamps and central power stations arrived in the 1880s, and electric light changed the night of the modern city.',
            'deeper' => [
                'Power is unique among goods: it cannot be stored. A city that owns the wire has to keep the whole system working every day.',
                'How you answer changes the options at “The Lamp and the Meter”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Dynamo', 'u' => 'https://en.wikipedia.org/wiki/Dynamo'],
                ['t' => 'Wikipedia: Electric power distribution', 'u' => 'https://en.wikipedia.org/wiki/Electric_power_distribution'],
                ['t' => 'Wikipedia: Arc lamp', 'u' => 'https://en.wikipedia.org/wiki/Arc_lamp'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'power-company',
                'question' => 'The lamps on the quay burn all night and the dynamo turns on the harbour. Who now owns the wire the city depends on?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e5-lamp.school', 'label' => 'The school builds the dynamo and trains the wiremen',
                    'hint' => 'The school’s workshop makes the machine and its students string the wire.',
                    'tag' => 'Technology', 'image' => 'diagram-lamp',
                    'outcome' => 'The workshop makes a dynamo to the school’s own drawings. Students string the first line along the quay, and the school’s mark is cast into the base of the station.',
                    'echo' => 'The school builds the dynamo and trains the wiremen.',
                    'when' => ['fact' => 'e5.wire_school'],
                    'effects' => [
                        'facts' => ['e5.lamp_school' => true],
                        'vars' => ['technology' => 3, 'science' => 2, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e5-lamp.firm', 'label' => 'A private company builds the station; the school buys shares',
                    'hint' => 'Private money, a dividend, and a seat at the board.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The company builds the station in a year and sells shares to the school and the shippers. The lamps come on first in the streets where the shareholders live.',
                    'echo' => 'A private company builds the station; the school holds shares.',
                    'effects' => [
                        'facts' => ['e5.lamp_firm' => true],
                        'vars' => ['trade' => 2, 'technology' => 2, 'power' => 1],
                    ],
                ],
                [
                    'id' => 'e5-lamp.civic', 'label' => 'The harbour board runs the station for the city',
                    'hint' => 'A civic station, with the lamp posts on every quay.',
                    'tag' => 'Order', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The harbour board raises a small rate on the quays and runs the station as a civic work. The lamps go up on all three quays first, and the side streets second.',
                    'echo' => 'The harbour board runs the station for the city.',
                    'effects' => [
                        'facts' => ['e5.lamp_civic' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'technology' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-power', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1892', 'yearShort' => '1892',
            'title' => 'The Lamp and the Meter',
            'place' => 'The station house', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-lamp',
            'condition' => ['lead' => 'power-company'],
            'beats' => [
                'The meter on the wall counts every lamp in the house. The station’s owner is selling out, and three buyers stand at the station door.',
                'The city offers to buy the station. A coop of households and small workshops offers a members’ share. A larger firm offers to buy the school’s holding and expand the line.',
                'The dynamo turns while the men argue. Someone will own the wire before the winter.',
            ],
            'note' => 'Fiction: the meter, the coop and the buyers are fiction. Documented history: electricity supply grew in the 1890s through a mix of municipal stations, private companies and cooperative ventures, and metering made the lamp a monthly cost.',
            'deeper' => [
                'A meter turns a lamp into a price. Whoever reads the meter sets the rules of the night.',
                'How you answer opens options at “The Thinking Machine”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Electric power distribution', 'u' => 'https://en.wikipedia.org/wiki/Electric_power_distribution'],
                ['t' => 'Wikipedia: Incandescent light bulb', 'u' => 'https://en.wikipedia.org/wiki/Incandescent_light_bulb'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'power-company', 'outcome' => 'The city’s lamps and the dynamo on the harbour asked who would own the wire. The station changed hands, on one set of terms.']]]],
            'choices' => [
                [
                    'id' => 'e5-power.public', 'label' => 'Buy the station for the city and set a flat charge per household',
                    'hint' => 'One charge for a home, a little more for a workshop.',
                    'tag' => 'Institution', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The city buys the station and posts one flat charge for every household. The poorest quarters get lamps first, and the station is written into the city’s budget for a generation.',
                    'echo' => 'The city buys the station and sets one flat charge.',
                    'effects' => [
                        'facts' => ['e5.power_public' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'power-company', 'outcome' => 'You bought the station for the city and set one flat charge per household. The lamps reached the poorest quarters first.']]],
                    ],
                ],
                [
                    'id' => 'e5-power.coop', 'label' => 'Sell the station to a coop of households and workshops',
                    'hint' => 'Every lamp-holder is a member with one vote.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Households and workshops buy shares and each member gets one vote. The coop keeps the school’s engineers on the payroll, and the reading of the meter is set by the members’ meeting.',
                    'echo' => 'A coop of households and workshops owns the station.',
                    'effects' => [
                        'facts' => ['e5.power_coop' => true],
                        'vars' => ['exchange' => 2, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'power-company', 'outcome' => 'You sold the station to a coop of households and workshops. One meter, one member, one vote.']]],
                    ],
                ],
                [
                    'id' => 'e5-power.sold', 'label' => 'Sell the school’s holding to a larger firm',
                    'hint' => 'A good price now, and a bigger line to the districts.',
                    'tag' => 'Trade', 'image' => 'diagram-lamp',
                    'outcome' => 'The larger firm buys out the school and runs the line out to the new districts. The lamps come fast, the school books the profit, and the rates are the firm’s own affair.',
                    'echo' => 'The school sells its holding to a larger firm.',
                    'effects' => [
                        'facts' => ['e5.power_sold' => true],
                        'vars' => ['trade' => 2, 'technology' => 2, 'power' => 1],
                        'leads' => ['resolve' => [['id' => 'power-company', 'outcome' => 'You sold the school’s holding in the station to a larger firm. The line went out to the districts fast, on the firm’s rates.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-polytechnic', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1906', 'yearShort' => '1906',
            'title' => 'The Polytechnic',
            'place' => 'Alexandria, the school', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-lamp',
            'condition' => ['any' => [['fact' => 'e5.lamp_school'], ['fact' => 'e5.canal_locks'], ['fact' => 'e5.list_exam'], ['fact' => 'e5.wire_school']]],
            'beats' => [
                'The school is no longer one hall and a shelf. It has workshops, an electrical bench, a class of operators and two hundred students in the evening.',
                'A visitor from the city’s board asks what the school will be in ten years: a laboratory, an evening school for working people, or a place open to the whole city.',
                'The clerk sharpens his pen to write the answer into the city’s register.',
            ],
            'note' => 'Fiction: the school and its visitor are fiction. Documented history: institutes and polytechnics in the late nineteenth and early twentieth centuries joined teaching, laboratory work and evening classes for working people.',
            'deeper' => [
                'A school’s name is decided by what it lets people do, not by its charter.',
                'A laboratory or an evening school opens options in “The Year of the Blockade” and “The Thinking Machine”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Polytechnic', 'u' => 'https://en.wikipedia.org/wiki/Polytechnic'],
                ['t' => 'Wikipedia: Laboratory', 'u' => 'https://en.wikipedia.org/wiki/Laboratory'],
                ['t' => 'Wikipedia: Continuing education', 'u' => 'https://en.wikipedia.org/wiki/Continuing_education'],
            ],
            'choices' => [
                [
                    'id' => 'e5-polytechnic.lab', 'label' => 'Build the electrical and engine laboratories',
                    'hint' => 'Benches, meters and a shop where students build what they measure.',
                    'tag' => 'Science', 'image' => 'diagram-lamp',
                    'outcome' => 'Two laboratories open on the top floor. Students build a small dynamo, a telegraph relay and a pump, and the school’s first research note is printed on the new press.',
                    'echo' => 'The school builds its electrical and engine laboratories.',
                    'effects' => [
                        'facts' => ['e5.poly_lab' => true],
                        'vars' => ['science' => 3, 'technology' => 2],
                    ],
                ],
                [
                    'id' => 'e5-polytechnic.evening', 'label' => 'Open an evening school for people who work by day',
                    'hint' => 'Classes after the workshops close, at the same benches.',
                    'tag' => 'Teaching', 'image' => 'diagram-list',
                    'outcome' => 'The lamps burn late over the school. Draughtsmen, clerks and engine drivers come to class after the workshops close, and the evening roll is longer than the day roll.',
                    'echo' => 'The school opens an evening school for working people.',
                    'effects' => [
                        'facts' => ['e5.poly_evening' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e5-polytechnic.open', 'label' => 'Open the library and the lecture hall to the whole city',
                    'hint' => 'Doors open in the evening, the books on the shelf for any reader.',
                    'tag' => 'Public', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The library opens its doors from four to nine, and a Thursday lecture is free to all. The harbour families take the back rows, and the reading room fills.',
                    'echo' => 'The library and the lecture hall open to the whole city.',
                    'effects' => [
                        'facts' => ['e5.poly_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-war', 'eraId' => 'era-5', 'kind' => 'turning',
            'year' => '1917', 'yearShort' => '1917',
            'title' => 'The Year of the Blockade',
            'place' => 'Alexandria, the harbour', 'realm' => 'The city at war',
            'mood' => 'node', 'plate' => 'diagram-quiet-harbour',
            'beats' => [
                'For three years the great powers of the age have fought each other, and now their ships close every road to the city. Nothing moves by sea without a pass through the blockade.',
                'Families from the coast come in on fishing boats. They fill the harbour quarter and the school yard. Their children have no school, and the school’s laboratories are asked for by the war office.',
                'The heads of the school sign one order this year. The register records that the school was open, lent, or turned into a place for others.',
            ],
            'note' => 'Fiction: the war, the blockade and the school’s war office are fiction set in an invented modern world, and no real named country is involved. Documented history: blockades, displacement and the wartime use of schools and laboratories were features of the twentieth century’s long wars.',
            'deeper' => [
                'A school in wartime decides what its walls are for: teaching, the war, or the people at its gate.',
                'A laboratory or an evening school opens the third option here.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Blockade', 'u' => 'https://en.wikipedia.org/wiki/Blockade'],
                ['t' => 'Wikipedia: History of education', 'u' => 'https://en.wikipedia.org/wiki/History_of_education'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'war-children',
                'question' => 'Families from the blockaded coast fill the harbour. Their children have no school. Who will teach them?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e5-war.open', 'label' => 'Open the school’s benches to the children of the coast',
                    'hint' => 'The day classes run twice as full, and the teachers carry the load.',
                    'tag' => 'Care', 'image' => 'diagram-list',
                    'outcome' => 'The school opens its doors to the coast’s children the next morning. Teachers take two shifts, and the yard is loud at noon with new songs and old ones.',
                    'echo' => 'The school’s benches open to the children of the coast.',
                    'effects' => [
                        'facts' => ['e5.war_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e5-war.labs', 'label' => 'Lend the laboratories to the war office for signal research',
                    'hint' => 'The benches turn to valves, wires and a war office contract.',
                    'tag' => 'Technology', 'image' => 'diagram-telegraph',
                    'outcome' => 'The laboratories are signed over to the war office for signal research. The school is paid for its benches and its technicians, and the classrooms close two afternoons a week.',
                    'echo' => 'The laboratories are lent to the war office for signal research.',
                    'effects' => [
                        'facts' => ['e5.war_labs' => true],
                        'vars' => ['technology' => 2, 'power' => 1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e5-war.hostel', 'label' => 'Turn the polytechnic hall into a school for the coast’s teachers',
                    'hint' => 'Teach the teachers from the coast in one hall, so their schools can open when they go home.',
                    'tag' => 'Institution', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The polytechnic hall becomes a training school for forty teachers from the coast. They sleep on benches wrapped in harbour blankets and spend the day at the blackboard.',
                    'echo' => 'The polytechnic hall becomes a school for the coast’s teachers.',
                    'when' => ['any' => [['fact' => 'e5.poly_lab'], ['fact' => 'e5.poly_evening'], ['fact' => 'e5.poly_open']]],
                    'effects' => [
                        'facts' => ['e5.war_hostel' => true],
                        'vars' => ['institution' => 2, 'exchange' => 2, 'science' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-families', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1921', 'yearShort' => '1921',
            'title' => 'The School on the Quay',
            'place' => 'The harbour quarter', 'realm' => 'The city at peace',
            'mood' => 'node', 'plate' => 'diagram-list',
            'condition' => ['lead' => 'war-children'],
            'beats' => [
                'The war ends and the blockade lifts. Some coast families go home; many stay in the harbour quarter, and their children are still outside the school doors.',
                'The teachers’ league has a camp school in a wooden shed. The city has a new list for free places. The school has its own crowded benches.',
                'The children of the coast are now a row in every register in the city. Someone must write what happens to that row.',
            ],
            'note' => 'Fiction: the families, the league and the school are fiction. Documented history: after war and displacement, the schooling of newcomer children was settled through camp schools, free places and enlarged public systems.',
            'deeper' => [
                'Schooling for newcomers is decided in the first years, and the answer tends to keep.',
                'How you answer opens options at “The Right to Learn”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Compulsory education', 'u' => 'https://en.wikipedia.org/wiki/Compulsory_education'],
                ['t' => 'Wikipedia: Free education', 'u' => 'https://en.wikipedia.org/wiki/Free_education'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'war-children', 'outcome' => 'The children of the blockaded coast were given a place to learn, on the terms the school chose.']]]],
            'choices' => [
                [
                    'id' => 'e5-families.school', 'label' => 'Take the coast’s children into the school’s own classes',
                    'hint' => 'One school, one roll, all the children in the same room.',
                    'tag' => 'Care', 'image' => 'diagram-list',
                    'outcome' => 'The coast’s children enter the school’s own classes. The oldest ones catch up in a year, and the school prints a second reading book for the harbour quarter.',
                    'echo' => 'The coast’s children join the school’s own classes.',
                    'effects' => [
                        'facts' => ['e5.families_school' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'war-children', 'outcome' => 'You took the coast’s children into the school’s own classes. One school, one roll, one reading book.']]],
                    ],
                ],
                [
                    'id' => 'e5-families.league', 'label' => 'Give the teachers’ league funds and rooms for its camp school',
                    'hint' => 'A school of their own in the harbour quarter, helped by the school.',
                    'tag' => 'Teaching', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The school rents two rooms for the teachers’ league and prints its lessons. The camp school keeps its own teachers from the coast, and its first class sits in September.',
                    'echo' => 'The teachers’ league runs a camp school with the school’s funds.',
                    'effects' => [
                        'facts' => ['e5.families_league' => true],
                        'vars' => ['exchange' => 1, 'institution' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'war-children', 'outcome' => 'You gave the teachers’ league money and rooms for its camp school. The coast’s own teachers taught the first class.']]],
                    ],
                ],
                [
                    'id' => 'e5-families.city', 'label' => 'Write the coast’s children into the city’s free lists',
                    'hint' => 'A line in the register that no district clerk can erase.',
                    'tag' => 'Order', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The city adds a line for the coast’s children to every district roll. The schools office prints the new lists, and the harbour quarter’s two schools are fitted with extra benches.',
                    'echo' => 'The coast’s children enter the city’s free lists.',
                    'effects' => [
                        'facts' => ['e5.families_city' => true],
                        'vars' => ['institution' => 2, 'stability' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'war-children', 'outcome' => 'You wrote the coast’s children into the city’s free lists. A line in the register that no clerk could erase.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-charter', 'eraId' => 'era-5', 'kind' => 'turning',
            'year' => '1949', 'yearShort' => '1949',
            'title' => 'The Right to Learn',
            'place' => 'Alexandria, the school hall', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-list',
            'beats' => [
                'After the long war and the blockade, the city writes a new settlement. Its first article is short: every child in the city has a right to a school.',
                'The city council asks the school to say how that right should be kept: a free public school in every district with the school’s examiners, a school that works with the guilds, or one civic polytechnic with a public exam and a place for every applicant.',
                'The charter will be printed on one broadsheet and nailed to every school door.',
            ],
            'note' => 'Fiction: the charter, the council and the school are fiction. Documented history: compulsory and free education spread through the nineteenth and twentieth centuries, and the shape of public systems was argued between examiners, local boards and employers.',
            'deeper' => [
                'A right to learn is easy to write and hard to keep. The charter decides who counts the children and who pays for the room.',
                'The answers to the list in “The List of Names” decide which drafts can be proposed here.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Free education', 'u' => 'https://en.wikipedia.org/wiki/Free_education'],
                ['t' => 'Wikipedia: Compulsory education', 'u' => 'https://en.wikipedia.org/wiki/Compulsory_education'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'school-map',
                'question' => 'The charter says every district gets a school. Who will decide what those schools teach?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e5-charter.free', 'label' => 'A free public school in every district, with the school’s examiners',
                    'hint' => 'One standard, one examination, a place for every child in its own quarter.',
                    'tag' => 'Institution', 'image' => 'diagram-list',
                    'outcome' => 'The charter is printed with the school’s examination and one district school to every quarter. The city pays the teachers, and the school’s examiners travel from door to door.',
                    'echo' => 'The charter gives every district a free school with the school’s examiners.',
                    'when' => ['any' => [['fact' => 'e5.list_exam'], ['fact' => 'e5.list_office']]],
                    'effects' => [
                        'facts' => ['e5.charter_free' => true],
                        'vars' => ['institution' => 2, 'exchange' => 2, 'stability' => 1],
                    ],
                ],
                [
                    'id' => 'e5-charter.work', 'label' => 'A school that works: workshops for the guilds’ list and evening classes',
                    'hint' => 'Half day at the bench, half day at the school, a trade at the end.',
                    'tag' => 'Trade', 'image' => 'diagram-telegraph',
                    'outcome' => 'The charter is printed with the workshops at its heart. Every district school gets a bench room, and the guilds sit with the teachers on the board of trades.',
                    'echo' => 'The charter joins the district schools to the workshops and the guilds’ list.',
                    'when' => ['fact' => 'e5.list_guild'],
                    'effects' => [
                        'facts' => ['e5.charter_work' => true],
                        'vars' => ['trade' => 2, 'technology' => 1, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e5-charter.fed', 'label' => 'One civic polytechnic with a public exam and a place for every applicant',
                    'hint' => 'The school becomes the city’s college, with one exam at its gate.',
                    'tag' => 'Knowledge', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The charter names one civic polytechnic and one public examination. The school becomes its first college, and for the first time the city writes the school’s name beside the word “public”.',
                    'echo' => 'The charter makes the school the city’s civic polytechnic.',
                    'effects' => [
                        'facts' => ['e5.charter_fed' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-map', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1958', 'yearShort' => '1958',
            'title' => 'The Printed Course',
            'place' => 'The city’s district schools', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-list',
            'condition' => ['lead' => 'school-map'],
            'beats' => [
                'Twenty district schools now open their doors to five thousand children. Each one teaches from a different list, and each district says its list is the right one.',
                'Three plans reach the school’s desk: one printed course written by the school for every district; one public examination for all; or a course written by each district with the school’s help.',
                'The first school year under the charter begins in three months.',
            ],
            'note' => 'Fiction: the districts, the course and the school are fiction. Documented history: public school systems in the twentieth century argued over a national curriculum, standardised examinations and local control of what is taught.',
            'deeper' => [
                'Who writes the course decides what a child in the next quarter learns about the city, the sea and the past.',
                'How you answer opens options at “The Thinking Machine”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Curriculum', 'u' => 'https://en.wikipedia.org/wiki/Curriculum'],
                ['t' => 'Wikipedia: Standardized test', 'u' => 'https://en.wikipedia.org/wiki/Standardized_test'],
                ['t' => 'Wikipedia: Examination', 'u' => 'https://en.wikipedia.org/wiki/Examination'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'school-map', 'outcome' => 'The charter gave every district a school. The question of who would decide what those schools teach was settled on one plan.']]]],
            'choices' => [
                [
                    'id' => 'e5-map.school', 'label' => 'One printed course written by the school for every district',
                    'hint' => 'The same book and the same map in every room in the city.',
                    'tag' => 'Knowledge', 'image' => 'diagram-list',
                    'outcome' => 'The school writes one course and prints it on its own press. The same book, the same map and the same history open in every district on the same day, and the school sends inspectors to hear the recitations.',
                    'echo' => 'The school writes one printed course for every district.',
                    'effects' => [
                        'facts' => ['e5.map_school' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'school-map', 'outcome' => 'You wrote one printed course for every district. The same book, the same map, the same history in every room.']]],
                    ],
                ],
                [
                    'id' => 'e5-map.exam', 'label' => 'One public examination for all districts, and let teachers teach as they can',
                    'hint' => 'The exam is the standard, the classroom is the teacher’s own.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A public examination board is set up with the school’s examiners on it. Teachers choose their own books, and the first year’s results are read aloud in the council hall.',
                    'echo' => 'One public examination sets the standard for every district.',
                    'effects' => [
                        'facts' => ['e5.map_exam' => true],
                        'vars' => ['institution' => 2, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'school-map', 'outcome' => 'You set one public examination for all districts and let teachers teach with their own books.']]],
                    ],
                ],
                [
                    'id' => 'e5-map.local', 'label' => 'Each district writes its own course, with the school’s help',
                    'hint' => 'A harbour district teaches the sea; a workshop district teaches engines.',
                    'tag' => 'Exchange', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'Each district’s teachers write their own course, with one shelf of the school’s books behind them. The harbour schools study tides and charts, the workshop schools study engines, and the school prints what they write.',
                    'echo' => 'Each district writes its own course with the school’s help.',
                    'effects' => [
                        'facts' => ['e5.map_local' => true],
                        'vars' => ['exchange' => 2, 'stability' => 1, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'school-map', 'outcome' => 'You let each district write its own course with the school’s help. The harbour schools studied tides, the workshop schools studied engines.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-machine', 'eraId' => 'era-5', 'kind' => 'turning',
            'year' => '1978', 'yearShort' => '1978',
            'title' => 'The Thinking Machine',
            'place' => 'Alexandria, the school', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-machine',
            'beats' => [
                'Cabinets of tape and a small screen arrive in a wooden crate marked “handle with care”. The machine can keep the record of every student in the city and sort it in seconds.',
                'The registrar wants it for student records. The research lab wants it for the questions its students cannot finish in a term. The city’s offices want one shared machine to plan water, buses and rates.',
                'The machine hums in its crate while the heads of the school decide where it will stand.',
            ],
            'note' => 'Fiction: the machine, the registrar and the city offices are fiction. Documented history: computers entered universities and government offices from the 1950s to the 1970s, first as room-sized machines with tape and punch cards, then as shared services.',
            'deeper' => [
                'A machine that keeps records changes who can see them. Where it stands decides who makes the rules about them.',
                'A laboratory or an evening school opens the third route here, and the computer opens options at “The Open Network”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Computer', 'u' => 'https://en.wikipedia.org/wiki/Computer'],
                ['t' => 'Wikipedia: History of computing hardware', 'u' => 'https://en.wikipedia.org/wiki/History_of_computing_hardware'],
                ['t' => 'Wikipedia: Punched card', 'u' => 'https://en.wikipedia.org/wiki/Punched_card'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'machine-records',
                'question' => 'The new computer can hold the record of every student in the city. Who will be allowed to read it?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e5-machine.registry', 'label' => 'Put the machine in the registrar’s office for student records',
                    'hint' => 'One roll of every student, sorted in seconds.',
                    'tag' => 'Record', 'image' => 'diagram-machine',
                    'outcome' => 'The machine stands beside the registrar’s cabinet. Every student’s name, class and marks go onto the tape, and the registrar stops carrying ledgers between rooms.',
                    'echo' => 'The machine stands in the registrar’s office for student records.',
                    'effects' => [
                        'facts' => ['e5.machine_registry' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e5-machine.lab', 'label' => 'Give the machine to the research lab',
                    'hint' => 'Students program it for engines, tides and the movement of the stars.',
                    'tag' => 'Science', 'image' => 'diagram-lamp',
                    'outcome' => 'The machine stands in the lab with a rota of students beside it. They program it for the tides, the engines and the last hundred years of the city’s weather, and the first results run all night.',
                    'echo' => 'The machine goes to the research lab.',
                    'when' => ['any' => [['fact' => 'e5.poly_lab'], ['fact' => 'e5.poly_evening'], ['fact' => 'e5.poly_open']]],
                    'effects' => [
                        'facts' => ['e5.machine_lab' => true],
                        'vars' => ['science' => 3, 'technology' => 2, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e5-machine.city', 'label' => 'Share one machine with the city’s offices',
                    'hint' => 'A rota of departments, one machine, one set of rules.',
                    'tag' => 'Institution', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The school and the city each pay half and share the machine on a rota. The offices bring their water ledgers and rate books, and the tape is kept in a small room with two locks.',
                    'echo' => 'The school shares one machine with the city’s offices.',
                    'effects' => [
                        'facts' => ['e5.machine_city' => true],
                        'vars' => ['institution' => 2, 'technology' => 1, 'exchange' => 2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-records', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '1984', 'yearShort' => '1984',
            'title' => 'The Student Records',
            'place' => 'Alexandria, the registrar’s office', 'realm' => 'The city',
            'mood' => 'node', 'plate' => 'diagram-machine',
            'condition' => ['lead' => 'machine-records'],
            'beats' => [
                'The machine now holds the record of every student in the city: names, addresses, marks, and notes on a few. A printout takes four minutes to run.',
                'A student asks to see her own page. The registrar says the notes are written for teachers, not for students. The city’s planning office asks for the addresses to plan a new bus route.',
                'Who reads the record is written on one sheet of instructions that goes up beside the machine.',
            ],
            'note' => 'Fiction: the records, the student and the registrar are fiction. Documented history: computers made student and citizen records easy to sort, and the 1970s and 1980s saw the first rules on data privacy and access to personal files.',
            'deeper' => [
                'A record is not the truth about a person. It is what the person who writes the rules wanted remembered.',
                'An open or shared record opens the end rule of Era V.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Database', 'u' => 'https://en.wikipedia.org/wiki/Database'],
                ['t' => 'Wikipedia: Information privacy', 'u' => 'https://en.wikipedia.org/wiki/Information_privacy'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'machine-records', 'outcome' => 'The computer kept the record of every student. The school set the rules on who could read it.']]]],
            'choices' => [
                [
                    'id' => 'e5-records.open', 'label' => 'Students may read their own page, with a reason for every note',
                    'hint' => 'Open the file to the student it is about.',
                    'tag' => 'Public', 'image' => 'diagram-machine',
                    'outcome' => 'Students read their own page and may add one line of reply beside any note. Teachers say the records are more careful now, and three mistakes are struck out in the first term.',
                    'echo' => 'Students may read their own page, with a reason for every note.',
                    'effects' => [
                        'facts' => ['e5.records_open' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-records', 'outcome' => 'You opened the file: students could read their own page, and every note had a reason beside it.']]],
                    ],
                ],
                [
                    'id' => 'e5-records.private', 'label' => 'Seal the pages for the student’s life',
                    'hint' => 'Teachers and the registrar only; the file stays closed.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The pages are sealed for the student’s life. Only the registrar and the class teacher may open them, and the printout is locked in the small room with two locks.',
                    'echo' => 'The student pages are sealed for the student’s life.',
                    'effects' => [
                        'facts' => ['e5.records_private' => true],
                        'vars' => ['stability' => 2, 'institution' => 2],
                        'leads' => ['resolve' => [['id' => 'machine-records', 'outcome' => 'You sealed the pages for the student’s life. Only the registrar and the class teacher could open them.']]],
                    ],
                ],
                [
                    'id' => 'e5-records.shared', 'label' => 'Share the records with the city’s planning office',
                    'hint' => 'Addresses help plan buses, water and new schools.',
                    'tag' => 'Technology', 'image' => 'diagram-network',
                    'outcome' => 'The planning office gets the records on a strict schedule. A bus route reaches two streets that had none, and a new school is planned in the fastest-growing quarter.',
                    'echo' => 'The records are shared with the city’s planning office.',
                    'effects' => [
                        'facts' => ['e5.records_shared' => true],
                        'vars' => ['institution' => 2, 'technology' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'machine-records', 'outcome' => 'You shared the records with the city’s planning office. A bus route and a new school came out of the printout.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-net', 'eraId' => 'era-5', 'kind' => 'turning',
            'year' => '2004', 'yearShort' => '2004',
            'title' => 'The Open Network',
            'place' => 'Alexandria, the school', 'realm' => 'The city and the network',
            'mood' => 'node', 'plate' => 'diagram-network',
            'beats' => [
                'The network reaches every desk in the school and every phone in the city. A page of the catalogue, a lecture or a whole book can now leave the city in a second.',
                'The school has to decide who will do the copying and who decides what goes online: the students, a company that scans for a fee, or the computer lab.',
                'At the same time the machine learns to write and to remember far more than the school can check, and the ledger moves from paper onto every screen in the city. The era closes with three questions open.',
            ],
            'note' => 'Fiction: the network, the company and the school are fiction set in an invented modern world with no real named countries. Documented history: the Internet and the World Wide Web reached universities and homes from the 1990s, and digital libraries and online catalogues changed who could read a library’s shelf.',
            'deeper' => [
                'A network is a copy machine with no walls. What the school puts on it can be read everywhere, and so can every mistake.',
                'The computer lab or a shared city machine opens the third route here.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Internet', 'u' => 'https://en.wikipedia.org/wiki/Internet'],
                ['t' => 'Wikipedia: World Wide Web', 'u' => 'https://en.wikipedia.org/wiki/World_Wide_Web'],
                ['t' => 'Wikipedia: Digital library', 'u' => 'https://en.wikipedia.org/wiki/Digital_library'],
            ],
            'effects' => ['leads' => ['open' => [
                ['id' => 'open-archive', 'question' => 'The network can carry the school’s catalogue and its lectures out of the city in a second. Who will decide what goes online?'],
                ['id' => 'machine-keeper', 'question' => 'A machine now writes and remembers more than any library. Who is answerable for what it keeps when the people who built it are gone?'],
                ['id' => 'open-ledger', 'question' => 'The school’s ledger now lives on every phone in the city. Who will keep it true when anyone can copy it?'],
            ]]],
            'choices' => [
                [
                    'id' => 'e5-net.students', 'label' => 'Let the students copy the catalogue onto the network',
                    'hint' => 'A student’s project, done in the evenings, one book at a time.',
                    'tag' => 'Exchange', 'image' => 'diagram-network',
                    'outcome' => 'A student team scans the catalogue in the evening and keys the entries by hand. Within a year every book on the shelf can be found from a phone, and the project has its own corner of the lab.',
                    'echo' => 'Students copy the catalogue onto the network.',
                    'effects' => [
                        'facts' => ['e5.net_students' => true],
                        'vars' => ['exchange' => 2, 'science' => 1, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e5-net.firm', 'label' => 'Let a company scan the books for a fee',
                    'hint' => 'Fast scanners, a fee per book, and a company that holds the files.',
                    'tag' => 'Trade', 'image' => 'diagram-machine',
                    'outcome' => 'A company brings two scanners into the reading room and scans a shelf a week for a fee. The catalogue goes online quickly, and the scans sit on the company’s own machines.',
                    'echo' => 'A company scans the books for a fee.',
                    'effects' => [
                        'facts' => ['e5.net_firm' => true],
                        'vars' => ['trade' => 2, 'technology' => 1, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e5-net.lab', 'label' => 'The computer lab builds an open archive, free to all',
                    'hint' => 'No fee. The lab writes the software and keeps the archive open.',
                    'tag' => 'Science', 'image' => 'diagram-lamp',
                    'outcome' => 'The lab builds the archive itself and opens it to all. Every book the school holds can be read from any district, and the lab’s students write the system and the rules for it.',
                    'echo' => 'The computer lab builds an open archive, free to all.',
                    'when' => ['any' => [['fact' => 'e5.machine_lab'], ['fact' => 'e5.machine_city']]],
                    'effects' => [
                        'facts' => ['e5.net_lab' => true],
                        'vars' => ['science' => 2, 'exchange' => 3, 'technology' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-catalogue', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '2008', 'yearShort' => '2008',
            'title' => 'The Student Catalogue',
            'place' => 'The school’s reading room', 'realm' => 'The city and the network',
            'mood' => 'node', 'plate' => 'diagram-network',
            'condition' => ['fact' => 'e5.net_students'],
            'beats' => [
                'The student catalogue now lists every book in the school, and students in three districts look it up every evening.',
                'A teacher finds two wrong entries, and a student asks to add a note beside a poem she has read. Other district schools ask for a copy of the whole catalogue.',
                'The student team sits around a table with the head of the library and decides how the catalogue is kept.',
            ],
            'note' => 'Fiction: the catalogue, the students and the library are fiction. Documented history: online public access catalogues and digital library projects from the 1990s opened library shelves to readers outside the building.',
            'deeper' => [
                'A catalogue is a promise that the shelf is where it says it is. Keeping it true is the whole work.',
                'How you answer feeds the Era V end rule. The next era waits on two other questions.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Online public access catalog', 'u' => 'https://en.wikipedia.org/wiki/Online_public_access_catalog'],
                ['t' => 'Wikipedia: Library catalog', 'u' => 'https://en.wikipedia.org/wiki/Library_catalog'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'The network carried the school’s catalogue out of the city, and the student team set the rules for it.']]]],
            'choices' => [
                [
                    'id' => 'e5-catalogue.check', 'label' => 'Every entry checked by a teacher, with the student’s name on the work',
                    'hint' => 'Slow, careful, and signed.',
                    'tag' => 'Record', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Every entry goes through a teacher’s hands and carries the student’s name. The catalogue grows more slowly, and the wrong entries disappear.',
                    'echo' => 'Every catalogue entry is checked by a teacher.',
                    'effects' => [
                        'facts' => ['e5.catalogue_check' => true],
                        'vars' => ['science' => 1, 'institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You had every entry of the student catalogue checked by a teacher and signed by the student who made it.']]],
                    ],
                ],
                [
                    'id' => 'e5-catalogue.open', 'label' => 'Let any reader add a note beside a book',
                    'hint' => 'A note from a reader, marked as a reader’s note.',
                    'tag' => 'Public', 'image' => 'diagram-network',
                    'outcome' => 'Any reader may add a note beside a book, marked with the reader’s own name. The notes fill quickly with corrections and reading advice, and two wrong entries are fixed within a week.',
                    'echo' => 'Any reader may add a note beside a book.',
                    'effects' => [
                        'facts' => ['e5.catalogue_open' => true],
                        'vars' => ['exchange' => 3, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You let any reader add a note beside a book in the student catalogue. Two wrong entries were fixed within a week.']]],
                    ],
                ],
                [
                    'id' => 'e5-catalogue.copy', 'label' => 'Send a copy of the catalogue to every district school',
                    'hint' => 'Every district school can search the same shelves.',
                    'tag' => 'Institution', 'image' => 'diagram-list',
                    'outcome' => 'A copy of the catalogue goes to every district school, and each one may ask for books by the school’s van. The van does two rounds a week and the requests are read aloud in every staff room.',
                    'echo' => 'A copy of the catalogue goes to every district school.',
                    'effects' => [
                        'facts' => ['e5.catalogue_copy' => true],
                        'vars' => ['exchange' => 2, 'institution' => 2],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You sent a copy of the student catalogue to every district school, with a van to bring the books.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-lectures', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '2008', 'yearShort' => '2008',
            'title' => 'The Open Lectures',
            'place' => 'Alexandria, the lecture hall', 'realm' => 'The city and the network',
            'mood' => 'node', 'plate' => 'diagram-network',
            'condition' => ['fact' => 'e5.net_lab'],
            'beats' => [
                'The open archive is running. A lecture in the hall now goes out on the network as it is spoken, and students in the harbour quarter watch from their phones.',
                'The lab’s students ask what the lectures are for: free to all with the examination only in person, a written record for those who finish, or the lecture rooms kept open in the evening for the city.',
                'The first term of open lectures begins on Monday.',
            ],
            'note' => 'Fiction: the archive, the lab and the lectures are fiction. Documented history: open access and online course projects from the 1990s and 2000s put lectures and papers online and argued about credit and certification.',
            'deeper' => [
                'A lecture is easy to give away. What a student earns for finishing it is a question about institutions.',
                'How you answer feeds the Era V end rule. The next era waits on two other questions.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Open access', 'u' => 'https://en.wikipedia.org/wiki/Open_access'],
                ['t' => 'Wikipedia: Digital library', 'u' => 'https://en.wikipedia.org/wiki/Digital_library'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'The lab’s open archive carried the school’s lectures out of the city, free to all.']]]],
            'choices' => [
                [
                    'id' => 'e5-lectures.free', 'label' => 'Lectures free to all, with the examination only in person',
                    'hint' => 'Anyone may listen. The paper and the clock are in the hall.',
                    'tag' => 'Public', 'image' => 'diagram-network',
                    'outcome' => 'Anyone may listen to any lecture, free. The examination is still sat in person on a paper in the hall, and the hall is fuller than ever on examination day.',
                    'echo' => 'Lectures are free to all, with the examination only in person.',
                    'effects' => [
                        'facts' => ['e5.lectures_free' => true],
                        'vars' => ['exchange' => 3, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You made the open lectures free to all and kept the examination in person in the hall.']]],
                    ],
                ],
                [
                    'id' => 'e5-lectures.cert', 'label' => 'A written record for every student who finishes',
                    'hint' => 'Listen for free; earn a certificate by the exercises.',
                    'tag' => 'Institution', 'image' => 'diagram-list',
                    'outcome' => 'Listeners sign up by name, do the exercises and sit a short examination at the end. Those who finish get a written record, and the first two hundred come from workshop benches across the city.',
                    'echo' => 'A written record goes to every student who finishes a lecture course.',
                    'effects' => [
                        'facts' => ['e5.lectures_cert' => true],
                        'vars' => ['institution' => 2, 'exchange' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You gave a written record to every student who finished an open lecture course.']]],
                    ],
                ],
                [
                    'id' => 'e5-lectures.keep', 'label' => 'Keep the lecture rooms open in the evening for the city',
                    'hint' => 'A speaker every evening, a chair for anyone who walks in.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The lecture rooms stay open from six to nine with a speaker every evening. The harbour watch, the workshop apprentices and two classes of schoolchildren take the front rows.',
                    'echo' => 'The lecture rooms stay open in the evening for the city.',
                    'effects' => [
                        'facts' => ['e5.lectures_keep' => true],
                        'vars' => ['exchange' => 2, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You kept the lecture rooms open in the evening for the city. A speaker every evening, a chair for anyone.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-market', 'eraId' => 'era-5', 'kind' => 'discovery',
            'year' => '2008', 'yearShort' => '2008',
            'title' => 'The Scanned Books',
            'place' => 'Alexandria, the reading room', 'realm' => 'The city and the network',
            'mood' => 'node', 'plate' => 'diagram-machine',
            'condition' => ['fact' => 'e5.net_firm'],
            'beats' => [
                'The company’s scanners have finished the shelf. Every book in the school now has a scan, and the company holds the files on its own machines.',
                'The company offers three ways to go on: the city buys the scans and opens them to all, readers pay a subscription, or the scans stay the company’s own property.',
                'The reading room is quiet. Two students wait at the desk to ask if they may read a book from home.',
            ],
            'note' => 'Fiction: the company, the scans and the school are fiction. Documented history: mass book scanning and digital libraries grew from the 1990s, and copyright, ownership and public access were argued over in every case.',
            'deeper' => [
                'A scan is a copy with an owner. Who owns the copy decides who may read the book.',
                'How you answer feeds the Era V end rule. The next era waits on two other questions.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Digital library', 'u' => 'https://en.wikipedia.org/wiki/Digital_library'],
                ['t' => 'Wikipedia: Open access', 'u' => 'https://en.wikipedia.org/wiki/Open_access'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'A company scanned the school’s books for a fee, and the school decided what would become of the files.']]]],
            'choices' => [
                [
                    'id' => 'e5-market.buy', 'label' => 'Buy the scans back for the city and open them to all',
                    'hint' => 'A price paid once, then a book free to every phone.',
                    'tag' => 'Public', 'image' => 'diagram-network',
                    'outcome' => 'The city and the school buy back the scans and open them to all. A baker in the harbour quarter reads the school’s old history of the canal on her phone in the evening.',
                    'echo' => 'The scans are bought back for the city and opened to all.',
                    'effects' => [
                        'facts' => ['e5.market_buy' => true],
                        'vars' => ['exchange' => 3, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You bought the scans back for the city and opened them to all. A baker read the school’s history of the canal on her phone.']]],
                    ],
                ],
                [
                    'id' => 'e5-market.rent', 'label' => 'Let readers pay a small subscription to read the scans',
                    'hint' => 'A small yearly fee, shared with the school.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Readers pay a small yearly fee and the company shares the money with the school. Three thousand subscriptions start in the first year, and the company lowers the price for students.',
                    'echo' => 'Readers pay a small subscription to read the scans.',
                    'effects' => [
                        'facts' => ['e5.market_rent' => true],
                        'vars' => ['trade' => 2, 'exchange' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You set a small yearly subscription for readers of the scanned books, shared with the school.']]],
                    ],
                ],
                [
                    'id' => 'e5-market.close', 'label' => 'Leave the scans in the company’s hands',
                    'hint' => 'No money spent, no files owned, and the books remain on the company’s machines.',
                    'tag' => 'Independence', 'image' => 'diagram-machine',
                    'outcome' => 'The scans stay with the company. The school keeps its paper books and its own catalogue, and asks the company each time it wants a file back.',
                    'echo' => 'The scans stay in the company’s hands.',
                    'effects' => [
                        'facts' => ['e5.market_close' => true],
                        'vars' => ['stability' => 1, 'trade' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'open-archive', 'outcome' => 'You left the scans in the company’s hands and kept the paper books as the school’s own.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e5-ledger', 'eraId' => 'era-5', 'kind' => 'chapter-end',
            'year' => '2026', 'yearShort' => 'today',
            'title' => 'The Ledger of Wires and Networks',
            'place' => 'Alexandria, the school', 'realm' => 'The modern city',
            'mood' => 'ending', 'plate' => 'diagram-network',
            'beats' => [
                'One hundred and seventy years have passed since the engine pulled its first wagons from the quay. The school has laid rails, taught operators, lit the city, kept its doors open in war and written a charter with the city.',
                'The ledger is now on every phone in the city, and machines write and remember more than any library. The city asks the school two questions that the school cannot yet answer.',
                'On the screen lie the questions answered, and the two the school still cannot close.',
            ],
            'note' => 'Fiction: this invented modern world, its city, its wars and its school are fiction, and no real named country appears in it. Documented history: the technologies named across Era V (railways, the telegraph, electric light, the computer and the network) are real developments of the modern age. This ledger scene closes Era V. The next era is an outline for a later stage and not playable yet.',
            'deeper' => [
                'Era V ends here. The two questions left open on this card point toward Era VI, which is an outline for a later stage and not playable yet.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Digital preservation', 'u' => 'https://en.wikipedia.org/wiki/Digital_preservation'],
                ['t' => 'Wikipedia: Artificial intelligence', 'u' => 'https://en.wikipedia.org/wiki/Artificial_intelligence'],
                ['t' => 'Wikipedia: Information society', 'u' => 'https://en.wikipedia.org/wiki/Information_society'],
            ],
            'card' => [
                'next' => 'Next, you will see: who answers for what the machine remembers when its makers are gone, and who keeps the city’s open ledger true when anyone can copy it.',
                'lead' => 'machine-keeper',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [
        [
            /* Entering Era V: what the Era IV choices left behind is read here. */
            'id' => 'e5-enter-press', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e4.type_own'], ['fact' => 'e4.bulaq_printers'], ['fact' => 'e4.gazette_kept']]]]],
            'then' => ['vars' => ['technology' => 2], 'note' => 'Era IV ended with a school press or printers at Bulaq, so Era V opens with printing in the school’s own hands.'],
        ],
        [
            'id' => 'e5-enter-schools', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e4.bulaq_handed'], ['fact' => 'e4.bulaq_branch']]]]],
            'then' => ['vars' => ['institution' => 1], 'note' => 'Era IV ended with the school’s books and teachers in the ruler’s new schools or an evening branch, so Era V opens close to the city’s classrooms.'],
        ],
        [
            'id' => 'e5-end-network', 'stage' => 'era-end',
            'when' => ['all' => [
                ['any' => [['fact' => 'e5.catalogue_copy'], ['fact' => 'e5.lectures_free'], ['fact' => 'e5.market_buy']]],
                ['any' => [['fact' => 'e5.records_open'], ['fact' => 'e5.records_shared']]],
            ]],
            'then' => ['vars' => ['exchange' => 3, 'science' => 1], 'note' => 'The school opened its records and shared its archive with the city, so Era V ends with the school’s knowledge in more hands than its own.'],
        ],
    ],
];
