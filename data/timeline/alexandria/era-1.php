<?php
/**
 * WHAT IF? — Era I: The Ancient World (48 BC – 400 AD), authored scenes.
 *
 * Chapter I (the four old decisions) is the opening of Era I. These scenes
 * follow it in this file order. Every scene is data only.
 *
 * Scene fields: id, eraId, kind ('turning' | 'discovery' | 'chapter-end'),
 *   year, yearShort, title, place, realm, mood, plate (image register id),
 *   beats[], note, deeper[], sources[], condition?, effects?, choices[].
 * Choice fields: id ('<sceneId>.<short>'), label, hint, tag, image (register
 *   id), outcome, echo, effects {facts, vars, world, leads}, when? (condition).
 * Lead: effects.leads.open = [{id, question}]; effects.leads.resolve =
 *   [{id, outcome}] or ['id']. A lead is opened once and resolved once.
 * Condition: {fact}, {lead}, {leadResolved}, {var, gte|gt|lte|lt}, {all|any|not}.
 *
 * All people, ships, crates and letters named in a scene are fiction unless
 * the note says they are documented. The documented frame is sourced.
 */
declare(strict_types=1);

return [
    'scenes' => [

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-aftermath', 'eraId' => 'era-1', 'kind' => 'turning',
            'year' => '47 BC', 'yearShort' => '47 BC',
            'title' => 'The Morning After the Fire',
            'place' => 'Alexandria, the royal quarter', 'realm' => 'Egypt under Roman pressure',
            'mood' => 'node', 'plate' => 'library-corven',
            'beats' => [
                'The fire is out. Smoke still sits in the colonnades, and the outer wing is open to the sky.',
                'A clerk walks the shelves with a wax tablet. He marks each case as saved, wet or gone.',
                'The city is short of money. The prefect, the priests and the harbour masters all want what is left.',
            ],
            'note' => 'Documented history: Julius Caesar’s troops fought in Alexandria in 48 BC, and fire spread to part of the royal quarter. Ancient writers disagree about how much of the Library was lost. No ancient list of the lost scrolls survives.',
            'deeper' => [
                'The Library was not one building. It was part of the palace quarter, with the “daughter library” at the Serapeum often mentioned as a second site.',
                'Fiction in this scene: the clerk, the wax tablet and the three offers are invented to turn the loss into a choice.',
            ],
            'sources' => [
                ['t' => 'Britannica: fate of the Library of Alexandria', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                ['t' => 'Encyclopaedia Romana: the Library of Alexandria', 'u' => 'https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/library.html'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'missing-manifest',
                'question' => 'Crates of scrolls are missing from the harbour manifest on the night of the fire. Who took them, and why?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e1-aftermath.reading', 'label' => 'Rebuild a public reading room first',
                    'hint' => 'Open the shelves to any reader who can pay a small fee.',
                    'tag' => 'Institution', 'image' => 'diagram-stone-door',
                    'outcome' => 'Readers crowd a room with no roof. The Library is now a public place as well as a royal one.',
                    'echo' => 'A public reading room opens.',
                    'effects' => [
                        'facts' => ['e1.rebuilt_public' => true],
                        'vars' => ['institution' => 6, 'exchange' => 4],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'reading room open to the public']],
                    ],
                ],
                [
                    'id' => 'e1-aftermath.catalogued', 'label' => 'Catalogue every surviving scroll before building',
                    'hint' => 'Count what is left and list it, before anyone gives the money to the builders.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The clerk’s tablets become a master list of what survived. The builders wait a season.',
                    'echo' => 'The surviving scrolls are catalogued.',
                    'effects' => [
                        'facts' => ['e1.copies_catalogued' => true],
                        'vars' => ['science' => 6, 'exchange' => 3],
                    ],
                ],
                [
                    'id' => 'e1-aftermath.harbour', 'label' => 'Take the harbour dues for the fleet',
                    'hint' => 'Use the money to protect the ships that bring grain and goods.',
                    'tag' => 'Trade', 'image' => 'galle-pharos',
                    'outcome' => 'The docks get the money. The Library keeps its smoke-stained walls for another year.',
                    'echo' => 'The harbour gets the year’s money.',
                    'effects' => [
                        'facts' => ['e1.harbour_funded' => true],
                        'vars' => ['trade' => 5, 'stability' => 2, 'institution' => -2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-quay', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '46 BC', 'yearShort' => '46 BC',
            'title' => 'Crates on the Quay',
            'place' => 'Alexandria, west harbour', 'realm' => 'Egypt under Roman pressure',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'missing-manifest'],
            'beats' => [
                'The harbour manifest lists sixty crates. Only forty have been counted on the quay.',
                'A boy sweeping the dock says he saw a night boat leave with sealed cargo and a clerk’s pass.',
                'The crates still here carry the Library’s mark. They have not been opened since the fire.',
            ],
            'note' => 'Fiction on a documented setting: the west harbour and the Library’s scroll trade are historical. A missing manifest and a night boat are invented for this scene.',
            'deeper' => [
                'Alexandria’s harbours were among the busiest in the Mediterranean. Almost anything could leave by sea.',
                'The lead “missing-manifest” is answered here. Your choice sets the answer differently.',
            ],
            'sources' => [
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
            ],
            /* Default answer if the player leaves this discovery unread. */
            'effects' => ['leads' => ['resolve' => [['id' => 'missing-manifest', 'outcome' => 'You left the crates sealed. The gap stayed in the manifest, and the question went out with the night boat.']]]],
            'choices' => [
                [
                    'id' => 'e1-quay.open', 'label' => 'Open the remaining crates now',
                    'hint' => 'Count what is inside, scroll by scroll.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The crates hold the lost scrolls. A clerk sent them to the harbour to keep them from the fire. The other twenty crates went on by sea.',
                    'echo' => 'The missing crates held the saved scrolls.',
                    'effects' => [
                        'facts' => ['e1.manifest_found' => true],
                        'vars' => ['science' => 3, 'exchange' => 3],
                        'leads' => ['resolve' => [['id' => 'missing-manifest', 'outcome' => 'The crates held the scrolls the fire was thought to have taken. A clerk saved them; another twenty crates left by sea.']]],
                    ],
                ],
                [
                    'id' => 'e1-quay.sealed', 'label' => 'Leave them sealed and log the manifest',
                    'hint' => 'Write down the gap and keep the crates closed for now.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The gap in the manifest becomes an official record. A clerk who signed it has left the city, nobody knows where.',
                    'echo' => 'The gap is on record.',
                    'effects' => [
                        'facts' => ['e1.manifest_sealed' => true],
                        'vars' => ['stability' => 2, 'institution' => 2, 'science' => -1],
                        'leads' => ['resolve' => [['id' => 'missing-manifest', 'outcome' => 'The crates stayed sealed. The record names sixty crates; a clerk who signed the manifest has gone missing.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-harbour-works', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '40 BC', 'yearShort' => '40 BC',
            'title' => 'The Lighthouse Yard',
            'place' => 'Alexandria, the Pharos yard', 'realm' => 'Egypt under Roman pressure',
            'mood' => 'node', 'plate' => 'galle-pharos',
            /* Branch scene: only threads that gave the harbour the money after 48 BC. */
            'condition' => ['fact' => 'e1.harbour_funded'],
            'beats' => [
                'The harbour dues have rebuilt the landing below the Pharos. New stone, new mooring rings, new clerks.',
                'The harbour office needs people who can write clearly and add up quickly. It asks the school for scribes.',
                'A teacher reads the request and sees a chance the Library did not plan for.',
            ],
            'note' => 'Fiction on a documented setting: the Pharos of Alexandria was one of the most famous lighthouses of the ancient world, and its harbour was the city’s link to the grain trade. The yard, the office and the request are invented. This scene appears only in threads that gave the harbour the dues after the fire of 48 BC.',
            'deeper' => [
                'Threads that rebuilt the reading room or made the catalogue after 48 BC meet e1-market instead of this scene.',
            ],
            'sources' => [
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
            ],
            'choices' => [
                [
                    'id' => 'e1-harbour-works.scribes', 'label' => 'Lend the harbour office three scribes',
                    'hint' => 'They keep the manifests in good order and send a share of the fee to the school.',
                    'tag' => 'Trade', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The manifests become the clearest in Egypt. The harbour office sends a fee to the school every month.',
                    'echo' => 'School scribes keep the harbour records.',
                    'effects' => [
                        'facts' => ['e1.dock_scribes' => true],
                        'vars' => ['trade' => 4, 'institution' => 2],
                    ],
                ],
                [
                    'id' => 'e1-harbour-works.engines', 'label' => 'Offer the harbour a machine that lifts water',
                    'hint' => 'A screw turned by hand, for the dry dock.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The water screw is built in the yard and works. The harbour pays for the design, and the teachers go back to their books.',
                    'echo' => 'A water screw is built at the Pharos yard.',
                    'effects' => [
                        'facts' => ['e1.dock_rebuilt' => true, 'e1.instruments_built' => true],
                        'vars' => ['technology' => 4, 'trade' => 2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-prefect', 'eraId' => 'era-1', 'kind' => 'turning',
            'year' => '30 BC', 'yearShort' => '30 BC',
            'title' => 'The Prefect’s Offer',
            'place' => 'Alexandria, the palace', 'realm' => 'Egypt becomes a Roman province',
            'mood' => 'node', 'plate' => 'cleopatra-tetradrachm',
            'beats' => [
                'The last queen is dead. Rome now rules Egypt through a prefect, and the palace changes hands.',
                'The prefect sends a letter. Rome will protect the Mouseion and pay its teachers, if the scholars swear loyalty to Rome.',
                'The teachers meet under the colonnade. Some want the money. Some want to be left alone.',
            ],
            'note' => 'Documented history: Egypt became a Roman province in 30 BC after Cleopatra’s death. Roman emperors and prefects acted as patrons of learning and scholarship in Alexandria. The letter and the meeting are fiction.',
            'deeper' => [
                'Roman rule kept Alexandria’s grain supply and administration important. Schools that pleased the prefect could gain land and money; schools that did not could lose both.',
                'Fiction in this scene: the terms of the offer and the teachers’ debate.',
            ],
            'sources' => [
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'rival-school',
                'question' => 'A rival school has split from the Mouseion. Who pays its teachers?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e1-prefect.patronage', 'label' => 'Accept Roman patronage',
                    'hint' => 'Swear loyalty, take the money, keep the school under the palace’s wing.',
                    'tag' => 'Power', 'image' => 'cleopatra-tetradrachm',
                    'outcome' => 'The school gets state money and a Roman patron. Three teachers walk out and open a rival school of their own.',
                    'echo' => 'Rome pays the school.',
                    'effects' => [
                        'facts' => ['e1.roman_patronage' => true],
                        'vars' => ['stability' => 4, 'institution' => 3, 'trade' => 2, 'exchange' => -1],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'under Roman patronage']],
                    ],
                ],
                [
                    'id' => 'e1-prefect.independent', 'label' => 'Keep the school independent',
                    'hint' => 'Refuse the oath and live on fees and gifts.',
                    'tag' => 'Independence', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The school refuses the oath. It loses the palace grant and keeps its own rules. A group of teachers leaves anyway, to try their luck with the prefect.',
                    'echo' => 'The school refuses Rome’s money.',
                    'effects' => [
                        'facts' => ['e1.school_independent' => true],
                        'vars' => ['exchange' => 3, 'science' => 2, 'stability' => -1],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'independent of the prefect']],
                    ],
                ],
                [
                    'id' => 'e1-prefect.annexed', 'label' => 'Move the school into the palace quarter',
                    'hint' => 'Accept the prefect’s protection and take rooms next to the administration.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The school gains fine rooms and a guard at the door. Some teachers say the school now answers to the prefect first.',
                    'echo' => 'The school moves into the palace quarter.',
                    'effects' => [
                        'facts' => ['e1.school_annexed' => true],
                        'vars' => ['institution' => 4, 'stability' => 1, 'science' => -1],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'housed in the palace quarter']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-rival-school', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '25 BC', 'yearShort' => '25 BC',
            'title' => 'The School That Split',
            'place' => 'Alexandria, the lecture halls', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'school-of-athens-1511',
            'condition' => ['lead' => 'rival-school'],
            'beats' => [
                'The rival school has a name now. It rents two halls and teaches the same subjects as the Mouseion.',
                'Students walk from one lecture to the other in the same afternoon, comparing the teachers.',
                'A message arrives with a proposal: the rivals will merge back, or they will take the next fee-paying class.',
            ],
            'note' => 'Fiction on a documented setting: competition between teachers and schools was normal in the Greek-speaking cities of the Roman east. The rival school here is invented.',
            'deeper' => [
                'This scene answers the lead “rival-school”. Both choices resolve it, with different results for the Library’s world record.',
            ],
            'sources' => [
                ['t' => 'Encyclopaedia Romana: the Library of Alexandria', 'u' => 'https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/library.html'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'rival-school', 'outcome' => 'You left the rival school alone. It kept its halls and its teachers, and paid its own way.']]]],
            'choices' => [
                [
                    'id' => 'e1-rival-school.pay', 'label' => 'Pay the rivals from the school chest',
                    'hint' => 'Buy their quiet, or buy their students back.',
                    'tag' => 'Institution', 'image' => 'diagram-copies-treaty',
                    'when' => ['any' => [['fact' => 'e1.roman_patronage'], ['fact' => 'e1.school_annexed']]],
                    'outcome' => 'The rivals take the gold and keep teaching. They now call themselves a free school, and they do not forget who paid them.',
                    'echo' => 'The rival school takes the school’s gold.',
                    'effects' => [
                        'facts' => ['e1.rival_paid' => true],
                        'vars' => ['institution' => 3, 'exchange' => -1],
                        'world' => [['id' => 'rival-school', 'name' => 'The rival school', 'state' => 'paid to stay quiet, still teaching']],
                        'leads' => ['resolve' => [['id' => 'rival-school', 'outcome' => 'The rival school lived on the Mouseion’s own gold and stayed independent.']]],
                    ],
                ],
                [
                    'id' => 'e1-rival-school.merge', 'label' => 'Invite the rivals back into one school',
                    'hint' => 'Offer them a shared hall and shared pupils.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Three rival teachers come back and bring eleven students. Two halls become one, and the old rule against public fees is dropped.',
                    'echo' => 'The two schools share one hall.',
                    'effects' => [
                        'facts' => ['e1.rival_merged' => true],
                        'vars' => ['science' => 4, 'exchange' => 3, 'stability' => 1],
                        'world' => [['id' => 'rival-school', 'name' => 'The rival school', 'state' => 'merged back into one school']],
                        'leads' => ['resolve' => [['id' => 'rival-school', 'outcome' => 'The rival school merged back. Its teachers brought students and a habit of asking harder questions.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-instruments', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '60 AD', 'yearShort' => '60 AD',
            'title' => 'Hero’s Line',
            'place' => 'Alexandria, the workshop street', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'diagram-hero-aeolipile',
            'beats' => [
                'A teacher of mechanics named Hero writes down the workings of a device: a closed pot that spins when steam leaves it.',
                'He draws the parts and the order of the steps. His students copy the drawing at two tables.',
                'A guild master watches from the door. He wants the drawing for his workshop.',
            ],
            'note' => 'Documented history: Hero of Alexandria, writing in the first century AD, described a steam-driven spinning ball (the aeolipile) and many other devices in his books. The workshop scene and the guild master are fiction.',
            'deeper' => [
                'Hero’s writings survive through later copies, not through the ancient Library. His devices show that careful experiment and description existed in this world.',
                'The lead “cistern-copyists” is opened later, after the fire of 270 AD. The drawing made here can travel with the caravan.',
            ],
            'sources' => [
                ['t' => 'Britannica: Hero of Alexandria', 'u' => 'https://www.britannica.com/biography/Hero-of-Alexandria'],
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
            ],
            'choices' => [
                [
                    'id' => 'e1-instruments.copy', 'label' => 'Copy the drawing for every school',
                    'hint' => 'Free copies for anyone who can read them.',
                    'tag' => 'Exchange', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'Copies go to the schools and the harbour workshops. Two young mechanics build the device from the drawing alone.',
                    'echo' => 'Hero’s drawings travel to other schools.',
                    'effects' => [
                        'facts' => ['e1.instruments_taught' => true],
                        'vars' => ['science' => 4, 'technology' => 3, 'exchange' => 3],
                    ],
                ],
                [
                    'id' => 'e1-instruments.build', 'label' => 'Build the device with Hero’s students',
                    'hint' => 'Turn the drawing into working brass.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The pot roars and the ball spins. The device is a wonder at dinner parties, and nobody has found a use for it yet.',
                    'echo' => 'Hero’s device is built in brass.',
                    'effects' => [
                        'facts' => ['e1.instruments_built' => true],
                        'vars' => ['technology' => 6, 'science' => 3, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e1-instruments.sell', 'label' => 'Sell the drawing to the guild',
                    'hint' => 'Take the guild’s money and let the workshops use it.',
                    'tag' => 'Trade', 'image' => 'press-1511',
                    'outcome' => 'The guild pays well. The drawing stays in the workshop, under a lock, and the teachers keep a copy for themselves.',
                    'echo' => 'The guild owns the drawing.',
                    'effects' => [
                        'facts' => ['e1.instruments_sold' => true],
                        'vars' => ['trade' => 4, 'technology' => 2, 'institution' => -1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-market', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '120 AD', 'yearShort' => '120 AD',
            'title' => 'The Copy Market',
            'place' => 'Alexandria, the book stalls near the harbour', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'condition' => ['any' => [['fact' => 'e1.rebuilt_public'], ['fact' => 'e1.copies_catalogued']]],
            'beats' => [
                'Stalls near the harbour sell copies of scrolls. Some are good, some are careless, and all are cheap.',
                'A buyer asks a stall keeper where the text came from. She points across the street at the Library.',
                'The scribes there want a rule: anyone may copy a text from the Library, but the copy must be checked against the original.',
            ],
            'note' => 'Fiction on a documented setting: Alexandria had a long tradition of book production and scholarship, and Roman-era libraries circulated texts by copying. The stalls and the rule are invented.',
            'deeper' => [
                'This scene appears only in threads that rebuilt the reading room or made the catalogue after 48 BC. Threads that sent the money to the harbour meet other scenes instead.',
            ],
            'sources' => [
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
            ],
            'choices' => [
                [
                    'id' => 'e1-market.open', 'label' => 'Open copying to all who bring parchment',
                    'hint' => 'The Library checks every copy for a small fee.',
                    'tag' => 'Exchange', 'image' => 'lorrain-seaport-1648',
                    'outcome' => 'Copying spreads through the city. A faulty copy of a geometry text finds its way into three schools before anyone catches the error.',
                    'echo' => 'Anyone may copy from the Library.',
                    'effects' => [
                        'facts' => ['e1.market_open' => true],
                        'vars' => ['exchange' => 5, 'science' => 2, 'trade' => 2],
                    ],
                ],
                [
                    'id' => 'e1-market.guild', 'label' => 'Let the scribes’ guild run the market',
                    'hint' => 'The guild sets prices and checks the copies.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The guild checks the copies and sets a fair price. Fewer copies are made, and the mistakes drop.',
                    'echo' => 'The guild controls the copy market.',
                    'effects' => [
                        'facts' => ['e1.market_guild' => true],
                        'vars' => ['trade' => 4, 'stability' => 2, 'exchange' => -1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-heir', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '175 AD', 'yearShort' => '175 AD',
            'title' => 'The Scholar’s Heir',
            'place' => 'Alexandria, a house of books', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'diagram-quiet-harbour',
            /* Branch scene: threads that kept, moved or merged the school see this; threads that rebuilt the reading room or made the catalogue see e1-market instead. */
            'condition' => ['all' => [
                ['any' => [['fact' => 'e1.school_independent'], ['fact' => 'e1.school_annexed'], ['fact' => 'e1.rival_merged']]],
                ['not' => [['fact' => 'e1.rebuilt_public'], ['fact' => 'e1.copies_catalogued']]],
            ]],
            'beats' => [
                'A teacher dies without a will. His house holds four hundred scrolls and a room of instruments.',
                'His heir is a young woman who studied with him. She must decide today what happens to the house.',
                'The city offers to buy it. The teachers of the school offer to run it together.',
            ],
            'note' => 'Documented history: Roman Egypt had wealthy families, private teachers and family libraries. Fiction in this scene: this death, this heir and this choice. This scene appears only in threads that kept, moved or merged the school, and that put the harbour first after the fire. Threads that rebuilt the reading room or made the catalogue see e1-market instead.',
            'deeper' => [
                'A college of teachers could outlive any one person. A private heir could give a house away or keep it close.',
                'The heir’s choice decides whether the house becomes a college or a city reading room, a place where copies and teaching outlast one owner.',
            ],
            'sources' => [
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
            ],
            'choices' => [
                [
                    'id' => 'e1-heir.college', 'label' => 'Leave the house to a college of teachers',
                    'hint' => 'Four teachers share the house and the scrolls.',
                    'tag' => 'Institution', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The house becomes a college, with four teachers who must agree on every purchase. The heir keeps a key to the instrument room.',
                    'echo' => 'The house becomes a college.',
                    'effects' => [
                        'facts' => ['e1.heir_college' => true],
                        'vars' => ['institution' => 4, 'science' => 3, 'exchange' => 2],
                        'world' => [['id' => 'college', 'name' => 'The college of teachers', 'state' => 'holds a house, four hundred scrolls and instruments']],
                    ],
                ],
                [
                    'id' => 'e1-heir.city', 'label' => 'Leave the house to the city',
                    'hint' => 'The city keeps it open, and everyone may use it.',
                    'tag' => 'Public', 'image' => 'library-corven',
                    'outcome' => 'The city takes the house and opens the door to all readers. The heir stays as keeper, paid by the city.',
                    'echo' => 'The city keeps the house open.',
                    'effects' => [
                        'facts' => ['e1.heir_city' => true],
                        'vars' => ['institution' => 3, 'exchange' => 4, 'stability' => 1],
                        'world' => [['id' => 'college', 'name' => 'The city reading house', 'state' => 'open to all readers']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-plague', 'eraId' => 'era-1', 'kind' => 'turning',
            'year' => '250 AD', 'yearShort' => '250 AD',
            'title' => 'The Fever Ships',
            'place' => 'Alexandria, the harbour and the school', 'realm' => 'Roman Egypt in a great epidemic',
            'mood' => 'node', 'plate' => 'cole-destruction',
            'beats' => [
                'Ships bring a fever to the harbour. The city fills with funeral processions, and the market streets are quiet.',
                'The school must decide how to face the fever. Its readers are scared, and its scribes are few.',
                'At the door, a note lists the readers who did not come back this week.',
            ],
            'note' => 'Documented history: a great epidemic, now often called the Plague of Cyprian, spread through the Roman Empire from around 249 to 262 and reached Alexandria. This scene shows its effects through records, closed doors and one school’s choice. No illness is described in detail.',
            'deeper' => [
                'Epidemics weakened Roman cities and armies and made trust in old institutions harder to keep.',
                'Fiction in this scene: this school, these readers and this note. The fever itself is documented.',
            ],
            'sources' => [
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'fever-copyists',
                'question' => 'Someone kept copying books through the fever. The copy carries a mark, but no name. Who was it?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e1-plague.close', 'label' => 'Close the school until the fever passes',
                    'hint' => 'Send the readers home and lock the shelves.',
                    'tag' => 'Safety', 'image' => 'diagram-stone-door',
                    'outcome' => 'The doors stay shut for a season. The scrolls are safe, and classes stop for the first time in living memory.',
                    'echo' => 'The school closes for the season.',
                    'effects' => [
                        'facts' => ['e1.fever_closed' => true],
                        'vars' => ['stability' => 2, 'science' => -2, 'institution' => -1],
                    ],
                ],
                [
                    'id' => 'e1-plague.hospital', 'label' => 'Open the school as a fever hospital',
                    'hint' => 'The reading rooms become beds and the teachers help the sick.',
                    'tag' => 'Care', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The school takes in the sick. Some teachers die of the fever. The city will not forget who opened the doors.',
                    'echo' => 'The school cares for the sick.',
                    'effects' => [
                        'facts' => ['e1.fever_hospital' => true],
                        'vars' => ['institution' => 5, 'stability' => 2, 'science' => -2],
                    ],
                ],
                [
                    'id' => 'e1-plague.copy', 'label' => 'Keep the scribes copying behind closed doors',
                    'hint' => 'A few scribes work alone in the back rooms.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The back rooms stay lit all year. The copies are made, and the scribes leave their mark but not their names.',
                    'echo' => 'Scribes keep copying through the fever.',
                    'effects' => [
                        'facts' => ['e1.fever_copied' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'stability' => -2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-fire270', 'eraId' => 'era-1', 'kind' => 'turning',
            'year' => '272 AD', 'yearShort' => '272 AD',
            'title' => 'The Quarter in Ruins',
            'place' => 'Alexandria, the royal quarter', 'realm' => 'Roman Egypt after a war over the throne',
            'mood' => 'node', 'plate' => 'cole-destruction',
            'beats' => [
                'Fighting between Rome and the forces of Palmyra has reached Alexandria. The royal quarter is broken: roofs down, columns in the street.',
                'The Library stands in the middle of the damage. One wall leans, and the shelves behind it are still full.',
                'A teacher sets out the choices on a broken tablet. Rebuild here, move the books, or use what still stands.',
            ],
            'note' => 'Documented history: Roman forces fought Palmyrene forces in and around Alexandria in 270 to 272 AD, and the fighting damaged the royal quarter. The exact fate of the Library at that time is not recorded. This scene and its people are fiction.',
            'deeper' => [
                'The war was part of a larger crisis: the Roman Empire split in the third century, and Palmyra briefly ruled Egypt.',
                'Two leads open here: a sealed room under the Serapeum, and the question of who owns the texts copied in the East.',
            ],
            'sources' => [
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
            ],
            'effects' => ['leads' => ['open' => [
                ['id' => 'sealed-room', 'question' => 'A sealed room beneath the Serapeum was walled up during the fighting. What is inside?'],
                ['id' => 'cistern-copyists', 'question' => 'Copyists in the East are copying our texts and asking who owns them. What do we tell them?'],
            ]]],
            'choices' => [
                [
                    'id' => 'e1-fire270.stone', 'label' => 'Rebuild the Library in stone on the same spot',
                    'hint' => 'A strong new building, a slow and costly one.',
                    'tag' => 'Institution', 'image' => 'library-corven',
                    'outcome' => 'The new walls rise in stone. The building is strong, and the work takes every gift the school receives for years.',
                    'echo' => 'The Library is rebuilt in stone.',
                    'effects' => [
                        'facts' => ['e1.line_stone' => true],
                        'vars' => ['institution' => 5, 'stability' => 2, 'trade' => -1],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'rebuilt in stone after 272']],
                    ],
                ],
                [
                    'id' => 'e1-fire270.serapeum', 'label' => 'Move the archive to the Serapeum',
                    'hint' => 'The temple of Serapis has thick walls and room to spare.',
                    'tag' => 'Religion', 'image' => 'diagram-stone-door',
                    'outcome' => 'The scrolls go up the hill to the Serapeum. Priests and teachers share its care, and the temple grows used to readers.',
                    'echo' => 'The archive moves to the Serapeum.',
                    'effects' => [
                        'facts' => ['e1.line_serapeum' => true],
                        'vars' => ['institution' => 3, 'stability' => 2, 'science' => 1],
                        'world' => [['id' => 'serapeum', 'name' => 'The Serapeum', 'state' => 'holds the archive beside the temple']],
                    ],
                ],
                [
                    'id' => 'e1-fire270.harbour', 'label' => 'Spread the scrolls among the harbour strongrooms',
                    'hint' => 'No single fire or army can then destroy them all.',
                    'tag' => 'Trade', 'image' => 'galle-pharos',
                    'outcome' => 'Crates go to four strongrooms by the water. The books are safer, but harder to reach for a reader in a hurry.',
                    'echo' => 'The scrolls are split among harbour strongrooms.',
                    'effects' => [
                        'facts' => ['e1.line_harbour' => true],
                        'vars' => ['exchange' => 2, 'trade' => 3, 'science' => -1],
                        'world' => [['id' => 'harbour-archive', 'name' => 'The harbour strongrooms', 'state' => 'hold the scrolls in four places']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-caravan', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '300 AD', 'yearShort' => '300 AD',
            'title' => 'The Caravan’s Invoice',
            'place' => 'Alexandria, a merchant’s courtyard', 'realm' => 'Roman Egypt and the eastern trade',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'condition' => ['lead' => 'cistern-copyists'],
            'beats' => [
                'A caravan master unrolls an invoice on the table. Copyists in the East have copied our texts and ask for a fair arrangement.',
                'He offers a contract: copies for a fee, with the originals named in every copy.',
                'A young scribe says the texts should go freely, with no fee at all.',
            ],
            'note' => 'Fiction on a documented setting: Egyptian and eastern merchants carried goods and books along long-distance routes. The invoice and the caravan master are invented.',
            'deeper' => [
                'This scene answers the lead “cistern-copyists”. A thread that built Hero’s devices can also send the drawings with the caravan.',
            ],
            'sources' => [
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'cistern-copyists', 'outcome' => 'You gave the caravan master no answer. The copyists in the East kept copying with no contract at all.']]]],
            'choices' => [
                [
                    'id' => 'e1-caravan.contract', 'label' => 'Sign the contract',
                    'hint' => 'Copies for a fee, and the Library’s name on every one.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The caravan takes certified copies east. Money and new books come back, and the Library’s mark travels with them.',
                    'echo' => 'Certified copies go east by contract.',
                    'effects' => [
                        'facts' => ['e1.caravan_contract' => true],
                        'vars' => ['trade' => 4, 'exchange' => 3, 'institution' => 2],
                        'leads' => ['resolve' => [['id' => 'cistern-copyists', 'outcome' => 'The copyists in the East agreed to a contract: certified copies for a fee, the Library named in every copy.']]],
                    ],
                ],
                [
                    'id' => 'e1-caravan.open', 'label' => 'Send the texts freely with no fee',
                    'hint' => 'Copies belong to anyone who can use them.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The caravan leaves with unchecked copies and no fee. Texts travel fast, and some come back with another writer’s name on them.',
                    'echo' => 'Copies go east with no fee.',
                    'effects' => [
                        'facts' => ['e1.caravan_open' => true],
                        'vars' => ['exchange' => 5, 'trade' => 1, 'institution' => -1],
                        'leads' => ['resolve' => [['id' => 'cistern-copyists', 'outcome' => 'The copyists in the East were told to copy freely. Texts spread fast, and some lost the Library’s name.']]],
                    ],
                ],
                [
                    'id' => 'e1-caravan.diagrams', 'label' => 'Send Hero’s drawings with the caravan',
                    'hint' => 'The drawings of the steam device travel with the copies.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'when' => ['fact' => 'e1.instruments_built'],
                    'outcome' => 'The caravan master pays extra for the drawings. In the East, a workshop builds the spinning pot and writes to ask how the seal is made.',
                    'echo' => 'Hero’s drawings travel east.',
                    'effects' => [
                        'facts' => ['e1.caravan_diagrams' => true],
                        'vars' => ['technology' => 5, 'exchange' => 4],
                        'leads' => ['resolve' => [['id' => 'cistern-copyists', 'outcome' => 'The copyists in the East received the texts and Hero’s drawings. A workshop there now builds the device.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-edict', 'eraId' => 'era-1', 'kind' => 'turning',
            'year' => '303 AD', 'yearShort' => '303 AD',
            'title' => 'The Emperor’s Order',
            'place' => 'Alexandria, the school and the magistrate’s office', 'realm' => 'Roman Egypt under a new order',
            'mood' => 'node', 'plate' => 'diagram-stone-door',
            'beats' => [
                'A herald reads an order in the square. Copies of the order are nailed to the doors of the magistrates.',
                'The order says that books used in worship must be handed in and destroyed. The Library’s shelves are named in a note from a clerk.',
                'The teachers gather the shelf lists. Some books are copies. Some are the only copy left.',
            ],
            'note' => 'Documented history: in 303 AD the emperor Diocletian ordered church buildings, meetings and sacred books to be destroyed and handed over across the empire. This scene shows the order through lists and doors. The scene’s people and shelf lists are fiction.',
            'deeper' => [
                'The order was part of a wider persecution of Christians, which ended in 311. Records of books handed over and later returned survive from Roman provinces.',
                'Fiction in this scene: the note from the clerk and the three choices.',
            ],
            'sources' => [
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
                ['t' => 'Encyclopaedia Romana: the Library of Alexandria', 'u' => 'https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/library.html'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'missing-books',
                'question' => 'The books taken under the Emperor’s order have not all come back. What became of them?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e1-edict.duplicates', 'label' => 'Hand over the duplicate copies',
                    'hint' => 'Give the magistrate the copies, and keep the originals.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The magistrate takes the copies and signs the list. The originals stay on the shelves below.',
                    'echo' => 'Duplicate copies are handed over.',
                    'effects' => [
                        'facts' => ['e1.edict_duplicates' => true],
                        'vars' => ['stability' => 2, 'institution' => 1, 'science' => -1],
                    ],
                ],
                [
                    'id' => 'e1-edict.hidden', 'label' => 'Hide the shelves behind a false wall',
                    'hint' => 'The magistrate will find an empty room.',
                    'tag' => 'Cunning', 'image' => 'diagram-stone-door',
                    'outcome' => 'Bricks go up in a night. The room shows bare shelves; the books sit in a dark space behind the new wall.',
                    'echo' => 'The shelves are hidden.',
                    'effects' => [
                        'facts' => ['e1.edict_hidden' => true],
                        'vars' => ['exchange' => -1, 'stability' => -1, 'institution' => 2],
                    ],
                ],
                [
                    'id' => 'e1-edict.bargain', 'label' => 'Bargain with the magistrate for a full list',
                    'hint' => 'Ask to have every book counted and recorded as returned or gone.',
                    'tag' => 'Records', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The magistrate agrees to a list in two copies. Every book taken is written down, and one copy goes to the school.',
                    'echo' => 'Every book taken is listed.',
                    'effects' => [
                        'facts' => ['e1.edict_bargained' => true],
                        'vars' => ['institution' => 3, 'science' => 2, 'stability' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-list', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '311 AD', 'yearShort' => '311 AD',
            'title' => 'The List of Returns',
            'place' => 'Alexandria, the bishop’s house', 'realm' => 'Roman Egypt after the order is relaxed',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'missing-books'],
            'beats' => [
                'A new order relaxes the old one. Books held by the magistrate are returned to their owners.',
                'The bishop keeps a list in two columns: what came back, and what is still missing.',
                'At the bottom of the list, one copy of a geometry text bears a copyist’s mark from the years of the fever.',
            ],
            'note' => 'Documented history: the emperor Galerius ended the persecution of Christians in 311 AD, and books taken under the order were returned in some provinces. The list, the bishop and the copyist’s mark are fiction.',
            'deeper' => [
                'One question is answered here: the note is the return of the books. A second lead is answered too: the fever copyist’s mark.',
                'A thread that hid the shelves gets a third option: show what the magistrate never found.',
            ],
            'sources' => [
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
            ],
            'effects' => ['leads' => ['resolve' => [
                ['id' => 'missing-books', 'outcome' => 'You filed the list without reading it. Most of the taken books came back; what is still missing was never checked.'],
                ['id' => 'fever-copyists', 'outcome' => 'The fever copyist’s mark went back into the box with the returned books. Nobody asked whose hand it was.'],
            ]]],
            'choices' => [
                [
                    'id' => 'e1-list.publish', 'label' => 'Publish the list and name the fever copyists',
                    'hint' => 'Print every name on the door of the school.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The list goes on the door. The city reads the names of the scribes who kept working through the fever, and two more come forward to help.',
                    'echo' => 'The list and the names go on the door.',
                    'effects' => [
                        'facts' => ['e1.list_published' => true],
                        'vars' => ['institution' => 3, 'exchange' => 2, 'science' => 2],
                        'leads' => ['resolve' => [
                            ['id' => 'missing-books', 'outcome' => 'Most of the taken books came back. The list of what is still missing was published on the school door.'],
                            ['id' => 'fever-copyists', 'outcome' => 'The mark in the returned geometry book belonged to two scribes who kept copying through the fever. Their names are now public.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'e1-list.copy', 'label' => 'Have the school copy the missing books at once',
                    'hint' => 'Start with the titles that are on the list but not on the shelf.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The scribes copy the lost titles from other copies around the city. In three months the shelf is full again, with new copies in the old places.',
                    'echo' => 'Missing books are copied back onto the shelves.',
                    'effects' => [
                        'facts' => ['e1.list_copied' => true],
                        'vars' => ['science' => 4, 'exchange' => 1],
                        'leads' => ['resolve' => [
                            ['id' => 'missing-books', 'outcome' => 'The taken books were copied back from copies in the city. The gap on the shelf closed in three months.'],
                            ['id' => 'fever-copyists', 'outcome' => 'The fever copyist stayed unknown. The mark went back into the box with the returned books.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'e1-list.reveal', 'label' => 'Show the bishop what the false wall hid',
                    'hint' => 'The books the magistrate never found can fill the gaps.',
                    'tag' => 'Truth', 'image' => 'diagram-stone-door',
                    'when' => ['fact' => 'e1.edict_hidden'],
                    'outcome' => 'The bishop sees the hidden shelves and says nothing. On the list, the missing titles are crossed out one by one in his own hand.',
                    'echo' => 'The hidden shelf fills the list.',
                    'effects' => [
                        'facts' => ['e1.list_hidden_revealed' => true],
                        'vars' => ['institution' => 2, 'science' => 3, 'exchange' => 2],
                        'leads' => ['resolve' => [
                            ['id' => 'missing-books', 'outcome' => 'The books never taken were brought out to fill the gaps on the bishop’s list.'],
                            ['id' => 'fever-copyists', 'outcome' => 'One of the hidden volumes carried the fever mark. The copyist behind it still gave no name.'],
                        ]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-tide', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '365 AD', 'yearShort' => '365 AD',
            'title' => 'The Tide in the Harbour',
            'place' => 'Alexandria, the harbour', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'galle-pharos',
            'condition' => ['any' => [['fact' => 'e1.line_stone'], ['fact' => 'e1.line_serapeum'], ['fact' => 'e1.line_harbour']]],
            'beats' => [
                'On a summer morning the sea pulls back and leaves the harbour floor bare. Then the water returns, higher than anyone remembers.',
                'Boats are lifted onto the quay. The lowest rooms by the water are full of seaweed and wet papyrus.',
                'The teachers carry the wet scrolls out into the sun and wonder where the rest should live.',
            ],
            'note' => 'Documented history: on 21 July 365 AD a large earthquake near Crete sent a tsunami across the eastern Mediterranean, reaching Alexandria and other coasts. The school’s response here is fiction.',
            'deeper' => [
                'The raid is remembered by the historian Ammianus Marcellinus, who describes the sea’s retreat and return at Alexandria.',
                'This scene checks where your thread placed the books after 272 AD.',
            ],
            'sources' => [
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                ['t' => 'UCL Digital Egypt: Roman Egypt', 'u' => 'https://www.ucl.ac.uk/museums-static/digitalegypt/roman/background.html'],
            ],
            'choices' => [
                [
                    'id' => 'e1-tide.restore', 'label' => 'Dry the wet scrolls and stay by the harbour',
                    'hint' => 'Rebuild the shelves on the same ground.',
                    'tag' => 'Trade', 'image' => 'galle-pharos',
                    'outcome' => 'Every sheet is pressed and dried between cloths. Four in ten are saved, and the shelves go back where they were.',
                    'echo' => 'The harbour shelves are restored.',
                    'effects' => [
                        'facts' => ['e1.tide_restored' => true],
                        'vars' => ['trade' => 3, 'science' => 1, 'institution' => 1],
                    ],
                ],
                [
                    'id' => 'e1-tide.uphill', 'label' => 'Move the books uphill to higher ground',
                    'hint' => 'Away from the sea, even if the distance slows the readers.',
                    'tag' => 'Protection', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The books go uphill in baskets, a load at a time. The new rooms are dry, and the walk from the harbour is longer.',
                    'echo' => 'The books move uphill.',
                    'effects' => [
                        'facts' => ['e1.tide_moved' => true],
                        'vars' => ['stability' => 2, 'science' => 1, 'trade' => -1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-serapeum', 'eraId' => 'era-1', 'kind' => 'turning',
            'year' => '391 AD', 'yearShort' => '391 AD',
            'title' => 'The Serapeum Falls',
            'place' => 'Alexandria, the Serapeum', 'realm' => 'Roman Egypt under Christian emperors',
            'mood' => 'node', 'plate' => 'cole-destruction',
            'beats' => [
                'The bishop leads workmen to the temple of Serapis. The building is to come down.',
                'A letter says so plainly, and the doors are open. The lamps still burn in the halls.',
                'Books, statues and a sealed back room are still inside. The workmen start at the roof with axes.',
            ],
            'note' => 'Documented history: in 391 AD the bishop Theophilus of Alexandria led the demolition of the Serapeum. Whether a library stood in the Serapeum at that time is disputed by historians; the fifth-century church historian Socrates mentions books there. This scene is fiction.',
            'deeper' => [
                'The Serapeum was a temple and a famous landmark. Its fall is one of the best-known events in the religious change of the late fourth century.',
                'Two leads meet here: the sealed room opened after the war of 272 AD, and a new question about the empty back room.',
            ],
            'sources' => [
                ['t' => 'Britannica: Saint Theophilus of Alexandria', 'u' => 'https://www.britannica.com/biography/Saint-Theophilus-of-Alexandria'],
                ['t' => 'Socrates Scholasticus: Ecclesiastical History', 'u' => 'https://catholiclibrary.org/library/view?docId=/Fathers-EN/SocratesScholasticus.EcclesiasticalHistory.en.html'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'serapeum-room',
                'question' => 'The back room of the Serapeum was empty when the doors opened. Who took the books before the workmen came?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e1-serapeum.saved', 'label' => 'Carry the shelves out before the workmen reach them',
                    'hint' => 'Open the sealed room, take every scroll, and say nothing.',
                    'tag' => 'Cunning', 'image' => 'diagram-stone-door',
                    'outcome' => 'Crates leave by a side gate in the night. The sealed room held the Serapeum’s own copies, and the workmen find bare shelves in the morning.',
                    'echo' => 'The Serapeum shelves are carried out in the night.',
                    'effects' => [
                        'facts' => ['e1.serapeum_saved' => true],
                        'vars' => ['science' => 3, 'exchange' => 2, 'stability' => -1],
                        'world' => [['id' => 'serapeum', 'name' => 'The Serapeum', 'state' => 'demolished; its shelves were carried out first']],
                        'leads' => ['resolve' => [['id' => 'sealed-room', 'outcome' => 'The sealed room held the Serapeum’s own copies of the books. Your people carried them out before the workmen came.']]],
                    ],
                ],
                [
                    'id' => 'e1-serapeum.given', 'label' => 'Let the building go and keep the school open',
                    'hint' => 'No rescue. The school teaches on the next day, as usual.',
                    'tag' => 'Teaching', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The temple comes down stone by stone. The teachers call their students to the colonnade the next morning, with nothing but the lecture to offer.',
                    'echo' => 'The Serapeum falls; the school keeps teaching.',
                    'effects' => [
                        'facts' => ['e1.serapeum_given' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'exchange' => -1],
                        'world' => [['id' => 'serapeum', 'name' => 'The Serapeum', 'state' => 'demolished in 391']],
                        'leads' => ['resolve' => [['id' => 'sealed-room', 'outcome' => 'The sealed room was opened by the workmen. It held ash, old records and nothing of value.']]],
                    ],
                ],
                [
                    'id' => 'e1-serapeum.protest', 'label' => 'Enter a protest in the city record',
                    'hint' => 'The teachers write that the temple should not be destroyed.',
                    'tag' => 'Record', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The protest is written down and ignored. A copy stays in the school’s archive, and the workmen keep going.',
                    'echo' => 'A protest is written into the record.',
                    'effects' => [
                        'facts' => ['e1.serapeum_protest' => true],
                        'vars' => ['institution' => -2, 'stability' => -1, 'exchange' => 1],
                        'world' => [['id' => 'serapeum', 'name' => 'The Serapeum', 'state' => 'demolished in 391 after a written protest']],
                        'leads' => ['resolve' => [['id' => 'sealed-room', 'outcome' => 'Workmen opened the sealed room. They found the old temple copies, ruined by damp.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-letter', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '396 AD', 'yearShort' => '396 AD',
            'title' => 'The Crate with No Sender',
            'place' => 'Alexandria, the school archive', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'serapeum-room'],
            'beats' => [
                'A crate arrives at the school gate with no sender’s name. Inside are scrolls marked with the Serapeum’s press.',
                'The lists inside are dated the day before the temple came down. The copyist’s mark is a plain sign: a tower with no door.',
                'A letter rests on top. It has no signature, only one line: “Keep them. We could not carry them all: the rest went east.”',
            ],
            'note' => 'Fiction on a documented setting: books and scholars moved constantly around the eastern Mediterranean in the late fourth century. The crate, the letter and the tower mark are invented.',
            'deeper' => [
                'This scene answers the lead “serapeum-room”, and it opens two new ones that carry into Era II.',
                'A thread that saved the sealed room at the Serapeum gets an extra way to read the crate.',
            ],
            'sources' => [
                ['t' => 'Britannica: Hypatia', 'u' => 'https://www.britannica.com/biography/Hypatia'],
                ['t' => 'Britannica: Saint Theophilus of Alexandria', 'u' => 'https://www.britannica.com/biography/Saint-Theophilus-of-Alexandria'],
            ],
            /* Two leads open here for every thread (read, chosen or left): they carry into Era II. */
            'effects' => ['leads' => [
                'open' => [
                    ['id' => 'eastern-crate', 'question' => 'A crate of books from the East was promised to the school. It never arrived. Where did it go?'],
                    ['id' => 'teachers-students', 'question' => 'Hypatia’s students are scattered on both sides of the city. Where will they go when her school closes?'],
                ],
                'resolve' => [['id' => 'serapeum-room', 'outcome' => 'You left the crate unopened in the archive. The back room of the Serapeum stayed an unanswered question.']],
            ]],
            'choices' => [
                [
                    'id' => 'e1-letter.open', 'label' => 'Open the crate and list every scroll',
                    'hint' => 'Write down each title and compare it with your own catalogue.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The crate holds forty scrolls and a letter with no signature. The writer saved them from the temple and sent the rest east. A new crate will follow.',
                    'echo' => 'The crate is opened and listed.',
                    'effects' => [
                        'facts' => ['e1.crate_opened' => true],
                        'vars' => ['science' => 3, 'exchange' => 2],
                        'leads' => ['resolve' => [['id' => 'serapeum-room', 'outcome' => 'The school’s own people emptied the back room and sent a crate to the school. The rest of the books went east.']]],
                    ],
                ],
                [
                    'id' => 'e1-letter.return', 'label' => 'Send the crate back unopened',
                    'hint' => 'A gift with no sender is a debt you cannot see.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The crate goes back out on the morning tide. The teachers copy the letter’s single line into the archive, and wonder who wrote it.',
                    'echo' => 'The crate goes back unopened.',
                    'effects' => [
                        'facts' => ['e1.crate_returned' => true],
                        'vars' => ['stability' => 2, 'exchange' => -1],
                        'leads' => ['resolve' => [['id' => 'serapeum-room', 'outcome' => 'The back room was emptied by someone who sent its books away. One crate came to the school with no sender; the school sent it back.']]],
                    ],
                ],
                [
                    'id' => 'e1-letter.east', 'label' => 'Read the sealed-room list aloud against the crate list',
                    'hint' => 'The list from the sealed room says what should be there.',
                    'tag' => 'Truth', 'image' => 'diagram-copies-treaty',
                    'when' => ['leadResolved' => 'sealed-room'],
                    'outcome' => 'The two lists match except for one title: a volume of geometry. The letter’s line makes sense now. The missing volume went east, and so did the person who saved it.',
                    'echo' => 'The two lists show one volume missing, sent east.',
                    'effects' => [
                        'facts' => ['e1.crate_opened' => true, 'e1.crate_listed' => true],
                        'vars' => ['science' => 4, 'exchange' => 3],
                        'leads' => ['resolve' => [['id' => 'serapeum-room', 'outcome' => 'Your sealed-room list and the crate list match except one geometry volume. Its saver sent it east, and followed it.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-colonnade', 'eraId' => 'era-1', 'kind' => 'discovery',
            'year' => '400 AD', 'yearShort' => '400 AD',
            'title' => 'The Teacher on the Colonnade',
            'place' => 'Alexandria, the colonnade', 'realm' => 'Roman Egypt under Christian emperors',
            'mood' => 'node', 'plate' => 'hypatia-mitchell',
            'beats' => [
                'A teacher named Hypatia lectures on mathematics and astronomy in the open air. Students crowd the steps to hear her.',
                'She has pupils from the city, from the country towns and from the East. They will not all be able to stay.',
                'A letter on the lectern asks where her students should go when the lectures end.',
            ],
            'note' => 'Documented history: Hypatia taught philosophy, mathematics and astronomy in Alexandria around 400 AD, and students came to her from other cities. Her school and her students are recorded. The letter on the lectern is fiction.',
            'deeper' => [
                'This scene opens the lead “teachers-students”. It is left open at the end of Era I and answered in Era II.',
            ],
            'sources' => [
                ['t' => 'Britannica: Hypatia', 'u' => 'https://www.britannica.com/biography/Hypatia'],
                ['t' => 'Encyclopaedia Romana: Hypatia', 'u' => 'https://penelope.uchicago.edu/encyclopaedia_romana/greece/paganism/hypatia.html'],
            ],
            'choices' => [
                [
                    'id' => 'e1-colonnade.lodge', 'label' => 'Lodge the students beside the old archive',
                    'hint' => 'Rooms near the books, and a rule that they teach one class a week.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The students take rooms around the old archive. They teach one free class each week, and the archive has readers again.',
                    'echo' => 'The students stay beside the archive.',
                    'effects' => [
                        'facts' => ['e1.students_lodged' => true],
                        'vars' => ['institution' => 3, 'science' => 2, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e1-colonnade.east', 'label' => 'Send the students to schools in the East',
                    'hint' => 'Letters of introduction for every one of them.',
                    'tag' => 'Exchange', 'image' => 'lorrain-seaport-1648',
                    'outcome' => 'The students leave for Antioch, Beirut and beyond, each with a letter. Some will send books back.',
                    'echo' => 'The students go east with letters.',
                    'effects' => [
                        'facts' => ['e1.students_east' => true],
                        'vars' => ['exchange' => 4, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e1-colonnade.copy', 'label' => 'Set the students to copy the damaged scrolls',
                    'hint' => 'Copy the books that the years and the water have worn out.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'Each student copies one scroll and signs it. The shelf gets new copies, and the students get a reason to come back.',
                    'echo' => 'The students copy the worn scrolls.',
                    'effects' => [
                        'facts' => ['e1.students_copy' => true],
                        'vars' => ['science' => 4, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e1-ledger', 'eraId' => 'era-1', 'kind' => 'chapter-end',
            'year' => '400 AD', 'yearShort' => '400 AD',
            'title' => 'The Ledger of the Ancient World',
            'place' => 'Alexandria', 'realm' => 'Roman Egypt at the turn of the fifth century',
            'mood' => 'ending', 'plate' => 'piri-reis-alexandria',
            'beats' => [
                'Four centuries have passed since the fire. The school has been rebuilt, split, moved and closed, and it is still here.',
                'The city is changing. Rome’s west is breaking apart, and the eastern empire will speak Greek for another thousand years.',
                'On the desk lies the ledger: what the Library holds, what it lost, and the questions that still have no answer.',
            ],
            'note' => 'Documented history: around 400 AD Alexandria was part of the eastern Roman Empire. The ancient Library’s own collection does not survive today; its works reached later readers through copies. This ledger scene is the fiction that closes Era I.',
            'deeper' => [
                'Era I ends here. The questions left open on this card open the first scenes of Era II.',
            ],
            'sources' => [
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                ['t' => 'Britannica: ancient Egypt, role in the Byzantine Empire', 'u' => 'https://www.britannica.com/place/ancient-Egypt/Egypts-role-in-the-Byzantine-Empire'],
            ],
            'card' => [
                'next' => 'Next, you will see: who took the teacher’s students when the schools closed, and where the crate with no sender went.',
                'lead' => 'teachers-students',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [
        [
            /* Entering Era I from Chapter I: the chapter ending seeds the deep era. */
            'id' => 'e1-enter-survived', 'stage' => 'era-enter',
            'when' => ['all' => [['fact' => 'library.survived']]],
            'then' => ['vars' => ['institution' => 2], 'note' => 'The Library survived in your chapter ending, so the school starts Era I with its name intact.'],
        ],
        [
            'id' => 'e1-enter-copied-east', 'stage' => 'era-enter',
            'when' => ['all' => [['fact' => 'archive.copied_east']]],
            'then' => ['vars' => ['exchange' => 2], 'note' => 'The copies sent east in 642 are still out there; in this thread the eastern copyists know the Library’s name.'],
        ],
        [
            /* Era I end: places and choices made here shape the era total. */
            'id' => 'e1-end-uphill-saved', 'stage' => 'era-end',
            'when' => ['all' => [['fact' => 'e1.serapeum_saved'], ['fact' => 'e1.tide_moved']]],
            'then' => ['vars' => ['science' => 2], 'note' => 'The books saved from the Serapeum went uphill with the rest, so Era I ends with more copies on dry ground.'],
        ],
    ],
];
