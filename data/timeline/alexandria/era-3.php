<?php
/**
 * WHAT IF? — Era III: The Medieval World (1000 – 1450 AD).
 *
 * Authored scenes, played in file order after Era II. Era III opens on the two
 * leads carried out of Era II: "cairo-vault" and "lost-book" (both opened at
 * e2-cairo). Its first two scenes answer them, and their answers set facts
 * that later scenes read. Era III is the last playable era for now: its end
 * card opens the two leads carried toward the outlined Eras IV to VI.
 *
 * Scene and choice fields follow era-1.php (see the header there). All people,
 * ships, letters, colleges and clerks named in a scene are fiction unless the
 * note says they are documented. The documented frame is sourced.
 */
declare(strict_types=1);

return [
    'scenes' => [

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-vault', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1008 AD', 'yearShort' => '1008 AD',
            'title' => 'The Room With No Door',
            'place' => 'Cairo, the library of the House of Knowledge', 'realm' => 'Fatimid Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'cairo-vault'],
            'beats' => [
                'The new library in Cairo keeps its plan on a long sheet of paper. One room is drawn with walls and no door.',
                'The keeper says the room was built with the library and has never been opened. Through a gap in the plaster you can see the ends of wooden chests.',
                'He holds the key to a side passage that was bricked over. He asks what the school wants him to do with it.',
            ],
            'note' => 'Documented history: the Fatimid caliph al-Hakim founded the Dar al-Hikma (House of Knowledge) in Cairo in 1004 or 1005 (sources differ), and the Fatimid court kept a very large library. The room with no door and its keeper are fiction. This scene answers the lead “cairo-vault” carried out of Era II.',
            'deeper' => [
                'The Fatimid court in Cairo gathered books, instruments and scholars, and the Dar al-Hikma is one of the places where that learning was kept and taught.',
                'How you answer changes the options in “The House of Knowledge”: a vault you catalogued or shared gives the school older books to lend to a new scholar.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Al-Hakim bi-Amr Allah', 'u' => 'https://en.wikipedia.org/wiki/Al-Hakim_bi-Amr_Allah'],
                ['t' => 'Wikipedia: Fatimid Caliphate', 'u' => 'https://en.wikipedia.org/wiki/Fatimid_Caliphate'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'cairo-vault', 'outcome' => 'The room with no door was opened. It held the old palace chests of books, gathered from houses in Cairo and kept out of sight.']]]],
            'choices' => [
                [
                    'id' => 'e3-vault.open', 'label' => 'Open the room and catalogue every chest',
                    'hint' => 'Make a list of what is inside before anything moves.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The chests hold books from the old palace collection: medicine, law, poetry and one box of brass instruments. Each chest gets a number and a line in a new hand-list.',
                    'echo' => 'The vault is opened and catalogued.',
                    'effects' => [
                        'facts' => ['e3.vault_catalogued' => true],
                        'vars' => ['science' => 3, 'institution' => 2],
                        'leads' => ['resolve' => [['id' => 'cairo-vault', 'outcome' => 'You opened the room with no door. It held the palace chests of books and a box of brass instruments; every chest was numbered and listed.']]],
                    ],
                ],
                [
                    'id' => 'e3-vault.seal', 'label' => 'Keep it shut and write a rule for its keepers',
                    'hint' => 'A room with no door stays a room with no door. Put the rule in ink.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The passage is closed again with new stone. The rule says the room opens only when a caliph asks for it in writing, and the keeper signs it.',
                    'echo' => 'The vault stays sealed, with a written rule.',
                    'effects' => [
                        'facts' => ['e3.vault_sealed' => true],
                        'vars' => ['stability' => 2, 'institution' => 1, 'science' => -1],
                        'leads' => ['resolve' => [['id' => 'cairo-vault', 'outcome' => 'You kept the room with no door shut. It held palace chests of books, unseen, and now opens only at a caliph’s written word.']]],
                    ],
                ],
                [
                    'id' => 'e3-vault.share', 'label' => 'Open it for the teachers of al-Azhar',
                    'hint' => 'The mosque school nearby has readers and no books.',
                    'tag' => 'Exchange', 'image' => 'library-corven',
                    'outcome' => 'The chests are carried next door. The teachers of al-Azhar take the books out a few at a time, and a list goes back to the keeper after each visit.',
                    'echo' => 'The vault’s books go to al-Azhar.',
                    'effects' => [
                        'facts' => ['e3.vault_shared' => true],
                        'vars' => ['exchange' => 3, 'institution' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'cairo-vault', 'outcome' => 'You opened the room with no door for the teachers of al-Azhar. Its palace chests of books are read in the mosque school next door.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-engines', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1010 AD', 'yearShort' => '1010 AD',
            'title' => 'The Book of Engines',
            'place' => 'Cairo, the booksellers’ street', 'realm' => 'Fatimid Egypt',
            'mood' => 'node', 'plate' => 'e3-jazari-clock',
            'condition' => ['lead' => 'lost-book'],
            'beats' => [
                'Three library lists name the same book of machines and engines, written by a teacher from Alexandria. No library owns a copy.',
                'A bookseller in Cairo says a family in the city has one, brought from Damascus in a chest. He wants a buyer before the month is out.',
                'The book is a hand’s breadth thick. The first page shows a machine that turns in a circle, driven by steam.',
            ],
            'note' => 'Documented history: Hero of Alexandria, who probably worked in the first century AD (scholars place him between about 150 BC and AD 250), wrote books about machines, including the steam-driven device called the aeolipile, and those books survived through later copies. The bookseller and the family are fiction. This scene answers the lead “lost-book” carried out of Era II.',
            'deeper' => [
                'A book can go on being copied for a thousand years after its first owner. A copy that a school can lend and repeat is how a machine is kept alive.',
                'How you answer changes the options in “The Dark Room” and “The Flooded Fields”: a book you bought or copied can be built from, not only read.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Hero of Alexandria', 'u' => 'https://en.wikipedia.org/wiki/Hero_of_Alexandria'],
                ['t' => 'Wikipedia: Aeolipile', 'u' => 'https://en.wikipedia.org/wiki/Aeolipile'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'lost-book', 'outcome' => 'The book of engines was found in a Cairo house. The family had kept it for three generations without reading past the first page.']]]],
            'choices' => [
                [
                    'id' => 'e3-engines.buy', 'label' => 'Buy the book for the school',
                    'hint' => 'Pay the family and bring the book to the shelves.',
                    'tag' => 'Knowledge', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The family is paid a fair price in dinars. The book comes to the school with its pages uncut, and the copyists start on a working copy the same week.',
                    'echo' => 'The school buys the book of engines.',
                    'effects' => [
                        'facts' => ['e3.engines_bought' => true],
                        'vars' => ['science' => 4, 'technology' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'lost-book', 'outcome' => 'You bought the book of engines for the school. The family was paid a fair price, and the copyists started a working copy that same week.']]],
                    ],
                ],
                [
                    'id' => 'e3-engines.copy', 'label' => 'Copy the book and let the family keep the original',
                    'hint' => 'Two copies for the school and the seller; the family keeps its book.',
                    'tag' => 'Writing', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Two scribes work through the winter. The family keeps its chest, and the school has two copies to read and one to lend.',
                    'echo' => 'The book is copied, and the family keeps the original.',
                    'effects' => [
                        'facts' => ['e3.engines_copied' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'technology' => 1],
                        'leads' => ['resolve' => [['id' => 'lost-book', 'outcome' => 'You copied the book of engines and left the original with the family. Two copies went to the school shelves, and one is lent out.']]],
                    ],
                ],
                [
                    'id' => 'e3-engines.pass', 'label' => 'Let the seller take it to the caliph’s palace',
                    'hint' => 'A prince will pay more than a school. Ask for a copy later.',
                    'tag' => 'Order', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The bookseller bows out with the book under his arm. The palace pays well, and the school’s name is written in the margin as the first to ask after it.',
                    'echo' => 'The book of engines goes to the palace.',
                    'effects' => [
                        'facts' => ['e3.engines_left' => true],
                        'vars' => ['institution' => 1, 'science' => -1],
                        'leads' => ['resolve' => [['id' => 'lost-book', 'outcome' => 'You let the book of engines go to the caliph’s palace. The school’s name is written in its margin as the first to ask after it.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-knowledge', 'eraId' => 'era-3', 'kind' => 'turning',
            'year' => '1021 AD', 'yearShort' => '1021 AD',
            'title' => 'The House of Knowledge',
            'place' => 'Cairo, the House of Knowledge', 'realm' => 'Fatimid Egypt under al-Hakim',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'beats' => [
                'The caliph’s House of Knowledge in Cairo is a new thing: a library, a study room and a steady salary for scholars who work there.',
                'A scholar who lives in the city has finished a long book on light. He says light enters the eye from the object, and that sight is not rays leaving the eye.',
                'The head of the House of Knowledge asks the school to try the claim. If the test fails, the book will be laughed out of Cairo.',
            ],
            'note' => 'Documented history: al-Hakim founded the Dar al-Hikma in Cairo in 1004 or 1005 (sources differ), and Ibn al-Haytham, who lived in Cairo in the early eleventh century, wrote the Book of Optics and argued that light reaches the eye from the object. The trial and the school’s role are fiction.',
            'deeper' => [
                'The Book of Optics became one of the most influential books on optics in the medieval world. It was translated into Latin at the end of the twelfth century.',
                'The lead opened here (“optics-test”) is answered by “The Dark Room” a few pages on: the school has to run the test and decide who sees it.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Ibn al-Haytham', 'u' => 'https://en.wikipedia.org/wiki/Ibn_al-Haytham'],
                ['t' => 'Wikipedia: Book of Optics', 'u' => 'https://en.wikipedia.org/wiki/Book_of_Optics'],
                ['t' => 'Wikipedia: Al-Hakim bi-Amr Allah', 'u' => 'https://en.wikipedia.org/wiki/Al-Hakim_bi-Amr_Allah'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'optics-test',
                'question' => 'The scholar says light enters the eye from the object. The test needs a dark room, a candle and a wall. What will the wall show?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e3-knowledge.open', 'label' => 'Hold the test in the open, before judges',
                    'hint' => 'A dark room, a candle, a screen, and judges who watch it happen.',
                    'tag' => 'Science', 'image' => 'euclid-ratdolt-1482',
                    'outcome' => 'Judges from the mosque school and the House of Knowledge agree to watch. The test is set for a clear morning, with the result written before the room is opened.',
                    'echo' => 'The claim will be tested in the open.',
                    'effects' => [
                        'facts' => ['e3.light_public' => true],
                        'vars' => ['science' => 4, 'institution' => 2, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e3-knowledge.book', 'label' => 'Put the test in a short book and send copies',
                    'hint' => 'Write every step so another teacher can repeat it.',
                    'tag' => 'Writing', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The book is short enough to copy in a month. Each step is numbered, and every copy ends with a list of what the reader needs: a candle, a hole, a wall.',
                    'echo' => 'The test goes out as a short book.',
                    'effects' => [
                        'facts' => ['e3.light_book' => true],
                        'vars' => ['science' => 3, 'exchange' => 3],
                    ],
                ],
                [
                    'id' => 'e3-knowledge.vault', 'label' => 'Read the vault’s older books on light first',
                    'hint' => 'The room with no door held older works. Check what they say before the test.',
                    'tag' => 'Knowledge', 'image' => 'library-corven',
                    'when' => ['any' => [['fact' => 'e3.vault_catalogued'], ['fact' => 'e3.vault_shared']]],
                    'outcome' => 'The older books mix two ideas: rays from the eye and rays from the object. The school sees what is new in the claim, and sets the test to settle it.',
                    'echo' => 'The vault’s books are read against the claim.',
                    'effects' => [
                        'facts' => ['e3.light_court' => true],
                        'vars' => ['science' => 3, 'institution' => 3, 'stability' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-light', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1023 AD', 'yearShort' => '1023 AD',
            'title' => 'The Dark Room',
            'place' => 'Cairo, a shuttered room in the House of Knowledge', 'realm' => 'Fatimid Egypt',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'condition' => ['lead' => 'optics-test'],
            'beats' => [
                'A shutter is closed and a round hole is cut in one board. A candle is set outside the hole.',
                'On the wall inside, the flame appears upside down, and it moves when the candle is moved. A second candle shows two flames, both upside down.',
                'Everyone in the room can see it. The question is what to do with a thing that anybody can check.',
            ],
            'note' => 'Documented history: the Book of Optics, written between 1011 and 1021, describes light travelling in straight lines and explains the camera obscura effect, where an image falls upside down through a small hole. The room and the people here are fiction. This scene answers the lead “optics-test”.',
            'deeper' => [
                'A test that anyone can repeat is worth more than a clever argument. The school now has one, and it changes what the school can settle.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Book of Optics', 'u' => 'https://en.wikipedia.org/wiki/Book_of_Optics'],
                ['t' => 'Wikipedia: Ibn al-Haytham', 'u' => 'https://en.wikipedia.org/wiki/Ibn_al-Haytham'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'optics-test', 'outcome' => 'The dark room showed the truth of the claim: the flame on the wall was upside down, so light comes from the thing to the eye in straight lines.']]]],
            'choices' => [
                [
                    'id' => 'e3-light.shown', 'label' => 'Repeat the test in the school hall, for all who come',
                    'hint' => 'Set up the shutter, the candle and the wall where anyone can watch.',
                    'tag' => 'Science', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Students, neighbours and two teachers from al-Azhar watch the flame appear upside down. For a season the school’s hall smells of candle smoke.',
                    'echo' => 'The dark room is shown to the whole school.',
                    'effects' => [
                        'facts' => ['e3.light_shown' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'institution' => 2],
                        'leads' => ['resolve' => [['id' => 'optics-test', 'outcome' => 'You repeated the dark room test in the school hall. Anyone could watch the flame fall upside down on the wall, and many came back to see it twice.']]],
                    ],
                ],
                [
                    'id' => 'e3-light.written', 'label' => 'Write the steps and the drawing as a short handbook',
                    'hint' => 'Every step numbered; every copy checked against the room.',
                    'tag' => 'Writing', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The handbook goes out with the scholar’s book. Other schools copy the test and write back with their own results, some of which disagree.',
                    'echo' => 'The test goes out as a handbook.',
                    'effects' => [
                        'facts' => ['e3.light_written' => true],
                        'vars' => ['science' => 4, 'technology' => 1],
                        'leads' => ['resolve' => [['id' => 'optics-test', 'outcome' => 'You wrote the dark room test as a short handbook. Other schools copied the steps, ran the test themselves, and wrote back with their results.']]],
                    ],
                ],
                [
                    'id' => 'e3-light.tube', 'label' => 'Build a sighting tube from the book of engines and add it to the test',
                    'hint' => 'A brass tube with two holes points at one line of light.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'when' => ['any' => [['fact' => 'e3.engines_bought'], ['fact' => 'e3.engines_copied']]],
                    'outcome' => 'A brass tube is drawn and cast in the market. Looking through it, the flame and its image line up on one straight line, and the drawing on the wall is the same size.',
                    'echo' => 'A sighting tube is added to the test.',
                    'effects' => [
                        'facts' => ['e3.light_tube' => true],
                        'vars' => ['science' => 3, 'technology' => 3],
                        'leads' => ['resolve' => [['id' => 'optics-test', 'outcome' => 'You built a sighting tube from the book of engines and added it to the test. Through the tube, the flame and its image sat on one straight line.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-star', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1040 AD', 'yearShort' => '1040 AD',
            'title' => 'The Star Table',
            'place' => 'Cairo, the school roof', 'realm' => 'Fatimid Egypt',
            'mood' => 'node', 'plate' => 'e3-biruni-moon',
            'condition' => ['any' => [['fact' => 'e3.light_shown'], ['fact' => 'e3.light_tube']]],
            'beats' => [
                'The sighting tube from the dark room is pointed at the night sky. A teacher finds that one star is not where the old table says it should be.',
                'The House of Knowledge keeps a copy of that old table. Its numbers were written more than fifty years ago.',
                'A new table takes years of clear nights. It can be done with students, paper, and a roof.',
            ],
            'note' => 'Documented history: astronomers in Cairo and the wider Islamic world kept tables of star positions and checked them by observation. This table and the teacher are fiction. This scene appears only in threads where the school showed the light test in public or built a sighting tube.',
            'deeper' => [
                'A table of stars checked by observation is the kind of work that ships, farmers and builders all ask for later.',
                'This scene appears only if the school showed the dark room test or built a sighting tube.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Astronomy in the medieval Islamic world', 'u' => 'https://en.wikipedia.org/wiki/Astronomy_in_the_medieval_Islamic_world'],
            ],
            'choices' => [
                [
                    'id' => 'e3-star.roof', 'label' => 'Build a small observatory on the roof',
                    'hint' => 'A wall to block the street light, a rail for the tube and a lamp for the notes.',
                    'tag' => 'Science', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The roof gets a low wall and a rail. On clear nights the teachers take turns, and the new numbers fill a book by the end of three years.',
                    'echo' => 'A small observatory is built on the roof.',
                    'effects' => [
                        'facts' => ['e3.star_roof' => true],
                        'vars' => ['science' => 4, 'technology' => 2, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e3-star.shared', 'label' => 'Send the corrected numbers to the House of Knowledge',
                    'hint' => 'Let the caliph’s scholars check the work and add it to their table.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The House of Knowledge writes back with two corrections and a request for next year’s figures. The school’s name now sits in the margin of the caliph’s table.',
                    'echo' => 'The star numbers go to the House of Knowledge.',
                    'effects' => [
                        'facts' => ['e3.star_shared' => true],
                        'vars' => ['science' => 3, 'exchange' => 3],
                    ],
                ],
                [
                    'id' => 'e3-star.taught', 'label' => 'Make the star check a task for every class of students',
                    'hint' => 'Every student learns to read the tube and write the numbers down.',
                    'tag' => 'Teaching', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The task becomes part of the course. Students grumble about cold nights, and the school has a new table every few years without asking anyone outside.',
                    'echo' => 'Students learn to check the stars.',
                    'effects' => [
                        'facts' => ['e3.star_taught' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-merchants', 'eraId' => 'era-3', 'kind' => 'turning',
            'year' => '1099 AD', 'yearShort' => '1099 AD',
            'title' => 'The Merchants from the West',
            'place' => 'Alexandria, the customs house', 'realm' => 'Fatimid Egypt',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'beats' => [
                'Ships from Pisa, Genoa and Venice wait in the harbour for grain, flax and pepper. Their captains speak a language nobody here learns at school.',
                'The captains ask for a walled quarter near the harbour, with a warehouse and a church of their own. They say their ships will come every year, if they have a home here.',
                'News has come that an army from the West took Jerusalem this summer. The city is glad of the grain trade and afraid of the flag that trades.',
            ],
            'note' => 'Documented history: the First Crusade took Jerusalem in 1099, and Italian maritime cities such as Pisa, Genoa and Venice traded with Alexandria and obtained warehouses (fondacos) and privileges there in the twelfth and early thirteenth centuries. The meeting and the charter are fiction.',
            'deeper' => [
                'The Latin trade changed the harbour: new goods, new languages and new quarrels about weights, taxes and law.',
                'The lead opened here (“latin-charter”) is answered by “The Charter in the Customs House”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: First Crusade', 'u' => 'https://en.wikipedia.org/wiki/First_Crusade'],
                ['t' => 'Journal of European Economic History: Pisa and the trade routes to the Near East in the late Middle Ages', 'u' => 'https://jeeh.it/documents/5535/2-1987-pisa-and-the-trade-routes-to-the-near-east-in-the-late-middle-ages.pdf'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'latin-charter',
                'question' => 'The Latin merchants wrote their terms on a charter with a seal nobody in the school could read. Where did the copy go?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e3-merchants.quarter', 'label' => 'Grant them a walled quarter with a church',
                    'hint' => 'A fondaco of their own, under the city’s law and their own consul.',
                    'tag' => 'Trade', 'image' => 'lorrain-seaport-1648',
                    'outcome' => 'The quarter is marked out in a morning. Warehouses, a church and a consul’s bench go up inside the wall, and the harbour dues rise with every ship.',
                    'echo' => 'A Latin quarter is granted by the harbour.',
                    'effects' => [
                        'facts' => ['e3.fondaco_granted' => true],
                        'vars' => ['trade' => 4, 'exchange' => 3, 'stability' => -1],
                        'world' => [['id' => 'latin-quarter', 'name' => 'The Latin quarter', 'state' => 'walled quarter with its own consul']],
                    ],
                ],
                [
                    'id' => 'e3-merchants.watch', 'label' => 'Give them a warehouse under customs watch',
                    'hint' => 'Their goods, your keys, and a clerk at the door.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The captains take the warehouse and grumble. The customs clerk keeps the keys, every crate is weighed at the door, and the trade goes on.',
                    'echo' => 'A warehouse is granted under customs watch.',
                    'effects' => [
                        'facts' => ['e3.fondaco_watched' => true],
                        'vars' => ['trade' => 3, 'stability' => 2, 'exchange' => 1],
                        'world' => [['id' => 'latin-quarter', 'name' => 'The Latin warehouse', 'state' => 'watched by the customs office']],
                    ],
                ],
                [
                    'id' => 'e3-merchants.refuse', 'label' => 'Refuse the quarter and keep the port closed to them',
                    'hint' => 'No walls, no church. They may anchor and buy like any other ship.',
                    'tag' => 'Independence', 'image' => 'diagram-stone-door',
                    'outcome' => 'The captains sail for other ports with their empty hulls. The harbour is quieter, and the grain price in the market goes up before the winter.',
                    'echo' => 'The Latin quarter is refused.',
                    'effects' => [
                        'facts' => ['e3.fondaco_refused' => true],
                        'vars' => ['trade' => -2, 'exchange' => -2, 'stability' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-fondaco', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1110 AD', 'yearShort' => '1110 AD',
            'title' => 'The Charter in the Customs House',
            'place' => 'Alexandria, the customs house', 'realm' => 'Fatimid Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'latin-charter'],
            'beats' => [
                'A customs clerk finds a copy of the Latin charter in a chest that came back from a Pisan ship.',
                'The charter sets the price of grain, the weights and the tax. One line, badly translated, says the merchants answer only to their own consul.',
                'A dispute over a load of flax is waiting on the table. The clerk asks the school to read the charter with him.',
            ],
            'note' => 'Fiction on a documented setting: agreements between Egyptian rulers and Italian maritime cities were kept by customs offices, and consuls judged disputes inside their quarters. The charter here is invented. This scene answers the lead “latin-charter”.',
            'deeper' => [
                'A port works on paper before it works on goods: weights, taxes and a place where quarrels can end.',
            ],
            'sources' => [
                ['t' => 'Journal of European Economic History: Pisa and the trade routes to the Near East in the late Middle Ages', 'u' => 'https://jeeh.it/documents/5535/2-1987-pisa-and-the-trade-routes-to-the-near-east-in-the-late-middle-ages.pdf'],
                ['t' => 'Wikipedia: Alexandria', 'u' => 'https://en.wikipedia.org/wiki/Alexandria'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'latin-charter', 'outcome' => 'The copy of the Latin charter was found in the customs house. It set the price of grain, the weights and the tax, in two languages.']]]],
            'choices' => [
                [
                    'id' => 'e3-fondaco.court', 'label' => 'Hold a port court with judges from both sides',
                    'hint' => 'Two judges, one table, one record of the flax case.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The flax case is heard in a morning and decided on the weights. The court keeps a book of its cases, and other ports ask for a copy of its rules.',
                    'echo' => 'A port court hears cases from both sides.',
                    'effects' => [
                        'facts' => ['e3.charter_court' => true],
                        'vars' => ['stability' => 2, 'institution' => 2, 'trade' => 2],
                        'leads' => ['resolve' => [['id' => 'latin-charter', 'outcome' => 'You read the charter with the customs clerk and set up a port court with judges from both sides. Its first case was a load of flax.']]],
                    ],
                ],
                [
                    'id' => 'e3-fondaco.weights', 'label' => 'Agree one table of weights and measures for the port',
                    'hint' => 'One set of brass weights, stamped, for every ship and every stall.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The brass weights are cast and stamped with the city’s mark. The flax is weighed twice and agrees, and the market asks for the same table for its own scales.',
                    'echo' => 'One table of weights is agreed for the port.',
                    'effects' => [
                        'facts' => ['e3.charter_weights' => true],
                        'vars' => ['trade' => 3, 'science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'latin-charter', 'outcome' => 'You read the charter and agreed one stamped table of weights and measures for the whole port. The flax weighed the same twice.']]],
                    ],
                ],
                [
                    'id' => 'e3-fondaco.clerk', 'label' => 'Have a school clerk learn Latin and keep copies of every charter',
                    'hint' => 'One reader of Latin, one shelf of treaties, no more bad translations.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'A young clerk spends two years with a Pisan notary and comes home with a glossary. Every charter that arrives now gets a second copy in the school’s own hand.',
                    'echo' => 'A clerk learns Latin and keeps the charters.',
                    'effects' => [
                        'facts' => ['e3.charter_clerk' => true],
                        'vars' => ['exchange' => 3, 'science' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'latin-charter', 'outcome' => 'You had a school clerk learn Latin from a Pisan notary. Every charter that arrives is now read and copied in the school’s own hand.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-sultan', 'eraId' => 'era-3', 'kind' => 'turning',
            'year' => '1171 AD', 'yearShort' => '1171 AD',
            'title' => 'The Sultan’s Madrasa',
            'place' => 'Cairo, the palace and the school', 'realm' => 'Egypt under the new Ayyubid Sultan',
            'mood' => 'node', 'plate' => 'school-of-athens-1511',
            'beats' => [
                'The sultan has ended the Fatimid caliphate and rules Egypt from Cairo. He is building colleges of law with an endowment: rents from a village pay the teachers.',
                'A letter offers the school a share of that money. In return its teachers will teach the law of the new ruler’s rite, and the list of books in the deed must be taught in full.',
                'The court’s doctor, a Jewish physician from the city, also sends a note: he asks for the school’s Greek medical books, and offers his own notes on fevers.',
            ],
            'note' => 'Documented history: Saladin ended the Fatimid caliphate in 1171 and founded the Ayyubid dynasty; he and his successors endowed madrasas in Cairo. A Jewish physician and scholar, Maimonides (Musa ibn Maymun), settled in Fustat, old Cairo, around 1168 and served as a physician at the Ayyubid court. The letter and the school’s share are fiction.',
            'deeper' => [
                'Endowments paid for most of the colleges of Cairo for centuries. They tied learning to rents, to a teaching list, and to the ruler who signed the deed.',
                'The lead opened here (“madrasa-list”) is answered by one of three scenes, depending on your answer: “The Deed and the Missing Book”, “The Ward by the Canal”, or “The Free Lecture”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Saladin', 'u' => 'https://en.wikipedia.org/wiki/Saladin'],
                ['t' => 'Wikipedia: Madrasa', 'u' => 'https://en.wikipedia.org/wiki/Madrasa'],
                ['t' => 'Wikipedia: Maimonides', 'u' => 'https://en.wikipedia.org/wiki/Maimonides'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'madrasa-list',
                'question' => 'The endowment deed lists every book the teachers must teach. One title on the list is missing from the school’s shelves. What is the school willing to give to get it?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e3-sultan.accept', 'label' => 'Accept the endowment and teach in the madrasa',
                    'hint' => 'Take the rents and put the school’s name on the deed.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The deed is signed and the school becomes a madrasa of the new order. Salaries come every quarter, and the teaching list hangs on the wall beside the door.',
                    'echo' => 'The school accepts the sultan’s endowment.',
                    'effects' => [
                        'facts' => ['e3.madrasa_kept' => true],
                        'vars' => ['institution' => 4, 'trade' => 1, 'stability' => 1],
                        'world' => [['id' => 'madrasa-cairo', 'name' => 'The school in Cairo', 'state' => 'an endowed madrasa of the Ayyubid order']],
                    ],
                ],
                [
                    'id' => 'e3-sultan.hospital', 'label' => 'Ask for the money to found a hospital instead',
                    'hint' => 'Rents for beds, not benches.',
                    'tag' => 'Care', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The sultan’s clerk is surprised and then pleased. The deed is written for a hospital: beds, a cook, a doctor and a shelf of medical books.',
                    'echo' => 'The endowment goes to a hospital.',
                    'effects' => [
                        'facts' => ['e3.hospital_kept' => true],
                        'vars' => ['institution' => 3, 'science' => 2, 'stability' => 2],
                        'world' => [['id' => 'school-cairo', 'name' => 'The school in Cairo', 'state' => 'endowed to run a hospital by the canal']],
                    ],
                ],
                [
                    'id' => 'e3-sultan.free', 'label' => 'Decline the endowment and keep the school independent',
                    'hint' => 'No village rents, no teaching list, no sultan’s rules.',
                    'tag' => 'Independence', 'image' => 'diagram-stone-door',
                    'outcome' => 'A polite letter goes back to the palace. The school keeps its own benches and its own books, and the quarterly salary never arrives.',
                    'echo' => 'The school declines the endowment.',
                    'effects' => [
                        'facts' => ['e3.free_kept' => true],
                        'vars' => ['science' => 2, 'exchange' => 1, 'institution' => -2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-madrasa', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1175 AD', 'yearShort' => '1175 AD',
            'title' => 'The Deed and the Missing Book',
            'place' => 'Cairo, the madrasa', 'realm' => 'Ayyubid Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['fact' => 'e3.madrasa_kept'],
            'beats' => [
                'The deed hangs on the wall of the madrasa. It names forty books that must be taught, and the school has thirty-four.',
                'The missing six are books of law, sold at a high price in the book street. The sultan’s copyist offers a copy of one, if the school will teach his son for nothing.',
                'Students of the city’s other rite ask whether they may sit at the back and listen.',
            ],
            'note' => 'Fiction on a documented setting: madrasa endowments (waqfs) named the subjects and the books to be taught, and schools in Cairo drew students from across the city. The deed and the copyist are invented. This scene appears only in threads that accepted the sultan’s endowment.',
            'deeper' => [
                'A teaching list is a promise. A school that signs one is measured against it.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Madrasa', 'u' => 'https://en.wikipedia.org/wiki/Madrasa'],
                ['t' => 'Wikipedia: Saladin', 'u' => 'https://en.wikipedia.org/wiki/Saladin'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You accepted the sultan’s endowment. The school taught from the deed’s list, filling its gaps with copies and borrowed books.']]]],
            'choices' => [
                [
                    'id' => 'e3-madrasa.copy', 'label' => 'Teach from the books the school has and copy out the rest',
                    'hint' => 'Six books, six months, the school’s own scribes.',
                    'tag' => 'Writing', 'image' => 'press-1511',
                    'outcome' => 'The scribes copy the six books from borrowed masters. It takes longer than the sultan’s copyist would, and every page belongs to the school.',
                    'echo' => 'The missing books are copied in the school.',
                    'effects' => [
                        'facts' => ['e3.deed_copied' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You filled the deed’s list with the school’s own copies. Six borrowed books were copied in the scriptorium, and the teaching list was met in full.']]],
                    ],
                ],
                [
                    'id' => 'e3-madrasa.royal', 'label' => 'Take the sultan’s copy on loan and teach from it',
                    'hint' => 'The finest copy in Cairo, lent from the palace on a receipt.',
                    'tag' => 'Office', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A palace copyist delivers the loaned books with a list and a seal. The teaching is exact, and the receipt is checked twice a year.',
                    'echo' => 'The sultan’s copies are taken on loan.',
                    'effects' => [
                        'facts' => ['e3.deed_royal' => true],
                        'vars' => ['institution' => 3, 'stability' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You borrowed the missing books from the palace on a receipt. The teaching list was met from the sultan’s own copies, checked twice a year.']]],
                    ],
                ],
                [
                    'id' => 'e3-madrasa.open', 'label' => 'Open the back benches to students of both rites',
                    'hint' => 'One hall, one lesson, a line of benches for those who listen.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The back benches fill with students from both rites. Some teachers object, and the sultan’s clerk writes nothing against it. The deed’s list is taught in a fuller hall.',
                    'echo' => 'Students of both rites share the back benches.',
                    'effects' => [
                        'facts' => ['e3.deed_open' => true],
                        'vars' => ['exchange' => 3, 'institution' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You opened the madrasa’s back benches to students of both rites. The deed’s books are taught, and the hall is fuller than its founders planned.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-hospital', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1180 AD', 'yearShort' => '1180 AD',
            'title' => 'The Ward by the Canal',
            'place' => 'Cairo, a house by the canal', 'realm' => 'Ayyubid Egypt',
            'mood' => 'node', 'plate' => 'diagram-quiet-harbour',
            'condition' => ['fact' => 'e3.hospital_kept'],
            'beats' => [
                'The endowment buys a house by the canal, a row of beds and a cook. The court’s physician sends a list of what a ward needs: clean water, shade, scales, and a record for every patient.',
                'The first patients come in the week the doors open. Some bring their own bedding; one woman is carried in from the market.',
                'The money covers beds for thirty. The school must decide what the ward is for.',
            ],
            'note' => 'Fiction on a documented setting: hospitals in Ayyubid and Mamluk Egypt were endowed by rulers and kept records, libraries and teaching doctors. The house and its patients are invented. This scene appears only in threads that asked the sultan’s money for a hospital.',
            'deeper' => [
                'A ward with a record for every patient becomes a place where doctors can learn from cases, not only from books.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Bimaristan', 'u' => 'https://en.wikipedia.org/wiki/Bimaristan'],
                ['t' => 'Wikipedia: Saladin', 'u' => 'https://en.wikipedia.org/wiki/Saladin'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You asked for the sultan’s money as a hospital. The deed’s book list was set aside, and the ward opened with beds, a cook and a record for every patient.']]]],
            'choices' => [
                [
                    'id' => 'e3-hospital.open', 'label' => 'Open the ward to anyone who comes, with no fee',
                    'hint' => 'No letter of introduction, no payment, a bed if there is one.',
                    'tag' => 'Care', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The ward fills and the cook works double shifts. The city learns that the door is open, and the endowment is spent to the last coin each quarter.',
                    'echo' => 'The ward is open to anyone, free.',
                    'effects' => [
                        'facts' => ['e3.ward_open' => true],
                        'vars' => ['institution' => 4, 'stability' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'The sultan’s money became a free hospital by the canal. The ward takes anyone who comes, and the deed’s book list was set aside.']]],
                    ],
                ],
                [
                    'id' => 'e3-hospital.teach', 'label' => 'Teach students at the beds as well as treat the sick',
                    'hint' => 'A teacher on each floor, students on rounds, a record for every case.',
                    'tag' => 'Knowledge', 'image' => 'euclid-ratdolt-1482',
                    'outcome' => 'Students follow the doctor from bed to bed with a wax tablet. The case records grow into a book, and the ward becomes a place where doctors are made.',
                    'echo' => 'Students learn at the beds.',
                    'effects' => [
                        'facts' => ['e3.ward_teaching' => true],
                        'vars' => ['science' => 4, 'institution' => 2],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'The sultan’s money became a hospital that teaches. Students follow the doctor from bed to bed, and the case records grow into a book.']]],
                    ],
                ],
                [
                    'id' => 'e3-hospital.small', 'label' => 'Keep the ward small and follow the court physician’s rules',
                    'hint' => 'Thirty beds, clean water, and every rule written on the wall.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The ward stays at thirty beds and follows the physician’s list to the letter. The death rate is low, and the city’s other doctors send their hardest cases there.',
                    'echo' => 'The ward stays small and follows the physician’s rules.',
                    'effects' => [
                        'facts' => ['e3.ward_small' => true],
                        'vars' => ['science' => 2, 'stability' => 2],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'The sultan’s money became a small hospital that follows the court physician’s rules. Thirty beds, clean water, and a record for every case.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-hall', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1176 AD', 'yearShort' => '1176 AD',
            'title' => 'The Free Lecture',
            'place' => 'Alexandria, the school hall', 'realm' => 'Ayyubid Egypt',
            'mood' => 'node', 'plate' => 'school-of-athens-1511',
            'condition' => ['fact' => 'e3.free_kept'],
            'beats' => [
                'The sultan’s money went to other schools, and the school’s benches are its own again. There is little to spend and a lot to teach.',
                'The court’s doctor, a Jewish physician from Cairo, writes to ask whether he may give a course of lectures on fevers in the hall. He asks for no fee, and offers his notes.',
                'Some teachers say this is how a ruler’s list gets in through the side door. Others say a doctor with notes is a doctor with notes.',
            ],
            'note' => 'Documented history: a Jewish physician and scholar, Maimonides, lived in Cairo and wrote medical works, and scholarly teaching in the city drew on Greek, Arabic and Jewish learning. The invitation to this school is fiction. This scene appears only in threads that declined the sultan’s endowment.',
            'deeper' => [
                'A school with no endowment lives on its own teaching. One visiting doctor can change what it teaches without any deed at all.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Maimonides', 'u' => 'https://en.wikipedia.org/wiki/Maimonides'],
                ['t' => 'Wikipedia: Madrasa', 'u' => 'https://en.wikipedia.org/wiki/Madrasa'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You declined the sultan’s endowment. The deed’s book list never reached the school’s door, and its shelves stayed its own, with gaps.']]]],
            'choices' => [
                [
                    'id' => 'e3-hall.free', 'label' => 'Open the hall to his lectures, free to all',
                    'hint' => 'No fee at the door and no list of who may come.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The hall is full for six evenings. The doctor’s notes on fevers are copied by students, and a line of questions at the end runs past midnight.',
                    'echo' => 'The hall is opened to the court doctor’s lectures.',
                    'effects' => [
                        'facts' => ['e3.hall_free' => true],
                        'vars' => ['exchange' => 3, 'science' => 3],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You declined the sultan’s endowment and opened the hall to the court doctor’s free lectures on fevers. Students copied his notes.']]],
                    ],
                ],
                [
                    'id' => 'e3-hall.two', 'label' => 'Ask him to teach two teachers in exchange for his notes',
                    'hint' => 'Two teachers learn the course, so the school can teach it later alone.',
                    'tag' => 'Teaching', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'Two teachers sit at the front and take down every lecture. In a year they teach the course themselves, with the doctor’s notes checked against their own.',
                    'echo' => 'Two teachers learn the course from the court doctor.',
                    'effects' => [
                        'facts' => ['e3.hall_two' => true],
                        'vars' => ['science' => 3, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You declined the sultan’s endowment and had the court doctor teach two of your teachers his course on fevers. They teach it themselves now.']]],
                    ],
                ],
                [
                    'id' => 'e3-hall.night', 'label' => 'Invite him to the winter term only, and keep the hall private',
                    'hint' => 'A short visit, a small audience, no change to the school’s course.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The lectures are held on winter evenings for the school’s own students. The doctor is thanked and goes back to Cairo, and the hall returns to its own lessons.',
                    'echo' => 'The doctor lectures in the winter term only.',
                    'effects' => [
                        'facts' => ['e3.hall_night' => true],
                        'vars' => ['science' => 1, 'stability' => 2],
                        'leads' => ['resolve' => [['id' => 'madrasa-list', 'outcome' => 'You declined the sultan’s endowment and invited the court doctor for one winter term only. He lectured to a small, private audience and went home.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-flood', 'eraId' => 'era-3', 'kind' => 'turning',
            'year' => '1219 AD', 'yearShort' => '1219 AD',
            'title' => 'The Flooded Fields',
            'place' => 'The Nile Delta and the school', 'realm' => 'Ayyubid Egypt at war',
            'mood' => 'node', 'plate' => 'galle-pharos',
            'beats' => [
                'An army from the West has taken the port of Damietta and is camped on the river branch that leads to Cairo.',
                'The sultan’s engineers have a plan: open the dikes and flood the fields between the army and the capital. For that they need canals measured, levels set and gates that work.',
                'A rider brings the school a request for surveyors and instruments. The same rider says the fighting is a week’s ride from Cairo.',
            ],
            'note' => 'Documented history: during the Fifth Crusade, the Ayyubid sultan al-Kamil opened the dams and let the Nile flood the land in front of the crusader army as it marched on Cairo; the trapped crusaders made peace and gave up Damietta in 1221. The letter to the school and the brass key are fiction.',
            'deeper' => [
                'A flood is a weapon that leaves fields under water for years. The story stays with the maps, the sluices and the key.',
                'The lead opened here (“damietta-key”) is answered by “The Brass Key” after the army goes home.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Fifth Crusade', 'u' => 'https://en.wikipedia.org/wiki/Fifth_Crusade'],
                ['t' => 'Wikipedia: Siege of Damietta (1218–1219)', 'u' => 'https://en.wikipedia.org/wiki/Siege_of_Damietta_(1218%E2%80%931219)'],
                ['t' => 'Wikipedia: Al-Kamil', 'u' => 'https://en.wikipedia.org/wiki/Al-Kamil'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'damietta-key',
                'question' => 'The sultan’s engineer gave the school a brass key to one sluice gate and never came back for it. Which gate does it open?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e3-flood.survey', 'label' => 'Send surveyors to measure the canals and set the levels',
                    'hint' => 'Rods, lines, a level and a notebook for every canal.',
                    'tag' => 'Science', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The surveyors go out with rods and lines. In a month the engineers have a map of every canal with its depth and level, and the dikes are opened where the map says.',
                    'echo' => 'Surveyors measure the canals.',
                    'effects' => [
                        'facts' => ['e3.flood_survey' => true],
                        'vars' => ['science' => 2, 'institution' => 3, 'stability' => 2],
                        'world' => [['id' => 'delta-works', 'name' => 'The Delta canals', 'state' => 'mapped and measured for the flood']],
                    ],
                ],
                [
                    'id' => 'e3-flood.saved', 'label' => 'Move the school’s books and rarest instruments to Cairo',
                    'hint' => 'Cairo is behind the flooded fields, for now.',
                    'tag' => 'Safety', 'image' => 'diagram-stone-door',
                    'outcome' => 'The crates go up the river by night. The shelves in Alexandria look thin, and the school’s rarest books sit in a Cairo cellar with a guard at the door.',
                    'echo' => 'The books and instruments move to Cairo.',
                    'effects' => [
                        'facts' => ['e3.flood_saved' => true],
                        'vars' => ['science' => 1, 'institution' => 1, 'stability' => -1],
                    ],
                ],
                [
                    'id' => 'e3-flood.engine', 'label' => 'Use the book of engines to work the sluice gates',
                    'hint' => 'A screw, a lever and a wheel to lift a gate too heavy for ten men.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'when' => ['any' => [['fact' => 'e3.engines_bought'], ['fact' => 'e3.engines_copied']]],
                    'outcome' => 'A carpenter and two students build a windlass from a drawing in the book. The heavy gate rises with three men on the crank, and the water goes where the engineers want it.',
                    'echo' => 'A machine from the book of engines lifts the gate.',
                    'effects' => [
                        'facts' => ['e3.flood_engine' => true],
                        'vars' => ['technology' => 4, 'science' => 2, 'institution' => 2],
                        'world' => [['id' => 'delta-works', 'name' => 'The Delta canals', 'state' => 'sluice gates worked by a new windlass']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-sluice', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1221 AD', 'yearShort' => '1221 AD',
            'title' => 'The Brass Key',
            'place' => 'A sluice gate on the river branch', 'realm' => 'Ayyubid Egypt',
            'mood' => 'node', 'plate' => 'diagram-stone-door',
            'condition' => ['lead' => 'damietta-key'],
            'beats' => [
                'The army has gone home. The fields are still under water, and a brass key hangs on a nail in the school’s chest.',
                'A woodcut on the key matches the seal on one gate in the canal map. The gate is shut, and its hinges are new.',
                'An engineer from the sultan’s office says the gate must be opened in a week, when the water is low. He asks whether the school wants to be there.',
            ],
            'note' => 'Fiction on a documented setting: floods, dikes and sluice gates were used to manage the Nile Delta in this period, and the flooding of 1221 during the Fifth Crusade shows how they could be used in war. The key, the gate and the engineer are invented. This scene answers the lead “damietta-key”.',
            'deeper' => [
                'Water levels written down year after year are the beginning of a record that farmers and engineers both need.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Nilometer', 'u' => 'https://en.wikipedia.org/wiki/Nilometer'],
                ['t' => 'Wikipedia: Fifth Crusade', 'u' => 'https://en.wikipedia.org/wiki/Fifth_Crusade'],
                ['t' => 'Wikipedia: Al-Kamil', 'u' => 'https://en.wikipedia.org/wiki/Al-Kamil'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'damietta-key', 'outcome' => 'The brass key opened a sluice gate on the river branch. The engineer who had given it never came back, and the school stood at the gate when it was opened.']]]],
            'choices' => [
                [
                    'id' => 'e3-sluice.measure', 'label' => 'Open the gate and write down the water levels at every mark',
                    'hint' => 'A marked post, a rod and a line in the notebook each day.',
                    'tag' => 'Record', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The gate is opened on the low water. A marked post is set in the bank, and a student reads it every morning until the flood of the next year comes.',
                    'echo' => 'The gate is opened and the water levels recorded.',
                    'effects' => [
                        'facts' => ['e3.sluice_measured' => true],
                        'vars' => ['science' => 3, 'stability' => 2],
                        'leads' => ['resolve' => [['id' => 'damietta-key', 'outcome' => 'You turned the brass key yourself and opened the gate on low water. A marked post on the bank now carries a water level for every day.']]],
                    ],
                ],
                [
                    'id' => 'e3-sluice.map', 'label' => 'Hand back the key and ask for a copy of the canal map',
                    'hint' => 'The engineer gets his key; the school gets the map.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The engineer takes the key with both hands. A copy of the canal map arrives a week later, rolled in a tube, stamped by the sultan’s office.',
                    'echo' => 'The key goes back, and the school keeps a copy of the canal map.',
                    'effects' => [
                        'facts' => ['e3.sluice_mapped' => true],
                        'vars' => ['institution' => 2, 'science' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'damietta-key', 'outcome' => 'You gave the brass key back to the sultan’s engineer and asked for a copy of the canal map. It hangs in the school now, stamped and rolled.']]],
                    ],
                ],
                [
                    'id' => 'e3-sluice.keep', 'label' => 'Keep the key in the school chest and send no one',
                    'hint' => 'A key is a useful thing to own. A gate is a public matter.',
                    'tag' => 'Care', 'image' => 'diagram-stone-door',
                    'outcome' => 'The key stays on its nail. The engineer opens the gate with the office’s spare, and the school hears about the low water from the market.',
                    'echo' => 'The key stays in the school chest.',
                    'effects' => [
                        'facts' => ['e3.sluice_kept' => true],
                        'vars' => ['stability' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'damietta-key', 'outcome' => 'You kept the brass key on its nail and sent no one to the gate. The sultan’s engineer opened it with the office’s spare.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-plague', 'eraId' => 'era-3', 'kind' => 'turning',
            'year' => '1347 AD', 'yearShort' => '1347 AD',
            'title' => 'The Plague at the Harbour',
            'place' => 'Alexandria, the harbour and the school', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'cole-destruction',
            'beats' => [
                'Ships from the north have brought a fever to the port. The harbour office has begun to write the dates of empty houses in its register.',
                'The markets close before noon. The school has a choice that many houses have had to make this year: shut, stay, or carry what it can out of the city.',
                'A letter from Cairo says the sultan’s divan is meeting to decide what to do about the ships.',
            ],
            'note' => 'Documented history: the Black Death reached Alexandria in 1347 and Cairo in 1348, and killed a large share of the people of Mamluk Egypt. This scene shows it through the harbour register, closed markets and shut doors. The people and the choice are fiction.',
            'deeper' => [
                'The fever years left cities with fewer people, smaller markets and a new habit of writing down what the port offices saw.',
                'The lead opened here (“plague-ledger”) is answered by “The Table of the Fever Years”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Black Death', 'u' => 'https://en.wikipedia.org/wiki/Black_Death'],
                ['t' => 'Wikipedia: Mamluk Sultanate', 'u' => 'https://en.wikipedia.org/wiki/Mamluk_Sultanate'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'plague-ledger',
                'question' => 'The harbour office burned the bills of lading for the fever years. One copy survived in the school’s chest: a list of boats and dates. What does it show?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e3-plague.close', 'label' => 'Close the school and send the students home',
                    'hint' => 'Shut the doors and lock the shelves until the fever passes.',
                    'tag' => 'Safety', 'image' => 'diagram-stone-door',
                    'outcome' => 'The doors stay shut for a season. The students go home, the books are safe, and the school is quiet except for the harbour bell.',
                    'echo' => 'The school closes for the fever.',
                    'effects' => [
                        'facts' => ['e3.plague_closed' => true],
                        'vars' => ['stability' => 2, 'science' => -3, 'institution' => -1],
                    ],
                ],
                [
                    'id' => 'e3-plague.open', 'label' => 'Open the school as a fever house with separate rooms',
                    'hint' => 'Award for each family, a lane between the beds, a rope for a bell.',
                    'tag' => 'Care', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The rooms are divided by reed walls, and the reading hall becomes a ward of separate rooms. Some teachers fall ill. The city remembers who kept the doors open.',
                    'echo' => 'The school opens as a fever house.',
                    'effects' => [
                        'facts' => ['e3.plague_open' => true],
                        'vars' => ['institution' => 5, 'stability' => 1, 'science' => -2],
                        'world' => [['id' => 'school-cairo', 'name' => 'The school in the fever years', 'state' => 'opened as a fever house with separate rooms']],
                    ],
                ],
                [
                    'id' => 'e3-plague.cairo', 'label' => 'Move the school to Cairo and hand the house to the city as a ward',
                    'hint' => 'Let the city use the building; the teaching goes inland.',
                    'tag' => 'Institution', 'image' => 'piri-reis-alexandria',
                    'when' => ['any' => [['fact' => 'e3.hospital_kept'], ['fact' => 'e3.ward_open'], ['fact' => 'e3.ward_teaching']]],
                    'outcome' => 'The teachers and the rarest books go up to Cairo. The old house by the sea is handed to the city with its beds and its records, and a copy of every patient’s page is sent inland each week.',
                    'echo' => 'The house becomes a city ward, and the school moves to Cairo.',
                    'effects' => [
                        'facts' => ['e3.plague_cairo' => true],
                        'vars' => ['institution' => 3, 'stability' => 2, 'science' => -1],
                        'world' => [['id' => 'school-cairo', 'name' => 'The school in Cairo', 'state' => 'moved inland while its old house serves as a city ward']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-quarantine', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1350 AD', 'yearShort' => '1350 AD',
            'title' => 'The Table of the Fever Years',
            'place' => 'Alexandria, the school archive', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'plague-ledger'],
            'beats' => [
                'The school’s chest holds a paper copy of the harbour list: boats, dates, and a mark beside the ones that came in with fever.',
                'The marks show which boats sailed before the fever and which after. A clerk of the divan in Cairo asks whether the school has anything that the port office lost.',
                'Reading the list is easy. Deciding what a city should do with it is not.',
            ],
            'note' => 'Fiction on a documented setting: the Black Death reached Egypt by sea, and Mamluk offices and chronicles recorded its progress through the ports and cities. The list and the clerk are invented. This scene answers the lead “plague-ledger”.',
            'deeper' => [
                'A list of ships and dates is what a port office needs when it decides how long to hold a ship. The school has one, and the divan does not.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Black Death', 'u' => 'https://en.wikipedia.org/wiki/Black_Death'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'plague-ledger', 'outcome' => 'The copy in the school’s chest showed which boats came in with fever and on which dates. The harbour office had burned the originals.']]]],
            'choices' => [
                [
                    'id' => 'e3-quarantine.table', 'label' => 'Publish a short table of the fever years for the city',
                    'hint' => 'Boats by month, marks beside the sick ones, copied and posted.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The table is copied fifty times and posted at the harbour and the mosque gates. People read it and argue about what it shows, and the next fever years have a table of their own.',
                    'echo' => 'A table of the fever years is published.',
                    'effects' => [
                        'facts' => ['e3.fever_table' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'plague-ledger', 'outcome' => 'You published the harbour list as a short table of the fever years. Copies went up at the harbour and the mosque gates, and people argued about what it showed.']]],
                    ],
                ],
                [
                    'id' => 'e3-quarantine.rule', 'label' => 'Give the list to the divan to make a rule for ships',
                    'hint' => 'Let the sultan’s office see the dates, and write a rule from them.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The divan reads the marked dates and sets a rule: a ship from a fever port waits at anchor before it unloads. The school keeps a sealed copy of the order.',
                    'echo' => 'The divan makes a rule for ships from the list.',
                    'effects' => [
                        'facts' => ['e3.fever_rule' => true],
                        'vars' => ['stability' => 3, 'institution' => 3],
                        'leads' => ['resolve' => [['id' => 'plague-ledger', 'outcome' => 'You gave the list to the divan in Cairo. It read the marked dates and set a rule: ships from a fever port wait at anchor before they unload.']]],
                    ],
                ],
                [
                    'id' => 'e3-quarantine.keep', 'label' => 'Keep the list in the archive and say nothing',
                    'hint' => 'The school has enough to do without writing rules for the port.',
                    'tag' => 'Care', 'image' => 'diagram-stone-door',
                    'outcome' => 'The list goes back in the chest with a new label. The divan writes its rule without it, and the fever years are remembered in stories rather than in figures.',
                    'echo' => 'The list stays in the archive.',
                    'effects' => [
                        'facts' => ['e3.fever_kept' => true],
                        'vars' => ['science' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'plague-ledger', 'outcome' => 'You put the list back in the school chest. The divan made its rule without it, and the fever years stayed in stories rather than figures.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-sack', 'eraId' => 'era-3', 'kind' => 'turning',
            'year' => '1365 AD', 'yearShort' => '1365 AD',
            'title' => 'The Fleet at the Mole',
            'place' => 'Alexandria, the harbour quarter', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'beats' => [
                'A fleet from Cyprus has forced its way into the harbour. The city is not asleep; shutters close and the bells ring from the towers.',
                'The knights hold the customs house and the warehouses. A message comes to the school’s quarter: each street may pay a sum to be left standing.',
                'The school has the morning to choose. The shelves are full, the harbour gate is a short walk away, and the Cypriot ships will not stay for ever.',
            ],
            'note' => 'Documented history: Peter I of Cyprus and his fleet took and sacked Alexandria in October 1365. His army pillaged the city for three days, took captives and withdrew. This scene shows the attack through shutters, bells and a ransom message; no violence is shown. The message to the school is fiction.',
            'deeper' => [
                'The raid of 1365 took goods and captives out of Alexandria, and churches, mosques and possibly the library were damaged. What a school saves, and what it pays to keep, is the question here.',
                'The lead opened here (“sack-list”) is answered by “What the Knights Took”. Two longer questions also open here, about a Venetian merchant and a pilot from the western sea; they are still open when Era III ends.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Peter I of Cyprus', 'u' => 'https://en.wikipedia.org/wiki/Peter_I_of_Cyprus'],
                ['t' => 'Wikipedia: Alexandrian Crusade', 'u' => 'https://en.wikipedia.org/wiki/Alexandrian_Crusade'],
                ['t' => 'Wikipedia: Alexandria', 'u' => 'https://en.wikipedia.org/wiki/Alexandria'],
                ['t' => 'Wikipedia: Mamluk Sultanate', 'u' => 'https://en.wikipedia.org/wiki/Mamluk_Sultanate'],
            ],
            /* Three leads open here: the roll answered in Era III, and the two
               questions carried out of Era III toward the outlined eras. */
            'effects' => ['leads' => ['open' => [
                ['id' => 'sack-list', 'question' => 'The ransom roll for 1365 lists what the Western knights took from the school. One line names an object that is not a book. What was it?'],
                ['id' => 'press-letter', 'question' => 'A merchant from Venice has bought the school’s brass instruments and asks for the book of engines beside them. He says a goldsmith in the west can print a hundred copies of a page in a day. What does he want the drawings for?'],
                ['id' => 'sea-road', 'question' => 'A pilot from the western sea buys a copy of the school’s star tables before he sails, and asks for the map of the sea road south. Where are the ships on the open sea going?'],
            ]]],
            'choices' => [
                [
                    'id' => 'e3-sack.move', 'label' => 'Carry the rare books to Cairo before the fleet leaves',
                    'hint' => 'Carts out of the gate at night, along the canal road.',
                    'tag' => 'Safety', 'image' => 'diagram-stone-door',
                    'outcome' => 'Three carts leave the quarter in the dark. The rarest books and instruments reach a Cairo cellar, and the shelves in Alexandria show their gaps for a generation.',
                    'echo' => 'The rare books go to Cairo.',
                    'effects' => [
                        'facts' => ['e3.sack_moved' => true],
                        'vars' => ['science' => 2, 'stability' => 1, 'institution' => -1],
                    ],
                ],
                [
                    'id' => 'e3-sack.pay', 'label' => 'Pay the quarter’s share of the ransom and keep the school open',
                    'hint' => 'The money comes from the school chest; the shelves stay where they are.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The quarter’s share is counted out on the customs table. The school is left standing, the shelves are untouched, and the chest is empty for years.',
                    'echo' => 'The quarter pays its share of the ransom.',
                    'effects' => [
                        'facts' => ['e3.sack_paid' => true],
                        'vars' => ['trade' => 2, 'stability' => 2, 'institution' => 2],
                    ],
                ],
                [
                    'id' => 'e3-sack.hide', 'label' => 'Hide the shelves and leave only the maps in plain sight',
                    'hint' => 'A hidden store behind the wall; empty shelves to show a visitor.',
                    'tag' => 'Cunning', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The students carry the books into a hidden store behind the back wall. When the knights look at the shelves, they find maps and old exercise sheets.',
                    'echo' => 'The shelves are hidden behind the wall.',
                    'effects' => [
                        'facts' => ['e3.sack_hidden' => true],
                        'vars' => ['science' => 1, 'trade' => -1, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-ransom', 'eraId' => 'era-3', 'kind' => 'discovery',
            'year' => '1370 AD', 'yearShort' => '1370 AD',
            'title' => 'What the Knights Took',
            'place' => 'Alexandria, the customs house', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'diagram-hero-aeolipile',
            'condition' => ['lead' => 'sack-list'],
            'beats' => [
                'The ransom roll turns up in a customs chest: every street, every house, and the sum paid. Beside the school’s aisle is a line in another hand.',
                'It names a small brass chest with three locks. The school kept its sighting tubes and its small instruments in it.',
                'A merchant who trades with Cyprus says the chest was sold to a ship’s captain. He can ask after it, for a price.',
            ],
            'note' => 'Fiction on a documented setting: the sack of 1365 took goods and captives from Alexandria, and reprisals followed against Christian merchants in Egypt and Syria. The roll and the brass chest are invented. This scene answers the lead “sack-list”.',
            'deeper' => [
                'Instruments are harder to replace than books. A brass chest that travels away with a ship is a question with a return address.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Peter I of Cyprus', 'u' => 'https://en.wikipedia.org/wiki/Peter_I_of_Cyprus'],
                ['t' => 'Wikipedia: Alexandrian Crusade', 'u' => 'https://en.wikipedia.org/wiki/Alexandrian_Crusade'],
                ['t' => 'Wikipedia: Alexandria', 'u' => 'https://en.wikipedia.org/wiki/Alexandria'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'sack-list', 'outcome' => 'The ransom roll named a small brass chest with three locks. The knights had taken it from the school with the sighting tubes inside.']]]],
            'choices' => [
                [
                    'id' => 'e3-ransom.buy', 'label' => 'Buy the brass chest back from the merchant',
                    'hint' => 'Pay the merchant, and let him write the price in his book.',
                    'tag' => 'Trade', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The chest comes back with two of the three tubes inside. The third is lost, and the school’s instrument maker makes a new one to match the drawing.',
                    'echo' => 'The brass chest is bought back.',
                    'effects' => [
                        'facts' => ['e3.sack_bought' => true],
                        'vars' => ['science' => 2, 'trade' => 2],
                        'leads' => ['resolve' => [['id' => 'sack-list', 'outcome' => 'You bought the brass chest back from the merchant. Two sighting tubes were inside; the third was lost, and a new one was made to match the drawing.']]],
                    ],
                ],
                [
                    'id' => 'e3-ransom.ask', 'label' => 'Write to the captain’s family and ask for the chest’s return',
                    'hint' => 'A letter, a list of what is inside, and a polite request.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A letter goes to Famagusta and waits through one winter. An answer arrives with a note that the chest was given to a church school, and a list of its contents.',
                    'echo' => 'A letter asks for the chest’s return.',
                    'effects' => [
                        'facts' => ['e3.sack_asked' => true],
                        'vars' => ['exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'sack-list', 'outcome' => 'You wrote to the captain’s family in Cyprus. The reply said the brass chest had been given to a church school, and listed what was inside.']]],
                    ],
                ],
                [
                    'id' => 'e3-ransom.remake', 'label' => 'Make new sighting tubes and write the loss in the chronicle',
                    'hint' => 'A new tube, the old drawing, and a line in the school’s book.',
                    'tag' => 'Knowledge', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The instrument maker casts three new tubes from the old drawing. The chronicle records the chest, the three locks and the day the school’s shelves were saved.',
                    'echo' => 'New tubes are made, and the loss is recorded.',
                    'effects' => [
                        'facts' => ['e3.sack_remade' => true],
                        'vars' => ['science' => 3, 'stability' => 1, 'technology' => 1],
                        'leads' => ['resolve' => [['id' => 'sack-list', 'outcome' => 'You made new sighting tubes from the old drawing and wrote the lost brass chest into the school chronicle: three locks, three tubes.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e3-ledger', 'eraId' => 'era-3', 'kind' => 'chapter-end',
            'year' => '1450 AD', 'yearShort' => '1450 AD',
            'title' => 'The Ledger of Two Shores',
            'place' => 'Alexandria and Cairo', 'realm' => 'Mamluk Egypt on the eve of a new age',
            'mood' => 'ending', 'plate' => 'press-1511',
            'beats' => [
                'Four and a half centuries have passed since the room with no door was opened. The school has taught law and medicine, built sighting tubes, and kept books under five dynasties.',
                'The harbour is smaller than it was. In the west, a goldsmith is printing books with letters of metal, and ships sail out into the open sea with star tables in their chests.',
                'On the desk lies the ledger: the questions answered, and the two the school still cannot close.',
            ],
            'note' => 'Documented history: around 1450 Johannes Gutenberg printed with movable metal type in Mainz, and by then European ships were sailing farther down the African coast and into the Atlantic. This ledger scene is the fiction that closes Era III.',
            'deeper' => [
                'Era III ends here. The two questions left open on this card open the first scenes of Era IV.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Johannes Gutenberg', 'u' => 'https://en.wikipedia.org/wiki/Johannes_Gutenberg'],
                ['t' => 'Wikipedia: Printing press', 'u' => 'https://en.wikipedia.org/wiki/Printing_press'],
                ['t' => 'Wikipedia: Age of Discovery', 'u' => 'https://en.wikipedia.org/wiki/Age_of_Discovery'],
            ],
            'card' => [
                'next' => 'Next, you will see: what the letter about printed letters wants with the school’s books, and where the ships on the open sea are going.',
                'lead' => 'press-letter',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [
        [
            /* Entering Era III: what the Era II choices left behind is read here. */
            'id' => 'e3-enter-cairo', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e2.cairo_move'], ['fact' => 'e2.cairo_branch']]]]],
            'then' => ['vars' => ['institution' => 2], 'note' => 'Era II ended with a house in Cairo, so the school starts Era III beside the new capital’s libraries.'],
        ],
        [
            'id' => 'e3-enter-paper', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e2.paper_mill'], ['fact' => 'e2.paper_scriptorium'], ['fact' => 'e2.paper_market']]]]],
            'then' => ['vars' => ['science' => 1, 'trade' => 1], 'note' => 'Era II ended with paper in the school, so its books are cheap to copy when Era III opens.'],
        ],
        [
            'id' => 'e3-end-engines', 'stage' => 'era-end',
            'when' => ['all' => [['any' => [['fact' => 'e3.engines_bought'], ['fact' => 'e3.engines_copied']]], ['any' => [['fact' => 'e3.light_shown'], ['fact' => 'e3.light_tube'], ['fact' => 'e3.light_written']]]]],
            'then' => ['vars' => ['technology' => 3], 'note' => 'The book of engines and the light test met in the same school, so Era III ends with machines that are built from books.'],
        ],
    ],
];
