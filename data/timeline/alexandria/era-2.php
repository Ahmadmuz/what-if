<?php
/**
 * WHAT IF? — Era II: The Transforming Mediterranean (400 – 1000 AD).
 *
 * Authored scenes, played in file order after Era I. Era II opens on the two
 * leads carried out of Era I: "teachers-students" (e1-letter) and
 * "eastern-crate" (e1-letter). Its first two scenes answer them, and their
 * answers set facts that later scenes read.
 *
 * Scene and choice fields follow era-1.php (see the header there). All people,
 * ships, letters, schools and clerks named in a scene are fiction unless the
 * note says they are documented. The documented frame is sourced.
 */
declare(strict_types=1);

return [
    'scenes' => [

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-students', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '415 AD', 'yearShort' => '415 AD',
            'title' => 'The Teacher’s Students',
            'place' => 'Alexandria, the colonnade', 'realm' => 'Roman Egypt under a Christian empire',
            'mood' => 'node', 'plate' => 'hypatia-mitchell',
            'condition' => ['lead' => 'teachers-students'],
            'beats' => [
                'The teacher is dead and her lectures have stopped. Her students are scattered: some in the city, some in country towns, some across the sea.',
                'They write to one another. Each letter asks the same thing: where do we go on with the work?',
                'A room near the old archive stands empty. Someone has swept it, in case.',
            ],
            'note' => 'Documented history: Hypatia taught in Alexandria until her death in 415 AD, and students came to her from several cities. This scene and the letter between her students are fiction. It answers the lead “teachers-students” carried out of Era I.',
            'deeper' => [
                'Her students did not vanish. Some of them carried the teaching on, and letters between students and teachers are part of how learning moved in this period.',
                'How you answer here changes which scenes Era II offers later: a gathered school can train doctors and keep a public bench; students left in the East bring back texts and doctors with them.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Hypatia', 'u' => 'https://en.wikipedia.org/wiki/Hypatia'],
                ['t' => 'Britannica: Hypatia', 'u' => 'https://www.britannica.com/biography/Hypatia'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'teachers-students', 'outcome' => 'The students wrote to one another and chose where to go. The teacher’s school had a future, on terms they set themselves.']]]],
            'choices' => [
                [
                    'id' => 'e2-students.gather', 'label' => 'Gather the students back into one school',
                    'hint' => 'Call them home to the swept room and share the teaching between them.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Four students come back and take turns teaching. The school lives, with no head and a rule that every class is free to the poor.',
                    'echo' => 'The teacher’s students gather into one school.',
                    'effects' => [
                        'facts' => ['e2.students_gathered' => true],
                        'vars' => ['institution' => 3, 'science' => 2],
                        'world' => [['id' => 'hypatia-school', 'name' => 'The teacher’s school', 'state' => 'kept by her students together']],
                        'leads' => ['resolve' => [['id' => 'teachers-students', 'outcome' => 'The students came home and gathered into one school. Four of them share the teaching, with no head and free classes for the poor.']]],
                    ],
                ],
                [
                    'id' => 'e2-students.home', 'label' => 'Bring them home with letters and lodging',
                    'hint' => 'Pay for rooms and write to each one by name.',
                    'tag' => 'Exchange', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'Letters go out with money for the journey. Most of the students come back, and some bring friends from the towns where they studied.',
                    'echo' => 'Letters bring the students home.',
                    'effects' => [
                        'facts' => ['e2.students_home' => true],
                        'vars' => ['institution' => 2, 'exchange' => 2, 'science' => 2],
                        'world' => [['id' => 'hypatia-school', 'name' => 'The teacher’s school', 'state' => 'students brought home by letter']],
                        'leads' => ['resolve' => [['id' => 'teachers-students', 'outcome' => 'Letters and lodging money brought most of the students home, and some brought friends from the towns where they had studied.']]],
                    ],
                ],
                [
                    'id' => 'e2-students.east', 'label' => 'Let them stay in the East and write to them there',
                    'hint' => 'Keep a list of where each one teaches, and write every year.',
                    'tag' => 'East', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The students stay in Antioch, Beirut and the towns beyond. Each year a letter comes back with news, and a copy of something new.',
                    'echo' => 'The students stay in the East.',
                    'effects' => [
                        'facts' => ['e2.students_east' => true],
                        'vars' => ['exchange' => 4, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'teachers-students', 'outcome' => 'The students stayed in the East, teaching in Antioch, Beirut and smaller towns. Every year a letter came back with news and a copy of something new.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-crate', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '420 AD', 'yearShort' => '420 AD',
            'title' => 'The Crate from the East',
            'place' => 'Alexandria, the school gate', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'eastern-crate'],
            'beats' => [
                'A crate arrives at the school gate. It carries the temple mark of the Serapeum and a list in a hand nobody here knows.',
                'The harbour record says the crate has waited in the East for years, sent on by people who were not sure it should come back.',
                'A letter on top asks one question: do you want it?',
            ],
            'note' => 'Fiction on a documented setting: books and scholars moved around the eastern Mediterranean in the fifth century, and copies of texts travelled by sea. The crate and its list are invented. It answers the lead “eastern-crate” carried out of Era I.',
            'deeper' => [
                'How you answer here changes the options in “The Grammar Lesson” later: a crate you keep, or copy, gives the school a reason to write a grammar for eastern readers.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Great Library of Alexandria', 'u' => 'https://en.wikipedia.org/wiki/Great_Library_of_Alexandria'],
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'eastern-crate', 'outcome' => 'The crate from the East was opened at the school gate. It held eastern copies of books the school had lost.']]]],
            'choices' => [
                [
                    'id' => 'e2-crate.keep', 'label' => 'Accept the crate and write to the sender',
                    'hint' => 'Take the books and ask who kept them safe.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The crate holds eastern copies of books the school lost in 391. A letter goes back east with thanks and a list of what is still missing.',
                    'echo' => 'The crate is accepted.',
                    'effects' => [
                        'facts' => ['e2.crate_kept' => true],
                        'vars' => ['science' => 3, 'exchange' => 2],
                        'leads' => ['resolve' => [['id' => 'eastern-crate', 'outcome' => 'The school accepted the crate. It held eastern copies of books lost in 391, and a letter went back east asking who kept them safe.']]],
                    ],
                ],
                [
                    'id' => 'e2-crate.return', 'label' => 'Return the crate with a receipt',
                    'hint' => 'A gift with no clear owner is a debt. Send it back.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The crate goes back on the next ship, with a receipt stamped by the school. The gate is quiet again, and the question of the sender stays open a little longer.',
                    'echo' => 'The crate goes back east.',
                    'effects' => [
                        'facts' => ['e2.crate_refused' => true],
                        'vars' => ['stability' => 2, 'exchange' => -1, 'science' => -1],
                        'leads' => ['resolve' => [['id' => 'eastern-crate', 'outcome' => 'The school sent the crate back east with a receipt. The eastern keepers wrote once to ask why, and then stopped writing.']]],
                    ],
                ],
                [
                    'id' => 'e2-crate.copy', 'label' => 'Copy every scroll and send the copy back',
                    'hint' => 'Keep the words and return the crate to its keepers.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The scribes work for a season. Two copies go back east, one for the senders and one for the school in Antioch. The crate returns home with its list complete.',
                    'echo' => 'The crate is copied and sent back.',
                    'effects' => [
                        'facts' => ['e2.crate_copied' => true],
                        'vars' => ['science' => 4, 'exchange' => 3, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'eastern-crate', 'outcome' => 'The school copied the crate and sent it back with two copies east. The eastern keepers answered with a list of books they still hoped to find.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-grammar', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '445 AD', 'yearShort' => '445 AD',
            'title' => 'The Grammar Lesson',
            'place' => 'Alexandria, the school room', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'beats' => [
                'New students arrive who read Greek slowly, or not at all. Many of them speak the Egyptian language of the towns.',
                'The teachers argue about the language of the first lesson. Greek opens the old books; the town speech opens the families.',
                'A visitor from the East asks for a short grammar he can take home with him.',
            ],
            'note' => 'Fiction on a documented setting: Greek remained the language of learning in Alexandria for centuries, while Coptic and Arabic grew around it. The grammar lesson and the visitor are invented.',
            'deeper' => [
                'A crate from the East that your thread accepted, or copied, opens a third option here: write the grammar for readers who do not know Greek.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Coptic language', 'u' => 'https://en.wikipedia.org/wiki/Coptic_language'],
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
            ],
            'choices' => [
                [
                    'id' => 'e2-grammar.greek', 'label' => 'Teach in Greek only',
                    'hint' => 'Keep the old language of the books and make every student learn it.',
                    'tag' => 'Knowledge', 'image' => 'euclid-ratdolt-1482',
                    'outcome' => 'The lessons stay in Greek. The students work harder, and the ones who stay read the old books with ease.',
                    'echo' => 'The school teaches in Greek.',
                    'effects' => [
                        'facts' => ['e2.grammar_greek' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'exchange' => -1],
                    ],
                ],
                [
                    'id' => 'e2-grammar.both', 'label' => 'Teach in Greek and in the town language',
                    'hint' => 'Two first lessons, side by side.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The school teaches in both languages. More students come from the towns, and the teachers write simple lessons in the town speech for them.',
                    'echo' => 'The school teaches in two languages.',
                    'effects' => [
                        'facts' => ['e2.grammar_both' => true],
                        'vars' => ['exchange' => 3, 'institution' => 2],
                    ],
                ],
                [
                    'id' => 'e2-grammar.east', 'label' => 'Write a short grammar for eastern readers',
                    'hint' => 'The visitor can take it home, and copies can go with the next caravan.',
                    'tag' => 'Writing', 'image' => 'oxyrhynchus-papyrus',
                    'when' => ['any' => [['fact' => 'e2.crate_kept'], ['fact' => 'e2.crate_copied']]],
                    'outcome' => 'The grammar is short enough to copy in a day. It travels east with the caravan and comes back in a translation nobody here can read yet.',
                    'echo' => 'A grammar travels east.',
                    'effects' => [
                        'facts' => ['e2.grammar_east' => true],
                        'vars' => ['exchange' => 4, 'science' => 2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-chalcedon', 'eraId' => 'era-2', 'kind' => 'turning',
            'year' => '451 AD', 'yearShort' => '451 AD',
            'title' => 'The Council and the Two Natures',
            'place' => 'Alexandria, the cathedral and the square', 'realm' => 'Roman Egypt under a Christian empire',
            'mood' => 'node', 'plate' => 'diagram-copies-treaty',
            'beats' => [
                'A council of bishops has met across the sea and written a formula about Christ’s two natures.',
                'In Alexandria, many Christians hold to the older formula of one nature. They say the council has changed the faith.',
                'The governor has the council’s letter in one hand and the city’s answer in the other. The school has to choose where it stands.',
            ],
            'note' => 'Documented history: the Council of Chalcedon met in 451 AD and defined the two natures of Christ. Much of the church in Egypt did not accept the formula, and a lasting split followed between the churches of Alexandria and Constantinople. This scene and the governor’s two letters are fiction.',
            'deeper' => [
                'The split shaped Egyptian life for centuries: two churches, two chains of bishops, and two sets of schools.',
                'Which side the school takes decides which school scene follows (the governor’s chair, the desert scriptorium, or the open bench).',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Council of Chalcedon', 'u' => 'https://en.wikipedia.org/wiki/Council_of_Chalcedon'],
                ['t' => 'Wikipedia: Coptic Orthodox Church', 'u' => 'https://en.wikipedia.org/wiki/Coptic_Orthodox_Church'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'unsettled-see',
                'question' => 'The bishop who signed the council’s formula has sent no letter to his churches. Is he still their bishop?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e2-chalcedon.sign', 'label' => 'Sign the council’s formula and keep the see',
                    'hint' => 'Stay with the emperor’s church and the governor’s support.',
                    'tag' => 'Power', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The see signs. The governor pays the school’s bills, and many of the city’s Christians stop sending their sons to it.',
                    'echo' => 'The see signs the council’s formula.',
                    'effects' => [
                        'facts' => ['e2.chalcedon' => true],
                        'vars' => ['institution' => 3, 'stability' => -1, 'exchange' => 1],
                        'world' => [['id' => 'church-alexandria', 'name' => 'The church of Alexandria', 'state' => 'holds the council’s two-natures formula']],
                    ],
                ],
                [
                    'id' => 'e2-chalcedon.egyptian', 'label' => 'Keep the Egyptian formula',
                    'hint' => 'Stand with the city’s own bishops and their older creed.',
                    'tag' => 'Faith', 'image' => 'diagram-stone-door',
                    'outcome' => 'The see keeps the Egyptian formula. The governor’s money stops, the city’s Christians stay close, and the school’s doors are crowded.',
                    'echo' => 'The see keeps the Egyptian formula.',
                    'effects' => [
                        'facts' => ['e2.egyptian' => true],
                        'vars' => ['institution' => 2, 'stability' => 1, 'exchange' => -2, 'science' => 1],
                        'world' => [['id' => 'church-alexandria', 'name' => 'The church of Alexandria', 'state' => 'holds the Egyptian one-nature formula']],
                    ],
                ],
                [
                    'id' => 'e2-chalcedon.neutral', 'label' => 'Stay out of it and keep teaching both',
                    'hint' => 'The school takes no side and lets students from both churches sit together.',
                    'tag' => 'Teaching', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The school refuses to choose. Each party suspects it of leaning to the other, and the benches stay full of students from both.',
                    'echo' => 'The school stays neutral.',
                    'effects' => [
                        'facts' => ['e2.neutral' => true],
                        'vars' => ['stability' => 2, 'science' => 2, 'institution' => -1],
                        'world' => [['id' => 'church-alexandria', 'name' => 'The church of Alexandria', 'state' => 'divided; the school stays neutral']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-chair', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '462 AD', 'yearShort' => '462 AD',
            'title' => 'The Governor’s Chair',
            'place' => 'Alexandria, the court house', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'diagram-stone-door',
            'condition' => ['fact' => 'e2.chalcedon'],
            'beats' => [
                'The governor offers the school an official chair in the court house. The teacher who sits there must teach law to the city’s clerks.',
                'The salary is good, and the chair comes with a guard at the door.',
                'A teacher reads the terms and finds one line: the chair may not teach anything against the council’s formula.',
            ],
            'note' => 'Fiction on a documented setting: teaching law and rhetoric was a road to office in the later Roman Empire. The chair and its terms are invented. This scene appears only in threads that signed the council’s formula.',
            'deeper' => [
                'The chair answers the lead “unsettled-see”: the bishop who signed now has a school that the governor trusts, and the city’s other party has none.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Council of Chalcedon', 'u' => 'https://en.wikipedia.org/wiki/Council_of_Chalcedon'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The signed bishop stayed in his see. His school took the governor’s chair, and the city’s other party opened schools of its own.']]]],
            'choices' => [
                [
                    'id' => 'e2-chair.accept', 'label' => 'Accept the chair and teach law',
                    'hint' => 'A salary, a guard, and a line the teacher may not cross.',
                    'tag' => 'Office', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The chair is filled. The school trains the city’s clerks, and the old philosophy lessons move to the evening.',
                    'echo' => 'The school takes the governor’s chair.',
                    'effects' => [
                        'facts' => ['e2.chair_accepted' => true],
                        'vars' => ['institution' => 4, 'stability' => 1, 'science' => -1],
                        'leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The signed bishop kept his see. The school accepted the governor’s chair and trained the city’s clerks for the law court.']]],
                    ],
                ],
                [
                    'id' => 'e2-chair.refuse', 'label' => 'Refuse the chair and keep the old syllabus',
                    'hint' => 'No salary, no guard, no line.',
                    'tag' => 'Independence', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The chair stays empty. The school keeps its own lessons and loses the governor’s good will.',
                    'echo' => 'The school refuses the governor’s chair.',
                    'effects' => [
                        'facts' => ['e2.chair_refused' => true],
                        'vars' => ['science' => 3, 'institution' => -2],
                        'leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The signed bishop kept his see. The school refused the governor’s chair, kept its own lessons, and lost the court’s favour.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-desert', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '463 AD', 'yearShort' => '463 AD',
            'title' => 'The Desert Scriptorium',
            'place' => 'Alexandria and the Nitrian desert', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'diagram-quiet-harbour',
            'condition' => ['fact' => 'e2.egyptian'],
            'beats' => [
                'Monks in the desert beyond the city have a scriptorium. They copy the Gospels and the sayings of the fathers in the Egyptian script.',
                'They ask the school for teachers who can check a copy against a Greek original. They offer, in return, to take the city’s students in hard years.',
                'A monk says the school’s books are as safe in the desert as anywhere in the empire.',
            ],
            'note' => 'Documented history: Christian monastic communities in Egypt, including the Nitrian desert, ran scriptoria and copied books in Coptic. The request to this school is fiction. This scene appears only in threads that kept the Egyptian formula.',
            'deeper' => [
                'This scene answers the lead “unsettled-see”: the bishop who would not sign the council kept his city, and the desert strengthened his church’s learning.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Coptic Orthodox Church', 'u' => 'https://en.wikipedia.org/wiki/Coptic_Orthodox_Church'],
                ['t' => 'Wikipedia: Coptic language', 'u' => 'https://en.wikipedia.org/wiki/Coptic_language'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The bishop who refused the council’s formula kept his see, and the desert monasteries became the school’s second home.']]]],
            'choices' => [
                [
                    'id' => 'e2-desert.scribes', 'label' => 'Send scribes to learn the desert hand',
                    'hint' => 'Two copyists spend a year in the scriptorium.',
                    'tag' => 'Writing', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The two come back with a clean hand and a habit of checking every page twice. The school starts a second scriptorium of its own.',
                    'echo' => 'Scribes learn the desert hand.',
                    'effects' => [
                        'facts' => ['e2.desert_scribes' => true],
                        'vars' => ['science' => 2, 'exchange' => 2],
                        'leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The bishop who refused the council’s formula kept his see, and his monks shared their scriptorium. The school’s scribes learned the desert hand and now check every page twice.']]],
                    ],
                ],
                [
                    'id' => 'e2-desert.school', 'label' => 'Open a school for the monks in the city',
                    'hint' => 'Bring the desert’s students into the city for the winter.',
                    'tag' => 'Institution', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The monks come to the city each winter. The school’s rooms fill in the cold months and empty in the heat.',
                    'echo' => 'A winter school opens for the monks.',
                    'effects' => [
                        'facts' => ['e2.desert_school' => true],
                        'vars' => ['institution' => 3, 'exchange' => 1],
                        'leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The bishop who refused the council’s formula kept his see. The school opened a winter house for the desert monks in the city.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-bench', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '462 AD', 'yearShort' => '462 AD',
            'title' => 'The Open Bench',
            'place' => 'Alexandria, the school hall', 'realm' => 'Roman Egypt',
            'mood' => 'node', 'plate' => 'school-of-athens-1511',
            'condition' => ['fact' => 'e2.neutral'],
            'beats' => [
                'Students from both churches now share the school’s benches. In the city outside they do not share tables.',
                'One evening a fight starts in the lane outside and spills through the door of the hall.',
                'The teachers must decide what the school is: a place where the city’s quarrels stop, or a place where they keep going.',
            ],
            'note' => 'Fiction on a documented setting: the Christological disputes of the fifth century divided cities and families across Egypt. The bench and this evening are invented. This scene appears only in threads where the school stayed neutral.',
            'deeper' => [
                'This scene answers the lead “unsettled-see”: the bishop who signed the council’s formula has no peace in his city, and the school is one of the few places that holds both sides.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Council of Chalcedon', 'u' => 'https://en.wikipedia.org/wiki/Council_of_Chalcedon'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The bishop who signed the formula kept his see, but his city is split. The school stayed neutral and kept both parties at its benches.']]]],
            'choices' => [
                [
                    'id' => 'e2-bench.open', 'label' => 'Keep the bench open to both parties',
                    'hint' => 'One rule: no quarrel inside the hall.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The rule is written on the door. Both parties stay, and the poverty of the school grows as the gifts stop on both sides.',
                    'echo' => 'The bench stays open to all.',
                    'effects' => [
                        'facts' => ['e2.bench_open' => true],
                        'vars' => ['exchange' => 3, 'science' => 2, 'stability' => -1],
                        'leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The signed bishop kept his see. The school stayed neutral, wrote one rule on its door (no quarrel inside), and held both parties at its benches.']]],
                    ],
                ],
                [
                    'id' => 'e2-bench.split', 'label' => 'Give each party the hall on separate days',
                    'hint' => 'Even days for one, odd days for the other.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The hall holds one party on even days and the other on odd days. Quarrels fall, and the students never meet.',
                    'echo' => 'The hall is shared on separate days.',
                    'effects' => [
                        'facts' => ['e2.bench_split' => true],
                        'vars' => ['stability' => 2, 'science' => 1, 'exchange' => -1],
                        'leads' => ['resolve' => [['id' => 'unsettled-see', 'outcome' => 'The signed bishop kept his see. The school stayed neutral and split the use of its hall between the two parties on separate days.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-medicine', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '520 AD', 'yearShort' => '520 AD',
            'title' => 'The Doctor’s Handbook',
            'place' => 'Alexandria, the medical school', 'realm' => 'Roman Egypt under Justinian',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'condition' => ['any' => [['fact' => 'e2.students_gathered'], ['fact' => 'e2.students_home'], ['fact' => 'e2.students_east']]],
            'beats' => [
                'A doctor who teaches at the school has sixty years of prescriptions and notes on scraps of papyrus.',
                'A copyist looks at the pile and says it could be one handbook, copied for every student.',
                'At the harbour, a ship’s captain asks whether the school trains people who can treat a broken leg at sea.',
            ],
            'note' => 'Documented history: Alexandria kept a strong name in medicine and anatomy through late antiquity, and medical learning passed from teacher to student in the city. The doctor, the pile of notes and the captain are fiction.',
            'deeper' => [
                'Medical handbooks are one of the ways Alexandria’s learning reached later centuries, through Greek and later Arabic translations.',
                'Students sent East in the first year of Era II open a third option: send doctors out to the eastern towns that took them in.',
            ],
            'sources' => [
                ['t' => 'Britannica: Library of Alexandria, fate', 'u' => 'https://www.britannica.com/topic/Library-of-Alexandria/The-fate-of-the-Library-of-Alexandria'],
                ['t' => 'Wikipedia: Alexandria', 'u' => 'https://en.wikipedia.org/wiki/Alexandria'],
            ],
            'choices' => [
                [
                    'id' => 'e2-medicine.book', 'label' => 'Collect the notes into one handbook',
                    'hint' => 'Sort, check and copy them for every student.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The handbook fills two scrolls. Every student buys a copy, and the doctor’s name appears on the first page of later handbooks.',
                    'echo' => 'The doctor’s notes become a handbook.',
                    'effects' => [
                        'facts' => ['e2.medicine_book' => true],
                        'vars' => ['science' => 4, 'exchange' => 1],
                    ],
                ],
                [
                    'id' => 'e2-medicine.school', 'label' => 'Found a hospital school',
                    'hint' => 'Beds for patients, students in the wards, and a teacher on each floor.',
                    'tag' => 'Care', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The school of medicine opens with twelve beds. Students learn beside the sick, and the city sends its poor there first.',
                    'echo' => 'A hospital school opens.',
                    'effects' => [
                        'facts' => ['e2.medicine_school' => true],
                        'vars' => ['institution' => 4, 'science' => 2, 'stability' => 1],
                        'world' => [['id' => 'medical-school', 'name' => 'The medical school', 'state' => 'teaches at the bedside in a hospital school']],
                    ],
                ],
                [
                    'id' => 'e2-medicine.east', 'label' => 'Send two doctors to the towns in the East',
                    'hint' => 'Train them here, then send them to the towns that sent the students here.',
                    'tag' => 'Exchange', 'image' => 'piri-reis-alexandria',
                    'when' => ['fact' => 'e2.students_east'],
                    'outcome' => 'Two doctors leave for Antioch and the towns beyond. Letters come back with fees, questions and recipes from other schools.',
                    'echo' => 'Two doctors go to the East.',
                    'effects' => [
                        'facts' => ['e2.medicine_east' => true],
                        'vars' => ['exchange' => 3, 'science' => 2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-plague', 'eraId' => 'era-2', 'kind' => 'turning',
            'year' => '542 AD', 'yearShort' => '542 AD',
            'title' => 'The Fever Returns',
            'place' => 'Alexandria, the harbour and the school', 'realm' => 'Roman Egypt under Justinian',
            'mood' => 'node', 'plate' => 'cole-destruction',
            'beats' => [
                'A fever has come again, worse than in the old records. The city’s lamps burn all night in the harbour quarter.',
                'The school must choose how to meet it. The benches are empty; the shelves are full.',
                'A clerk from the harbour office asks whether the school will keep a light in its upper window for the grain boats.',
            ],
            'note' => 'Documented history: the Plague of Justinian reached Egypt in 541 and returned in later waves, and it weakened cities and their institutions for generations. This scene shows it through lamps, empty benches and closed doors. The people and the choice are fiction.',
            'deeper' => [
                'After this scene, the words “plague of Justinian” vanish from the story: what follows is one school’s recovery. The lead opened here (“the-beacons”) is answered later by the harbour records.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Plague of Justinian', 'u' => 'https://en.wikipedia.org/wiki/Plague_of_Justinian'],
                ['t' => 'Britannica: Justinian I', 'u' => 'https://www.britannica.com/biography/Justinian-I'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'the-beacons',
                'question' => 'A lamp burned in the harbour school window every night of the fever. The clerk’s note names no reason. Who was the light for?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e2-plague.close', 'label' => 'Close the school until the fever passes',
                    'hint' => 'Send the students home and lock the shelves.',
                    'tag' => 'Safety', 'image' => 'diagram-stone-door',
                    'outcome' => 'The doors stay shut for a season. The scrolls are safe, and a whole year of teaching is lost.',
                    'echo' => 'The school closes for the season.',
                    'effects' => [
                        'facts' => ['e2.plague_closed' => true],
                        'vars' => ['stability' => 2, 'science' => -3, 'institution' => -1],
                    ],
                ],
                [
                    'id' => 'e2-plague.hospital', 'label' => 'Open the school as a fever hospital',
                    'hint' => 'The reading rooms become beds.',
                    'tag' => 'Care', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The school takes in the sick and keeps a light in the upper window for the grain boats. Some teachers die. The city remembers who opened the doors.',
                    'echo' => 'The school becomes a hospital.',
                    'effects' => [
                        'facts' => ['e2.plague_hospital' => true],
                        'vars' => ['institution' => 5, 'stability' => 1, 'science' => -2],
                        'world' => [['id' => 'medical-school', 'name' => 'The school during the fever', 'state' => 'opened as a fever hospital']],
                    ],
                ],
                [
                    'id' => 'e2-plague.copy', 'label' => 'Take the scribes outside the walls and keep copying',
                    'hint' => 'A house in the fields, food brought up from the farm, a list of books to save.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'Six scribes copy in a farmhouse for a year. The books they finish are the school’s most valuable copies.',
                    'echo' => 'Scribes keep copying outside the walls.',
                    'effects' => [
                        'facts' => ['e2.plague_copy' => true],
                        'vars' => ['science' => 3, 'exchange' => 1, 'stability' => -2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-siege', 'eraId' => 'era-2', 'kind' => 'turning',
            'year' => '619 AD', 'yearShort' => '619 AD',
            'title' => 'The Harbour Under a New Flag',
            'place' => 'Alexandria, the harbour', 'realm' => 'Egypt between the Roman and Persian empires',
            'mood' => 'node', 'plate' => 'galle-pharos',
            'beats' => [
                'Soldiers of the Persian empire have taken Egypt. Their flag flies over the harbour gate where the Roman flag flew last month.',
                'The new governor sends a clerk to count the school’s books. The clerk writes in a language the teachers do not read.',
                'The city is not burning. The schools may stay open, if they choose how.',
            ],
            'note' => 'Documented history: the Sasanian Persian empire conquered Egypt in 619 during its long war with the Roman Empire, and held it until about 629. The school’s choices and the clerk are fiction.',
            'deeper' => [
                'This is a survival moment: no army reaches the shelves in this scene. The story stays with the doors, the treaty and the counting of books.',
                'The clerk’s ledger is the lead opened here; it is answered by “The Harbour Clerks” after the Persians leave.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Sasanian conquest of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Sasanian_conquest_of_Egypt'],
                ['t' => 'Wikipedia: Byzantine–Sasanian War of 602–628', 'u' => 'https://en.wikipedia.org/wiki/Byzantine%E2%80%93Sasanian_War_of_602%E2%80%93628'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'persian-ledger',
                'question' => 'The Persian clerk counted every scroll at the school and wrote the number in his own language. Where is his ledger now?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e2-siege.hidden', 'label' => 'Hide the scrolls in the cisterns until this passes',
                    'hint' => 'Empty shelves, full cisterns.',
                    'tag' => 'Cunning', 'image' => 'diagram-stone-door',
                    'outcome' => 'The shelves show half their books. The clerk writes down the smaller number, and the school waits.',
                    'echo' => 'The scrolls are hidden in the cisterns.',
                    'effects' => [
                        'facts' => ['e2.siege_hidden' => true],
                        'vars' => ['stability' => 1, 'institution' => -1, 'science' => 1],
                    ],
                ],
                [
                    'id' => 'e2-siege.treaty', 'label' => 'Sign a treaty and keep the school open',
                    'hint' => 'Promise the new rulers quiet and a school that teaches what they allow.',
                    'tag' => 'Order', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The school signs. Classes go on through the occupation, in a language and a shape the new governor approves.',
                    'echo' => 'The school signs a treaty and stays open.',
                    'effects' => [
                        'facts' => ['e2.siege_treaty' => true],
                        'vars' => ['stability' => 3, 'institution' => 2, 'exchange' => 1, 'science' => -1],
                    ],
                ],
                [
                    'id' => 'e2-siege.moved', 'label' => 'Send teachers and books to the country estates',
                    'hint' => 'Out of the city until the flags stop changing.',
                    'tag' => 'Safety', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'Two teachers take the rarest books to a farm in the Delta. The city school stays open with what is left.',
                    'echo' => 'Teachers and books move to the country.',
                    'effects' => [
                        'facts' => ['e2.siege_moved' => true],
                        'vars' => ['science' => 1, 'exchange' => -1, 'stability' => -1, 'institution' => 1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-harbour-clerks', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '630 AD', 'yearShort' => '630 AD',
            'title' => 'The Harbour Clerks',
            'place' => 'Alexandria, the harbour office', 'realm' => 'Egypt back under Roman rule, for a few years',
            'mood' => 'node', 'plate' => 'oxyrhynchus-papyrus',
            'condition' => ['lead' => 'persian-ledger'],
            'beats' => [
                'The Persians have gone and the Roman flag is back. In the harbour office, crates of old papers wait to be sorted.',
                'Among them is a ledger in Persian, written by the clerk who counted the school’s scrolls. One page records a lamp kept burning every night of the fever.',
                'An old clerk remembers the light. He says the grain boats steered by it in the dark, and that the school never asked for payment.',
            ],
            'note' => 'Documented history: Persian rule in Egypt ended around 629, and Roman rule returned briefly before the Arab conquest of 641 to 642. The ledger and the clerk are fiction.',
            'deeper' => [
                'This scene answers two leads from earlier turns: “persian-ledger” and “the-beacons”. Your choice decides what the school makes of both.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Sasanian conquest of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Sasanian_conquest_of_Egypt'],
                ['t' => 'Wikipedia: Plague of Justinian', 'u' => 'https://en.wikipedia.org/wiki/Plague_of_Justinian'],
            ],
            'effects' => ['leads' => ['resolve' => [
                ['id' => 'persian-ledger', 'outcome' => 'The clerk’s ledger was found among old harbour papers. It counted every scroll in the school; the number was honest.'],
                ['id' => 'the-beacons', 'outcome' => 'The lamp in the school window was a light for the grain boats in the fever years. The school never asked for payment.'],
            ]]],
            'choices' => [
                [
                    'id' => 'e2-harbour-clerks.check', 'label' => 'Check the clerk’s count against the school’s own list',
                    'hint' => 'Every crate against every line, in both languages.',
                    'tag' => 'Record', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The two lists agree on every scroll. The clerk counted faithfully. The school copies the page about the lamp into its own chronicle.',
                    'echo' => 'The Persian count matches the school’s list.',
                    'effects' => [
                        'facts' => ['e2.ledger_checked' => true],
                        'vars' => ['science' => 2, 'institution' => 2],
                        'leads' => ['resolve' => [
                            ['id' => 'persian-ledger', 'outcome' => 'You checked the Persian ledger against the school’s list. The two agreed on every scroll; the clerk had counted faithfully.'],
                            ['id' => 'the-beacons', 'outcome' => 'The ledger’s page on the fever years says the lamp was lit for the grain boats. The school copied the page into its chronicle.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'e2-harbour-clerks.buy', 'label' => 'Buy the ledger from the clerk’s family',
                    'hint' => 'Pay them and keep the record in the school archive.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The family parts with the ledger for a fair price. The school archive gains a record in three languages, and a story about a lamp.',
                    'echo' => 'The school buys the Persian ledger.',
                    'effects' => [
                        'facts' => ['e2.ledger_bought' => true],
                        'vars' => ['trade' => 2, 'exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [
                            ['id' => 'persian-ledger', 'outcome' => 'You bought the clerk’s ledger from his family. The school archive now holds the count in the clerk’s own language.'],
                            ['id' => 'the-beacons', 'outcome' => 'The bought ledger says the lamp in the school window guided the grain boats through the fever years.'],
                        ]],
                    ],
                ],
                [
                    'id' => 'e2-harbour-clerks.leave', 'label' => 'Leave the old papers to the harbour office',
                    'hint' => 'Not every question needs an answer this week.',
                    'tag' => 'Order', 'image' => 'diagram-stone-door',
                    'outcome' => 'The crates go back on the shelf. The school has enough to do with the books it has, and the lamp is remembered only by the old clerks.',
                    'echo' => 'The old harbour papers stay where they are.',
                    'effects' => [
                        'facts' => ['e2.ledger_left' => true],
                        'vars' => ['stability' => 1, 'institution' => 1],
                        'leads' => ['resolve' => [
                            ['id' => 'persian-ledger', 'outcome' => 'You left the Persian ledger in the harbour office. The count stayed there, unread by the school.'],
                            ['id' => 'the-beacons', 'outcome' => 'The old clerk said the lamp was for the grain boats. Nobody wrote it down.'],
                        ]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-paper', 'eraId' => 'era-2', 'kind' => 'turning',
            'year' => '794 AD', 'yearShort' => '794 AD',
            'title' => 'The Paper Caravan',
            'place' => 'Alexandria, the merchants’ yard', 'realm' => 'Egypt under the Abbasid caliphate',
            'mood' => 'node', 'plate' => 'lorrain-seaport-1648',
            'beats' => [
                'A caravan from the East brings a new kind of writing sheet: thin, pale, made from rags and plant fibre. They call it paper.',
                'The caravan master says paper is now made in Baghdad, and that a paper maker in Samarkand would come west for the right price.',
                'The school’s scribes look at the sheet and see how much cheaper a copy could be.',
            ],
            'note' => 'Documented history: paper-making spread from China into the Islamic world, and paper was being made in Baghdad by the end of the eighth century. It gradually replaced papyrus and parchment in Egyptian records. The caravan master and the offer are fiction.',
            'deeper' => [
                'Paper is the technology that makes cheap copies possible. Watch how this choice is read later in “The Sample Book”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: History of paper', 'u' => 'https://en.wikipedia.org/wiki/History_of_paper'],
                ['t' => 'Wikipedia: Papermaking', 'u' => 'https://en.wikipedia.org/wiki/Papermaking'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'paper-maker',
                'question' => 'The paper maker in Samarkand will come west if someone pays his passage. Who will pay, and what will he want in return?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e2-paper.mill', 'label' => 'Pay the paper maker’s passage and build a workshop',
                    'hint' => 'A water wheel, a vat and a press on the canal.',
                    'tag' => 'Technology', 'image' => 'diagram-hero-aeolipile',
                    'outcome' => 'The paper maker arrives with his tools. Within a year the school has a paper workshop and a shelf of clean new sheets.',
                    'echo' => 'A paper workshop opens in Alexandria.',
                    'effects' => [
                        'facts' => ['e2.paper_mill' => true],
                        'vars' => ['technology' => 5, 'trade' => 3, 'science' => 2],
                        'world' => [['id' => 'paper-workshop', 'name' => 'The paper workshop', 'state' => 'makes paper on the canal']],
                    ],
                ],
                [
                    'id' => 'e2-paper.east', 'label' => 'Send two copyists east to learn paper-making',
                    'hint' => 'Bring the method home in their heads and their notebooks.',
                    'tag' => 'Exchange', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The two spend three years in Baghdad and Samarkand. They come back with a notebook of steps and a sack of samples.',
                    'echo' => 'Copyists go east to learn paper.',
                    'effects' => [
                        'facts' => ['e2.paper_east' => true],
                        'vars' => ['technology' => 3, 'exchange' => 4],
                    ],
                ],
                [
                    'id' => 'e2-paper.parchment', 'label' => 'Keep parchment and buy paper from the caravans',
                    'hint' => 'Let others make it; buy the sheets when the price is good.',
                    'tag' => 'Trade', 'image' => 'press-1511',
                    'outcome' => 'The school buys paper by the bale. The copies are cheaper, and the school depends on the caravan for every sheet.',
                    'echo' => 'The school buys paper from the caravans.',
                    'effects' => [
                        'facts' => ['e2.paper_parchment' => true],
                        'vars' => ['trade' => 3, 'technology' => 1, 'science' => -1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-paper-makers', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '800 AD', 'yearShort' => '800 AD',
            'title' => 'The Sample Book',
            'place' => 'Alexandria, the scriptorium', 'realm' => 'Egypt under the Abbasid caliphate',
            'mood' => 'node', 'plate' => 'press-1511',
            'condition' => ['any' => [['fact' => 'e2.paper_mill'], ['fact' => 'e2.paper_east'], ['fact' => 'e2.paper_parchment']]],
            'beats' => [
                'A sample book lies on the scriptorium table: parchment, papyrus and paper, one leaf of each, with the price per quire written below.',
                'The paper leaf costs a fraction of the parchment, and the scribes say it takes the ink better than papyrus.',
                'The school must decide what paper is for. The master copies, the working copies, or the market.',
            ],
            'note' => 'Fiction on a documented setting: paper became common in Egyptian administration and book-making in the centuries after 800, and it was far cheaper than parchment. The sample book and the choice are invented.',
            'deeper' => [
                'This scene answers the lead “paper-maker”: what happened to the maker depends on your choice in “The Paper Caravan”.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Papermaking', 'u' => 'https://en.wikipedia.org/wiki/Papermaking'],
                ['t' => 'Wikipedia: History of paper', 'u' => 'https://en.wikipedia.org/wiki/History_of_paper'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'paper-maker', 'outcome' => 'The paper maker’s offer came to nothing in the end: the school went on buying sheets from the caravans.']]]],
            'choices' => [
                [
                    'id' => 'e2-paper-makers.scriptorium', 'label' => 'Copy the whole school library onto paper',
                    'hint' => 'New copies for every student, and the old scrolls kept as masters.',
                    'tag' => 'Knowledge', 'image' => 'press-1511',
                    'outcome' => 'The scribes work for years. New paper copies go to every student, and the school can lend books without fear of losing them.',
                    'echo' => 'The school copies its library onto paper.',
                    'effects' => [
                        'facts' => ['e2.paper_scriptorium' => true],
                        'vars' => ['science' => 3, 'trade' => 1, 'technology' => 1],
                        'leads' => ['resolve' => [['id' => 'paper-maker', 'outcome' => 'The paper maker came west at the school’s expense and set up on the canal. His paper carries the whole school library to new readers.']]],
                    ],
                ],
                [
                    'id' => 'e2-paper-makers.market', 'label' => 'Sell the school’s paper copies at the market',
                    'hint' => 'Good copies at a fair price, with the school’s mark on every one.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The stall sells out on the first day. Copies of the school’s texts reach people who never came to a lecture.',
                    'echo' => 'The school sells paper copies at the market.',
                    'effects' => [
                        'facts' => ['e2.paper_market' => true],
                        'vars' => ['trade' => 4, 'exchange' => 2, 'science' => 1],
                        'leads' => ['resolve' => [['id' => 'paper-maker', 'outcome' => 'The paper maker set up his workshop for the school. Its paper copies now sell at a stall in the market, and the school keeps a share.']]],
                    ],
                ],
                [
                    'id' => 'e2-paper-makers.vellum', 'label' => 'Use paper for drafts, and parchment for the master copies',
                    'hint' => 'Paper to think on; parchment to keep.',
                    'tag' => 'Care', 'image' => 'diagram-stone-door',
                    'outcome' => 'The scribes draft on paper and write the final copies on parchment. The books last, and every page costs more than it needs to.',
                    'echo' => 'Paper for drafts, parchment for masters.',
                    'effects' => [
                        'facts' => ['e2.paper_vellum' => true],
                        'vars' => ['science' => 1, 'stability' => 1, 'trade' => 1],
                        'leads' => ['resolve' => [['id' => 'paper-maker', 'outcome' => 'The school did not send for the paper maker. Its scribes draft on bought paper and write the master copies on parchment.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-baghdad', 'eraId' => 'era-2', 'kind' => 'turning',
            'year' => '832 AD', 'yearShort' => '832 AD',
            'title' => 'The House of Wisdom',
            'place' => 'Alexandria and Baghdad', 'realm' => 'Egypt under the Abbasid caliphate',
            'mood' => 'node', 'plate' => 'school-of-athens-1511',
            'beats' => [
                'In Baghdad, the caliph’s House of Wisdom gathers Greek books and has them put into Arabic. Scribes, doctors and scholars come to it from everywhere.',
                'A letter arrives in Alexandria from the head of the house. He asks for Greek texts, and for people who can read them aloud.',
                'For the first time in centuries, a new centre of knowledge is being built, and it is not in Egypt.',
            ],
            'note' => 'Documented history: under the Abbasid caliphs, especially al-Ma’mun (reigned 813 to 833), the House of Wisdom in Baghdad supported large-scale translation of Greek, Persian and Indian learning into Arabic. The letter to Alexandria is fiction.',
            'deeper' => [
                'Translation in Baghdad is one of the great rescues of ancient learning. Greek medicine, mathematics and astronomy reached later ages through Arabic books.',
                'The lead “translators” opens here, and the choice sets the shape of the school for the next century.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: House of Wisdom', 'u' => 'https://en.wikipedia.org/wiki/House_of_Wisdom'],
                ['t' => 'Wikipedia: Hunayn ibn Ishaq', 'u' => 'https://en.wikipedia.org/wiki/Hunayn_ibn_Ishaq'],
            ],
            'effects' => ['leads' => ['open' => [[
                'id' => 'translators',
                'question' => 'The House of Wisdom asked for a Greek doctor’s manual that nobody there can read. Who in your school can read it, and who will carry it?',
            ]]]],
            'choices' => [
                [
                    'id' => 'e2-baghdad.join', 'label' => 'Send teachers to join the House of Wisdom',
                    'hint' => 'A Greek reader and a doctor leave for Baghdad.',
                    'tag' => 'East', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'Two teachers leave for Baghdad. Their names appear in the house’s books beside the men who turn Greek into Arabic.',
                    'echo' => 'Teachers join the House of Wisdom.',
                    'effects' => [
                        'facts' => ['e2.baghdad_join' => true],
                        'vars' => ['science' => 5, 'exchange' => 5, 'institution' => -2],
                        'world' => [['id' => 'house-of-wisdom', 'name' => 'The House of Wisdom', 'state' => 'has teachers from Alexandria']],
                    ],
                ],
                [
                    'id' => 'e2-baghdad.books', 'label' => 'Keep the school in Alexandria and send books east',
                    'hint' => 'Lend the house your Greek texts on paper copies.',
                    'tag' => 'Knowledge', 'image' => 'press-1511',
                    'outcome' => 'Paper copies of the school’s Greek texts travel to Baghdad. The letters that come back name the school with respect.',
                    'echo' => 'Books go east to Baghdad.',
                    'effects' => [
                        'facts' => ['e2.baghdad_books' => true],
                        'vars' => ['science' => 3, 'exchange' => 3, 'trade' => 1],
                        'world' => [['id' => 'house-of-wisdom', 'name' => 'The House of Wisdom', 'state' => 'reads books sent from Alexandria']],
                    ],
                ],
                [
                    'id' => 'e2-baghdad.host', 'label' => 'Host the translation work in Alexandria',
                    'hint' => 'Copyists from Baghdad come to you, with paper and salaries.',
                    'tag' => 'Institution', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A room in the school becomes a translation room. Greek and Arabic sit side by side on one table, and Alexandria keeps the readers.',
                    'echo' => 'Alexandria hosts a translation room.',
                    'effects' => [
                        'facts' => ['e2.baghdad_host' => true],
                        'vars' => ['institution' => 4, 'science' => 3, 'exchange' => 2, 'stability' => 1],
                        'world' => [['id' => 'house-of-wisdom', 'name' => 'The translation room', 'state' => 'hosted in Alexandria for the Baghdad house']],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-translators', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '845 AD', 'yearShort' => '845 AD',
            'title' => 'The Translator’s Table',
            'place' => 'Alexandria, the translation room', 'realm' => 'Egypt under the Abbasid caliphate',
            'mood' => 'node', 'plate' => 'euclid-ratdolt-1482',
            'condition' => ['lead' => 'translators'],
            'beats' => [
                'On the table lies a Greek doctor’s manual, open at the page on setting bones. Beside it is a sheet of notes in Arabic.',
                'A translator from Baghdad can read both languages, but he does not trust his own Greek on this page.',
                'A young doctor in the room knows the Greek by heart. She has never read Arabic.',
            ],
            'note' => 'Documented history: translation in the Abbasid period was often the work of scholars who knew several languages, and doctors worked with translators on Greek medical texts. The table, the manual and the people here are fiction.',
            'deeper' => [
                'This scene answers the lead “translators”. Each choice leaves a different mark on what the school teaches.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Hunayn ibn Ishaq', 'u' => 'https://en.wikipedia.org/wiki/Hunayn_ibn_Ishaq'],
                ['t' => 'Wikipedia: House of Wisdom', 'u' => 'https://en.wikipedia.org/wiki/House_of_Wisdom'],
            ],
            'effects' => ['leads' => ['resolve' => [['id' => 'translators', 'outcome' => 'Nobody from the school went to read the manual aloud. The Baghdad house found another reader.']]]],
            'choices' => [
                [
                    'id' => 'e2-translators.reader', 'label' => 'Send the doctor with the book to read it aloud',
                    'hint' => 'She knows every line. The translator writes what she says.',
                    'tag' => 'Science', 'image' => 'euclid-ratdolt-1482',
                    'outcome' => 'The two work side by side for a season. The Arabic manual is accurate, and the margins carry notes from both of them.',
                    'echo' => 'A doctor travels with the manual.',
                    'effects' => [
                        'facts' => ['e2.translators_teacher' => true],
                        'vars' => ['science' => 4, 'exchange' => 3],
                        'leads' => ['resolve' => [['id' => 'translators', 'outcome' => 'The school sent its young doctor with the Greek manual. She read it aloud in Baghdad and the translator wrote every line down.']]],
                    ],
                ],
                [
                    'id' => 'e2-translators.list', 'label' => 'Send the book with a word list for the difficult terms',
                    'hint' => 'No traveller, just a careful glossary.',
                    'tag' => 'Knowledge', 'image' => 'oxyrhynchus-papyrus',
                    'outcome' => 'The word list fills a booklet. The translation is slower, and the glossary is copied into other libraries as a tool for beginners.',
                    'echo' => 'A glossary goes to Baghdad.',
                    'effects' => [
                        'facts' => ['e2.translators_list' => true],
                        'vars' => ['science' => 2, 'exchange' => 2, 'institution' => 1],
                        'leads' => ['resolve' => [['id' => 'translators', 'outcome' => 'The school sent the manual with a Greek-to-Arabic glossary for the hard terms. The Baghdad house copied the glossary and used it for other books.']]],
                    ],
                ],
                [
                    'id' => 'e2-translators.students', 'label' => 'Keep the manual here and send students to learn Arabic',
                    'hint' => 'Bring the language home, then do the work in Alexandria.',
                    'tag' => 'Exchange', 'image' => 'school-of-athens-1511',
                    'outcome' => 'Two students leave to learn Arabic in Cairo and Baghdad. In a few years the school can read and write both languages alone.',
                    'echo' => 'Students go to learn Arabic.',
                    'effects' => [
                        'facts' => ['e2.translators_students' => true],
                        'vars' => ['exchange' => 3, 'science' => 2],
                        'leads' => ['resolve' => [['id' => 'translators', 'outcome' => 'The school kept its Greek manual and sent students to learn Arabic. In time it could translate its own books, without Baghdad’s help.']]],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-house', 'eraId' => 'era-2', 'kind' => 'discovery',
            'year' => '950 AD', 'yearShort' => '950 AD',
            'title' => 'The Copyist’s Contract',
            'place' => 'Alexandria, the scriptorium', 'realm' => 'Egypt under the Abbasid caliphate and its successors',
            'mood' => 'node', 'plate' => 'press-1511',
            'condition' => ['any' => [['fact' => 'e2.baghdad_join'], ['fact' => 'e2.baghdad_books'], ['fact' => 'e2.baghdad_host']]],
            'beats' => [
                'A paper contract lies on the scriptorium table. A merchant wants fifty copies of the school’s Greek medicine manual, in Arabic, for the hospitals of Egypt.',
                'The school can sign, or lend the masters to another scriptorium, or train its own scribes in both languages.',
                'The paper is cheap now. The question is who does the work, and who decides what the books say.',
            ],
            'note' => 'Fiction on a documented setting: copying and translating contracts existed in the book trade of the Islamic world in the tenth century, and hospitals (bimaristans) in Egypt kept medical libraries. The contract and the merchant are invented.',
            'deeper' => [
                'This scene appears only in threads that entered the Baghdad translation world in 832. Threads that kept the school out of it see other scenes instead.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Hunayn ibn Ishaq', 'u' => 'https://en.wikipedia.org/wiki/Hunayn_ibn_Ishaq'],
                ['t' => 'Wikipedia: History of paper', 'u' => 'https://en.wikipedia.org/wiki/History_of_paper'],
            ],
            'choices' => [
                [
                    'id' => 'e2-house.contract', 'label' => 'Sign the contract and copy the manual in Arabic',
                    'hint' => 'Fifty copies on paper, with the school’s mark on the last page.',
                    'tag' => 'Trade', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'The fifty copies are made in a year. They reach the hospitals of Egypt, and each one carries the school’s mark.',
                    'echo' => 'The school signs the copying contract.',
                    'effects' => [
                        'facts' => ['e2.translate_contract' => true],
                        'vars' => ['science' => 3, 'exchange' => 3, 'trade' => 2],
                    ],
                ],
                [
                    'id' => 'e2-house.lend', 'label' => 'Lend the masters to another scriptorium',
                    'hint' => 'Let the copyists do the work, and check the finished books.',
                    'tag' => 'Order', 'image' => 'press-1511',
                    'outcome' => 'The copies come back with errors in the dosages. The school catches them, and starts a rule: every copy must be read against its master before sale.',
                    'echo' => 'The masters are lent out and checked.',
                    'effects' => [
                        'facts' => ['e2.translate_lend' => true],
                        'vars' => ['science' => 2, 'institution' => 2, 'trade' => 1],
                    ],
                ],
                [
                    'id' => 'e2-house.school', 'label' => 'Train the school’s scribes in Greek and Arabic',
                    'hint' => 'Two languages, one room, every school day.',
                    'tag' => 'Institution', 'image' => 'school-of-athens-1511',
                    'outcome' => 'The scriptorium becomes a school of two languages. Copies made in Alexandria are known for being accurate in both.',
                    'echo' => 'The school trains bilingual scribes.',
                    'effects' => [
                        'facts' => ['e2.translate_school' => true],
                        'vars' => ['science' => 2, 'exchange' => 3, 'institution' => 2],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-cairo', 'eraId' => 'era-2', 'kind' => 'turning',
            'year' => '969 AD', 'yearShort' => '969 AD',
            'title' => 'The City the Desert Built',
            'place' => 'Alexandria and Cairo', 'realm' => 'Egypt under the Fatimid caliphate',
            'mood' => 'node', 'plate' => 'piri-reis-alexandria',
            'beats' => [
                'A new dynasty rules Egypt and is building a new capital: Cairo. It has walls, a palace and a place for books and prayer that they call al-Azhar.',
                'The new city has room and money. The old port has the sea and too few readers.',
                'A letter from the new capital asks who will teach in its halls.',
            ],
            'note' => 'Documented history: the Fatimid dynasty founded Cairo in 969 AD, and al-Azhar was founded as a mosque and centre of learning shortly afterwards (around 970 to 972). This letter and the school’s choice are fiction.',
            'deeper' => [
                'A second centre of learning in Egypt changes the school’s place. The lead opened here (“cairo-vault”) is carried into Era III.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Fatimid conquest of Egypt', 'u' => 'https://en.wikipedia.org/wiki/Fatimid_conquest_of_Egypt'],
                ['t' => 'Wikipedia: Al-Azhar University', 'u' => 'https://en.wikipedia.org/wiki/Al-Azhar_University'],
                ['t' => 'Britannica: al-Fustat', 'u' => 'https://www.britannica.com/place/al-Fustat-historical-city-Egypt'],
            ],
            /* Both leads opened at the last turning point are carried into Era III. */
            'effects' => ['leads' => ['open' => [
                ['id' => 'cairo-vault', 'question' => 'The new library in Cairo has a room on its plan with no door marked. The keeper will not say what it is for. What is inside?'],
                ['id' => 'lost-book', 'question' => 'Three libraries list a book of engines by the same name, and no library owns it. Where is it?'],
            ]]],
            'choices' => [
                [
                    'id' => 'e2-cairo.move', 'label' => 'Move the school to Cairo',
                    'hint' => 'Take the books, the teachers and the name to the new capital.',
                    'tag' => 'Institution', 'image' => 'piri-reis-alexandria',
                    'outcome' => 'The school moves to a new building near al-Azhar. The old rooms by the sea fall quiet, and the library starts to grow again.',
                    'echo' => 'The school moves to Cairo.',
                    'effects' => [
                        'facts' => ['e2.cairo_move' => true],
                        'vars' => ['institution' => 3, 'stability' => 2, 'exchange' => 1, 'science' => 1],
                        'world' => [['id' => 'school-cairo', 'name' => 'The school', 'state' => 'moved to Cairo beside al-Azhar']],
                    ],
                ],
                [
                    'id' => 'e2-cairo.branch', 'label' => 'Stay in Alexandria and open a branch in Cairo',
                    'hint' => 'Two houses, one school, teachers who travel between them.',
                    'tag' => 'Exchange', 'image' => 'diagram-copies-treaty',
                    'outcome' => 'A branch opens near al-Azhar. Alexandria keeps its harbour and its old rooms; Cairo gets a school of its own.',
                    'echo' => 'A Cairo branch opens.',
                    'effects' => [
                        'facts' => ['e2.cairo_branch' => true],
                        'vars' => ['institution' => 2, 'science' => 2, 'exchange' => 2],
                        'world' => [['id' => 'school-cairo', 'name' => 'The Cairo branch', 'state' => 'opened near al-Azhar']],
                    ],
                ],
                [
                    'id' => 'e2-cairo.stay', 'label' => 'Stay in Alexandria and keep the school free of the court',
                    'hint' => 'No palace money, no palace rules.',
                    'tag' => 'Independence', 'image' => 'diagram-quiet-harbour',
                    'outcome' => 'The school sends its regrets and stays by the sea. The palace money goes elsewhere, and the school keeps its own rules.',
                    'echo' => 'The school stays in Alexandria.',
                    'effects' => [
                        'facts' => ['e2.cairo_stay' => true],
                        'vars' => ['science' => 2, 'institution' => 1, 'stability' => -1, 'exchange' => -1],
                    ],
                ],
            ],
        ],

        /* ------------------------------------------------------------------ */
        [
            'id' => 'e2-ledger', 'eraId' => 'era-2', 'kind' => 'chapter-end',
            'year' => '1000 AD', 'yearShort' => '1000 AD',
            'title' => 'The Ledger of the Middle Sea',
            'place' => 'Alexandria and Cairo', 'realm' => 'Egypt on the eve of a new century',
            'mood' => 'ending', 'plate' => 'piri-reis-alexandria',
            'beats' => [
                'Six centuries have passed since the teacher’s students scattered. The school has copied books onto paper, translated them, and kept its doors open under three empires.',
                'The sea is busy. In the west, new kingdoms are growing; in the east, caravans carry paper and books farther than any Roman road.',
                'On the desk lies the ledger: the school’s questions answered, and the ones it still cannot close.',
            ],
            'note' => 'Documented history: around 1000 AD Egypt was ruled by the Fatimids from Cairo, and long-distance trade and book copying connected the Mediterranean with the Indian Ocean and Central Asia. This ledger scene is the fiction that closes Era II.',
            'deeper' => [
                'Era II ends here. The two questions left open on this card open the first scenes of Era III.',
            ],
            'sources' => [
                ['t' => 'Wikipedia: Al-Azhar University', 'u' => 'https://en.wikipedia.org/wiki/Al-Azhar_University'],
                ['t' => 'Wikipedia: History of paper', 'u' => 'https://en.wikipedia.org/wiki/History_of_paper'],
            ],
            'card' => [
                'next' => 'Next, you will see: what the keeper of Cairo’s vault is hiding, and who has the book of engines that no library owns.',
                'lead' => 'cairo-vault',
            ],
            'choices' => [],
        ],
    ],
    'rules' => [
        [
            /* Entering Era II: what the Era I choices left behind is read here. */
            'id' => 'e2-enter-medicine', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e1.fever_hospital'], ['fact' => 'e1.serapeum_saved']]]]],
            'then' => ['vars' => ['science' => 2], 'note' => 'Era I ended with open doors or saved shelves, so the school starts Era II with a reputation for care and for books.'],
        ],
        [
            'id' => 'e2-enter-market', 'stage' => 'era-enter',
            'when' => ['all' => [['any' => [['fact' => 'e1.market_open'], ['fact' => 'e1.caravan_contract'], ['fact' => 'e1.caravan_open']]]]],
            'then' => ['vars' => ['trade' => 2], 'note' => 'Era I left the school with a habit of copying for others, so its name travels with the first caravans of Era II.'],
        ],
        [
            'id' => 'e2-end-paper', 'stage' => 'era-end',
            'when' => ['all' => [['any' => [['fact' => 'e2.paper_scriptorium'], ['fact' => 'e2.paper_market']]], ['any' => [['fact' => 'e2.translate_contract'], ['fact' => 'e2.translate_school']]]]],
            'then' => ['vars' => ['technology' => 3], 'note' => 'Paper copies and a translation trade met in the same century, so Era II ends with cheap books in two languages.'],
        ],
    ],
];
