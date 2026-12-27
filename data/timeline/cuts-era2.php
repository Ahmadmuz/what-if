<?php
/**
 * WHAT IF? — short play text for Era II (The Transforming Mediterranean).
 *
 * Original beats stay in archive_beats (added by the timeline pack builder);
 * notes, deeper notes and sources are never touched. This file supplies the
 * short story shown on the play screen, a 4–6 word picture caption, and
 * choice labels of 8 words or fewer. Omitted 'result' falls back to the
 * original echo, which is already 18 words or fewer for every Era II choice.
 */
declare(strict_types=1);

return [
    'scenes' => [
        'e2-students' => [
            'caption' => 'Mitchell’s painting of Hypatia',
            'beats' => [
                ['t' => 'The teacher is dead, her lectures stopped, and her students are scattered across the city, the towns and the sea.'],
                ['t' => 'They write to each other asking where the work should continue.'],
                ['t' => 'A swept room near the old archive waits for their answer.'],
            ],
            'choices' => [
                'e2-students.gather' => ['label' => 'Gather the students into one school'],
                'e2-students.home' => ['label' => 'Bring them home with letters and lodging'],
                'e2-students.east' => ['label' => 'Leave them in the East with letters'],
            ],
        ],
        'e2-crate' => [
            'caption' => 'Greek Psalms on papyrus',
            'beats' => [
                ['t' => 'A crate arrives at the school gate, stamped with the Serapeum’s mark and listed in an unknown hand.'],
                ['t' => 'The harbour record says it waited for years in the East, sent by people unsure it should return.'],
                ['t' => 'A letter on top asks one question: do you want it?'],
            ],
            'choices' => [
                'e2-crate.keep' => ['label' => 'Accept the crate and reply'],
                'e2-crate.return' => ['label' => 'Return the crate with a receipt'],
                'e2-crate.copy' => ['label' => 'Copy every scroll and send it back'],
            ],
        ],
        'e2-grammar' => [
            'caption' => 'Euclid’s Elements, Venice, 1482',
            'beats' => [
                ['t' => 'New students read Greek slowly or not at all, and many speak the town’s Egyptian language.'],
                ['t' => 'Teachers argue: Greek opens the old books, while the town speech opens families.'],
                ['t' => 'A visitor from the East asks for a short grammar to take home.'],
            ],
            'choices' => [
                'e2-grammar.greek' => ['label' => 'Teach in Greek only'],
                'e2-grammar.both' => ['label' => 'Teach Greek and the town language'],
                'e2-grammar.east' => ['label' => 'Write a grammar for eastern readers'],
            ],
        ],
        'e2-chalcedon' => [
            'caption' => 'Copies for safe passage',
            'beats' => [
                ['t' => 'A council of bishops across the sea has defined Christ’s two natures.'],
                ['t' => 'Many Alexandrian Christians hold to the older formula of one nature and reject the council.'],
                ['t' => 'The governor holds the council’s letter and the city’s answer, and the school must choose sides.'],
            ],
            'choices' => [
                'e2-chalcedon.sign' => ['label' => 'Sign the formula and keep the see'],
                'e2-chalcedon.egyptian' => ['label' => 'Keep the Egyptian formula'],
                'e2-chalcedon.neutral' => ['label' => 'Stay out of it; teach both'],
            ],
        ],
        'e2-chair' => [
            'caption' => 'Section through the Library wall',
            'beats' => [
                ['t' => 'The governor offers the school a chair in the court house, where its teacher must train the city’s clerks in law.'],
                ['t' => 'The salary is good, and a guard stands at the door.'],
                ['t' => 'But one term forbids teaching anything against the council’s formula.'],
            ],
            'choices' => [
                'e2-chair.accept' => ['label' => 'Accept the chair and teach law'],
                'e2-chair.refuse' => ['label' => 'Refuse the chair; keep the syllabus'],
            ],
        ],
        'e2-desert' => [
            'caption' => 'A quiet house by the harbour',
            'beats' => [
                ['t' => 'Monks in the Nitrian desert copy the Gospels and sayings of the fathers in the Egyptian script.'],
                ['t' => 'They ask for teachers to check copies against Greek originals, and offer shelter to students in hard years.'],
                ['t' => 'A monk says the school’s books are as safe in the desert as anywhere.'],
            ],
            'choices' => [
                'e2-desert.scribes' => ['label' => 'Send scribes to learn the desert hand'],
                'e2-desert.school' => ['label' => 'Open a city school for the monks'],
            ],
        ],
        'e2-bench' => [
            'caption' => 'Raphael’s School of Athens',
            'beats' => [
                ['t' => 'Students from both churches now share the school’s benches, though outside they share no tables.'],
                ['t' => 'One evening a fight in the lane spills through the school door.'],
                ['t' => 'Teachers must decide whether the school stops the city’s quarrels or lets them continue.'],
            ],
            'choices' => [
                'e2-bench.open' => ['label' => 'Keep the bench open to all'],
                'e2-bench.split' => ['label' => 'Share the hall on separate days'],
            ],
        ],
        'e2-medicine' => [
            'caption' => 'Euclid’s Elements, Venice, 1482',
            'beats' => [
                ['t' => 'A school doctor has sixty years of prescriptions and notes on papyrus scraps.'],
                ['t' => 'A copyist says they could become one handbook for every student.'],
                ['t' => 'At the harbour, a captain asks whether the school trains people to treat a broken leg at sea.'],
            ],
            'choices' => [
                'e2-medicine.book' => ['label' => 'Collect the notes into one handbook'],
                'e2-medicine.school' => ['label' => 'Found a hospital school'],
                'e2-medicine.east' => ['label' => 'Send doctors to eastern towns'],
            ],
        ],
        'e2-plague' => [
            'caption' => 'Cole’s imagined ruined city',
            'beats' => [
                ['t' => 'A fever worse than any in the old records has reached Alexandria.'],
                ['t' => 'The benches are empty, the shelves full, and the harbour lamps burn all night.'],
                ['t' => 'A harbour clerk asks whether the school will keep a light for the grain boats.'],
            ],
            'choices' => [
                'e2-plague.close' => ['label' => 'Close the school until the fever passes'],
                'e2-plague.hospital' => ['label' => 'Open the school as a fever hospital'],
                'e2-plague.copy' => ['label' => 'Keep scribes copying outside the walls'],
            ],
        ],
        'e2-siege' => [
            'caption' => 'The Pharos lighthouse, 1572',
            'beats' => [
                ['t' => 'Persian soldiers have taken Egypt from Roman hands, and their flag now flies over the harbour gate.'],
                ['t' => 'A new governor’s clerk comes to count the school’s books in a language the teachers cannot read.'],
                ['t' => 'The city is not burning; the schools may stay open if they choose how.'],
            ],
            'choices' => [
                'e2-siege.hidden' => ['label' => 'Hide the scrolls in the cisterns'],
                'e2-siege.treaty' => ['label' => 'Sign a treaty and stay open'],
                'e2-siege.moved' => ['label' => 'Move teachers and books to the country'],
            ],
        ],
        'e2-harbour-clerks' => [
            'caption' => 'Greek Psalms on papyrus',
            'beats' => [
                ['t' => 'The Persians are gone and the Roman flag is back; old harbour papers wait.'],
                ['t' => 'A Persian ledger records how a clerk counted the school’s scrolls and kept a lamp burning through the fever.'],
                ['t' => 'An old clerk says grain boats steered by that light, and the school never asked for payment.'],
            ],
            'choices' => [
                'e2-harbour-clerks.check' => ['label' => 'Check the count against our list'],
                'e2-harbour-clerks.buy' => ['label' => 'Buy the ledger from the clerk’s family'],
                'e2-harbour-clerks.leave' => ['label' => 'Leave the papers to the harbour office'],
            ],
        ],
        'e2-paper' => [
            'caption' => 'Koran cover with Persian translation',
            'beats' => [
                ['t' => 'An eastern caravan brings a thin, pale writing sheet made from rags and plant fibre: paper.'],
                ['t' => 'The master says paper is made in Baghdad, and a Samarkand maker would come west for a price.'],
                ['t' => 'The school’s scribes see how much cheaper a copy could be.'],
            ],
            'choices' => [
                'e2-paper.mill' => ['label' => 'Pay the maker’s passage; build a workshop'],
                'e2-paper.east' => ['label' => 'Send two copyists east to learn paper-making'],
                'e2-paper.parchment' => ['label' => 'Keep parchment and buy caravan paper'],
            ],
        ],
        'e2-paper-makers' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'A sample book shows parchment, papyrus and paper, one leaf each, with prices below.'],
                ['t' => 'Paper costs a fraction of parchment and takes ink better than papyrus.'],
                ['t' => 'The school must decide what paper is for: master copies, working copies or the market.'],
            ],
            'choices' => [
                'e2-paper-makers.scriptorium' => ['label' => 'Copy the whole library onto paper'],
                'e2-paper-makers.market' => ['label' => 'Sell paper copies at the market'],
                'e2-paper-makers.vellum' => ['label' => 'Paper for drafts, parchment for masters'],
            ],
        ],
        'e2-baghdad' => [
            'caption' => 'Raphael’s School of Athens',
            'beats' => [
                ['t' => 'In Baghdad, the caliph’s House of Wisdom gathers Greek books and turns them into Arabic.'],
                ['t' => 'Its head writes to Alexandria asking for Greek texts and people who can read them aloud.'],
                ['t' => 'For the first time in centuries, a great new centre of knowledge is being built outside Egypt.'],
            ],
            'choices' => [
                'e2-baghdad.join' => ['label' => 'Send teachers to the House of Wisdom'],
                'e2-baghdad.books' => ['label' => 'Send books east from Alexandria'],
                'e2-baghdad.host' => ['label' => 'Host the translation work in Alexandria'],
            ],
        ],
        'e2-translators' => [
            'caption' => 'Euclid’s Elements, Venice, 1482',
            'beats' => [
                ['t' => 'A Greek manual on setting bones lies open beside Arabic notes.'],
                ['t' => 'A Baghdad translator can read both languages but doubts his Greek on this page.'],
                ['t' => 'A young doctor here knows the Greek by heart but has never read Arabic.'],
            ],
            'choices' => [
                'e2-translators.reader' => ['label' => 'Send the doctor to read aloud'],
                'e2-translators.list' => ['label' => 'Send the book with a glossary'],
                'e2-translators.students' => ['label' => 'Send students to learn Arabic'],
            ],
        ],
        'e2-house' => [
            'caption' => 'A printing press in Paris',
            'beats' => [
                ['t' => 'A merchant wants fifty Arabic copies of the school’s Greek medicine manual for Egyptian hospitals.'],
                ['t' => 'The school can sign, lend its masters to another scriptorium, or train bilingual scribes.'],
                ['t' => 'Paper is cheap now; the question is who decides what the books say.'],
            ],
            'choices' => [
                'e2-house.contract' => ['label' => 'Sign the contract for Arabic copies'],
                'e2-house.lend' => ['label' => 'Lend the masters to another scriptorium'],
                'e2-house.school' => ['label' => 'Train scribes in Greek and Arabic'],
            ],
        ],
        'e2-cairo' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'A new dynasty rules Egypt and is building Cairo, with a palace and a place of books and prayer called al-Azhar.'],
                ['t' => 'The new city has room and money; the old port has the sea and too few readers.'],
                ['t' => 'A letter from the capital asks who will teach in its halls.'],
            ],
            'choices' => [
                'e2-cairo.move' => ['label' => 'Move the school to Cairo'],
                'e2-cairo.branch' => ['label' => 'Keep Alexandria; open a Cairo branch'],
                'e2-cairo.stay' => ['label' => 'Stay in Alexandria; avoid the court'],
            ],
        ],
        'e2-ledger' => [
            'caption' => 'Piri Reis map of Alexandria',
            'beats' => [
                ['t' => 'Six centuries have passed since the teacher’s students scattered, and the school has kept its doors open under three empires.'],
                ['t' => 'It copied books onto paper, translated them, and watched trade reach further than any Roman road.'],
                ['t' => 'On the desk lies the ledger: questions answered, and the ones still open.'],
            ],
            'choices' => [],
        ],
    ],
];
