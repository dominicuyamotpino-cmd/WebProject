<?php
/**
 * THE ONE FILE TO EDIT WHEN YOU SWITCH BETWEEN LOCAL AND LIVE.
 *
 * config/db.php loads this file if it exists and overrides its defaults with
 * whatever keys are returned here. Values not returned keep the defaults.
 *
 * ── Local XAMPP (current values) ────────────────────────────────────────
 *      host: localhost
 *      user: root
 *      pass: (empty)
 *      name: bseis_db
 *
 * ── InfinityFree (paste the three values from Client Area → MySQL Databases) ──
 *      'host' => 'sql123.infinityfree.com',   // NOT localhost
 *      'user' => 'if0_12345678',              // your account username
 *      'pass' => 'the-password-you-chose',
 *      'name' => 'if0_12345678_bseis_db',     // prefixed with your account id
 *
 * This file holds a password: do not publish it, and do not include it in a
 * screenshot or a shared zip of the project.
 */

return [
    'host' => 'localhost',
    'user' => 'root',
    'pass' => '',
    'name' => 'bseis_db',
];
