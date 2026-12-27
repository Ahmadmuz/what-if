<?php
/**
 * WHAT IF? — admin actions (Phase 8). POST only, admin only, CSRF and a
 * confirm step on every action. Each action is written to admin_log.
 */
declare(strict_types=1);
require_once __DIR__ . '/_guard.php';

if ((string) ($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: players.php', true, 303);
    exit;
}

$body = $_POST;
try {
    whatif_csrf_verify($body);
} catch (WhatifHttpError $e) {
    http_response_code(403);
    whatif_admin_html_head('Security check failed', 'players');
    echo '<h1>Security check failed</h1><p class="adm-lede">The form had expired. Go back and try again. <a href="players.php">Players</a>.</p>';
    whatif_admin_html_foot();
    exit;
}

$action = is_string($body['action'] ?? null) ? $body['action'] : '';
$targetId = isset($body['id']) && is_numeric($body['id']) ? (int) $body['id'] : 0;
$confirm = is_string($body['confirm'] ?? null) ? $body['confirm'] : '';

if (!in_array($action, ['disable', 'enable', 'role_on', 'role_off', 'delete'], true) || $targetId <= 0) {
    header('Location: players.php?msg=missing', true, 303);
    exit;
}
if ($confirm !== '1') {
    header('Location: player.php?id=' . $targetId . '&msg=confirm', true, 303);
    exit;
}

$target = whatif_find_user($adminDb, $targetId);
if ($target === null) {
    header('Location: players.php?msg=missing', true, 303);
    exit;
}
$tUsername = (string) $target['username'];
$isSelf = $targetId === (int) $adminUser['id'];

/* Self-protection: an admin cannot lock out or delete their own account. */
if ($isSelf && in_array($action, ['disable', 'role_off', 'delete'], true)) {
    header('Location: player.php?id=' . $targetId . '&msg=self', true, 303);
    exit;
}

try {
    $msg = '';
    if ($action === 'disable') {
        $adminDb->prepare("UPDATE users SET status = 'disabled' WHERE id = ?")->execute([$targetId]);
        whatif_admin_log($adminDb, $adminUser, 'disable', $targetId, $tUsername, 'Disabled account ' . $tUsername);
        $msg = 'disabled';
    } elseif ($action === 'enable') {
        $adminDb->prepare("UPDATE users SET status = 'active' WHERE id = ?")->execute([$targetId]);
        whatif_admin_log($adminDb, $adminUser, 'enable', $targetId, $tUsername, 'Re-enabled account ' . $tUsername);
        $msg = 'enabled';
    } elseif ($action === 'role_on') {
        $adminDb->prepare("UPDATE users SET role = 'admin' WHERE id = ?")->execute([$targetId]);
        whatif_admin_log($adminDb, $adminUser, 'role_on', $targetId, $tUsername, 'Granted admin role to ' . $tUsername);
        $msg = 'role_on';
    } elseif ($action === 'role_off') {
        $adminDb->prepare("UPDATE users SET role = 'user' WHERE id = ?")->execute([$targetId]);
        whatif_admin_log($adminDb, $adminUser, 'role_off', $targetId, $tUsername, 'Removed admin role from ' . $tUsername);
        $msg = 'role_off';
    } elseif ($action === 'delete') {
        /* Foreign keys with ON DELETE CASCADE remove play data, threads and runs. */
        $adminDb->prepare('DELETE FROM users WHERE id = ?')->execute([$targetId]);
        whatif_admin_log($adminDb, $adminUser, 'delete', null, $tUsername, 'Deleted account and play data for ' . $tUsername);
        header('Location: players.php?msg=deleted', true, 303);
        exit;
    }
    header('Location: player.php?id=' . $targetId . '&msg=' . $msg, true, 303);
    exit;
} catch (Throwable $e) {
    error_log('WHAT IF? admin action failed: ' . $e->getMessage());
    http_response_code(500);
    whatif_admin_html_head('Action failed', 'players');
    echo '<h1>Action failed</h1><p class="adm-lede">The database refused the change. Check the PHP error log. <a href="player.php?id=' . (int) $targetId . '">Back</a>.</p>';
    whatif_admin_html_foot();
    exit;
}
