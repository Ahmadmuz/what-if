<?php
/**
 * WHAT IF? — short play text for Era V: The Modern World.
 *
 * Same contract as data/timeline/cuts.php: short play beats (<= 50 words,
 * <= 3 sentences), choice labels (<= 8 words), and a 4–6 word picture caption.
 * Full original beats remain in archive_beats; notes, deeper notes and sources
 * are untouched. Every original echo in Era V is 13 words or fewer, so the
 * UI can use it as the one-line result; no 'result' overrides are needed.
 */
declare(strict_types=1);

return [
    'scenes' => [
        'e5-road' => [
            'caption' => 'Beam engine at a sugar mill',
            'beats' => [
                ['t' => 'The school’s engine pulls four wagons to the canal in half a day.'],
                ['t' => 'Camels stand idle as shippers, pilots and the ruler’s agents claim the new road.'],
                ['t' => 'The school holds the engine’s drawings and two men who can run it.'],
            ],
            'choices' => [
                'e5-road.rail' => ['label' => 'Lay rails from quay to canal'],
                'e5-road.company' => ['label' => 'Give engine to company for shares'],
                'e5-road.public' => ['label' => 'Run engine and road as public works'],
            ],
        ],
        'e5-list' => [
            'caption' => 'Diagram of the list of names',
            'beats' => [
                ['t' => 'New schools teach by printed course and public examination, but one list decides who enters.'],
                ['t' => 'The schoolmasters hold the exam papers, the schools office the rolls, the guilds the workshops.'],
                ['t' => 'The list hangs blank; every family watches the pen.'],
            ],
            'choices' => [
                'e5-list.exam' => ['label' => 'Schoolmasters write the list by examination'],
                'e5-list.office' => ['label' => 'Schools office writes list by district roll'],
                'e5-list.guild' => ['label' => 'Guilds write list by workshop and trade'],
            ],
        ],
        'e5-wire' => [
            'caption' => 'Morse telegraph apparatus in a museum',
            'beats' => [
                ['t' => 'A copper wire runs from the harbour office to the school roof, carrying a message in a minute.'],
                ['t' => 'The operator lets a student tap the short and long marks of the code.'],
                ['t' => 'Three want the wire: the harbour office, a message company and the school’s own class.'],
            ],
            'choices' => [
                'e5-wire.harbour' => ['label' => 'First line: harbour office to custom quay'],
                'e5-wire.school' => ['label' => 'Teach operators to read and send code'],
                'e5-wire.leased' => ['label' => 'Lease wire yearly to a company'],
            ],
        ],
        'e5-canal' => [
            'caption' => 'Fleet at the Suez Canal opening',
            'beats' => [
                ['t' => 'After ten years of digging, the canal is open and ships pass from sea to sea.'],
                ['t' => 'The canal company needs lock-keepers, draughtsmen and clerks, and everyone wants the school’s maps.'],
                ['t' => 'The school has one term to decide its part at the gate.'],
            ],
            'choices' => [
                'e5-canal.locks' => ['label' => 'Open a locks and engines school'],
                'e5-canal.office' => ['label' => 'Take canal company’s freight desk'],
                'e5-canal.maps' => ['label' => 'Sell the survey maps and stay out'],
            ],
        ],
        'e5-freight' => [
            'caption' => 'A double octuple newspaper press',
            'beats' => [
                ['t' => 'The freight ledger records every ship, cargo and canal fee, but only the gate clerks can read it.'],
                ['t' => 'The shippers’ guild wants to see it; an engineer wants dues pooled with the water fund.'],
                ['t' => 'A teacher wants one printed sheet of rates for every quay.'],
            ],
            'choices' => [
                'e5-freight.open' => ['label' => 'Print freight rates for every quay'],
                'e5-freight.share' => ['label' => 'Share the ledger with the shippers’ guild'],
                'e5-freight.pool' => ['label' => 'Pool canal dues with the water fund'],
            ],
        ],
        'e5-lamp' => [
            'caption' => 'Steam turbine generator, museum object',
            'beats' => [
                ['t' => 'A dynamo turns in the harbour station house, and arc lamps end a thousand years of darkness.'],
                ['t' => 'Three plans: school builds and trains; a company builds; harbour board runs.'],
                ['t' => 'Who owns the wire decides who sits in the light and who pays.'],
            ],
            'choices' => [
                'e5-lamp.school' => ['label' => 'School builds dynamo and trains wiremen'],
                'e5-lamp.firm' => ['label' => 'Private company builds station; school buys shares'],
                'e5-lamp.civic' => ['label' => 'Harbour board runs station for city'],
            ],
        ],
        'e5-power' => [
            'caption' => 'Diagram of the city of lamps',
            'beats' => [
                ['t' => 'The meter counts every lamp, and the station’s owner is selling out.'],
                ['t' => 'Three buyers wait: the city, a coop of households and workshops, and a larger firm.'],
                ['t' => 'The dynamo turns while they argue; someone will own the wire before winter.'],
            ],
            'choices' => [
                'e5-power.public' => ['label' => 'City buys station; flat charge per household'],
                'e5-power.coop' => ['label' => 'Sell station to a members’ coop'],
                'e5-power.sold' => ['label' => 'Sell school’s holding to a larger firm'],
            ],
        ],
        'e5-polytechnic' => [
            'caption' => 'Diagram of the city of lamps',
            'beats' => [
                ['t' => 'The school now has workshops, an electrical bench, an operators’ class and two hundred evening students.'],
                ['t' => 'A visitor asks what it will become: a laboratory, an evening school, or a place open to all.'],
                ['t' => 'The clerk sharpens his pen for the city’s register.'],
            ],
            'choices' => [
                'e5-polytechnic.lab' => ['label' => 'Build electrical and engine laboratories'],
                'e5-polytechnic.evening' => ['label' => 'Open an evening school for working people'],
                'e5-polytechnic.open' => ['label' => 'Open library and lecture hall to all'],
            ],
        ],
        'e5-war' => [
            'caption' => 'A quiet house by the harbour',
            'beats' => [
                ['t' => 'For three years great powers have fought, and their ships now close every sea road to the city.'],
                ['t' => 'Families from the coast fill the harbour quarter; their children have no school.'],
                ['t' => 'The war office wants the laboratories, and the school must sign one order.'],
            ],
            'choices' => [
                'e5-war.open' => ['label' => 'Open school benches to coast children'],
                'e5-war.labs' => ['label' => 'Lend labs to war office for signals'],
                'e5-war.hostel' => ['label' => 'Turn polytechnic hall into teachers’ school'],
            ],
        ],
        'e5-families' => [
            'caption' => 'Diagram of the list of names',
            'beats' => [
                ['t' => 'The war ends and the blockade lifts; many coast families stay in the harbour quarter.'],
                ['t' => 'Their children are still outside the doors, and the teachers’ league runs a camp school in a shed.'],
                ['t' => 'The city has a new list for free places; the school has crowded benches.'],
            ],
            'choices' => [
                'e5-families.school' => ['label' => 'Take coast children into the school’s classes'],
                'e5-families.league' => ['label' => 'Fund the teachers’ league camp school'],
                'e5-families.city' => ['label' => 'Add coast children to city free lists'],
            ],
        ],
        'e5-charter' => [
            'caption' => 'A classroom in Endicott, about 1900',
            'beats' => [
                ['t' => 'After war and blockade, the city’s new charter says every child has a right to a school.'],
                ['t' => 'The council asks how to keep it: district schools with examiners, guild workshops, or one civic polytechnic.'],
                ['t' => 'The charter will be printed on one broadsheet for every school door.'],
            ],
            'choices' => [
                'e5-charter.free' => ['label' => 'Free district schools with school examiners'],
                'e5-charter.work' => ['label' => 'School with guild workshops and evening classes'],
                'e5-charter.fed' => ['label' => 'Civic polytechnic, public exam, places for all'],
            ],
        ],
        'e5-map' => [
            'caption' => 'Diagram of the list of names',
            'beats' => [
                ['t' => 'Twenty district schools now teach five thousand children, each from a different list.'],
                ['t' => 'Three plans: one printed course from the school, one public examination, or a course written by each district.'],
                ['t' => 'The first school year under the charter begins in three months.'],
            ],
            'choices' => [
                'e5-map.school' => ['label' => 'One printed course for all districts'],
                'e5-map.exam' => ['label' => 'One public exam; teachers choose their books'],
                'e5-map.local' => ['label' => 'Districts write courses with school help'],
            ],
        ],
        'e5-machine' => [
            'caption' => 'ENIAC and two of its programmers',
            'beats' => [
                ['t' => 'Cabinets of tape and a small screen arrive in a crate marked “handle with care”.'],
                ['t' => 'The machine can keep every student’s record and sort the whole city in seconds.'],
                ['t' => 'The registrar, the research lab and the city offices all want it; the school must choose where it stands.'],
            ],
            'choices' => [
                'e5-machine.registry' => ['label' => 'Registrar gets machine for student records'],
                'e5-machine.lab' => ['label' => 'Give machine to the research lab'],
                'e5-machine.city' => ['label' => 'Share one machine with city offices'],
            ],
        ],
        'e5-records' => [
            'caption' => 'Diagram of the thinking machine',
            'beats' => [
                ['t' => 'The machine holds every student’s name, address, marks and a few teachers’ notes.'],
                ['t' => 'A student asks to see her page; the registrar says the notes are for teachers.'],
                ['t' => 'The planning office wants addresses for a new bus route, and one sheet will set who reads the record.'],
            ],
            'choices' => [
                'e5-records.open' => ['label' => 'Students read their page; every note explained'],
                'e5-records.private' => ['label' => 'Seal the pages for the student’s life'],
                'e5-records.shared' => ['label' => 'Share records with the city planning office'],
            ],
        ],
        'e5-net' => [
            'caption' => 'Subject card catalogue, university library',
            'beats' => [
                ['t' => 'The network reaches every desk and phone, and a whole book can leave the city in a second.'],
                ['t' => 'Who copies the catalogue online: students, a company for a fee, or the computer lab?'],
                ['t' => 'Meanwhile the machine writes and remembers more than the school can check; the ledger moves online.'],
            ],
            'choices' => [
                'e5-net.students' => ['label' => 'Students copy the catalogue onto the network'],
                'e5-net.firm' => ['label' => 'Company scans the books for a fee'],
                'e5-net.lab' => ['label' => 'Computer lab builds a free open archive'],
            ],
        ],
        'e5-catalogue' => [
            'caption' => 'Diagram of the open network',
            'beats' => [
                ['t' => 'The student catalogue lists every book in the school, and readers in three districts use it each evening.'],
                ['t' => 'A teacher finds two wrong entries; a student asks to add a note beside a poem.'],
                ['t' => 'Other district schools want a copy, so the team decides how the catalogue is kept.'],
            ],
            'choices' => [
                'e5-catalogue.check' => ['label' => 'Teacher-checked entries signed by students'],
                'e5-catalogue.open' => ['label' => 'Let readers add notes beside books'],
                'e5-catalogue.copy' => ['label' => 'Send the catalogue to every district school'],
            ],
        ],
        'e5-lectures' => [
            'caption' => 'Diagram of the open network',
            'beats' => [
                ['t' => 'Lectures in the hall now go out on the network, and students in the harbour quarter watch on phones.'],
                ['t' => 'The lab asks their purpose: free to all, a written record, or evening rooms for the city.'],
                ['t' => 'The first term begins Monday.'],
            ],
            'choices' => [
                'e5-lectures.free' => ['label' => 'Free lectures; examination only in person'],
                'e5-lectures.cert' => ['label' => 'Written record for every student who finishes'],
                'e5-lectures.keep' => ['label' => 'Keep lecture rooms open in the evening'],
            ],
        ],
        'e5-market' => [
            'caption' => 'Diagram of the thinking machine',
            'beats' => [
                ['t' => 'The company’s scanners have finished every book, and the files sit on the company’s machines.'],
                ['t' => 'It offers three ways: the city buys and opens them, readers subscribe, or the company keeps them.'],
                ['t' => 'Two students wait at the desk to ask if they may read from home.'],
            ],
            'choices' => [
                'e5-market.buy' => ['label' => 'City buys scans, opens them to all'],
                'e5-market.rent' => ['label' => 'Readers pay a small subscription for scans'],
                'e5-market.close' => ['label' => 'Leave the scans with the company'],
            ],
        ],
        'e5-ledger' => [
            'caption' => 'Diagram of the open network',
            'beats' => [
                ['t' => 'After 170 years, the school has laid rails, lit the city, kept its doors open in war and written a charter.'],
                ['t' => 'Now the ledger lives on every phone, and machines remember more than any library.'],
                ['t' => 'The city asks two questions the school cannot yet answer.'],
            ],
            'choices' => [],
        ],
    ],
];
