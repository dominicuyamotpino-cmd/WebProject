<?php
/**
 * Application settings — SkillLink
 *
 * Same pattern as config/db.php: defaults here, machine-specific values in
 * config/app.local.php (which wins when it exists), environment variables when
 * a host provides them.
 *
 *   session_secret
 *       Signs the session fingerprint in auth/check_session.php. Every install
 *       should have its own value; config/app.local.php holds it.
 *
 *   show_reset_link_on_mail_failure
 *       true  — when the reset email cannot be sent (no SMTP credentials, or
 *               the host blocks outbound mail), the reset link is shown on the
 *               forgot-password page so the account is still recoverable.
 *       false — show "email could not be sent" and send the user to the office.
 *
 *       Leaving it true means anyone who knows a registered email address can
 *       reset that account's password from the login page. Keep it true on free
 *       hosting where email does not work, and set it false on a host with
 *       working SMTP.
 */

$appConfig = [
    'session_secret' => getenv('SKILLLINK_SESSION_SECRET') ?: 'CHANGE_THIS_IN_ENV',
    'show_reset_link_on_mail_failure' => true,
];

$appConfigFile = __DIR__ . '/app.local.php';
if (is_file($appConfigFile)) {
    $appOverride = require $appConfigFile;
    if (is_array($appOverride)) {
        foreach ($appOverride as $key => $value) {
            if ($value !== null && array_key_exists($key, $appConfig)) {
                $appConfig[$key] = $value;
            }
        }
    }
}

return $appConfig;
