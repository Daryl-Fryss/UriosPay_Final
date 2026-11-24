<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';

/**
 * logout.php
 * Log-out is a POST with a CSRF token so another site cannot force it.
 * The session is destroyed completely, which is what makes the browser
 * Back button unable to show a protected page (handout Sec. 8.4).
 */

if (!is_post()) {
    if (is_logged_in()) {
        flash('info', 'Use the Logout button in the navigation to end your session.');
        redirect('dashboard.php');
    }
    redirect('login.php');
}

csrf_require('log out');
logout_user('manual');
redirect('login.php?logout=1');
