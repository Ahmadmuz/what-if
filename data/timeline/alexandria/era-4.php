<?php
/**
 * WHAT IF? — Era IV: The Age of Global Transformation (1450 – 1850).
 *
 * Authored scenes, played in file order after Era III. Era IV opens on the two
 * leads carried out of Era III: "press-letter" and "sea-road" (both opened at
 * e3-sack). Its first two scenes answer them, and their answers set facts
 * that later scenes read. Era IV is the last playable era for now: its end
 * card opens the two leads carried toward the outlined Eras V and VI.
 *
 * Scene and choice fields follow era-1.php (see the header there). All people,
 * ships, letters, workshops and clerks named in a scene are fiction unless the
 * note says they are documented. The documented frame is sourced.
 */
declare(strict_types=1);

return [
    'scenes' => [

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-press', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1468 AD', 'yearShort' => '1468 AD',
            'title' => 'The Letter from the Printer',
            'place' => 'Alexandria and Venice', 'realm' => 'Mamluk Egypt and the Venetian republic',
            'mood' => 'node', 'plate' => 'press-1511',
            'condition' => ['lead' => 'press-letter'],
            'beats' => [
                'A printer’s agent arrives from Venice with a letter and a single printed sheet. The letters on the sheet are even, every line is straight, and the sheet is one of a hundred copies.',
                'The printer asks for the school’s Greek texts and for the book of engines. He says a machine can print a hundred copies of a page in a day, and that buyers for both would fill his shop.',
                'The agent waits at the customs house for an answer. The book of engines is on its shelf; the Greek texts are beside it.',
            ],
            'note' => 'Documented history: movable-type printing spread from Mainz across Europe in the second half of the fifteenth century, and Venice became a major printing city, including the first printed edition of Euclid (in Latin) in 1482. The letter and its agent are fiction. This scene answers the lead “press-letter” carried out of Era III.',
            'deeper' => [
                'Printing turned a book from a thing copied one at a time into a thing made in hundreds. Whoever holds the drawings holds what the printed page can build.',
                'How you answer changes the options in “The Printed Page”: texts you let the press set come back as proofs the school can reprint and correct.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Printing press', 'u' => 'https://en.wikipedia.org/wiki/Printing_press'],
                ['t' => 'Wikipedia: Erhard Ratdolt', 'u' => 'https://en.wikipedia.org/wiki/Erhard_Ratdolt'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'press-letter', 'outcome' => 'The Venetian printer’s letter asked for the school’s Greek texts and for the book of engines. The school sent word back across the sea.']]]],
            'choices' => [
                [
                    'id' => 'e4-press.texts', 'label' => 'Send the Greek texts, and keep the engine drawings here',
                    'hint' => 'Let the printer sell the words. The machines stay on the shelf.',
                    'tag' => 'Knowledge', 'image' => 'euclid-ratdolt-1482',
                    'outcome' => 'The agent leaves with a chest of Greek texts and a polite refusal. A year later the printed books arrive in the harbour: clean, cheap, and selling well.',
                    'echo' => 'The Greek texts go to the press.',
                    'effects' => [
                        'facts' => ['e4.press_texts' => true],
                        'vars' => ['science' => 2, 'exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'press-letter', 'outcome' => 'You sent the school’s Greek texts to the Venetian press and kept the book of engines at home. The printed books came back to the harbour a year later, cheap and clean.']]],
                    ],
                ],
                [
                    'id' => 'e4-press.both', 'label' => 'Send the texts and the book of engines',
                    'hint' => 'Let the printer set the machines too, with plates of every drawing.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'Both manuscripts go into the chest. The printer writes that the engine plates will be the finest in his shop, and that every buyer of the book will see the school’s name.',
                    'echo' => 'The texts and the book of engines go to the press.',
                    'effects' => [
                        'facts' => ['e4.press_drawings' => true],
                        'vars' => ['technology' => 3, 'science' => 2, 'exchange' => 3],
                        'leads' => ['resolve' => [['id' => 'press-letter', 'outcome' => 'You sent the Greek texts and the book of engines to the Venetian press. The machine drawings were printed as plates, with the school’s name on the first page.']]],
                    ],
                ],
                [
                    'id' => 'e4-press.share', 'label' => 'Sell the engine drawings to the printer for a share of the sales',
                    'hint' => 'A sum now, and a coin on every copy sold.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The agent pays a deposit in Venetian ducats and signs a paper for a share of every copy. The drawings leave the school with a price written beside them.',
                    'echo' => 'The engine drawings are sold for a share.',
                    'effects' => [
                        'facts' => ['e4.press_share' => true],
                        'vars' => ['trade' => 2, 'technology' => 2, 'exchange' => 2],
                        'leads' => ['resolve' => [['id' => 'press-letter', 'outcome' => 'You sold the engine drawings to the Venetian printer for a deposit and a share of every copy. The drawings left the school with a price beside them.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-sea', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1475 AD', 'yearShort' => '1475 AD',
            'title' => 'The Pilot’s Request',
            'place' => 'Alexandria, the harbour', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'piri-reis-alexandria',
            'condition' => ['lead' => 'sea-road'],
            'beats' => [
                'A pilot from the western sea walks into the harbour office. His ship has come down the coast of Africa, past capes that are only names on the oldest maps.',
                'He has heard that the school keeps star tables and a map of the sea road to the south. He wants copies of both, and he will pay in silver.',
                'The school has one copy of the star tables and one map of the sea road. A young teacher asks to go with him and see the open sea at first hand.',
            ],
            'note' => 'Documented history: in the 1470s Portuguese ships were pushing farther down the west coast of Africa, and they used star tables and sailing charts for navigation. The pilot, the silver and the young teacher are fiction. This scene answers the lead “sea-road” carried out of Era III.',
            'deeper' => [
                'Charts and star tables were the school’s capital for four hundred years. Letting them travel, or going with them, is how the school learns what lies past the old map.',
                'How you answer changes the options in “The Cape Route”: a navigator sent with the pilot can note the southern stars for the school.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Spice trade', 'u' => 'https://en.wikipedia.org/wiki/Spice_trade'],
                ['t' => 'Wikipedia: Vasco da Gama', 'u' => 'https://en.wikipedia.org/wiki/Vasco_da_Gama'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'sea-road', 'outcome' => 'The pilot from the western sea asked for the school’s star tables and its map of the sea road south. The school answered on its own terms.']]]],
            'choices' => [
                [
                    'id' => 'e4-sea.sell', 'label' => 'Sell him copies of the tables and the map',
                    'hint' => 'Silver now, and the school keeps its own copies.',
                    'tag' => 'Trade', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The pilot pays in silver and sails with a copy of both. The harbour learns by the next year that a ship from Lisbon reached the coast of Guinea with the school’s star tables in her chest.',
                    'echo' => 'Copies of the tables and the map are sold.',
                    'effects' => [
                        'facts' => ['e4.sea_sold' => true],
                        'vars' => ['trade' => 2, 'exchange' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'sea-road', 'outcome' => 'You sold the pilot copies of the star tables and the map of the sea road. He paid in silver and sailed with both in his chest.']]],
                    ],
                ],
                [
                    'id' => 'e4-sea.keep', 'label' => 'Give him the star tables, and keep the map of the sea road here',
                    'hint' => 'Tables are knowledge. The sea road map is the school’s own work.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The pilot takes the star tables and pays for them. The map stays in the school chest, and the pilot says he will draw his own when he returns.',
                    'echo' => 'The tables go; the sea road map stays.',
                    'effects' => [
                        'facts' => ['e4.sea_kept' => true],
                        'vars' => ['science' => 2, 'trade' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'sea-road', 'outcome' => 'You gave the pilot the star tables and kept the map of the sea road at home. He paid for the tables and sailed without the map.']]],
                    ],
                ],
                [
                    'id' => 'e4-sea.sail', 'label' => 'Send a young teacher with him to learn the open sea',
                    'hint' => 'No fee. A place on the ship, a notebook, and a year away.',
                    'tag' => 'Exchange', 'image' => 'galle-pharos',
                    'outcome' => 'The pilot agrees to take one passenger. The young teacher packs a notebook, a brass sighting tube and a warm coat, and the ship leaves on the morning tide.',
                    'echo' => 'A teacher sails with the pilot.',
                    'effects' => [
                        'facts' => ['e4.sea_learner' => true],
                        'vars' => ['exchange' => 3, 'science' => 2],
                        'leads' => ['resolve' => [['id' => 'sea-road', 'outcome' => 'You sent a young teacher with the pilot to learn the open sea. He sailed with a notebook and a brass sighting tube, and wrote home from the Cape Verde islands.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-printed', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1482 AD', 'yearShort' => '1482 AD',
            'title' => 'The Printed Page',
            'place' => 'Alexandria, the school room', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'beats' => [
                'A printed book lies open on the table: the elements of geometry, set in clean type in Venice, with diagrams cut into the page.',
                'A student says a copied book costs as much as a donkey and a printed one costs as much as a meal. The teachers look at the shelf of hand-copied textbooks behind him.',
                'The school must decide what to do with the new letters: learn them, buy them, or go on as before.',
            ],
            'note' => 'Documented history: the first printed edition of Euclid (in Latin) was printed in Venice in 1482, and printed books became cheaper than manuscripts across Europe before 1500. Arabic-script printing was rare before the eighteenth century, so a small Arabic press in Alexandria here is fiction.',
            'deeper' => [
                'A cheap book changes who can own one. A school that prints its own lessons no longer needs a scribe for every copy.',
                'The third option appears only if your thread sent texts, drawings or both to the Venetian press.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Printing press', 'u' => 'https://en.wikipedia.org/wiki/Printing_press'],
                ['t' => 'Wikipedia: Erhard Ratdolt', 'u' => 'https://en.wikipedia.org/wiki/Erhard_Ratdolt'],
            ],
            'choices' => [
                [
                    'id' => 'e4-printed.venice', 'label' => 'Send two teachers to Venice to learn type-setting',
                    'hint' => 'A year in a print shop, then home with the method in their hands.',
                    'tag' => 'Technology', 'image' => 'press-1511',
                    'outcome' => 'The two spend a year in a Venetian print shop, inking type and setting pages. They come home with a notebook of every step and the name of a type-founder who will sell them letters.',
                    'echo' => 'Two teachers learn type-setting in Venice.',
                    'effects' => [
                        'facts' => ['e4.print_venice' => true],
                        'vars' => ['technology' => 3, 'exchange' => 2, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e4-printed.arabic', 'label' => 'Order a small press with letters in the school’s own script',
                    'hint' => 'A wooden press, a set of cast letters, and a printer who can cut more.',
                    'tag' => 'Institution', 'image' => 'press-1511',
                    'outcome' => 'The press arrives in parts with a type-founder who knows how to mend it. The first sheet the school sets is the first page of its own grammar, in letters that can be joined and rewritten.',
                    'echo' => 'A small press with joined script is ordered.',
                    'effects' => [
                        'facts' => ['e4.print_arabic' => true],
                        'vars' => ['technology' => 4, 'institution' => 2, 'science' => 1],
                        'world' => [['id' => 'school-press', 'name' => 'The school press', 'state' => 'a small press with letters in the school’s own script']],
                    ],
                ],
                [
                    'id' => 'e4-printed.reprint', 'label' => 'Reprint the proofs the European press sent, with corrections',
                    'hint' => 'The proofs from the printer have errors. Fix them and set a corrected edition.',
                    'tag' => 'Writing', 'image' => 'euclid-ratdolt-1482',
                    'when' => ['any' => [['fact' => 'e4.press_texts'], ['fact' => 'e4.press_drawings']]],
                    'outcome' => 'The teachers go through the printed proofs line by line and write their corrections in the margins. A corrected edition is ordered, with the school’s notes and its name on the title page.',
                    'echo' => 'A corrected edition is ordered from the press.',
                    'effects' => [
                        'facts' => ['e4.print_reprint' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-cape', 'eraId' => 'era-4', 'kind' => 'turning',
            'year' => '1498 AD', 'yearShort' => '1498 AD',
            'title' => 'The Cape Route',
            'place' => 'Alexandria, the harbour and the customs house', 'realm' => 'Mamluk Egypt and the Indian Ocean trade',
            'mood' => 'node', 'plate' => 'armada-1588',
            'beats' => [
                'News has come from the East: ships from Portugal have sailed round the southern tip of Africa and reached the pepper coast of India.',
                'In the customs house the price of pepper has doubled in a season. The Venetian galleys that used to come every year have not arrived.',
                'The harbour lives on the sea road to the south. The school is asked what it can teach and draw to keep the port in the trade.',
            ],
            'note' => 'Documented history: Vasco da Gama reached Calicut in India by the Cape route in 1498, and the new sea road gave Europe a route to the spices of Asia that did not pass through Egypt and the Red Sea. The customs figures and the request to the school are fiction.',
            'deeper' => [
                'A new trade route can shrink a city that lived on an old one. After 1498 the Atlantic ports grew, and the old spice road through Egypt faced new competition.',
                'The lead opened here (“cape-charts”) is answered by “The Chart from the Indian Ocean”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Vasco da Gama', 'u' => 'https://en.wikipedia.org/wiki/Vasco_da_Gama'],
                ['t' => 'Wikipedia: Spice trade', 'u' => 'https://en.wikipedia.org/wiki/Spice_trade'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'cape-charts',
                'question' => 'A chart came back from the Indian Ocean with a coast nobody in Cairo has drawn. Who drew it, and who will copy it?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e4-cape.school', 'label' => 'Open a school of navigation for the harbour pilots',
                    'hint' => 'Star tables, charts, and a teacher on the roof at night.',
                    'tag' => 'Institution', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'Pilots and captains’ sons come to the school twice a week. They learn the star tables and how to keep a log, and the harbour gets a name for skilled pilots.',
                    'echo' => 'A school of navigation opens.',
                    'effects' => [
                        'facts' => ['e4.nav_school' => true],
                        'vars' => ['science' => 3, 'institution' => 3, 'trade' => 1],
                        'world' => [['id' => 'navigation-school', 'name' => 'The school of navigation', 'state' => 'teaches pilots on the harbour roof']],
                    ],
                ],
                [
                    'id' => 'e4-cape.book', 'label' => 'Write a chart book of the Red Sea for every pilot',
                    'hint' => 'Every reef, shoal and landing from Suez to the strait, copied for anyone who sails.',
                    'tag' => 'Writing', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The teachers gather what every pilot knows and write it down: the shoals, the winds and the landing places. The book is copied for the pilots and sold at the harbour.',
                    'echo' => 'A chart book of the Red Sea is written.',
                    'effects' => [
                        'facts' => ['e4.chart_book' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'trade' => 1],
                    ],
                ],
                [
                    'id' => 'e4-cape.south', 'label' => 'Send a ship’s astronomer south with the next convoy',
                    'hint' => 'A sighting tube, a notebook, and a place on a ship bound for the strait.',
                    'tag' => 'Science', 'image' => 'euclid-ratdolt-1482',
                    'when' => ['any' => [['fact' => 'e4.sea_learner'], ['fact' => 'e4.sea_sold']]],
                    'outcome' => 'An astronomer sails south with the convoy and notes the stars that never rise in Cairo. The notebook that comes back shows a new way to fix a ship’s place below the equator.',
                    'echo' => 'An astronomer sails south with the convoy.',
                    'effects' => [
                        'facts' => ['e4.southern_stars' => true],
                        'vars' => ['science' => 4, 'exchange' => 3, 'technology' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-charts', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1505 AD', 'yearShort' => '1505 AD',
            'title' => 'The Chart from the Indian Ocean',
            'place' => 'Alexandria, the customs house', 'realm' => 'Mamluk Egypt',
            'mood' => 'node', 'plate' => 'piri-reis-alexandria',
            'condition' => ['lead' => 'cape-charts'],
            'beats' => [
                'A merchant from the Red Sea brings a chart rolled in oilcloth. It was drawn by a pilot whose ship traded between the Gulf and the Indian coast.',
                'The chart marks capes, shoals and soundings in a hand nobody in the customs house can read. Two pilots look at it and argue about what the numbers mean.',
                'The merchant offers to sell it. The school can copy it, keep its owner here, or hand it to the harbour office.',
            ],
            'note' => 'Documented history: pilots of the Indian Ocean included many Arabs and Gujaratis, and European visitors around 1500 reported that they carried charts and compasses and knew the soundings and sailing directions of the Red Sea and the Indian Ocean. No such chart from that time has survived. The merchant and this chart are fiction. This scene answers the lead “cape-charts”.',
            'deeper' => [
                'A chart is a conversation between pilots who never meet. Copying one adds the school’s name to the line of hands that made it.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Vasco da Gama', 'u' => 'https://en.wikipedia.org/wiki/Vasco_da_Gama'],
                ['t' => 'The History of Cartography, Vol. 2, Book 1: Cartography in the Traditional Islamic and South Asian Societies (chapter 18)', 'u' => 'https://press.uchicago.edu/books/hoc/HOC_V2_B1/HOC_VOLUME2_Book1_chapter18.pdf'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'cape-charts', 'outcome' => 'The chart from the Indian Ocean was copied in the customs house, with a key for pilots who could not read its first hand.']]]],
            'choices' => [
                [
                    'id' => 'e4-charts.copy', 'label' => 'Copy the chart with a key in the pilots’ own words',
                    'hint' => 'Every sounding and shoal, with a page explaining the marks.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The chart is copied in three colours with a key on a separate sheet. For the first time a pilot from the Red Sea can read an Indian Ocean chart at a glance.',
                    'echo' => 'The chart is copied with a key.',
                    'effects' => [
                        'facts' => ['e4.charts_copied' => true],
                        'vars' => ['science' => 2, 'trade' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'cape-charts', 'outcome' => 'You copied the chart from the Indian Ocean and wrote a key for it in the pilots’ own words. A Red Sea pilot can now read it at a glance.']]],
                    ],
                ],
                [
                    'id' => 'e4-charts.taught', 'label' => 'Hire the chart’s owner to teach chart-drawing',
                    'hint' => 'Pay him for a year to teach the school’s students how he draws a coast.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The pilot stays for a year. He teaches the students to mark a coast by the time between marks, and he takes away a copy of the school’s star tables in exchange.',
                    'echo' => 'The chart’s owner teaches chart-drawing.',
                    'effects' => [
                        'facts' => ['e4.charts_taught' => true],
                        'vars' => ['science' => 3, 'exchange' => 3],
                        'leads' => ['resolve' => [['id' => 'cape-charts', 'outcome' => 'You hired the chart’s owner to teach for a year: students learned to draw a coast by the time between marks. He took home a copy of the star tables.']]],
                    ],
                ],
                [
                    'id' => 'e4-charts.give', 'label' => 'Give the chart to the harbour office and ask for a copy for pilots',
                    'hint' => 'The harbour keeps the original; the pilots get copies.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The merchant is paid by the harbour office and the chart goes into the port’s chest. A plain copy is pinned up in the pilots’ room where every captain can study it.',
                    'echo' => 'The harbour office keeps the chart.',
                    'effects' => [
                        'facts' => ['e4.charts_given' => true],
                        'vars' => ['institution' => 2, 'trade' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'cape-charts', 'outcome' => 'You gave the chart from the Indian Ocean to the harbour office. A plain copy now hangs in the pilots’ room for every captain to study.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-ottoman', 'eraId' => 'era-4', 'kind' => 'turning',
            'year' => '1517 AD', 'yearShort' => '1517 AD',
            'title' => 'The Sultan in Cairo',
            'place' => 'Cairo, the citadel and the school', 'realm' => 'Egypt under the Ottoman sultan',
            'mood' => 'node', 'plate' => 'diagram-stone-door',
            'beats' => [
                'The Mamluk sultanate has ended. The Ottoman sultan holds Cairo, and Egypt is now a province governed from the citadel and from Istanbul.',
                'A surveyor from the new governor is writing down every plot of land and every rent in the city, and every land deed, to know what the province is worth.',
                'The school’s lands are held by an old deed. A clerk says the deed was written under the old rulers and must be read again by the new law.',
            ],
            'note' => 'Documented history: the Ottoman sultan Selim I conquered the Mamluk sultanate and took Cairo in 1517, and Egypt became an Ottoman province governed by a pasha from Cairo. A land and tax survey followed. The surveyor and the school’s deed are fiction.',
            'deeper' => [
                'A new empire brings new registers. In a province governed by records, a deed that is not written in the right book can be taken away.',
                'The lead opened here (“tax-register”) is answered by “The Surveyor’s Mark”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Ottoman conquest of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Ottoman_conquest_of_Egypt'],
                ['t' => 'Wikipedia: Ottoman Egypt', 'u' => 'https://en.wikipedia.org/wiki/Ottoman_Egypt'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'tax-register',
                'question' => 'The sultan’s surveyor writes a number beside every plot of land in Cairo. Beside the school’s deed he wrote one word in a hand nobody here can read. What did it say?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e4-ottoman.waqf', 'label' => 'Ask for the deed to be confirmed as a waqf under the sultan’s law',
                    'hint' => 'Take the old deed to the new court and ask for a fresh seal.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A judge of the new court reads the old deed aloud and orders a copy written into the Ottoman register. The school’s lands stay tied to its teaching, now under a new seal.',
                    'echo' => 'The deed is confirmed as a waqf.',
                    'effects' => [
                        'facts' => ['e4.waqf_confirmed' => true],
                        'vars' => ['institution' => 3, 'stability' => 1, 'trade' => 1],
                        'world' => [['id' => 'school-cairo', 'name' => 'The school in Cairo', 'state' => 'a waqf confirmed under Ottoman law']],
                    ],
                ],
                [
                    'id' => 'e4-ottoman.clerks', 'label' => 'Offer the governor trained clerks for his survey',
                    'hint' => 'Arithmetic, handwriting and two languages, in exchange for his favour.',
                    'tag' => 'Office', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Four students are taken on as clerks, writing down plots and rents in the governor’s register. The school’s name now appears in the governor’s papers, and his men know its doors.',
                    'echo' => 'The school lends clerks to the governor’s survey.',
                    'effects' => [
                        'facts' => ['e4.clerks_offered' => true],
                        'vars' => ['institution' => 2, 'trade' => 2, 'stability' => 2],
                    ],
                ],
                [
                    'id' => 'e4-ottoman.fees', 'label' => 'Stay free of both courts and live on student fees',
                    'hint' => 'No seal, no clerks, no governor. Students pay for their lessons.',
                    'tag' => 'Independence', 'image' => 'diagram-stone-door',
                    'outcome' => 'The school sends no one to the citadel. The teachers teach for fees, the poorest students leave, and the school answers to nobody but its own bench.',
                    'echo' => 'The school lives on student fees alone.',
                    'effects' => [
                        'facts' => ['e4.fee_only' => true],
                        'vars' => ['science' => 2, 'exchange' => 1, 'institution' => -2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-survey', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1528 AD', 'yearShort' => '1528 AD',
            'title' => 'The Surveyor’s Mark',
            'place' => 'Cairo, the registry house', 'realm' => 'Ottoman Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'tax-register'],
            'beats' => [
                'The surveyor’s register lies open in the registry house. Every plot has a number, a rent and a mark in a clerk’s quick hand.',
                'Beside the school’s deed the mark says “waqf”, and then a single stroke has been drawn through the word.',
                'The clerk says a struck-out word can mean a mistake, or it can mean the land has been counted as taxable. He asks the school to bring its papers.',
            ],
            'note' => 'Fiction on a documented setting: after the conquest the Ottomans made a new survey of Egypt’s lands, which sorted land into four classes: the sultan’s domain, fiefs, land for the army and lands settled on religious foundations. The struck-out word and the clerk are invented. This scene answers the lead “tax-register”.',
            'deeper' => [
                'A register that has crossed out one word decides whether a school pays tax on its land for the next three centuries.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Ottoman Egypt', 'u' => 'https://en.wikipedia.org/wiki/Ottoman_Egypt'],
                ['t' => 'Wikipedia: Ottoman conquest of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Ottoman_conquest_of_Egypt'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'tax-register', 'outcome' => 'The surveyor’s mark said “waqf”, with one stroke through it. The school proved its deed, and the land was entered in the register as it should be.']]]],
            'choices' => [
                [
                    'id' => 'e4-survey.confirm', 'label' => 'Search the archives and have the deed entered again in full',
                    'hint' => 'Find the old copy, bring two witnesses, and ask the judge to write it in clean.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The old copy is found in a chest of deeds. Two witnesses sign, and the judge has the school’s land written into the register without the stroke.',
                    'echo' => 'The deed is entered again in full.',
                    'effects' => [
                        'facts' => ['e4.deed_confirmed' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'tax-register', 'outcome' => 'You searched the archive, found the old copy of the deed, and had the school’s land entered again in the register without the stroke.']]],
                    ],
                ],
                [
                    'id' => 'e4-survey.tax', 'label' => 'Accept the valuation and pay the tax on the school’s plots',
                    'hint' => 'No long argument. The register stays as it is.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The school pays the tax on its plots each year, and pays it without complaint. The register stays as the surveyor wrote it, and the school keeps its good name at the registry.',
                    'echo' => 'The school pays tax on its plots.',
                    'effects' => [
                        'facts' => ['e4.deed_taxed' => true],
                        'vars' => ['trade' => 1, 'institution' => 1, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'tax-register', 'outcome' => 'You accepted the surveyor’s valuation and paid tax on the school’s plots each year. The register stayed as he wrote it.']]],
                    ],
                ],
                [
                    'id' => 'e4-survey.trust', 'label' => 'Tie the plots to two merchant families as trustees',
                    'hint' => 'Their names open doors at the registry; their sons come to the school for free.',
                    'tag' => 'Trade', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'Two merchant families sign as trustees of the school’s land, and their sons sit in the front row. The register is amended, and the school is tied to the harbour’s money.',
                    'echo' => 'Two merchant families become trustees of the land.',
                    'effects' => [
                        'facts' => ['e4.deed_trusted' => true],
                        'vars' => ['trade' => 2, 'institution' => 1, 'science' => -1],
                        'leads' => ['resolve' => [['id' => 'tax-register', 'outcome' => 'You tied the school’s plots to two merchant families as trustees. Their sons sit in the front row, and the register was amended in their favour.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-atlas', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1570 AD', 'yearShort' => '1570 AD',
            'title' => 'The Atlas from Antwerp',
            'place' => 'Alexandria, the school hall', 'realm' => 'Ottoman Egypt',
            'mood' => 'node', 'plate' => 'piri-reis-alexandria',
            'condition' => ['any' => [['fact' => 'e4.print_venice'], ['fact' => 'e4.print_arabic'], ['fact' => 'e4.print_reprint']]],
            'beats' => [
                'A merchant has brought a printed atlas from Antwerp: fifty-three maps of the world, drawn by a geographer who gathered them from sailors and scholars.',
                'The teachers lay it beside the school’s old map of the known world. The coast of Africa is new, the Americas appear on the last sheets, and the Nile is drawn with its sources unknown.',
                'The atlas is expensive. A printed globe is for sale beside it, in a wooden stand.',
            ],
            'note' => 'Documented history: Abraham Ortelius published the Theatrum Orbis Terrarum in Antwerp in 1570, often called the first modern atlas, and printed maps and globes became common instruments of learning in the following centuries. The merchant and the school’s purchase are fiction. This scene appears only in threads that printed, ordered or corrected books earlier in Era IV.',
            'deeper' => [
                'Printed maps let every school in the world look at the same picture of the world at the same time, and argue with it.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Abraham Ortelius', 'u' => 'https://en.wikipedia.org/wiki/Abraham_Ortelius'],
                ['t' => 'Wikipedia: Theatrum Orbis Terrarum', 'u' => 'https://en.wikipedia.org/wiki/Theatrum_Orbis_Terrarum'],
            ],
            'choices' => [
                [
                    'id' => 'e4-atlas.buy', 'label' => 'Buy the atlas and the printed globe for the hall',
                    'hint' => 'A printed world, opened where every student can reach it.',
                    'tag' => 'Knowledge', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The atlas and the globe stand at the end of the hall. Students turn the globe to find the harbour on it, and the old map is moved to a shelf above the door.',
                    'echo' => 'The atlas and a printed globe are bought.',
                    'effects' => [
                        'facts' => ['e4.atlas_bought' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'technology' => 1],
                    ],
                ],
                [
                    'id' => 'e4-atlas.teach', 'label' => 'Make map-reading part of every student’s course',
                    'hint' => 'Every student learns to draw a coast from soundings and bearings.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Every class spends a term on maps: scale, direction, soundings and the shape of a coast. The teachers find that the new course also makes their star tables easier to use.',
                    'echo' => 'Map-reading becomes part of every course.',
                    'effects' => [
                        'facts' => ['e4.atlas_taught' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e4-atlas.copy', 'label' => 'Copy the maps that matter for the harbour and sell the copies',
                    'hint' => 'The east coast, the Gulf and the sea road, on paper that folds.',
                    'tag' => 'Trade', 'image' => 'press-1511',
                    'outcome' => 'A compositor re-cuts four maps as folded sheets for captains and merchants. They sell at the harbour in a week, and the school keeps the profit.',
                    'echo' => 'Harbour maps are copied and sold.',
                    'effects' => [
                        'facts' => ['e4.atlas_copied' => true],
                        'vars' => ['trade' => 2, 'science' => 2, 'exchange' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-north', 'eraId' => 'era-4', 'kind' => 'turning',
            'year' => '1610 AD', 'yearShort' => '1610 AD',
            'title' => 'The Merchants of the North',
            'place' => 'Alexandria, the customs house', 'realm' => 'Ottoman Egypt',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'beats' => [
                'Ships from England and the Low Countries lie in the harbour with cloth, tin and herring, and they want coffee, pepper and flax in return.',
                'They carry printed books, a telescope in a leather case and a list of terms. They call the terms a treaty, and ask for a consul of their own to judge their people and settle their taxes.',
                'Coffee now arrives at the customs house in sacks with northern seals on them. The governor’s clerk asks the school to read the northern terms.',
            ],
            'note' => 'Documented history: English and Dutch merchants traded with Egypt in the seventeenth century, coffee from Yemen became a major article of Egypt’s trade, and European states obtained trade terms (capitulations) and consuls in Ottoman ports. The scroll and the school’s request are fiction.',
            'deeper' => [
                'A consul’s bench is a small piece of another state’s law inside the city. Once a port grants one, every later treaty builds on it.',
                'The lead opened here (“northern-consul”) is answered by “The Coffee House by the Customs House”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Levant Company', 'u' => 'https://en.wikipedia.org/wiki/Levant_Company'],
                ['t' => 'Mehmet Bulut: The Dutch Merchants and their Activities between the Atlantic and Levant during the Mercantilist Ages', 'u' => 'https://www.levantineheritage.com/pdf/bulut.pdf'],
                ['t' => 'Wikipedia: Capitulation (treaty)', 'u' => 'https://en.wikipedia.org/wiki/Capitulation_(treaty)'],
                ['t' => 'Wikipedia: Coffeehouse', 'u' => 'https://en.wikipedia.org/wiki/Coffeehouse'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'northern-consul',
                'question' => 'The northern merchants wrote their terms on a scroll with a seal of tin. A copy went to the customs house, and one line about the coffee tax is underlined. What does it say?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e4-north.consul', 'label' => 'Grant them a consul’s bench and a fixed customs rate',
                    'hint' => 'Their own judge, and a tax of one in twenty.',
                    'tag' => 'Trade', 'image' => 'lorrain-seaport-1648',
                    'outcome' => 'A bench is set up in a warehouse by the harbour, with a consul who judges his own people. The customs rate is written on a board, and the northern ships come every season.',
                    'echo' => 'The northern merchants get a consul and a fixed rate.',
                    'effects' => [
                        'facts' => ['e4.consul_granted' => true],
                        'vars' => ['trade' => 4, 'exchange' => 3, 'stability' => -1],
                        'world' => [['id' => 'northern-factory', 'name' => 'The northern merchants', 'state' => 'a consul’s bench by the harbour']],
                    ],
                ],
                [
                    'id' => 'e4-north.customs', 'label' => 'Let them trade through the customs house, with no consul',
                    'hint' => 'Every crate weighed, every tax paid, every case heard by the city’s own judge.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The northern ships unload at the customs house like every other ship. Their clerk grumbles at the weighing, and the governor’s office keeps the tax at its old rate.',
                    'echo' => 'The northern merchants trade through the customs house.',
                    'effects' => [
                        'facts' => ['e4.customs_only' => true],
                        'vars' => ['trade' => 2, 'stability' => 2, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e4-north.charts', 'label' => 'Offer them a share of the school’s charts for their printed sea books',
                    'hint' => 'The sea road for their maps, their maps for the school’s shelves.',
                    'tag' => 'Exchange', 'image' => 'piri-reis-alexandria',
                    'when' => ['any' => [['fact' => 'e4.charts_copied'], ['fact' => 'e4.charts_taught'], ['fact' => 'e4.sea_kept']]],
                    'outcome' => 'The captain of the northern fleet trades a sea book and a set of printed maps for copies of the school’s sea road charts. Both sides sign the exchange in the customs house.',
                    'echo' => 'The school trades charts for printed sea books.',
                    'effects' => [
                        'facts' => ['e4.charts_traded' => true],
                        'vars' => ['science' => 3, 'exchange' => 3, 'trade' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-coffee', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1625 AD', 'yearShort' => '1625 AD',
            'title' => 'The Coffee House by the Customs House',
            'place' => 'Alexandria, the quarter by the customs house', 'realm' => 'Ottoman Egypt',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'condition' => ['lead' => 'northern-consul'],
            'beats' => [
                'The scroll’s underlined line says the coffee tax is fixed for seven years and is paid at the quay, not at the customs house.',
                'Two streets away, a coffee house has opened in the quarter. Merchants, clerks and students sit on benches with small cups and talk about prices, ships and the stars.',
                'The governor’s clerk asks the school what a coffee house is: a market, a school, or a trouble to the quarter.',
            ],
            'note' => 'Documented history: coffee houses spread through Ottoman cities, including Cairo, in the sixteenth and seventeenth centuries and became places where merchants and scholars met; coffee from Yemen was a major article of Egypt’s trade. The underlined clause and this coffee house are fiction. This scene answers the lead “northern-consul”.',
            'deeper' => [
                'A coffee house is a room where news, prices and ideas are traded like goods. The school decides whether to sit in it.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Coffeehouse', 'u' => 'https://en.wikipedia.org/wiki/Coffeehouse'],
                ['t' => 'Wikipedia: Levant Company', 'u' => 'https://en.wikipedia.org/wiki/Levant_Company'],
                ['t' => 'Mehmet Bulut: The Dutch Merchants and their Activities between the Atlantic and Levant during the Mercantilist Ages', 'u' => 'https://www.levantineheritage.com/pdf/bulut.pdf'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'northern-consul', 'outcome' => 'The scroll’s one underlined line read: the coffee tax is fixed for seven years and is paid at the quay. The school took the scroll to the customs house and the tax was written into the port’s book.']]]],
            'choices' => [
                [
                    'id' => 'e4-coffee.open', 'label' => 'Open a school table in the coffee house every afternoon',
                    'hint' => 'A teacher, a board and two free cups for students who ask good questions.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'A table by the window becomes the school’s corner. Students bring questions from the lecture hall, merchants bring prices and shipping news, and the talk goes on until the lamps are lit.',
                    'echo' => 'The school keeps a table at the coffee house.',
                    'effects' => [
                        'facts' => ['e4.coffee_school' => true],
                        'vars' => ['exchange' => 3, 'science' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'northern-consul', 'outcome' => 'You read the scroll’s underlined line (the coffee tax is fixed for seven years, paid at the quay) and kept a school table at the coffee house. Students, clerks and merchants talk there every afternoon.']]],
                    ],
                ],
                [
                    'id' => 'e4-coffee.tax', 'label' => 'Help the customs clerk write a fair coffee tax table',
                    'hint' => 'A rate for the northern sacks, and a small tax on the cups sold.',
                    'tag' => 'Order', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The clerk copies the school’s table into the port book. The northern merchants pay at the quay, the coffee house pays a small tax on its cups, and the quartier’s shopkeepers stop complaining.',
                    'echo' => 'The school writes the coffee tax table.',
                    'effects' => [
                        'facts' => ['e4.coffee_tax' => true],
                        'vars' => ['trade' => 3, 'institution' => 2, 'stability' => 1],
                        'leads' => ['resolve' => [['id' => 'northern-consul', 'outcome' => 'You read the scroll’s underlined line and wrote a fair coffee tax table with the customs clerk. The northern sacks pay at the quay, and the coffee house pays a small tax on each cup.']]],
                    ],
                ],
                [
                    'id' => 'e4-coffee.closed', 'label' => 'Advise the governor to close the coffee houses and keep to the old order',
                    'hint' => 'No coffee house, no talk, no trouble.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The coffee houses are shut for a season. The merchants drink at home, the talk moves to the mosque courtyard where it is harder to hear, and the tax is never collected as it should be.',
                    'echo' => 'The coffee houses are closed.',
                    'effects' => [
                        'facts' => ['e4.coffee_closed' => true],
                        'vars' => ['stability' => 2, 'trade' => -1, 'exchange' => -2],
                        'leads' => ['resolve' => [['id' => 'northern-consul', 'outcome' => 'You read the scroll’s underlined line and advised the governor to close the coffee houses. They shut for a season; the talk moved to the mosque courtyard and the tax was never collected properly.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-type', 'eraId' => 'era-4', 'kind' => 'turning',
            'year' => '1727 AD', 'yearShort' => '1727 AD',
            'title' => 'The Press in the Capital',
            'place' => 'Alexandria and Constantinople', 'realm' => 'Ottoman Egypt',
            'mood' => 'node', 'plate' => 'press-1511',
            'beats' => [
                'In the capital, a scholar has set up a press with letters that join and flow, the letters of the Arabic script. He has printed a book and a map of the sea.',
                'He asks the school for manuscript copies of works worth printing, and for readers who can check the proofs. He says printed books will be cheaper in Cairo and in the provinces.',
                'Some master copyists in the city say a press puts them out of work. The governor says the sultan’s court in Istanbul is watching to see whether the press is useful.',
            ],
            'note' => 'Documented history: Ibrahim Muteferrika set up the first press in the Ottoman Empire to print with Arabic-script type for a Muslim readership, in Constantinople (Istanbul) in 1727. It printed its first books in 1729 and later maps and works of geography, history and science. Some calligraphers and copyists objected. The school’s manuscripts and proofs are fiction.',
            'deeper' => [
                'Arabic-script printing took nearly three centuries from Gutenberg to reach Istanbul. Once a press prints in the city’s own script, the cost of a school book falls again.',
                'The lead opened here (“press-type”) is answered by “The Printed Plates”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Ibrahim Muteferrika', 'u' => 'https://en.wikipedia.org/wiki/Ibrahim_Muteferrika'],
                ['t' => 'Wikipedia: Printing press', 'u' => 'https://en.wikipedia.org/wiki/Printing_press'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'press-type',
                'question' => 'The first catalogue of the press in the capital lists seventeen books it hopes to print. One title is an engine book from Alexandria. Who has the manuscript?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e4-type.send', 'label' => 'Send the school’s manuscripts to the press, and proofreaders with them',
                    'hint' => 'The star tables, the grammar and the book of engines, with two teachers to check every page.',
                    'tag' => 'Knowledge', 'image' => 'euclid-ratdolt-1482',
                    'outcome' => 'A chest of manuscripts goes to the capital with two proofreaders. The press adds the school’s books to its list, and the school’s name appears on the foot of the first printed page.',
                    'echo' => 'The manuscripts go to the press in the capital.',
                    'effects' => [
                        'facts' => ['e4.type_sent' => true],
                        'vars' => ['science' => 3, 'exchange' => 3, 'technology' => 2],
                    ],
                ],
                [
                    'id' => 'e4-type.bought', 'label' => 'Buy the printed books and teach from them',
                    'hint' => 'Let the press print; the school will be its best customer.',
                    'tag' => 'Order', 'image' => 'press-1511',
                    'outcome' => 'The first printed books from the capital come to the school in a bundle. Students read from copies that all agree, and a written copy is bought only when the press has stopped printing.',
                    'echo' => 'The school buys the printed books.',
                    'effects' => [
                        'facts' => ['e4.type_bought' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'technology' => 1],
                    ],
                ],
                [
                    'id' => 'e4-type.own', 'label' => 'Set up a small press of the school’s own',
                    'hint' => 'The model from earlier in the school’s story, copied in wood and brass.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'when' => ['any' => [['fact' => 'e4.print_arabic'], ['fact' => 'e4.print_venice'], ['fact' => 'e4.print_reprint']]],
                    'outcome' => 'A carpenter copies the press and a type-founder cuts the letters. In a year the school prints its own grammar and its own list of books, in its own rooms.',
                    'echo' => 'The school sets up its own press.',
                    'effects' => [
                        'facts' => ['e4.type_own' => true],
                        'vars' => ['technology' => 4, 'trade' => 2, 'institution' => 1],
                        'world' => [['id' => 'school-press', 'name' => 'The school press', 'state' => 'prints the school’s own grammar and catalogue']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-figures', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1740 AD', 'yearShort' => '1740 AD',
            'title' => 'The Printed Plates',
            'place' => 'Alexandria, the school library', 'realm' => 'Ottoman Egypt',
            'mood' => 'node', 'plate' => 'diagram-hero-aeolipile',
            'condition' => ['lead' => 'press-type'],
            'beats' => [
                'A parcel from the capital arrives: a printed book of machines, with fold-out plates of levers, screws, water wheels and a small steam boiler.',
                'The manuscript came from a merchant in the capital who had bought it from an Alexandrian family. The catalogue title was the book of engines, printed at last.',
                'The printed plates are not all correct. One lever is drawn the wrong way round, and a pump is missing a valve.',
            ],
            'note' => 'Documented history: the Istanbul press of Ibrahim Muteferrika printed works of geography, history and science, including Katip Çelebi’s world atlas Cihannüma in 1732. The parcel and the plates are fiction. This scene answers the lead “press-type”.',
            'deeper' => [
                'A printed drawing that is wrong can be copied wrong a thousand times. Correcting a plate is now a job for the school.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Ibrahim Muteferrika', 'u' => 'https://en.wikipedia.org/wiki/Ibrahim_Muteferrika'],
                ['t' => 'Wikipedia: Printing press', 'u' => 'https://en.wikipedia.org/wiki/Printing_press'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'press-type', 'outcome' => 'The engine book was printed at the press in the capital from a manuscript bought from an Alexandrian family. The school had the printed plates in its hands.']]]],
            'choices' => [
                [
                    'id' => 'e4-figures.correct', 'label' => 'Check the plates against the school’s own drawings and send corrections',
                    'hint' => 'Every lever, screw and pump, compared line by line.',
                    'tag' => 'Science', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The teachers mark the wrong lever and the missing valve, and send a corrected sheet back to the press. The next printing carries the school’s corrections on a slip pasted in the book.',
                    'echo' => 'The printed plates are corrected.',
                    'effects' => [
                        'facts' => ['e4.plates_corrected' => true],
                        'vars' => ['science' => 3, 'technology' => 1, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'press-type', 'outcome' => 'The printed engine plates came from the press in the capital. You checked them against the school’s drawings, marked one wrong lever and one missing valve, and sent corrections back.']]],
                    ],
                ],
                [
                    'id' => 'e4-figures.subscribe', 'label' => 'Subscribe to every book the press prints',
                    'hint' => 'One copy of each title, sent to Alexandria as soon as it is bound.',
                    'tag' => 'Exchange', 'image' => 'press-1511',
                    'outcome' => 'A standing order goes to the press: one copy of every title, sent by the next caravan or ship. Boxes from the capital begin to arrive twice a year.',
                    'echo' => 'The school subscribes to every printed title.',
                    'effects' => [
                        'facts' => ['e4.press_subscribed' => true],
                        'vars' => ['exchange' => 2, 'science' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'press-type', 'outcome' => 'The printed engine book arrived from the capital. You placed a standing order for one copy of every title the press prints, sent to Alexandria twice a year.']]],
                    ],
                ],
                [
                    'id' => 'e4-figures.catalogue', 'label' => 'Print a catalogue of the school’s books for other libraries',
                    'hint' => 'What the school owns, in print, so other schools can ask for copies.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The catalogue is set in print and sent to schools and libraries from Cairo to Damascus. Requests for copies come back, and the school’s collection is known beyond its own walls.',
                    'echo' => 'A printed catalogue goes out to other libraries.',
                    'effects' => [
                        'facts' => ['e4.catalogue_printed' => true],
                        'vars' => ['institution' => 2, 'exchange' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'press-type', 'outcome' => 'The printed engine book arrived from the capital. You set a catalogue of the school’s books in print and sent it to libraries from Cairo to Damascus.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-institute', 'eraId' => 'era-4', 'kind' => 'turning',
            'year' => '1798 AD', 'yearShort' => '1798 AD',
            'title' => 'The Commission of Scholars',
            'place' => 'Cairo and Alexandria', 'realm' => 'Egypt under French occupation',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'beats' => [
                'An army from France has landed in Egypt and taken Cairo. It did not come alone: a commission of scholars came with it, with printing presses, paper, instruments and an Arabic typefont.',
                'The commission has set up an institute in Cairo. Its members are measuring the Nile, drawing the monuments and printing a news sheet in Arabic for the city.',
                'They ask for the school’s books, its star tables and its teachers. The governor’s officials have gone; the army pays for paper, and the army will not stay for ever.',
            ],
            'note' => 'Documented history: Napoleon’s expedition to Egypt (1798 to 1801) brought a commission of scholars who founded the Institut d’Égypte in Cairo, surveyed the country and printed with Arabic type; the Rosetta Stone was found at Rashid in 1799. This scene shows the occupation through presses, paper and instruments only. The commission’s request to this school is fiction.',
            'deeper' => [
                'Armies bring presses and surveys as well as soldiers. What a city learns during an occupation can outlast the flag.',
                'The lead opened here (“rosetta-copy”) is answered by one of three scenes, depending on your answer: “The Institute on the Nile”, “The Cellar in the Delta” or “The Arabic News Sheet”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: French campaign in Egypt', 'u' => 'https://en.wikipedia.org/wiki/French_campaign_in_Egypt'],
                ['t' => 'Wikipedia: Institut d’Égypte', 'u' => 'https://en.wikipedia.org/wiki/Institut_d%27%C3%89gypte'],
                ['t' => 'Wikipedia: Rosetta Stone', 'u' => 'https://en.wikipedia.org/wiki/Rosetta_Stone'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'rosetta-copy',
                'question' => 'A soldier found a stone slab at Rashid with three scripts cut into it. The French scholars made copies and sent them west. Who kept a copy here?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e4-institute.join', 'label' => 'Work with the commission and open the school’s books to its scholars',
                    'hint' => 'A key to the shelves, a place at the survey table, and the army’s paper.',
                    'tag' => 'Science', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Three teachers are given places at the institute’s tables. The school’s books are opened to the French scholars, and a list of what they borrow is kept on a hook by the door.',
                    'echo' => 'The school works with the commission.',
                    'effects' => [
                        'facts' => ['e4.institut_joined' => true],
                        'vars' => ['science' => 4, 'exchange' => 3, 'institution' => 1, 'stability' => -1],
                        'world' => [['id' => 'institute-cairo', 'name' => 'The institute of scholars', 'state' => 'works with the school on the survey']],
                    ],
                ],
                [
                    'id' => 'e4-institute.hide', 'label' => 'Carry the rare books and instruments out of Cairo and hide them',
                    'hint' => 'A cellar in the Delta, dry straw, and a guard who is deaf to questions.',
                    'tag' => 'Safety', 'image' => 'diagram-stone-door',
                    'outcome' => 'The rarest books and instruments leave Cairo by night on a farm cart. The shelves in the city show copies and exercise sheets, and the school waits for the army to go.',
                    'echo' => 'The rare books are hidden in the Delta.',
                    'effects' => [
                        'facts' => ['e4.institut_hidden' => true],
                        'vars' => ['science' => 1, 'stability' => 2, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e4-institute.press', 'label' => 'Use the commission’s Arabic press to print a news sheet for the city',
                    'hint' => 'Two sheets a week: prices, shipping, orders and what the scholars found.',
                    'tag' => 'Exchange', 'image' => 'press-1511',
                    'outcome' => 'The school’s teachers write and a French compositor sets the type. The sheet is read aloud in coffee houses, and the city finds out what the commission is doing.',
                    'echo' => 'An Arabic news sheet is printed for the city.',
                    'effects' => [
                        'facts' => ['e4.institut_press' => true],
                        'vars' => ['exchange' => 4, 'institution' => 2, 'science' => 1],
                        'world' => [['id' => 'arabic-press', 'name' => 'The Arabic press', 'state' => 'prints a news sheet for the city']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-scholars', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1800 AD', 'yearShort' => '1800 AD',
            'title' => 'The Institute on the Nile',
            'place' => 'Cairo, the institute', 'realm' => 'Egypt under French occupation',
            'mood' => 'node', 'plate' => 'piri-reis-alexandria',
            'condition' => ['fact' => 'e4.institut_joined'],
            'beats' => [
                'The institute’s tables are covered with maps of the Nile, measured drawings of the pyramids and sheets of stone inscriptions.',
                'A French scholar shows the school’s teachers a rubbing of the stone found at Rashid: the same text in three scripts, one of them Greek.',
                'There is work enough for everyone: a dictionary of technical words, a survey of the river, and hand-copies of everything before the army leaves.',
            ],
            'note' => 'Documented history: members of the Institut d’Égypte surveyed the Nile and antiquities, and the Rosetta Stone (found in 1799) carried a decree in three scripts, including Greek, which was later used to read Egyptian writing. The teachers and the rubbing are fiction. This scene appears only in threads that worked with the commission.',
            'deeper' => [
                'A rubbing in three scripts is a key with no lock yet. Copies kept in Egypt are part of how the city later reads its own monuments.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Institut d’Égypte', 'u' => 'https://en.wikipedia.org/wiki/Institut_d%27%C3%89gypte'],
                ['t' => 'Wikipedia: Rosetta Stone', 'u' => 'https://en.wikipedia.org/wiki/Rosetta_Stone'],
                ['t' => 'Wikipedia: French campaign in Egypt', 'u' => 'https://en.wikipedia.org/wiki/French_campaign_in_Egypt'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You worked with the French commission. Its scholars copied the stone at Rashid, and the school kept a rubbing of the three scripts in its own chest.']]]],
            'choices' => [
                [
                    'id' => 'e4-scholars.dictionary', 'label' => 'Help make a French–Arabic dictionary of technical terms',
                    'hint' => 'A word for every instrument, every machine and every star.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The school’s teachers supply the Arabic terms for instruments and methods, and take the French terms home. The dictionary is copied before the army leaves, and both languages gain words.',
                    'echo' => 'A French–Arabic dictionary of technical terms is made.',
                    'effects' => [
                        'facts' => ['e4.dictionary_made' => true],
                        'vars' => ['science' => 3, 'exchange' => 3],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You worked with the commission and helped make a French–Arabic dictionary of technical terms. You kept a rubbing of the stone at Rashid among your papers.']]],
                    ],
                ],
                [
                    'id' => 'e4-scholars.survey', 'label' => 'Join the survey of the Nile and keep a copy of every sheet',
                    'hint' => 'Two teachers at the river with rods and levels, a copy of each map sent home.',
                    'tag' => 'Science', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'Two teachers spend a season on the river with the surveyors. Every sheet is copied twice, and one set goes back to the school chest.',
                    'echo' => 'The school joins the survey of the Nile.',
                    'effects' => [
                        'facts' => ['e4.nile_surveyed' => true],
                        'vars' => ['science' => 3, 'technology' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You joined the French survey of the Nile and kept a copy of every sheet. A rubbing of the stone at Rashid was copied at the institute table and brought home.']]],
                    ],
                ],
                [
                    'id' => 'e4-scholars.stay', 'label' => 'Send one teacher only, and keep the school out of the commission',
                    'hint' => 'Enough to learn the method, not enough to be part of the occupation.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'One teacher goes to the institute twice a week and writes careful notes. The school stays at its own benches, and the rubbing is copied by that teacher alone.',
                    'echo' => 'One teacher goes to the institute.',
                    'effects' => [
                        'facts' => ['e4.institute_small' => true],
                        'vars' => ['stability' => 1, 'science' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You sent one teacher to the institute and kept the school at its own benches. That teacher copied the stone’s three scripts into a notebook and brought it back.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-cellar', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1800 AD', 'yearShort' => '1800 AD',
            'title' => 'The Cellar in the Delta',
            'place' => 'A farm in the Nile Delta', 'realm' => 'Egypt under French occupation',
            'mood' => 'node', 'plate' => 'diagram-stone-door',
            'condition' => ['fact' => 'e4.institut_hidden'],
            'beats' => [
                'The crates are stacked on straw in a dry cellar under a farmhouse. The farmer’s family brings bread and says nothing to anyone.',
                'A clerk who translates for the French sends word to the school: the commission has made copies of a stone found at Rashid, with three scripts on it. He can bring one.',
                'The school must decide whether to take the copy, keep the cellar shut, or trade one of its hidden books for the commission’s drawings.',
            ],
            'note' => 'Fiction on a documented setting: French scholars copied and sent west the inscriptions of the Rosetta Stone, found at Rashid in 1799, while Egyptian households and officials had to decide how to treat the new authorities. The cellar, the farmer and the clerk are invented. This scene appears only in threads that hid the books.',
            'deeper' => [
                'Hiding a collection keeps it safe and keeps it unread. A copy of the stone in the same cellar is a chance to make it useful again.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Rosetta Stone', 'u' => 'https://en.wikipedia.org/wiki/Rosetta_Stone'],
                ['t' => 'Wikipedia: French campaign in Egypt', 'u' => 'https://en.wikipedia.org/wiki/French_campaign_in_Egypt'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You hid the school’s books in a Delta cellar. A copy of the stone at Rashid was brought to the cellar, and the school kept it with the crates.']]]],
            'choices' => [
                [
                    'id' => 'e4-cellar.copy', 'label' => 'Take the copy and copy its three scripts by hand in the cellar',
                    'hint' => 'Lamp light, two scribes, and a careful hand for every sign.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'Two scribes work in the cellar by lamplight. The Greek is copied line by line, and the two older scripts are drawn sign by sign, with a note of where each sign falls.',
                    'echo' => 'The stone’s three scripts are copied in the cellar.',
                    'effects' => [
                        'facts' => ['e4.stone_copied' => true],
                        'vars' => ['science' => 2, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You took the clerk’s copy into the Delta cellar and had its three scripts copied by hand: the Greek line by line, the older signs one by one.']]],
                    ],
                ],
                [
                    'id' => 'e4-cellar.wait', 'label' => 'Keep the cellar shut until the army leaves, and write down what happens',
                    'hint' => 'A sealed door, a daily diary, and no risk.',
                    'tag' => 'Safety', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The cellar door stays shut. The diary records each day of the occupation, the food brought, the weather and the news from Cairo. The books are safe, and the school learns nothing new.',
                    'echo' => 'The cellar stays shut.',
                    'effects' => [
                        'facts' => ['e4.cellar_shut' => true],
                        'vars' => ['stability' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You kept the Delta cellar shut until the army left and wrote a diary of the occupation. The copy of the stone stayed in Cairo, unread by the school.']]],
                    ],
                ],
                [
                    'id' => 'e4-cellar.share', 'label' => 'Trade one hidden book for the commission’s drawings of the monuments',
                    'hint' => 'Give them a book they want; take copies of every plate they have drawn.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'One crate is opened and a book is handed over. In return the school receives copies of the commission’s plates, including the stone’s three scripts, and adds them to the hidden chest.',
                    'echo' => 'A hidden book is traded for the commission’s drawings.',
                    'effects' => [
                        'facts' => ['e4.cellar_shared' => true],
                        'vars' => ['exchange' => 2, 'science' => 2, 'stability' => -1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You traded one hidden book to the commission for copies of its drawings. Among them was a copy of the stone at Rashid, with its three scripts, added to the Delta cellar.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-gazette', 'eraId' => 'era-4', 'kind' => 'discovery',
            'year' => '1800 AD', 'yearShort' => '1800 AD',
            'title' => 'The Arabic News Sheet',
            'place' => 'Cairo, the printing room', 'realm' => 'Egypt under French occupation',
            'mood' => 'node', 'plate' => 'press-1511',
            'condition' => ['fact' => 'e4.institut_press'],
            'beats' => [
                'The little press in Cairo prints two sheets a week in Arabic: prices of grain, sailing dates, orders of the commission, and short pieces written by the school’s teachers.',
                'Someone has brought to the printing room a rubbing of the stone at Rashid, with its three scripts, and asks whether it should be printed.',
                'The army is talking about leaving. The press, the type and the paper are here, and whoever stays will decide what they print.',
            ],
            'note' => 'Documented history: the French commission in Egypt brought a printing press with Arabic type and printed Arabic-language proclamations, and its scholars copied the inscriptions of the Rosetta Stone, found at Rashid in 1799. The school’s teachers and this printing room are fiction. This scene appears only in threads that chose to print the news sheet.',
            'deeper' => [
                'A press that prints news can print anything else too: a grammar, a stone’s inscription, a list of school books. The habit of printing is what stays.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: French campaign in Egypt', 'u' => 'https://en.wikipedia.org/wiki/French_campaign_in_Egypt'],
                ['t' => 'Wikipedia: Rosetta Stone', 'u' => 'https://en.wikipedia.org/wiki/Rosetta_Stone'],
                ['t' => 'Wikipedia: Printing press', 'u' => 'https://en.wikipedia.org/wiki/Printing_press'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You printed the news sheet on the commission’s Arabic press. A rubbing of the stone at Rashid came to the printing room, and the school kept a copy of its three scripts.']]]],
            'choices' => [
                [
                    'id' => 'e4-gazette.continue', 'label' => 'Keep the news sheet going after the army leaves',
                    'hint' => 'Prices, shipping and school news, in Arabic, twice a week.',
                    'tag' => 'Institution', 'image' => 'press-1511',
                    'outcome' => 'The press is bought from the commission before it sails. The sheet keeps coming out twice a week under the city’s own hand, with shipping news on the first page.',
                    'echo' => 'The news sheet keeps going after the army leaves.',
                    'effects' => [
                        'facts' => ['e4.gazette_kept' => true],
                        'vars' => ['exchange' => 3, 'institution' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You kept the Arabic news sheet going after the army left. A rubbing of the stone at Rashid was printed in it, and the school kept a copy of its three scripts.']]],
                    ],
                ],
                [
                    'id' => 'e4-gazette.stone', 'label' => 'Print the stone’s three scripts and the school’s grammar on the press',
                    'hint' => 'One broadsheet for the stone, one school book for the students.',
                    'tag' => 'Science', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The stone’s three scripts are printed on one broadsheet with a short note on what they are. The grammar follows, and both sell at the printing room door.',
                    'echo' => 'The stone and the grammar are printed.',
                    'effects' => [
                        'facts' => ['e4.stone_printed' => true],
                        'vars' => ['science' => 2, 'exchange' => 2, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You printed the three scripts of the stone at Rashid on one broadsheet, with the school’s grammar beside it. Both sold at the printing room door.']]],
                    ],
                ],
                [
                    'id' => 'e4-gazette.close', 'label' => 'Print three more issues and close the press when the army goes',
                    'hint' => 'A clean end, and no quarrel with whoever governs next.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'Three more issues appear, with the stone’s scripts printed in the last of them. Then the press is locked and the key handed back, and the city’s news goes back to the coffee houses.',
                    'echo' => 'The press closes when the army goes.',
                    'effects' => [
                        'facts' => ['e4.gazette_shut' => true],
                        'vars' => ['stability' => 2, 'trade' => 1, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'rosetta-copy', 'outcome' => 'You printed three more issues of the news sheet and closed the press when the army left. The stone at Rashid was printed in the last issue, and the school kept a copy.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-bulaq', 'eraId' => 'era-4', 'kind' => 'turning',
            'year' => '1822 AD', 'yearShort' => '1822 AD',
            'title' => 'The Press at Bulaq',
            'place' => 'Cairo and Alexandria', 'realm' => 'Egypt under Muhammad Ali',
            'mood' => 'node', 'plate' => 'e4-bulaq-book',
            'beats' => [
                'The new ruler of Egypt is building a press at Bulaq on the Nile, with new type and a paper mill. He is opening schools for doctors, engineers and army officers, and digging a canal from the Nile to Alexandria.',
                'A letter asks the old school for its books, its star tables and its book of engines. The ruler wants a printed course for every new school and a list of who may enter them.',
                'On the quay a steam engine sits in a crate from England, addressed to the works at Bulaq. The road to Suez is being surveyed beside it.',
            ],
            'note' => 'Documented history: Muhammad Ali, ruler of Egypt from 1805 to 1848, founded the Bulaq press, which opened in 1821 and printed its first book in 1822. He opened new schools and hospitals, built the Mahmudiyya canal to Alexandria (opened in 1820) and brought steam navigation to Egypt. The letter and the crate on the quay are fiction.',
            'deeper' => [
                'A ruler who prints and teaches can make a city a centre of learning again, and can decide who is allowed into it.',
                'Two leads open here and are carried out of Era IV: “steam-road” and “school-charter”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Muhammad Ali of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Muhammad_Ali_of_Egypt'],
                ['t' => 'Wikipedia: Bulaq Press', 'u' => 'https://en.wikipedia.org/wiki/Bulaq_Press'],
                ['t' => 'Bibliotheca Alexandrina: The Bulaq Press', 'u' => 'https://www.bibalex.org/bulaqpress/en/bulaq.htm'],
                ['t' => 'BULAC: Méhémet Ali, fondateur de l’Égypte moderne', 'u' => 'https://bulac.hypotheses.org/30746'],
                ['t' => 'Wikipedia: Suez Canal', 'u' => 'https://en.wikipedia.org/wiki/Suez_Canal'],
            ],
            'effects' => ['leads' => ['open' => [
                ['id' => 'steam-road', 'question' => 'A steam engine sits in a crate on the quay at Alexandria. The ruler wants it for the road to Suez. Who will drive it, and what will it do to the old sea road?'],
                ['id' => 'school-charter', 'question' => 'The new schools in Egypt teach by a printed course and a public examination. One list decides who may enter. Who will write that list?'],
            ]]],
            'choices' => [
                [
                    'id' => 'e4-bulaq.hand', 'label' => 'Hand the school’s books and teachers to the new schools',
                    'hint' => 'One school becomes many: the shelves and the masters go to Bulaq and Cairo.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The school’s books are packed for the new schools and its teachers are given places in them. The old rooms by the sea fall quiet, and the ruler’s schools open with a full shelf.',
                    'echo' => 'The school’s books go to the ruler’s new schools.',
                    'effects' => [
                        'facts' => ['e4.bulaq_handed' => true],
                        'vars' => ['institution' => 3, 'science' => 2, 'trade' => 1],
                        'world' => [['id' => 'school-press', 'name' => 'The ruler’s schools', 'state' => 'take the old school’s books and teachers']],
                    ],
                ],
                [
                    'id' => 'e4-bulaq.branch', 'label' => 'Keep the old school open and add an evening branch for the new students',
                    'hint' => 'The old benches by day, and a second class after the ruler’s schools close.',
                    'tag' => 'Teaching', 'image' => 'library-corven',
                    'outcome' => 'The old school stays in its own rooms and opens an evening branch for students of the new schools. Its teachers work twice, its shelves stay whole, and the two systems learn from each other.',
                    'echo' => 'An evening branch opens for the new students.',
                    'effects' => [
                        'facts' => ['e4.bulaq_branch' => true],
                        'vars' => ['institution' => 2, 'science' => 3, 'exchange' => 2],
                        'world' => [['id' => 'school-press', 'name' => 'The old school', 'state' => 'keeps its rooms and opens an evening branch']],
                    ],
                ],
                [
                    'id' => 'e4-bulaq.printers', 'label' => 'Send the school’s printers to work the new press at Bulaq',
                    'hint' => 'The school’s own compositors beside the ruler’s new type.',
                    'tag' => 'Technology', 'image' => 'press-1511',
                    'when' => ['any' => [['fact' => 'e4.type_own'], ['fact' => 'e4.gazette_kept']]],
                    'outcome' => 'The school’s compositors and a proofreader go to Bulaq. The new press starts on the school’s grammar, and the first printed course comes off it with the old school’s hand in every page.',
                    'echo' => 'The school’s printers work the press at Bulaq.',
                    'effects' => [
                        'facts' => ['e4.bulaq_printers' => true],
                        'vars' => ['technology' => 3, 'trade' => 2, 'institution' => 1],
                        'world' => [['id' => 'school-press', 'name' => 'The press at Bulaq', 'state' => 'worked by printers from the old school']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e4-ledger', 'eraId' => 'era-4', 'kind' => 'chapter-end',
            'year' => '1850 AD', 'yearShort' => '1850 AD',
            'title' => 'The Ledger of Steam and Print',
            'place' => 'Alexandria and Cairo', 'realm' => 'Egypt in the age of steam',
            'mood' => 'ending', 'plate' => 'press-1511',
            'beats' => [
                'Four hundred years have passed since the printer’s letter reached the harbour. The school has set type, printed maps, kept its shelves through two empires and seen steam arrive in a crate.',
                'The world is being measured again: by steam engines, by railways and by steamships that go where the wind takes them. A canal across the isthmus to the Red Sea is being talked of again.',
                'On the desk lies the ledger: the questions answered, and the two the school still cannot close.',
            ],
            'note' => 'Documented history: by 1850 steam engines, railways and steamships were changing trade and travel, telegraph lines were spreading, and a canal from the Mediterranean to the Red Sea was being surveyed before the Suez Canal opened in 1869. This ledger scene is the fiction that closes Era IV.',
            'deeper' => [
                'Era IV ends here. The two questions left open on this card open the first scenes of Era V.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Steam engine', 'u' => 'https://en.wikipedia.org/wiki/Steam_engine'],
                ['t' => 'Wikipedia: Suez Canal', 'u' => 'https://en.wikipedia.org/wiki/Suez_Canal'],
                ['t' => 'Wikipedia: Muhammad Ali of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Muhammad_Ali_of_Egypt'],
            ],
            'card' => [
                'next' => 'Next, you will see: what the steam engine on the quay will do to the old sea road, and who writes the list that decides who may enter the new schools.',
                'lead' => 'steam-road',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [
        [
            /* Entering Era IV: what the Era III choices left behind is read here. */
            'id' => 'e4-enter-engines', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e3.engines_bought'], ['fact' => 'e3.engines_copied'], ['fact' => 'e3.light_tube']]]]],
            'then' => ['vars' => ['technology' => 2], 'note' => 'Era III ended with a book of engines or a sighting tube in the school’s hands, so Era IV opens with a habit of building from drawings.'],
        ],
        [
            'id' => 'e4-enter-hospital', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e3.hospital_kept'], ['fact' => 'e3.ward_open'], ['fact' => 'e3.ward_teaching']]]]],
            'then' => ['vars' => ['science' => 1], 'note' => 'Era III left the school with a hospital tradition, so its teaching starts Era IV close to the sick.'],
        ],
        [
            'id' => 'e4-end-print', 'stage' => 'era-end',
            'when' => ['all' => [
                ['any' => [['fact' => 'e4.print_venice'], ['fact' => 'e4.print_arabic'], ['fact' => 'e4.print_reprint'], ['fact' => 'e4.type_own']]],
                ['any' => [['fact' => 'e4.bulaq_handed'], ['fact' => 'e4.bulaq_branch'], ['fact' => 'e4.bulaq_printers']]],
            ]],
            'then' => ['vars' => ['technology' => 3], 'note' => 'Printing and the new schools met in the same century, so Era IV ends with printed learning in the ruler’s classrooms.'],
        ],
    ],
];
