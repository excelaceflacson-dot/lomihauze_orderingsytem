<?php
declare(strict_types=1);
defined('LOMI_ROOT') || exit; // only runs when opened through index.php

/*
 * staff.php – who is signed in, and the form token.
 *
 * Guests can look at the kitchen board and lists (when settings allow it).
 * Taking orders, recording payments and every other change needs a staff sign-in.
 */

const MAX_TRIES = 5;          // wrong passwords allowed before a pause
const PAUSE_SECONDS = 300;    // 5 minutes

function start_staff_session(): void
{
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('lomihouse_staff');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,       // only sent over HTTPS when the site uses HTTPS
        'httponly' => true,       // JavaScript cannot read the session cookie
        'samesite' => 'Lax',      // other websites cannot send forms with it
    ]);
    session_start();
    if (empty($_SESSION['form_token'])) {
        $_SESSION['form_token'] = bin2hex(random_bytes(32));
    }
}

function is_staff(): bool
{
    return isset($_SESSION['staff_name']);
}

/** Hidden field that every form sends back. A form from another website cannot know it (CSRF protection). */
function token_field(): string
{
    return '<input type="hidden" name="token" value="' . e($_SESSION['form_token']) . '">';
}

function token_is_valid(): bool
{
    return is_string($_POST['token'] ?? null) && hash_equals($_SESSION['form_token'], $_POST['token']);
}

/** True when the page is opened on the same computer (XAMPP), not over the internet. */
function on_this_computer(): bool
{
    return in_array($_SERVER['REMOTE_ADDR'] ?? '', ['127.0.0.1', '::1'], true);
}

/** Check a username and password. Returns an error message, or null when signed in. */
function sign_in(string $name, string $password): ?string
{
    global $settings;
    if (($_SESSION['paused_until'] ?? 0) > time()) {
        return 'Too many wrong passwords. Wait 5 minutes and try again.';
    }

    $hash = $settings['staff_password_hash'];
    if ($hash !== '') {
        $correct = password_verify($password, $hash);
    } elseif (on_this_computer()) {
        $correct = hash_equals($settings['demo_password'], $password);   // demo password: XAMPP only
    } else {
        return 'No staff password has been set for this website yet. See README: "Setting the staff password".';
    }

    if (!$correct || !hash_equals($settings['staff_name'], $name)) {
        $_SESSION['tries'] = ($_SESSION['tries'] ?? 0) + 1;
        if ($_SESSION['tries'] >= MAX_TRIES) {
            $_SESSION['tries'] = 0;
            $_SESSION['paused_until'] = time() + PAUSE_SECONDS;
        }
        return 'Wrong username or password.';
    }

    session_regenerate_id(true);     // a new session ID after signing in
    $_SESSION['staff_name'] = $name;
    $_SESSION['tries'] = 0;
    return null;
}

function sign_out(): void
{
    $_SESSION = ['form_token' => bin2hex(random_bytes(32))];
    session_regenerate_id(true);
}

/** Used before every change. Guests are sent to the sign-in page. */
function staff_only(): void
{
    if (!is_staff()) {
        note('bad', 'Please sign in as staff to make changes.');
        go('signin');
    }
}
