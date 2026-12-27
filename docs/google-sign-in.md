# WHAT IF? — Google sign-in setup (owner steps)

This page tells the site owner how to switch on **Sign in with Google** for WHAT IF?.
The code is already built: OAuth 2.0 authorisation code flow in plain PHP, no
Composer, no paid API. It is **off** until you paste a client id and secret.
While they are missing, the button is hidden and the account page says
"Google sign-in is off on this site."

You need a Google account and access to cPanel for the site.

## 1. Create a Google Cloud project

1. Open <https://console.cloud.google.com/> and sign in with the account that
   should own the app.
2. At the top, open the project list and choose **New project**.
3. Name it, for example `WHAT IF? sign-in`. Leave the location as it is and
   choose **Create**.
4. Wait for the project to be created, then select it in the project list.

## 2. Set up the OAuth consent screen

1. In the left menu open **APIs & Services → OAuth consent screen**
   (newer consoles call it **Google Auth Platform → Branding / Audience**).
2. Choose **External** (only people you allow can sign in while it is in
   testing) and choose **Create**.
3. Fill in:
   - **App name**: `WHAT IF?` (players see this on the Google screen)
   - **User support email**: your own email
   - **Developer contact email**: your own email
   - Logo, home page and privacy links are optional for this site.
4. Save and continue through **Scopes**. You do not need to add scopes by
   hand: the site asks only for `openid`, `email` and `profile`.
5. In **Audience** (or **Test users** while the app is in testing), add the
   Google addresses that may sign in while you test. For a public launch,
   choose **Publish app** later. Publishing a basic sign-in app with only
   these three scopes does not need a paid service; Google may show an
   "unverified app" warning until their review, which is normal.

## 3. Create the OAuth client

1. Open **APIs & Services → Credentials** and choose **Create credentials →
   OAuth client ID**.
2. **Application type**: `Web application`.
3. **Name**: for example `WHAT IF? website`.
4. Under **Authorised JavaScript origins** (optional) put the site origin:
   - `https://your-domain` for an install at the domain root
   - `https://your-domain` also for a folder install (the origin has no path)
5. Under **Authorised redirect URIs**, add the exact URL where the site lives:
   - Folder install, for example `public_html/whatif`:
     `https://your-domain/whatif/api/auth.php?action=google_callback`
   - Domain root install:
     `https://your-domain/api/auth.php?action=google_callback`
   It must match **exactly**: scheme `https`, host, folder and the query string.
   Google rejects any difference, including a missing `www.` or a trailing slash.
6. Choose **Create**. Copy the **Client ID** and the **Client secret**.

**For this live site (`https://whatif.muzamel.com`), use these exact values:**

- Authorised JavaScript origin: `https://whatif.muzamel.com`
- Authorised redirect URI: `https://whatif.muzamel.com/api/auth.php?action=google_callback`

## 4. Put the two values into the site settings

Use cPanel environment variables (preferred) or edit `includes/config.php`
(the same file that holds the database settings).

| Setting | Value |
| --- | --- |
| `WHATIF_GOOGLE_CLIENT_ID` | the Client ID from step 3 |
| `WHATIF_GOOGLE_CLIENT_SECRET` | the Client secret from step 3 |
| `WHATIF_SITE_URL` | `https://your-domain/whatif` (no trailing slash) |
| `WHATIF_GOOGLE_REDIRECT_URI` | optional; only needed if it differs from `WHATIF_SITE_URL` + `/api/auth.php?action=google_callback` |

Notes:

- `WHATIF_SITE_URL` is also used for the confirmation and password-reset links
  in email. Set it so those links use the public HTTPS address.
- On the live server these values are already stored in `includes/config.php`
  (file mode `600`) or in the host's environment variables. In Freebuff, save
  them under **Settings → Project settings → Secrets** as `GOOGLE_CLIENT_ID`
  and `GOOGLE_CLIENT_SECRET` so the assistant can add them without the secret
  appearing in chat.
- Never commit the secret to a repository, paste it into chat or email it.
- On a cPanel host the PHP extension `curl` is normally enabled. If it is not,
  the Google exchange cannot run and the page says the sign-in did not finish.

## 5. Test it

1. Open `https://your-domain/whatif/account.php` in a private window.
2. The button **Sign in with Google** must now be visible. If it is not, the
   two values are not reaching PHP: open `api/auth.php?action=csrf` and check
   `"google":true`.
3. Choose the button, pick a test Google account, and confirm the consent
   screen. You land on `account.php?signed_in=google`.
4. In phpMyAdmin check the `users` row: `google_sub` is filled, `email_verified`
   is `1`, and `email` is the Google address. A new account gets a username
   made from the email local part; the player can keep it.
5. Sign out, sign in with the button again: the same row is reused, not a new one.
6. If you get "Google sign-in did not finish", check the PHP error log and
   that the redirect URI in Google Cloud matches step 3 exactly.

## What the code checks

- The `state` value is random, kept in the visitor's own session, single use
  and valid for 10 minutes (CSRF protection for the callback).
- PKCE (S256) is used: a random verifier stays in the session and only its
  hash goes to Google, so a stolen authorisation code cannot be exchanged.
- If the visitor cancels on Google's screen, the account page says
  "Google sign-in was cancelled. Please try again." instead of a failure.
- The token exchange uses the client secret only on the server.
- Only a Google address with `email_verified: true` is accepted.
- An existing verified email account is linked by adding `google_sub`.
- If the local account was never verified, Google sign-in replaces its
  password with a random hash before linking, so someone who typed that
  address first cannot keep a password key to it.
- A new Google account gets `email_verified = 1` and a random password hash,
  so password sign-in is not possible for that account until the player sets
  one with "Forgot your password?".
- Disabled accounts are refused.
- No email address is returned by the public leaderboard or any other
  player's page.
