<?php
/**
 * WHAT IF? — site settings (optional services).
 *
 * Copy this file's values into your cPanel environment, or edit the defaults.
 * Leave WHATIF_DB_NAME empty to run without a database (timeline is then kept in
 * the visitor's browser only). Nothing in the site requires MySQL to render.
 *
 * Most cPanel hosts use host "localhost" with no port. WHATIF_DB_PORT and
 * WHATIF_DB_SOCKET are optional and only needed for a remote database server
 * or a non-default socket path.
 *
 * Phase 8 settings (all optional; see docs/cpanel-deployment.md):
 *   WHATIF_ADMIN_EMAIL        first admin account by email (no default password)
 *   WHATIF_MAIL_ENABLED       "1" to send mail with PHP mail(); off by default
 *   WHATIF_MAIL_FROM          From address for account mail, e.g. no-reply@your-domain
 *   WHATIF_MAIL_FROM_NAME     From name, e.g. WHAT IF?
 *   WHATIF_MAIL_HOST          Optional host name for the mail greeting / docs
 *   WHATIF_MAIL_LOG           Optional file path where the server logs mail
 *                             when mail is off (owner testing only)
 *   WHATIF_SITE_URL           Public base URL, e.g. https://your-domain/whatif
 *                             (used for links in mail and the Google redirect)
 *   WHATIF_GOOGLE_CLIENT_ID   Google OAuth 2.0 client id
 *   WHATIF_GOOGLE_CLIENT_SECRET  Google OAuth 2.0 client secret
 *   WHATIF_GOOGLE_REDIRECT_URI   Optional; defaults to <site-url>/api/auth.php?action=google_callback
 */
return [
    'host'    => getenv('WHATIF_DB_HOST') ?: 'localhost',
    'port'    => getenv('WHATIF_DB_PORT') ?: '',
    'socket'  => getenv('WHATIF_DB_SOCKET') ?: '',
    'name'    => getenv('WHATIF_DB_NAME') ?: '',
    'user'    => getenv('WHATIF_DB_USER') ?: '',
    'pass'    => getenv('WHATIF_DB_PASS') ?: '',
    'charset' => 'utf8mb4',

    'admin_email'        => getenv('WHATIF_ADMIN_EMAIL') ?: '',
    'mail_enabled'       => getenv('WHATIF_MAIL_ENABLED') === '1',
    'mail_from'          => getenv('WHATIF_MAIL_FROM') ?: '',
    'mail_from_name'     => getenv('WHATIF_MAIL_FROM_NAME') ?: 'WHAT IF?',
    'mail_host'          => getenv('WHATIF_MAIL_HOST') ?: '',
    'mail_log'           => getenv('WHATIF_MAIL_LOG') ?: '',
    'site_url'           => rtrim(getenv('WHATIF_SITE_URL') ?: '', '/'),
    'google_client_id'   => getenv('WHATIF_GOOGLE_CLIENT_ID') ?: '',
    'google_client_secret' => getenv('WHATIF_GOOGLE_CLIENT_SECRET') ?: '',
    'google_redirect_uri' => getenv('WHATIF_GOOGLE_REDIRECT_URI') ?: '',
];
