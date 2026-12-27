<?php
/**
 * WHAT IF? — make or remove an admin account (Phase 8 CLI).
 *
 *   php tools/make-admin.php you@example.com
 *       Promote an existing account to the admin role.
 *
 *   php tools/make-admin.php you@example.com --username=owner --password='long pass phrase'
 *       Create a new admin account if the email does not exist yet.
 *
 *   php tools/make-admin.php you@example.com --remove
 *       Remove the admin role.
 *
 * Reads the database settings from the WHATIF_DB_* environment variables or
 * includes/config.php. There is no default password: a new account must be
 * given one on the command line, or you can sign up in the browser first and
 * then promote that account with the first form. See docs/phase8-accounts.md.
 */
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    fwrite(STDERR, "Run this from the command line.\n");
    exit(1);
}
$root = dirname(__DIR__);
require_once $root . '/includes/accounts.php';

$args = array_slice($argv, 1);
$email = '';
$username = '';
$password = '';
$remove = false;
foreach ($args as $a) {
    if ($a === '--remove') {
        $remove = true;
    } elseif (str_starts_with($a, '--username=')) {
        $username = substr($a, strlen('--username='));
    } elseif (str_starts_with($a, '--password=')) {
        $password = substr($a, strlen('--password='));
    } elseif ($a !== '' && $a[0] !== '-' && $email === '') {
        $email = $a;
    }
}
$email = strtolower(trim($email));
if (!whatif_valid_email($email)) {
    fwrite(STDERR, "Usage: php tools/make-admin.php you@example.com [--username=name --password='...'] [--remove]\n");
    exit(2);
}
$db = whatif_db();
if ($db === null) {
    fwrite(STDERR, "The database is not configured or cannot be reached. Set WHATIF_DB_* first.\n");
    exit(1);
}

try {
    $user = whatif_find_user_by_email($db, $email);
    if ($remove) {
        if ($user === null) {
            fwrite(STDERR, "No account uses that email address.\n");
            exit(1);
        }
        $db->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([(int) $user['id']]);
        echo 'Admin role removed from ' . $user['username'] . ' (' . $email . ").\n";
        exit(0);
    }
    if ($user !== null) {
        $db->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([(int) $user['id']]);
        echo 'Admin role granted to ' . $user['username'] . ' (' . $email . ").\n";
        exit(0);
    }
    if ($password === '') {
        fwrite(STDERR, "No account uses that email address. Sign up first, or add --username=name --password='...' to create one.\n");
        exit(1);
    }
    if (whatif_username_error($username) !== null) {
        fwrite(STDERR, "A new admin account needs --username= (3 to 20 letters, numbers or underscore; not a reserved or offensive name).\n");
        exit(1);
    }
    if (!whatif_password_allowed($password)) {
        fwrite(STDERR, "The password needs at least 10 characters and must not be a common password.\n");
        exit(1);
    }
    $dupe = $db->prepare('SELECT 1 FROM users WHERE username = ? LIMIT 1');
    $dupe->execute([$username]);
    if ($dupe->fetch() !== false) {
        fwrite(STDERR, "That username is already taken.\n");
        exit(1);
    }
    $db->prepare(
        "INSERT INTO users (email, email_key, display_name, username, password_hash, role, status, email_verified, email_verified_at, created_at, last_seen)
         VALUES (?, ?, ?, ?, ?, 'admin', 'active', 1, UTC_TIMESTAMP(), UTC_TIMESTAMP(), UTC_TIMESTAMP())"
    )->execute([$email, whatif_email_key($email), $username, $username, password_hash($password, PASSWORD_DEFAULT)]);
    echo 'Created admin account ' . $username . ' (' . $email . ").\n";
} catch (Throwable $e) {
    fwrite(STDERR, 'Failed: ' . $e->getMessage() . "\n");
    exit(1);
}
