<?php

// Reject uninitialized session IDs to avoid session fixation risk.
ini_set('session.use_strict_mode', '1');

// Stop PHP from accepting session IDs from URLs or other sources that are not cookies.
ini_set('session.use_only_cookies', '1');

// Use a project-specific session name.
session_name('mentorshipmatch_session');

// Configure cookie security. Lifetime 0 means it expires when the browser closes.
session_set_cookie_params([
    'lifetime' => 0,
    'path' => '/',
    // Require HTTPS for security
    'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    // Prevent JavaScript from reading the session cookie.
    'httponly' => true,
    // Restrict cross-site cookie transmission.
    'samesite' => 'Lax',
]);

// Start the session only if another included file has not already started it.
if (session_status() !== PHP_SESSION_ACTIVE) {
    session_start();
}
