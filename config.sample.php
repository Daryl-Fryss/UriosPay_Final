<?php
/**
 * config.sample.php  -  SAFE TEMPLATE with FAKE values.  This file IS committed.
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
 */

return [

    // ---------- MySQL / MariaDB (XAMPP) ----------
    'db' => [
        'host'    => '127.0.0.1',
        'port'    => 3306,
        'name'    => 'uriospay',
        'user'    => 'uriospay_app',       // a limited user, NOT root
        'pass'    => 'CHANGE_ME',          // the password you chose in phpMyAdmin
        'charset' => 'utf8mb4',
    ],

    // ---------- Email (PHPMailer over SMTP) ----------
    // Gmail:   host smtp.gmail.com, port 587, encryption 'tls', and an
    //          App Password (needs 2-Step Verification turned on).
    // Mailpit: host 127.0.0.1, port 1025, encryption 'none', empty username
    //          (only if your instructor approved it).
    'smtp' => [
        'host'        => 'smtp.example.com',
        'port'        => 587,
        'encryption'  => 'tls',            // 'tls' (STARTTLS), 'ssl' (SMTPS) or 'none'
        'username'    => 'your.address@example.com',
        'password'    => 'CHANGE_ME',
        'from_email'  => 'your.address@example.com',
        'from_name'   => 'UriosPay',
    ],

    // ---------- CAPTCHA (set up in Week 2) ----------
    'captcha' => [
        'provider'   => 'recaptcha_v2',    // change if you choose another provider
        'site_key'   => 'CHANGE_ME',       // public key: goes in the HTML page
        'secret_key' => 'CHANGE_ME',       // private key: server only, never in JavaScript
    ],

    // ---------- Encryption (protection 13) ----------
    // A random 32-byte key, written in base64.
    // Create one with:  php scripts/generate_key.php
    'security' => [
        'encryption_key_base64' => 'CHANGE_ME',
    ],

    // ---------- Application ----------
    'app' => [
        'base_url' => 'http://localhost/uriospay',
        'env'      => 'development',                     // 'development' or 'production'
        'log_dir'  => 'C:/xampp/uriospay_private/logs',  // OUTSIDE the web root
    ],
];
