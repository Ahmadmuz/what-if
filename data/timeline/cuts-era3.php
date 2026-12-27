<?php
/**
 * WHAT IF? — short play text for Era III (The Medieval World).
 *
 * Same schema as data/timeline/cuts.php. The original full beats stay in
 * archive_beats; notes, deeper notes and sources are untouched. Choice keys
 * are the real timeline choice ids. Omitted 'result' means the UI uses the
 * existing echo, which is already 18 words or fewer.
 */
declare(strict_types=1);

return [
    'scenes' => [
        'e3-vault' => [
            'caption' => 'Torn Greek papyrus from Oxyrhynchus',
            'beats' => [
                ['t' => 'The new library in Cairo has a room with walls and no door.'],
                ['t' => 'The keeper says it has never been opened; wooden chests show through a gap.'],
                ['t' => 'He holds the key to a bricked side passage and asks what to do.'],
            ],
            'choices' => [
                'e3-vault.open' => ['label' => 'Open the room and catalogue every chest'],
                'e3-vault.seal' => ['label' => 'Keep it shut; write a keeper’s rule'],
                'e3-vault.share' => ['label' => 'Open it for the teachers of al-Azhar'],
            ],
        ],
        'e3-engines' => [
            'caption' => 'Elephant Clock from al-Jazari manuscript',
            'beats' => [
                ['t' => 'Three library lists name a book of machines by an Alexandrian teacher; no library owns it.'],
                ['t' => 'A Cairo bookseller says a family has a copy brought from Damascus.'],
                ['t' => 'The book shows a machine driven by steam; the family wants a buyer this month.'],
            ],
            'choices' => [
                'e3-engines.buy' => ['label' => 'Buy the book for the school'],
                'e3-engines.copy' => ['label' => 'Copy it; leave the original with the family'],
                'e3-engines.pass' => ['label' => 'Let the seller take it to the palace'],
            ],
        ],
        'e3-knowledge' => [
            'caption' => 'Euclid’s Elements printed by Ratdolt',
            'beats' => [
                ['t' => 'Cairo’s new House of Knowledge pays scholars to study there.'],
                ['t' => 'A local scholar claims light enters the eye from the object, not rays leaving it.'],
                ['t' => 'The House asks the school to test it, or Cairo will laugh the book down.'],
            ],
            'choices' => [
                'e3-knowledge.open' => ['label' => 'Hold the test in the open, before judges'],
                'e3-knowledge.book' => ['label' => 'Put the test in a short book'],
                'e3-knowledge.vault' => ['label' => 'Read the vault’s older books first'],
            ],
        ],
        'e3-light' => [
            'caption' => 'Euclid’s Elements printed by Ratdolt',
            'beats' => [
                ['t' => 'A shutter is closed, a round hole cut in one board, and a candle set outside.'],
                ['t' => 'Inside, the flame appears upside down on the wall; two candles show two flames.'],
                ['t' => 'Anyone in the room can see it, so what should the school do?'],
            ],
            'choices' => [
                'e3-light.shown' => ['label' => 'Repeat the test before the whole school'],
                'e3-light.written' => ['label' => 'Write the steps as a short handbook'],
                'e3-light.tube' => ['label' => 'Add a sighting tube to the test'],
            ],
        ],
        'e3-star' => [
            'caption' => 'Phases of the Moon, al-Biruni',
            'beats' => [
                ['t' => 'The sighting tube points at the night sky, and a teacher finds a star out of place.'],
                ['t' => 'The House of Knowledge keeps an old star table, written more than fifty years ago.'],
                ['t' => 'A new table needs years of clear nights, students, paper and a roof.'],
            ],
            'choices' => [
                'e3-star.roof' => ['label' => 'Build a small observatory on the roof'],
                'e3-star.shared' => ['label' => 'Send corrected numbers to the House of Knowledge'],
                'e3-star.taught' => ['label' => 'Make star checks a task for every class'],
            ],
        ],
        'e3-merchants' => [
            'caption' => 'Claude Lorrain’s imagined ancient harbour',
            'beats' => [
                ['t' => 'Ships from Pisa, Genoa and Venice wait for grain, flax and pepper.'],
                ['t' => 'Their captains ask for a walled quarter with a warehouse and a church.'],
                ['t' => 'News says a western army took Jerusalem this summer; the city wants trade but fears its flag.'],
            ],
            'choices' => [
                'e3-merchants.quarter' => ['label' => 'Grant them a walled quarter with a church'],
                'e3-merchants.watch' => ['label' => 'Give them a warehouse under customs watch'],
                'e3-merchants.refuse' => ['label' => 'Refuse them the quarter and the port'],
            ],
        ],
        'e3-fondaco' => [
            'caption' => 'Torn Greek papyrus from Oxyrhynchus',
            'beats' => [
                ['t' => 'A customs clerk finds a Latin charter in a chest from a Pisan ship.'],
                ['t' => 'It sets grain prices, weights and tax; one mistranslated line says merchants answer only to their consul.'],
                ['t' => 'A flax dispute waits on the table; the clerk asks the school to read it.'],
            ],
            'choices' => [
                'e3-fondaco.court' => ['label' => 'Hold a port court for both sides'],
                'e3-fondaco.weights' => ['label' => 'Agree one table of weights for the port'],
                'e3-fondaco.clerk' => ['label' => 'Have a clerk learn Latin and copy charters'],
            ],
        ],
        'e3-sultan' => [
            'caption' => 'Raphael’s imagined gathering of scholars',
            'beats' => [
                ['t' => 'The sultan has ended Fatimid rule and governs from Cairo, building law colleges paid by village rents.'],
                ['t' => 'He offers the school a share if it teaches his rite and the deed’s full book list.'],
                ['t' => 'The court’s Jewish physician asks for Greek medical books and offers notes on fevers.'],
            ],
            'choices' => [
                'e3-sultan.accept' => ['label' => 'Accept the endowment and teach in the madrasa'],
                'e3-sultan.hospital' => ['label' => 'Ask for the money to found a hospital'],
                'e3-sultan.free' => ['label' => 'Decline the endowment and keep the school independent'],
            ],
        ],
        'e3-madrasa' => [
            'caption' => 'Torn Greek papyrus from Oxyrhynchus',
            'beats' => [
                ['t' => 'The madrasa deed names forty books to teach; the school has thirty-four.'],
                ['t' => 'The six missing law books are expensive; the sultan’s copyist offers one if the school teaches his son free.'],
                ['t' => 'Students of the city’s other rite ask to sit at the back and listen.'],
            ],
            'choices' => [
                'e3-madrasa.copy' => ['label' => 'Teach what we have; copy out the rest'],
                'e3-madrasa.royal' => ['label' => 'Take the sultan’s copy on loan'],
                'e3-madrasa.open' => ['label' => 'Open the back benches to both rites'],
            ],
        ],
        'e3-hospital' => [
            'caption' => 'Plan of a quiet harbour house',
            'beats' => [
                ['t' => 'The endowment buys a house by the canal, beds and a cook.'],
                ['t' => 'The court physician’s list requires clean water, shade, scales and a record for every patient.'],
                ['t' => 'Patients arrive; the money covers thirty beds, and the school must choose what the ward is for.'],
            ],
            'choices' => [
                'e3-hospital.open' => ['label' => 'Open the ward free to anyone who comes'],
                'e3-hospital.teach' => ['label' => 'Teach students at the beds too'],
                'e3-hospital.small' => ['label' => 'Keep the ward small; follow the physician’s rules'],
            ],
        ],
        'e3-hall' => [
            'caption' => 'Raphael’s imagined gathering of scholars',
            'beats' => [
                ['t' => 'The sultan’s money went elsewhere, so the school’s benches are its own again.'],
                ['t' => 'The court’s Jewish physician from Cairo offers a free lecture course on fevers, with his notes.'],
                ['t' => 'Some teachers fear a ruler’s list by the side door; others welcome his notes.'],
            ],
            'choices' => [
                'e3-hall.free' => ['label' => 'Open his lectures to everyone, free'],
                'e3-hall.two' => ['label' => 'Have him teach two teachers for his notes'],
                'e3-hall.night' => ['label' => 'Invite him for winter only; keep it private'],
            ],
        ],
        'e3-flood' => [
            'caption' => 'Philip Galle’s Lighthouse of Alexandria',
            'beats' => [
                ['t' => 'A western army has taken Damietta and camps on the river branch to Cairo.'],
                ['t' => 'The sultan’s engineers plan to open the dikes and flood the fields before the capital.'],
                ['t' => 'A rider brings a request for surveyors and instruments; the fighting is a week from Cairo.'],
            ],
            'choices' => [
                'e3-flood.survey' => ['label' => 'Send surveyors to measure canals and levels'],
                'e3-flood.saved' => ['label' => 'Move the rarest books and instruments to Cairo'],
                'e3-flood.engine' => ['label' => 'Use the book of engines on the sluice'],
            ],
        ],
        'e3-sluice' => [
            'caption' => 'Section drawing of sealed doors',
            'beats' => [
                ['t' => 'The army has gone, but the fields are still flooded and a brass key hangs in the chest.'],
                ['t' => 'Its woodcut matches one closed gate on the canal map; the hinges are new.'],
                ['t' => 'A sultan’s engineer must open the gate in a week and asks the school to come.'],
            ],
            'choices' => [
                'e3-sluice.measure' => ['label' => 'Open the gate and record the water levels'],
                'e3-sluice.map' => ['label' => 'Return the key and copy the canal map'],
                'e3-sluice.keep' => ['label' => 'Keep the key and send no one'],
            ],
        ],
        'e3-plague' => [
            'caption' => 'Thomas Cole’s imagined ruined city',
            'beats' => [
                ['t' => 'Ships from the north bring fever to the port; the harbour office records empty houses.'],
                ['t' => 'Markets close before noon, and the school must shut, stay or carry what it can out.'],
                ['t' => 'A letter from Cairo says the sultan’s divan meets to decide what to do about the ships.'],
            ],
            'choices' => [
                'e3-plague.close' => ['label' => 'Close the school and send the students home'],
                'e3-plague.open' => ['label' => 'Open the school as a fever house'],
                'e3-plague.cairo' => ['label' => 'Leave the house as ward; move to Cairo'],
            ],
        ],
        'e3-quarantine' => [
            'caption' => 'Torn Greek papyrus from Oxyrhynchus',
            'beats' => [
                ['t' => 'The school’s chest holds a paper copy of the harbour list: boats, dates and fever marks.'],
                ['t' => 'A divan clerk in Cairo asks whether the school has what the port office lost.'],
                ['t' => 'Reading the list is easy; deciding what a city should do with it is not.'],
            ],
            'choices' => [
                'e3-quarantine.table' => ['label' => 'Publish a short table of fever years'],
                'e3-quarantine.rule' => ['label' => 'Give the divan the list for ship rules'],
                'e3-quarantine.keep' => ['label' => 'Keep the list in the archive'],
            ],
        ],
        'e3-sack' => [
            'caption' => 'Claude Lorrain’s imagined ancient harbour',
            'beats' => [
                ['t' => 'A Cypriot fleet forces into the harbour; shutters close and tower bells ring.'],
                ['t' => 'Knights hold the customs house and warehouses; each street is told to pay to stand.'],
                ['t' => 'The school has one morning to choose while its shelves are full and the ships wait.'],
            ],
            'choices' => [
                'e3-sack.move' => ['label' => 'Carry the rare books to Cairo'],
                'e3-sack.pay' => ['label' => 'Pay the quarter’s share and stay open'],
                'e3-sack.hide' => ['label' => 'Hide the shelves; leave maps in plain sight'],
            ],
        ],
        'e3-ransom' => [
            'caption' => 'Hero’s aeolipile, redrawn as diagram',
            'beats' => [
                ['t' => 'A customs chest holds the ransom roll, with a line beside the school’s aisle.'],
                ['t' => 'It names a brass chest with three locks that held the school’s sighting tubes.'],
                ['t' => 'A merchant who trades with Cyprus says a sea captain bought it, and can ask after it for a price.'],
            ],
            'choices' => [
                'e3-ransom.buy' => ['label' => 'Buy the brass chest back from the merchant'],
                'e3-ransom.ask' => ['label' => 'Write to the captain’s family for its return'],
                'e3-ransom.remake' => ['label' => 'Make new tubes and record the loss'],
            ],
        ],
        'e3-ledger' => [
            'caption' => 'Woodcut of a Paris printing press',
            'beats' => [
                ['t' => 'Four and a half centuries have passed; the school has taught law and medicine and built sighting tubes.'],
                ['t' => 'It kept books under five dynasties; in the west a goldsmith prints with metal letters.'],
                ['t' => 'The ledger lists the questions answered and the two still open.'],
            ],
            'choices' => [],
        ],
    ],
];
