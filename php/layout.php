<?php
declare(strict_types=1);

require_once __DIR__ . '/auth.php';
require_once __DIR__ . '/notifications_service.php';
require_once __DIR__ . '/seed_settings.php';

/**
 * layout.php
 * ---------------------------------------------------------------------
 * Shared HTML shell: the public header, the authenticated sidebar and
 * topbar, flash messages and the footer. No inline CSS or JavaScript is
 * used anywhere (handout Sec. 3 and 15).
 * ---------------------------------------------------------------------
 */

/** Inline SVG icon. Purely decorative; the text label is always present. */
function icon_svg(string $name, string $class = 'icon'): string
{
    $paths = [
        'home'      => '<path d="M3 10.5 12 3l9 7.5"/><path d="M5.5 9.5V21h13V9.5"/><path d="M9.5 21v-6h5v6"/>',
        'wallet'    => '<path d="M3 7.5A2.5 2.5 0 0 1 5.5 5H19a2 2 0 0 1 2 2v12a2 2 0 0 1-2 2H5.5A2.5 2.5 0 0 1 3 18.5z"/><path d="M3 8h18"/><path d="M16 13h3v4h-3a2 2 0 0 1 0-4z"/>',
        'transfer'  => '<path d="M4 8h13"/><path d="m13 4 4 4-4 4"/><path d="M20 16H7"/><path d="m11 12-4 4 4 4"/>',
        'history'   => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'salary'    => '<rect x="3" y="6" width="18" height="13" rx="2"/><path d="M3 10h18"/><circle cx="12" cy="14" r="2.4"/><path d="M7 6V4h10v2"/>',
        'profile'   => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'settings'  => '<circle cx="12" cy="12" r="3"/><path d="M19 12a7 7 0 0 0-.1-1l2-1.5-2-3.4-2.3 1a7 7 0 0 0-1.7-1L14.5 3h-4l-.4 2.6a7 7 0 0 0-1.7 1l-2.3-1-2 3.4L6 10.5a7 7 0 0 0 0 3l-2 1.5 2 3.4 2.3-1a7 7 0 0 0 1.7 1l.4 2.6h4l.4-2.6a7 7 0 0 0 1.7-1l2.3 1 2-3.4-2-1.5c.1-.3.1-.7.1-1z"/>',
        'bell'      => '<path d="M18 9a6 6 0 0 0-12 0c0 7-3 7-3 9h18c0-2-3-2-3-9"/><path d="M10 21h4"/>',
        'logout'    => '<path d="M15 4h4a1 1 0 0 1 1 1v14a1 1 0 0 1-1 1h-4"/><path d="M10 8l-4 4 4 4"/><path d="M6 12h9"/>',
        'shield'    => '<path d="M12 3 5 6v5c0 4.5 3 7.5 7 9 4-1.5 7-4.5 7-9V6z"/><path d="m9 12 2 2 4-4"/>',
        'menu'      => '<path d="M4 7h16"/><path d="M4 12h16"/><path d="M4 17h16"/>',
        'close'     => '<path d="m6 6 12 12"/><path d="m18 6-12 12"/>',
        'eye'       => '<path d="M2.5 12S6 5.5 12 5.5 21.5 12 21.5 12 18 18.5 12 18.5 2.5 12 2.5 12z"/><circle cx="12" cy="12" r="3"/>',
        'eye-off'   => '<path d="m3 3 18 18"/><path d="M10.6 6.1A9.9 9.9 0 0 1 12 6c6 0 9.5 6 9.5 6a17 17 0 0 1-2.6 3.3"/><path d="M6.3 7.6A17 17 0 0 0 2.5 12S6 18 12 18a9.6 9.6 0 0 0 4-.9"/><path d="M9.9 9.9a3 3 0 0 0 4.2 4.2"/>',
        'arrow'     => '<path d="M5 12h14"/><path d="m13 6 6 6-6 6"/>',
        'lock'      => '<rect x="4.5" y="10" width="15" height="10" rx="2"/><path d="M8 10V7a4 4 0 0 1 8 0v3"/>',
        'check'     => '<path d="m5 12.5 4.5 4.5L19 7.5"/>',
        'alert'     => '<path d="M12 3 2.8 20h18.4z"/><path d="M12 9v5"/><path d="M12 17h.01"/>',
        'clock'     => '<circle cx="12" cy="12" r="9"/><path d="M12 7v5l3.5 2"/>',
        'search'    => '<circle cx="10.5" cy="10.5" r="6.5"/><path d="m16 16 4.5 4.5"/>',
        'filter'    => '<path d="M3 5h18"/><path d="M6 12h12"/><path d="M9.5 19h5"/>',
        'refresh'   => '<path d="M20 11a8 8 0 1 0-2.3 6.3"/><path d="M20 4v7h-7"/>',
        'user'      => '<circle cx="12" cy="8" r="3.6"/><path d="M4.5 20a7.5 7.5 0 0 1 15 0"/>',
        'mail'      => '<rect x="3" y="5" width="18" height="14" rx="2"/><path d="m3.5 6.5 8.5 6 8.5-6"/>',
        'phone'     => '<path d="M6.5 3h3l1.5 4-2 1.5a13 13 0 0 0 6.5 6.5L17 13l4 1.5v3A2.5 2.5 0 0 1 18.5 20C10.5 19.5 4.5 13.5 4 5.5A2.5 2.5 0 0 1 6.5 3z"/>',
        'calendar'  => '<rect x="3.5" y="5" width="17" height="16" rx="2"/><path d="M3.5 9.5h17"/><path d="M8 3v4"/><path d="M16 3v4"/>',
        'bank'      => '<path d="M3 9.5 12 3l9 6.5"/><path d="M5 10v8"/><path d="M9.5 10v8"/><path d="M14.5 10v8"/><path d="M19 10v8"/><path d="M3 21h18"/>',
        'cash'      => '<rect x="2.5" y="6" width="19" height="12" rx="2"/><circle cx="12" cy="12" r="3"/><path d="M6 9.5h.01"/><path d="M18 14.5h.01"/>',
        'info'      => '<circle cx="12" cy="12" r="9"/><path d="M12 11v5"/><path d="M12 8h.01"/>',
        'chevron'   => '<path d="m7 10 5 5 5-5"/>',
        'copy'      => '<rect x="8" y="8" width="12" height="12" rx="2"/><path d="M16 8V6a2 2 0 0 0-2-2H6a2 2 0 0 0-2 2v8a2 2 0 0 0 2 2h2"/>',
        'trend'     => '<path d="M3 17l6-6 4 4 8-8"/><path d="M15 7h6v6"/>',
        'link'      => '<path d="M10 13a5 5 0 0 0 7 0l2-2a5 5 0 0 0-7-7l-1 1"/><path d="M14 11a5 5 0 0 0-7 0l-2 2a5 5 0 0 0 7 7l1-1"/>',
        'download'  => '<path d="M12 3v12"/><path d="m7 10 5 5 5-5"/><path d="M4 20h16"/>',
    ];
    $path = $paths[$name] ?? $paths['info'];
    return '<svg class="' . e($class) . '" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' . $path . '</svg>';
}

/** Small brand block (logo + wordmark). */
function brand_block(string $size = 'normal'): void
{
    echo '<a class="brand brand--' . e($size) . '" href="' . e(url('index.php')) . '">';
    echo '<img src="' . e(asset('images/logo.png')) . '" alt="UriosPay" class="brand__logo" width="46" height="46">';
    echo '<span class="brand__text"><span class="brand__name">UriosPay</span>';
    echo '<span class="brand__tag">Faculty Salary Portal</span></span></a>';
}

/** Public top navigation, following the handout's log-in rules. */
function public_nav(): void
{
    $page = basename((string) ($_SERVER['SCRIPT_NAME'] ?? ''));
    $links = [['Home', 'index.php']];
    if ($page === 'login.php') {
        $links[] = ['Register', 'register.php'];
    } elseif ($page === 'register.php') {
        $links[] = ['Log-in', 'login.php'];
    } elseif ($page === 'forgot_password.php') {
        $links[] = ['Log-in', 'login.php'];
    } else {
        $links[] = ['Register', 'register.php'];
        $links[] = ['Log-in', 'login.php'];
    }

    echo '<nav class="public-nav" aria-label="Main">';
    $first = true;
    foreach ($links as [$label, $file]) {
        $isHome = $first && $page === 'index.php';
        $class = $isHome ? 'public-nav__item is-active' : 'public-nav__item';
        echo '<a class="' . $class . '" href="' . e(url($file)) . '">' . e($label) . '</a>';
        $first = false;
    }
    echo '</nav>';
}

/** Renders any queued flash messages. */
function render_flashes(): void
{
    foreach (take_flashes() as $flash) {
        $type = in_array($flash['type'], ['success', 'error', 'warning', 'info'], true) ? $flash['type'] : 'info';
        $icon = $type === 'success' ? 'check' : ($type === 'error' ? 'alert' : ($type === 'warning' ? 'alert' : 'info'));
        echo '<div class="alert alert--' . $type . '" role="' . ($type === 'error' ? 'alert' : 'status') . '">';
        echo icon_svg($icon, 'icon alert__icon');
        echo '<p>' . e($flash['message']) . '</p>';
        echo '<button type="button" class="alert__close" data-dismiss-alert aria-label="Dismiss message">' . icon_svg('close') . '</button>';
        echo '</div>';
    }
}

/** All sidebar items for the current role. */
function app_nav_items(array $user): array
{
    $items = [
        ['home', 'Home', 'dashboard.php', 'home'],
        ['wallet', 'Wallet', 'wallet.php', 'wallet'],
        ['transfer', 'Transfer', 'transfer.php', 'transfer'],
        ['history', 'History', 'history.php', 'history'],
        ['salary', 'Salary History', 'salary.php', 'salary'],
        ['profile', 'Profile', 'profile.php', 'profile'],
        ['settings', 'Settings', 'settings.php', 'settings'],
        ['notifications', 'Notifications', 'notifications.php', 'bell'],
    ];
    if (($user['role'] ?? '') === 'admin') {
        $items[] = ['payroll', 'Payroll', 'admin/payroll.php', 'salary'];
        $items[] = ['withdrawals', 'Withdrawals', 'admin/withdrawals.php', 'cash'];
        $items[] = ['accounts', 'Accounts', 'admin/accounts.php', 'profile'];
        $items[] = ['security', 'Monitoring', 'admin/dashboard.php', 'trend'];
    }
    return $items;
}

/**
 * Opens the page.
 *
 * $options:
 *   layout   'app' | 'auth' | 'public'   (default: app when logged in)
 *   active   nav key                      (default: 'home')
 *   heading  page heading shown in the topbar
 *   subtitle small line under the heading
 *   hero     heading/subtitle for the public/auth shell
 */
function layout_start(string $title, array $options = []): void
{
    $user = current_user();
    $layout = $options['layout'] ?? ($user ? 'app' : 'public');
    $active = $options['active'] ?? 'home';
    $bodyClass = $options['body_class'] ?? ($layout === 'app' ? 'app-body' : ($layout === 'auth' ? 'auth-page' : 'public-body'));
    $unread = $user ? unread_notification_count((string) $user['id_number']) : 0;

    echo '<!doctype html><html lang="en"><head><meta charset="utf-8">';
    echo '<meta name="viewport" content="width=device-width, initial-scale=1">';
    echo '<meta name="color-scheme" content="light">';
    echo '<title>' . e($title) . ' · UriosPay</title>';
    echo '<meta name="description" content="UriosPay: the faculty salary wallet of Fr. Urios Academy of Magallanes, Inc.">';
    echo '<link rel="icon" href="' . e(asset('images/favicon.png')) . '" type="image/png">';
    echo '<link rel="stylesheet" href="' . e(asset('css/style.css')) . '">';
    echo '</head><body class="' . e($bodyClass) . '" data-page="' . e($active) . '"';
    if ($user) {
        $idleSeconds = idle_timeout_seconds($user);
        echo ' data-auth="1" data-idle-seconds="' . $idleSeconds . '"';
        echo ' data-idle-mode="' . ($idleSeconds > 0 ? 'per_user' : 'none') . '" data-idle-warning="' . IDLE_WARNING_SECONDS . '"';
        echo ' data-ping-url="' . e(url('api/activity_ping.php')) . '"';
        echo ' data-csrf="' . e(csrf_token()) . '"';
        echo ' data-login-url="' . e(url('login.php')) . '"';
    }
    echo '>';
    echo '<a class="skip-link" href="#main-content">Skip to main content</a>';

    if ($layout === 'app' && $user) {
        layout_app_shell_open($user, $active, $unread, $options);
        return;
    }

    // ---------------- public shell ----------------
    echo '<div class="prospect-bar">UriosPay · Faculty Salary Portal</div>';
    echo '<header class="public-header"><div class="public-header__inner">';
    brand_block();
    public_nav();
    echo '</div></header>';

    if ($layout === 'auth') {
        $heroTitle = $options['hero_title'] ?? 'Your faculty salary, all in one place.';
        $heroText = $options['hero_text'] ?? 'View your salary, track transactions and manage your faculty wallet.';
        echo '<main id="main-content" class="auth-shell">';
        echo '<section class="auth-hero" aria-label="About UriosPay">';
        echo '<div class="auth-hero__content">';
        echo '<p class="eyebrow"><span class="eyebrow__dot"></span> Faculty salary portal</p>';
        echo '<h1>' . e($heroTitle) . '</h1>';
        echo '<p class="auth-hero__text">' . e($heroText) . '</p>';
        echo '<ul class="hero-points">';
        echo '<li>' . icon_svg('wallet') . 'Salary and wallet records</li>';
        echo '<li>' . icon_svg('transfer') . 'GCash transfers and withdrawals</li>';
        echo '<li>' . icon_svg('clock') . 'Your transaction history</li>';
        echo '</ul>';
        echo '</div>';
        echo '</section>';
        echo '<section class="auth-panel"><div class="auth-card">';
        render_flashes();
        return;
    }

    echo '<main id="main-content" class="public-main">';
    echo '<div class="container">';
    render_flashes();
    echo '</div>';
}

/** Opens the app sidebar + topbar. */
function layout_app_shell_open(array $user, string $active, int $unread, array $options): void
{
    $name = trim(($user['first_name'] ?? '') . ' ' . ($user['family_name'] ?? ''));
    $initials = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1) . mb_substr((string) $user['family_name'], 0, 1));
    $heading = $options['heading'] ?? $options['page_title'] ?? 'Dashboard';
    $subtitle = $options['subtitle'] ?? '';

    echo '<div class="app-shell">';
    echo '<aside class="sidebar" id="appSidebar" aria-label="Main navigation">';
    echo '<div class="sidebar__brand">';
    brand_block('sidebar');
    echo '<button type="button" class="sidebar__close" data-sidebar-close aria-label="Close navigation">' . icon_svg('close') . '</button>';
    echo '</div>';
    echo '<div class="sidebar__user">';
    echo '<span class="avatar avatar--sm">' . e($initials) . '</span>';
    echo '<span class="sidebar__user-text"><strong>' . e($name) . '</strong><small>' . e(role_label((string) $user['role'])) . '</small></span>';
    echo '</div>';
    echo '<nav class="sidebar__nav">';
    foreach (app_nav_items($user) as [$key, $label, $file, $icon]) {
        $isActive = $key === $active;
        echo '<a class="nav-item' . ($isActive ? ' is-active' : '') . '" href="' . e(url($file)) . '"' . ($isActive ? ' aria-current="page"' : '') . '>';
        echo icon_svg($icon, 'icon nav-item__icon');
        echo '<span>' . e($label) . '</span>';
        if ($key === 'notifications' && $unread > 0) {
            echo '<span class="badge badge--gold nav-item__badge">' . e($unread > 99 ? '99+' : (string) $unread) . '</span>';
        }
        echo '</a>';
    }
    echo '</nav>';
    echo '<div class="sidebar__foot">';
    echo '<a class="sidebar__support" href="' . e(url('privacy.php')) . '">' . icon_svg('info') . 'Privacy Notice</a>';
    echo '<form method="post" action="' . e(url('logout.php')) . '" class="logout-form">' . csrf_field();
    echo '<button type="submit" class="nav-item nav-item--logout">' . icon_svg('logout') . '<span>Logout</span></button></form>';
    echo '<p class="sidebar__version">UriosPay v1.0</p>';
    echo '</div></aside>';
    echo '<div class="sidebar-overlay" data-sidebar-close hidden></div>';

    echo '<div class="app-main">';
    echo '<header class="topbar">';
    echo '<button type="button" class="icon-button topbar__menu" data-sidebar-open aria-label="Open navigation" aria-controls="appSidebar">' . icon_svg('menu') . '</button>';
    echo '<div class="topbar__title"><h1>' . e($heading) . '</h1>';
    if ($subtitle !== '') {
        echo '<p>' . e($subtitle) . '</p>';
    }
    echo '</div>';
    echo '<div class="topbar__actions">';
    echo '<a class="topbar__home" href="' . e(url('dashboard.php')) . '">' . icon_svg('home') . '<span>Home</span></a>';
    echo '<a class="icon-button topbar__bell" href="' . e(url('notifications.php')) . '" aria-label="Notifications' . ($unread > 0 ? ', ' . $unread . ' unread' : '') . '">';
    echo icon_svg('bell');
    if ($unread > 0) {
        echo '<span class="badge badge--gold topbar__badge">' . e($unread > 99 ? '99+' : (string) $unread) . '</span>';
    }
    echo '</a>';
    echo '<a class="topbar__user" href="' . e(url('profile.php')) . '" aria-label="Open your profile">';
    echo '<span class="avatar">' . e($initials) . '</span>';
    echo '<span class="topbar__user-text"><strong>' . e($name) . '</strong><small>' . e(role_label((string) $user['role'])) . '</small></span></a>';
    echo '<form method="post" action="' . e(url('logout.php')) . '" class="topbar__logout-form">' . csrf_field();
    echo '<button type="submit" class="topbar__home topbar__logout" aria-label="Log out">' . icon_svg('logout') . '<span>Logout</span></button></form>';
    echo '</div></header>';
    echo '<main id="main-content" class="content">';
    render_flashes();
}

/** Closes the page and loads the local scripts. */
function layout_end(): void
{
    $user = current_user();
    if ($user) {
        echo '</main>';
        echo '<footer class="app-footer">© 2026 UriosPay · Fr. Urios Academy of Magallanes, Inc. All rights reserved.</footer>';
        echo '</div></div>';
    } else {
        echo '</main>';
        echo '<footer class="site-footer"><div class="container site-footer__inner"><p>© 2026 UriosPay · Fr. Urios Academy of Magallanes, Inc. All rights reserved.</p></div></footer>';
    }

    if ($user) {
        $idleSeconds = idle_timeout_seconds($user);
        if ($idleSeconds > 0) {
            echo '<div class="modal" id="sessionWarningModal" role="dialog" aria-modal="true" aria-labelledby="sessionWarningTitle" hidden>';
            echo '<div class="modal__card">';
            echo '<div class="modal__icon">' . icon_svg('clock') . '</div>';
            echo '<h2 id="sessionWarningTitle">Your session is about to expire</h2>';
            echo '<p>You will be logged out in <span class="modal__timer" data-session-warning-timer>1:00</span>. Choose “Stay signed in” to continue working.</p>';
            echo '<div class="modal__actions">';
            echo '<button type="button" class="btn btn-primary" data-session-continue>Stay signed in</button>';
            echo '<form method="post" action="' . e(url('logout.php')) . '">' . csrf_field() . '<button type="submit" class="btn btn-outline">Log out now</button></form>';
            echo '</div></div></div>';
        }
        echo '<script src="' . e(asset('js/app.js')) . '"></script>';
        echo '<script src="' . e(asset('js/validation.js')) . '"></script>';
        if ($idleSeconds > 0) {
            echo '<script src="' . e(asset('js/session-timer.js')) . '"></script>';
        }
    } else {
        echo '<script src="' . e(asset('js/app.js')) . '"></script>';
        echo '<script src="' . e(asset('js/validation.js')) . '"></script>';
        echo '<script src="' . e(asset('js/back-guard.js')) . '"></script>';
    }
    foreach (($GLOBALS['layout_extra_scripts'] ?? []) as $extraScript) {
        echo '<script src="' . e(asset((string) $extraScript)) . '"></script>';
    }
    echo '</body></html>';
}

/** Closes the auth card and shell. */
function layout_end_auth(): void
{
    echo '</div></section></main>';
    echo '<footer class="site-footer site-footer--auth"><div class="container site-footer__inner">';
    echo '<p>© 2026 UriosPay · Fr. Urios Academy of Magallanes, Inc. All rights reserved.</p>';
    echo '</div></footer>';
    echo '<script src="' . e(asset('js/app.js')) . '"></script>';
    echo '<script src="' . e(asset('js/validation.js')) . '"></script>';
    echo '<script src="' . e(asset('js/back-guard.js')) . '"></script>';
    echo '</body></html>';
}

/** A consistent page heading inside the content area. */
function page_heading(string $title, string $subtitle = '', string $actionsHtml = ''): void
{
    echo '<div class="page-heading"><div><h1>' . e($title) . '</h1>';
    if ($subtitle !== '') {
        echo '<p>' . e($subtitle) . '</p>';
    }
    echo '</div>';
    if ($actionsHtml !== '') {
        echo '<div class="page-heading__actions">' . $actionsHtml . '</div>';
    }
    echo '</div>';
}

/** Status badge used in transactional tables. */
function status_badge(string $status): string
{
    $safe = preg_replace('/[^a-z_]/', '', strtolower($status)) ?? 'pending';
    $classMap = [
        'credited' => 'completed',
        'approved' => 'completed',
        'completed' => 'completed',
        'active' => 'completed',
        'pending' => 'pending',
        'failed' => 'failed',
        'cancelled' => 'cancelled',
        'rejected' => 'failed',
        'unlinked' => 'cancelled',
    ];
    $labelMap = [
        'credited' => 'Credited',
        'approved' => 'Approved',
        'rejected' => 'Rejected',
        'active' => 'Active',
        'unlinked' => 'Unlinked',
    ];
    $class = $classMap[$safe] ?? 'pending';
    $label = $labelMap[$safe] ?? transaction_status_label($safe);
    return '<span class="status status--' . e($class) . '">' . e($label) . '</span>';
}
