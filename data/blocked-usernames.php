<?php
/**
 * WHAT IF? — username blocklist (Phase 8).
 *
 * reserved: whole names (compared lower-case) that belong to the site or to
 *           roles, never to a player.
 * offensive: a small list of words refused anywhere inside a username
 *            (lower-case, punctuation removed). Keep it short and clear.
 * Add entries at the end. See docs/phase8-accounts.md.
 */
declare(strict_types=1);

return [
    'reserved' => [
        'admin', 'administrator', 'admin1', 'admin_', 'whatif', 'whatif_', 'whatifadmin',
        'buffy', 'root', 'system', 'sysadmin', 'moderator', 'mod', 'staff', 'official',
        'support', 'webmaster', 'hostmaster', 'postmaster', 'owner', 'founder', 'manager',
        'null', 'undefined', 'anonymous', 'guest', 'login', 'logout', 'signin', 'signup',
        'register', 'account', 'accounts', 'settings', 'profile', 'leaderboard', 'board',
        'api', 'www', 'http', 'https', 'html', 'php', 'mysql', 'database', 'server',
        'whatif_site', 'whatif_official', 'the_whatif', 'what_if', 'whatif_team', 'whatifteam',
        'history', 'historian', 'editor', 'service', 'help', 'helpdesk', 'ops', 'dev',
    ],
    'offensive' => [
        'fuck', 'shit', 'bitch', 'cunt', 'asshole', 'bastard', 'dickhead', 'whore',
        'slut', 'nigger', 'nigga', 'faggot', 'retard', 'wanker', 'twat', 'prick',
        'kys', 'rape', 'rapist', 'pedo', 'paedo', 'molest', 'nazi', 'hitler',
        'kkk', 'terrorist', 'stalin', 'putin', 'trump', 'biden', 'obama',
        'porn', 'porno', 'hentai', 'sexcam', 'escort', 'hooker', 'dildo', 'penis',
        'vagina', 'anus', 'cum', 'jizz', 'boob', 'tits',
    ],
];
