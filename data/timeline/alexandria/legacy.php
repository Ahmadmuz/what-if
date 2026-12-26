<?php
/**
 * WHAT IF? — Chapter I in the Phase 7 thread model (legacy bridge).
 *
 * The four existing decisions in data/scenarios.php stay exactly as they are.
 * This file gives each one a scene id, a stable scene-scoped choice id and a
 * small set of effects, and gives each of the five endings a seed for Era II.
 * Nothing here changes the old ending rule or the 16 paths.
 *
 * Old choice ids repeat across nodes (for example 'open'), so a choice is
 * always addressed as scene id + '.' + short id. Old saves (lists of bare ids
 * in node order) are mapped by node index, never by bare id alone.
 */
declare(strict_types=1);

return [
    'scenes' => [
        [
            'id' => 'alex-48', 'node' => 0, 'kind' => 'turning', 'eraId' => 'era-1',
            'choices' => [
                'open' => [
                    'id' => 'alex-48.open',
                    'effects' => [
                        'facts' => ['archive.copied_out' => true],
                        'vars'  => ['science' => 8, 'exchange' => 6, 'institution' => 4, 'trade' => 2],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'open, copying scrolls for export']],
                    ],
                ],
                'seal' => [
                    'id' => 'alex-48.seal',
                    'effects' => [
                        'facts' => ['archive.outer_wing_lost' => true],
                        'vars'  => ['science' => -4, 'institution' => -3, 'stability' => 2],
                        'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'closed against the fire, outer wing lost']],
                    ],
                ],
            ],
        ],
        [
            'id' => 'alex-415', 'node' => 1, 'kind' => 'turning', 'eraId' => 'era-1',
            'choices' => [
                'guard' => [
                    'id' => 'alex-415.guard',
                    'effects' => [
                        'facts' => ['school.kept_open' => true],
                        'vars'  => ['institution' => 5, 'science' => 3, 'stability' => -2],
                        'world' => [['id' => 'hypatia-school', 'name' => 'Hypatia’s school', 'state' => 'kept open beneath the colonnade']],
                    ],
                ],
                'harbour' => [
                    'id' => 'alex-415.harbour',
                    'effects' => [
                        'facts' => ['school.in_hiding' => true],
                        'vars'  => ['science' => 2, 'stability' => 1, 'institution' => -1],
                        'world' => [['id' => 'hypatia-school', 'name' => 'Hypatia’s school', 'state' => 'teaching in a quiet house by the harbour']],
                    ],
                ],
            ],
        ],
        [
            'id' => 'alex-642', 'node' => 2, 'kind' => 'turning', 'eraId' => 'era-1',
            'choices' => [
                'trade' => [
                    'id' => 'alex-642.trade',
                    'effects' => [
                        'facts' => ['archive.copied_east' => true],
                        'vars'  => ['exchange' => 6, 'trade' => 5, 'science' => 3],
                        'world' => [['id' => 'scriptorium', 'name' => 'The copying house', 'state' => 'copying scrolls for safe passage east and west']],
                    ],
                ],
                'hide' => [
                    'id' => 'alex-642.hide',
                    'effects' => [
                        'facts' => ['archive.hidden' => true],
                        'vars'  => ['institution' => -2, 'stability' => 2, 'exchange' => -2],
                        'world' => [['id' => 'cistern-archive', 'name' => 'The cistern archive', 'state' => 'sealed beneath the city']],
                    ],
                ],
            ],
        ],
        [
            'id' => 'alex-1486', 'node' => 3, 'kind' => 'turning', 'eraId' => 'era-1',
            'choices' => [
                'spread' => [
                    'id' => 'alex-1486.spread',
                    'effects' => [
                        'facts' => ['press.shared' => true],
                        'vars'  => ['technology' => 6, 'science' => 4, 'exchange' => 4, 'power' => -1],
                        'world' => [['id' => 'venetian-press', 'name' => 'The Venetian press', 'state' => 'printing Hero’s diagrams for every buyer']],
                    ],
                ],
                'keep' => [
                    'id' => 'alex-1486.keep',
                    'effects' => [
                        'facts' => ['press.held' => true],
                        'vars'  => ['technology' => 3, 'power' => 3, 'exchange' => -2],
                        'world' => [['id' => 'alexandrian-workshop', 'name' => 'The Alexandrian workshop', 'state' => 'building Hero’s engines in secret']],
                    ],
                ],
            ],
        ],
    ],

    /* What each Chapter I ending leaves behind when the player continues to Era II. */
    'endingSeeds' => [
        'city-of-mind' => [
            'facts' => ['library.survived' => true, 'library.open' => true],
            'vars'  => ['science' => 10, 'institution' => 10, 'exchange' => 10, 'technology' => 5],
            'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'still open, a university and a press']],
        ],
        'fortress-of-scrolls' => [
            'facts' => ['library.survived' => true, 'library.open' => false],
            'vars'  => ['science' => 2, 'institution' => 2, 'exchange' => -5, 'stability' => 5],
            'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'a guarded vault under the walls']],
        ],
        'quiet-workshop' => [
            'facts' => ['library.open' => true, 'workshop.secret' => true],
            'vars'  => ['science' => 6, 'institution' => 6, 'technology' => 8, 'power' => 3],
            'world' => [['id' => 'alexandrian-workshop', 'name' => 'The Alexandrian workshop', 'state' => 'still building engines, for the city alone']],
        ],
        'long-ember' => [
            'facts' => ['library.faded' => true],
            'vars'  => ['science' => 3, 'stability' => 2, 'exchange' => 2, 'institution' => -2],
            'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'a smaller reading room that still keeps a lamp lit']],
        ],
        'silent-archive' => [
            'facts' => ['library.sealed' => true, 'library.open' => false],
            'vars'  => ['science' => -5, 'institution' => 1, 'exchange' => -6, 'stability' => 3],
            'world' => [['id' => 'mouseion', 'name' => 'The Mouseion', 'state' => 'intact under lock, unread']],
        ],
    ],
];
