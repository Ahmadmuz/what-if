<?php
/**
 * WHAT IF? — accounts API (optional; needs MySQL).
 *
 *   GET  api/auth.php?action=csrf   -> {ok, csrf, db, user}
 *   GET  api/auth.php?action=me     -> {ok, user|null}
 *   POST api/auth.php?action=register  {email, displayName, password, csrf}
 *   POST api/auth.php?action=login     {email, password, csrf}
 *   POST api/auth.php?action=logout    {csrf}
 *
 * CSRF token: header X-CSRF-Token, or JSON / form field "csrf".
 * With no database configured the endpoint still checks CSRF and input,
 * then answers 503 {ok:false, error:"db_not_configured"}.
 * See docs/backend.md.
 */
declare(strict_types=1);

require_once __DIR__ . '/../includes/auth.php';

$isForm = whatif_is_form_post();
$method = (string) ($_SERVER['REQUEST_METHOD'] ?? 'GET');
$body   = [];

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
                'ok'   => true,
                'csrf' => whatif_csrf_token(),
                'db'   => $db !== null,
                'user' => $user,
            ]);
        }
        whatif_json_out(200, ['ok' => true, 'user' => $user]);
    }

    if (!in_array($action, ['register', 'login', 'logout'], true)) {
        whatif_fail(404, 'unknown_action');
    }

    /* ---- Everything below is a POST with CSRF protection. ---- */
    if ($method !== 'POST') {
        whatif_fail(405, 'method_not_allowed');
    }
    whatif_csrf_verify($body);
    $db = whatif_db();

    if ($action === 'logout') {
        whatif_logout_user();
        if ($isForm) {
            header('Location: ../account.php?signed_out=1', true, 303);
            exit;
        }
        whatif_json_out(200, ['ok' => true]);
    }

    if ($action === 'register') {
        $email    = is_string($body['email'] ?? null) ? strtolower(trim($body['email'])) : '';
        $name     = is_string($body['displayName'] ?? null) ? trim($body['displayName']) : trim(whatif_str($body['display_name'] ?? ''));
        $password = $body['password'] ?? null;

        if (!whatif_valid_email($email)) {
            whatif_fail(400, 'invalid_email');
        }
        if (!whatif_valid_name($name)) {
            whatif_fail(400, 'invalid_name');
        }
        if (!whatif_valid_password($password)) {
            whatif_fail(400, 'weak_password');
        }
        whatif_throttle_check('register', 5, 600);
        whatif_ip_throttle_check('register', 20, 3600, true);   /* 20 new-account attempts per hour per address */
        if ($db === null) {
            /* Not set up at all, or set up but the server cannot be reached. */
            whatif_fail(503, whatif_db_configured() ? 'db_unavailable' : 'db_not_configured');
        }

        try {
            $stmt = $db->prepare('INSERT INTO users (email, display_name, password_hash) VALUES (?, ?, ?)');
            $stmt->execute([$email, $name, password_hash($password, PASSWORD_DEFAULT)]);
        } catch (PDOException $e) {
            whatif_throttle_fail('register');
            if ($e->getCode() === '23000') {
                whatif_fail(409, 'email_taken');
            }
            error_log('WHAT IF? register failed: ' . $e->getMessage());
            whatif_fail(500, 'server_error');
        }

        whatif_login_user((int) $db->lastInsertId());
        whatif_throttle_reset('register');
        if ($isForm) {
            header('Location: ../account.php?registered=1', true, 303);
            exit;
        }
        whatif_json_out(201, ['ok' => true, 'user' => whatif_current_user()]);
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
        $stmt = $db->prepare('SELECT id, email, display_name, password_hash FROM users WHERE email = ? LIMIT 1');
        $stmt->execute([$email]);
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

    if (password_needs_rehash((string) $row['password_hash'], PASSWORD_DEFAULT)) {
        $up = $db->prepare('UPDATE users SET password_hash = ? WHERE id = ?');
        $up->execute([password_hash($password, PASSWORD_DEFAULT), (int) $row['id']]);
    }
    whatif_login_user((int) $row['id']);
    whatif_throttle_reset('login');
    if ($isForm) {
        header('Location: ../account.php?signed_in=1', true, 303);
        exit;
    }
    whatif_json_out(200, ['ok' => true, 'user' => whatif_user_public($row)]);
} catch (WhatifHttpError $e) {
    if ($isForm && $method === 'POST') {
        $qs = 'error=' . rawurlencode($e->error);
        if (isset($repostEmail) && whatif_valid_email($repostEmail)) {
            $qs .= '&email=' . rawurlencode($repostEmail);
        }
        header('Location: ../account.php?' . $qs, true, 303);
        exit;
    }
    whatif_json_out($e->status, ['ok' => false, 'error' => $e->error] + $e->extra);
} catch (Throwable $e) {
    error_log('WHAT IF? auth error: ' . $e->getMessage());
    whatif_json_out(500, ['ok' => false, 'error' => 'server_error']);
}
