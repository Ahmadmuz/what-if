<?php
/**
 * WHAT IF? — accounts API (optional; needs MySQL). Phase 8.
 *
 * GET  api/auth.php?action=csrf            -> {ok, csrf, db, user}
 * GET  api/auth.php?action=me              -> {ok, user|null}
 * GET  api/auth.php?action=google_start    -> redirect to Google (OAuth 2.0 code flow)
 * GET  api/auth.php?action=google_callback -> Google returns here; signs in or creates
 * POST api/auth.php?action=register        {email, username?, displayName, password, csrf}
 * POST api/auth.php?action=login           {email, password, csrf}
 * POST api/auth.php?action=logout          {csrf}
 * POST api/auth.php?action=resend_verify   {csrf}            (signed in)
 * POST api/auth.php?action=forgot          {email, csrf}     (always the same answer)
 * POST api/auth.php?action=reset           {token, password, csrf}
 *
 * CSRF token: header X-CSRF-Token, or JSON / form field "csrf".
 * With no database configured the endpoints still check CSRF and input,
 * then answer 503 {ok:false, error:"db_not_configured"}.
 * See docs/backend.md and docs/phase8-accounts.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/accounts.php';

$isForm = whatif_is_form_post();
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$body   = [];
$repostEmail = '';
$repostUsername = '';

try {
    $body   = $method === 'POST' ? whatif_request_body() : [];
    $action = (string) ($_GET['action'] ?? ($body['action'] ?? ''));
    if (!is_string($action)) {
        $action = '';
    }

    if ($action === 'csrf' || $action === 'me') {
        if ($method !== 'GET') {
            whatif_fail(405, 'method_not_allowed');
        }
        whatif_session_start();
        $db   = whatif_db();
        $user = $db ? whatif_current_user() : null;

        if ($action === 'csrf') {
            whatif_json_out(200, [
                'ok'                 => true,
                'csrf'               => whatif_csrf_token(),
                'db'                 => $db !== null,
                'user'               => $user,
                'google'             => whatif_google_configured(),
                'mailConfigured'     => whatif_mail_configured(),
            ]);
        }
        whatif_json_out(200, ['ok' => true, 'user' => $user]);
    }

    /* ---- Google sign-in (GET redirects; no state change without CSRF because
       the callback only creates a session from a state value held in this
       visitor's own session cookie, and sign-in itself uses a new session id). ---- */
    if ($action === 'google_start') {
        if ($method !== 'GET') {
            whatif_fail(405, 'method_not_allowed');
        }
        whatif_session_start();
        if (!whatif_google_configured()) {
            header('Location: ../account.php?error=google_off', true, 303);
            exit;
        }
        whatif_ip_throttle_check('google_start', 60, 600, true);
        $state = bin2hex(random_bytes(16));
        [$verifier, $challenge] = whatif_google_pkce();
        $_SESSION['whatif_google_state'] = $state;
        $_SESSION['whatif_google_state_at'] = time();
        $_SESSION['whatif_google_verifier'] = $verifier;
        header('Location: ' . whatif_google_auth_url($state, $challenge), true, 302);
        exit;
    }

    if ($action === 'google_callback') {
        if ($method !== 'GET') {
            whatif_fail(405, 'method_not_allowed');
        }
        whatif_session_start();
        $state = is_string($_GET['state'] ?? null) ? $_GET['state'] : '';
        $code  = is_string($_GET['code'] ?? null) ? $_GET['code'] : '';
        $denied = is_string($_GET['error'] ?? null) && $_GET['error'] !== '';
        $want  = is_string($_SESSION['whatif_google_state'] ?? null) ? $_SESSION['whatif_google_state'] : '';
        $at    = (int) ($_SESSION['whatif_google_state_at'] ?? 0);
        $verifier = is_string($_SESSION['whatif_google_verifier'] ?? null) ? $_SESSION['whatif_google_verifier'] : '';
        unset($_SESSION['whatif_google_state'], $_SESSION['whatif_google_state_at'], $_SESSION['whatif_google_verifier']);
        if (!whatif_google_configured() || $state === '' || $want === '' || !hash_equals($want, $state)
            || time() - $at > 600) {
            header('Location: ../account.php?error=google_failed', true, 303);
            exit;
        }
        if ($denied) {
            header('Location: ../account.php?error=google_cancelled', true, 303);
            exit;
        }
        if ($code === '') {
            header('Location: ../account.php?error=google_failed', true, 303);
            exit;
        }
        whatif_ip_throttle_check('google_cb', 60, 600, true);
        $db = whatif_db();
        if ($db === null) {
            header('Location: ../account.php?error=google_failed', true, 303);
            exit;
        }
        $tokenFields = [
            'code'          => $code,
            'client_id'     => whatif_config_str('google_client_id'),
            'client_secret' => whatif_config_str('google_client_secret'),
            'redirect_uri'  => whatif_google_redirect_uri(),
            'grant_type'    => 'authorization_code',
        ];
        if ($verifier !== '') {
            $tokenFields['code_verifier'] = $verifier;
        }
        $token = whatif_http('POST', 'https://oauth2.googleapis.com/token', $tokenFields, ['Accept: application/json']);
        $access = is_array($token) && is_string($token['access_token'] ?? null) ? $token['access_token'] : '';
        if ($access === '') {
            error_log('WHAT IF? Google token exchange failed');
            header('Location: ../account.php?error=google_failed', true, 303);
            exit;
        }
        $info = whatif_http('GET', 'https://openidconnect.googleapis.com/v1/userinfo', [], [
            'Authorization: Bearer ' . $access,
            'Accept: application/json',
        ]);
        $gEmail = is_array($info) && is_string($info['email'] ?? null) ? strtolower(trim($info['email'])) : '';
        $gSub   = is_array($info) && is_string($info['sub'] ?? null) ? $info['sub'] : '';
        $gName  = is_array($info) && is_string($info['name'] ?? null) ? trim($info['name']) : '';
        $gVerified = is_array($info) && ($info['email_verified'] === true || $info['email_verified'] === 'true');
        if ($gEmail === '' || $gSub === '' || !$gVerified || !whatif_valid_email($gEmail)) {
            error_log('WHAT IF? Google userinfo refused: missing verified email');
            header('Location: ../account.php?error=google_failed', true, 303);
            exit;
        }
        $row = null;
        try {
            $sel = $db->prepare('SELECT * FROM users WHERE google_sub = ? LIMIT 1');
            $sel->execute([$gSub]);
            $row = $sel->fetch() ?: null;
            if ($row === null) {
                $row = whatif_find_user_by_email($db, $gEmail);
                if ($row !== null) {
                    if ((string) ($row['status'] ?? 'active') !== 'active') {
                        header('Location: ../account.php?error=account_disabled', true, 303);
                        exit;
                    }
                    /* Google has verified this address. If the local account had never
                       proved it, replace its password so whoever typed that address first
                       cannot keep a key to the account. */
                    if ((int) ($row['email_verified'] ?? 0) !== 1) {
                        $up = $db->prepare(
                            'UPDATE users SET google_sub = COALESCE(NULLIF(google_sub, \'\'), ?),
                                    email_verified = 1, email_verified_at = COALESCE(email_verified_at, UTC_TIMESTAMP()),
                                    password_hash = ?
                             WHERE id = ?'
                        );
                        $up->execute([$gSub, password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), (int) $row['id']]);
                        $row = whatif_find_user($db, (int) $row['id']);
                    } elseif (empty($row['google_sub'])) {
                        $up = $db->prepare('UPDATE users SET google_sub = ? WHERE id = ?');
                        $up->execute([$gSub, (int) $row['id']]);
                        $row = whatif_find_user($db, (int) $row['id']);
                    }
                } else {
                    $username = whatif_generate_username($db, strstr($gEmail, '@', true) ?: $gEmail);
                    $display  = $gName !== '' ? mb_substr($gName, 0, 60) : $username;
                    $ins = $db->prepare(
                        'INSERT INTO users (email, email_key, display_name, username, password_hash, role, status, email_verified, email_verified_at, google_sub, created_at, last_seen)
                         VALUES (?, ?, ?, ?, ?, \'user\', \'active\', 1, UTC_TIMESTAMP(), ?, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
                    );
                    $ins->execute([
                        $gEmail, whatif_email_key($gEmail), $display, $username,
                        password_hash(bin2hex(random_bytes(24)), PASSWORD_DEFAULT), $gSub,
                    ]);
                    $row = whatif_find_user($db, (int) $db->lastInsertId());
                }
            }
        } catch (Throwable $e) {
            error_log('WHAT IF? Google sign-in failed: ' . $e->getMessage());
            header('Location: ../account.php?error=google_failed', true, 303);
            exit;
        }
        if ($row === null || (string) ($row['status'] ?? 'active') !== 'active') {
            header('Location: ../account.php?error=account_disabled', true, 303);
            exit;
        }
        whatif_login_user((int) $row['id']);
        whatif_note_login($db, (int) $row['id']);
        header('Location: ../account.php?signed_in=google', true, 303);
        exit;
    }

    if (!in_array($action, ['register', 'login', 'logout', 'resend_verify', 'forgot', 'reset'], true)) {
        whatif_fail(404, 'unknown_action');
    }

    /* ---- Everything below is a POST with CSRF protection. ---- */
    if ($method !== 'POST') {
        whatif_fail(405, 'method_not_allowed');
    }
    whatif_csrf_verify($body);
    $db = whatif_db();

    if ($action === 'logout') {
        if ($db !== null) {
            whatif_note_logout($db);
        }
        whatif_logout_user();
        if ($isForm) {
            header('Location: ../account.php?signed_out=1', true, 303);
            exit;
        }
        whatif_json_out(200, ['ok' => true]);
    }

    if ($action === 'register') {
        $email        = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
        $name         = is_string($body['displayName'] ?? null) ? trim($body['displayName']) : trim(whatif_str($body['display_name'] ?? ''));
        $usernameRaw  = is_string($body['username'] ?? null) ? trim($body['username']) : '';
        $password     = $body['password'] ?? null;
        $repostEmail  = $email;
        $repostUsername = $usernameRaw;

        if (!whatif_valid_email($email)) {
            whatif_fail(400, 'invalid_email');
        }
        $blockReason = whatif_email_block_reason($email);
        if ($blockReason !== null) {
            whatif_fail(400, $blockReason);
        }
        if ($usernameRaw !== '') {
            $unameErr = whatif_username_error($usernameRaw);
            if ($unameErr !== null) {
                whatif_fail(400, $unameErr);
            }
        }
        if (!whatif_valid_name($name)) {
            whatif_fail(400, 'invalid_name');
        }
        if (!whatif_password_allowed($password)) {
            whatif_fail(400, 'weak_password');
        }
        $localPart = strstr($email, '@', true) ?: '';
        if (strtolower((string) $password) === strtolower($localPart) || ($usernameRaw !== '' && strtolower((string) $password) === strtolower($usernameRaw))) {
            whatif_fail(400, 'weak_password');
        }
        whatif_throttle_check('register', 5, 600);
        whatif_ip_throttle_check('register', 20, 3600, true);   /* 20 new-account attempts per hour per address */
        if ($db === null) {
            /* Not set up at all, or set up but the server cannot be reached. */
            whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
        }

        /* One account per canonical address: a +alias is not a new account. */
        $emailKey = whatif_email_key($email);
        try {
            $dupe = $db->prepare('SELECT id FROM users WHERE email_key = ? OR email = ? LIMIT 1');
            $dupe->execute([$emailKey, $email]);
            if ($dupe->fetch() !== false) {
                whatif_fail(409, 'email_taken');
            }
            if ($usernameRaw !== '') {
                $u = $db->prepare('SELECT id FROM users WHERE username = ? LIMIT 1');
                $u->execute([$usernameRaw]);
                if ($u->fetch() !== false) {
                    whatif_fail(409, 'username_taken');
                }
                $username = $usernameRaw;
            } else {
                /* Older clients that send no username get one made from the email. */
                $username = whatif_generate_username($db, $localPart !== '' ? $localPart : $name);
            }
            $stmt = $db->prepare(
                'INSERT INTO users (email, email_key, display_name, username, password_hash, role, status, email_verified, created_at, last_seen)
                 VALUES (?, ?, ?, ?, ?, \'user\', \'active\', 0, UTC_TIMESTAMP(), UTC_TIMESTAMP())'
            );
            $stmt->execute([
                $email, $emailKey, $name, $username, password_hash((string) $password, PASSWORD_DEFAULT),
            ]);
        } catch (WhatifHttpError $e) {
            whatif_throttle_fail('register');
            throw $e;
        } catch (PDOException $e) {
            whatif_throttle_fail('register');
            if ($e->getCode() === '23000') {
                $msg = $e->getMessage();
                if (stripos($msg, 'username') !== false) {
                    whatif_fail(409, 'username_taken');
                }
                whatif_fail(409, 'email_taken');
            }
            error_log('WHAT IF? register failed: ' . $e->getMessage());
            whatif_fail(500, 'server_error');
        }

        $uid  = (int) $db->lastInsertId();
        $row  = whatif_find_user($db, $uid) ?? ['id' => $uid, 'email' => $email, 'display_name' => $name, 'username' => $username];
        $sent = false;
        try {
            $sent = whatif_send_verification($db, $row + ['username' => $username]);
        } catch (Throwable $e) {
            error_log('WHAT IF? verification mail failed: ' . $e->getMessage());
        }
        whatif_login_user($uid);
        whatif_note_login($db, $uid);
        whatif_throttle_reset('register');
        if ($isForm) {
            header('Location: ../account.php?registered=1', true, 303);
            exit;
        }
        whatif_json_out(201, [
            'ok'               => true,
            'user'             => whatif_user_public($row + ['username' => $username, 'email_verified' => 0]),
            'verificationSent' => $sent,
            'mailConfigured'   => whatif_mail_configured(),
        ]);
    }

    if ($action === 'forgot') {
        $email = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
        $repostEmail = $email;
        if (!whatif_valid_email($email)) {
            whatif_fail(400, 'invalid_email');
        }
        whatif_throttle_check('forgot', 5, 600);
        whatif_ip_throttle_check('forgot', 10, 3600);
        if ($db === null) {
            whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
        }
        $row = null;
        try {
            $row = whatif_find_user_by_email($db, $email);
            if ($row !== null && (string) ($row['status'] ?? 'active') === 'active') {
                whatif_send_reset($db, $row);
            }
        } catch (Throwable $e) {
            error_log('WHAT IF? forgot failed: ' . $e->getMessage());
            /* same generic answer */
        }
        if ($isForm) {
            header('Location: ../account.php?reset_sent=1', true, 303);
            exit;
        }
        whatif_json_out(200, [
            'ok'             => true,
            'mailConfigured' => whatif_mail_configured(),
            'message'        => 'If that email has an account, a reset link has been sent.',
        ]);
    }

    if ($action === 'reset') {
        $token    = is_string($body['token'] ?? null) ? trim($body['token']) : '';
        $password = $body['password'] ?? null;
        if (!whatif_valid_password($password) || !whatif_password_allowed($password)) {
            whatif_fail(400, 'weak_password');
        }
        whatif_throttle_check('reset', 10, 600);
        whatif_ip_throttle_check('reset', 20, 3600);
        if ($db === null) {
            whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
        }
        $uid = whatif_token_consume($db, 'reset', $token);
        if ($uid === null) {
            whatif_fail(400, 'invalid_token');
        }
        $row = whatif_find_user($db, $uid);
        if ($row === null || (string) ($row['status'] ?? 'active') !== 'active') {
            whatif_fail(400, 'invalid_token');
        }
        if (strtolower((string) $password) === strtolower((string) $row['username'])
            || strtolower((string) $password) === strtolower((string) strstr((string) $row['email'], '@', true))) {
            whatif_fail(400, 'weak_password');
        }
        try {
            $up = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
            $up->execute([password_hash((string) $password, PASSWORD_DEFAULT), $uid]);
            /* Any other reset link for this account stops working. */
            $kill = $db->prepare('UPDATE email_tokens SET used_at = UTC_TIMESTAMP() WHERE user_id = ? AND purpose = \'reset\' AND used_at IS NULL');
            $kill->execute([$uid]);
            $sess = $db->prepare('DELETE FROM user_sessions WHERE user_id = ?');
            $sess->execute([$uid]);
        } catch (Throwable $e) {
            error_log('WHAT IF? reset failed: ' . $e->getMessage());
            whatif_fail(500, 'server_error');
        }
        whatif_session_start();
        if ((int) ($_SESSION['whatif_user_id'] ?? 0) === $uid) {
            whatif_logout_user();
        }
        if ($isForm) {
            header('Location: ../account.php?reset_done=1', true, 303);
            exit;
        }
        whatif_json_out(200, ['ok' => true]);
    }

    if ($action === 'resend_verify') {
        whatif_throttle_check('resend_verify', 5, 600);
        whatif_ip_throttle_check('resend_verify', 10, 3600);
        if ($db === null) {
            whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
        }
        $user = whatif_current_user();
        if ($user === null) {
            whatif_fail(401, 'not_logged_in');
        }
        if ($user['emailVerified']) {
            whatif_fail(400, 'already_verified');
        }
        $sent = false;
        try {
            $sent = whatif_send_verification($db, $user);
        } catch (Throwable $e) {
            error_log('WHAT IF? resend verify failed: ' . $e->getMessage());
        }
        if ($isForm) {
            header('Location: ../account.php?verification_sent=1', true, 303);
            exit;
        }
        whatif_json_out(200, ['ok' => true, 'sent' => $sent, 'mailConfigured' => whatif_mail_configured()]);
    }

    /* ---- login ---- */
    $email    = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
    $repostEmail = $email;
    $password = $body['password'] ?? null;
    if ($email === '' || !is_string($password) || $password === '') {
        whatif_fail(400, 'missing_credentials');
    }
    whatif_throttle_check('login', 5, 600);
    whatif_ip_throttle_check('login', 30, 600);   /* 30 failed sign-ins per 10 minutes per address */
    if ($db === null) {
        whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
    }

    try {
        $stmt = $db->prepare('SELECT * FROM users WHERE email_key = ? OR email = ? LIMIT 1');
        $stmt->execute([whatif_email_key($email), $email]);
        $row = $stmt->fetch();
    } catch (PDOException $e) {
        error_log('WHAT IF? login lookup failed: ' . $e->getMessage());
        whatif_fail(503, 'db_unavailable');
    }
    $ok  = $row !== false && password_verify($password, (string) $row['password_hash']);

    if (!$ok) {
        if ($row === false) {
            /* Spend the same time as a real check so timing does not reveal which emails exist. */
            password_verify($password, '$2y$10$usesomesillystringfore7hnbRJHxXVLeakoG8K30oukPsA.ztMG');
        }
        whatif_throttle_fail('login');
        whatif_ip_throttle_record('login', 600);
        /* Same answer whether the email exists or the password is wrong. */
        whatif_fail(401, 'invalid_credentials');
    }
    if ((string) ($row['status'] ?? 'active') !== 'active') {
        whatif_throttle_fail('login');
        whatif_fail(403, 'account_disabled');
    }

    if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
        $up = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $up->execute([password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]);
    }
    whatif_login_user((int) $row['id']);
    whatif_note_login($db, (int) $row['id']);
    whatif_throttle_reset('login');
    if ($isForm) {
        header('Location: ../account.php?signed_in=1', true, 303);
        exit;
    }
    whatif_json_out(200, ['ok' => true, 'user' => whatif_user_public($row)]);
} catch (WhatifHttpError $e) {
    if ($isForm && $method === 'POST') {
        $qs = 'error=' . rawurlencode($e->error);
        if ($repostEmail !== '' && whatif_valid_email($repostEmail)) {
            $qs .= '&email=' . rawurlencode($repostEmail);
        }
        if ($repostUsername !== '') {
            $qs .= '&username=' . rawurlencode($repostUsername);
        }
        $back = in_array($action ?? '', ['reset'], true) ? '../account.php?' . $qs : '../account.php?' . $qs;
        header('Location: ' . $back, true, 303);
        exit;
    }
    whatif_json_out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? auth error: ' . $e->getMessage());
    whatif_json_out(500, ['ok' => false, 'error' => 'server_error']);
}
