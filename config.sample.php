<?php
/**
 * config.sample.php  -  SAFE TEMPLATE with FAKE values. This file IS committed.
 *
 * HOW TO USE
 *   1. Copy this file to a folder OUTSIDE the web root and name it config.php:
 *        C:\xampp\uriospay_private\config.php
 *   2. Put your real values in that copy.
 *   3. NEVER copy real values back into this sample file.
 *
 * The program finds the real file at:
 *      <folder above htdocs>\uriospay_private\config.php
 * or at the path stored in the environment variable URIOSPAY_CONFIG.
 *
 * If a real password, App Password or encryption key has ever been
 * committed to Git, rotate it immediately. Removing the text in a later
 * commit does NOT remove it from the Git history.
 */

return [

    // ---------- MySQL / MariaDB (XAMPP) ----------
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'uriospay',
        'user'    => 'uriospay_app',       // a limited user, NOT root
        'pass'    => 'CHANGE_ME_DATABASE_PASSWORD',
        'charset' => 'utf8mb4',
    ],

    // ---------- Email (PHPMailer over SMTP) ----------
    // Gmail:   host smtp.gmail.com, port 587, encryption 'tls', and an
    //          App Password (needs 2-Step Verification turned on).
    // Mailpit: host 127.0.0.1, port 1025, encryption 'none', empty username
    //          (only if your instructor approved it).
    'smtp' => [
        'host'       => 'smtp.gmail.com',
        'port'       => 587,
        'encryption' => 'tls',
        'username'   => 'your.account@gmail.com',
        'password'   => 'CHANGE_ME_GMAIL_APP_PASSWORD',
        'from_email' => 'your.account@gmail.com',
        'from_name'  => 'UriosPay',
    ],

    // ---------- CAPTCHA ----------
    // UriosPay draws its own image CAPTCHA, so no third-party secret is
    // required. The keys are kept here only if you switch to reCAPTCHA.
    'captcha' => [
        'provider'   => 'internal_gd',
        'site_key'   => 'CHANGE_ME',
        'secret_key' => 'CHANGE_ME',
    ],

    // ---------- Encryption (protection 13) ----------
    // A random 32-byte key, written in base64.
    // Create one with:  php scripts/generate_key.php
    // Changing this key makes existing encrypted salaries/GCash numbers
    // unreadable, so back it up securely before changing it.
    'security' => [
        'encryption_key_base64' => 'CHANGE_ME',
    ],

    // ---------- Application ----------
    'app' => [
        'base_url' => 'http://localhost/uriospay',
        'env'      => 'development',                     // 'development' or 'production'
        'log_dir'  => 'C:/xampp/uriospay_private/logs',  // OUTSIDE the web root

        // Session timeouts are per user and stored in the database:
        //   teachers/staff -> 15 seconds by default
        //   administrators -> 15 minutes
        // An administrator can override a user on the Accounts page.
        // The old app.idle_mode key is no longer used.
    ],
];
