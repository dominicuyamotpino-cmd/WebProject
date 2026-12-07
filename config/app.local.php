<?php
/**
 * Machine-specific application settings (mirrors config/db.local.php).
 *
 * session_secret signs the session fingerprint in auth/check_session.php.
 * This value was generated with random_bytes(32) and is unique to this install.
 * Keep it private and keep the same value on the live server so existing
 * sessions are not invalidated when you copy the project up.
 *
 * ── Show the reset link when email fails (default: on) ──────────────────
 * While this is on, anyone who knows a registered email address can reset that
 * account's password from the forgot-password page. Turn it off once the site
 * runs on a host with working SMTP:
 *
 *      'show_reset_link_on_mail_failure' => false,
 */

return [
    'session_secret' => '314905cff5c1016300a8c2cdf39764a3e7393389ce924e0c0f20f43aece4497e',
];
