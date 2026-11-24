<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

if (is_logged_in()) {
    redirect('dashboard.php');
}

layout_start('Home', ['layout' => 'public', 'active' => 'home']);
?>

<section class="landing-hero">
    <div class="container landing-hero__grid">
        <div>
            <p class="eyebrow"><span class="eyebrow__dot"></span> Fr. Urios Academy of Magallanes, Inc.</p>
            <h1>Your faculty salary, in one clear wallet.</h1>
            <p class="lead">UriosPay brings your salary record, GCash transfers, withdrawals and transaction history
                into one account — so you can see where every peso goes.</p>
            <div class="landing-actions">
                <a class="btn btn-gold" href="<?= e(url('register.php')) ?>">Create your account <?= icon_svg('arrow') ?></a>
                <a class="btn btn-outline" href="<?= e(url('login.php')) ?>">Sign in</a>
            </div>
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><span class="eyebrow__dot"></span> One account, one clear record</p>
            <h2>Built around the way school payroll actually works</h2>
            <p>Every faculty member sees only their own wallet, salary history and notifications. The payroll office
                manages salary credits and account records.</p>
        </div>
        <div class="feature-grid">
            <article class="feature">
                <div class="feature__icon"><?= icon_svg('wallet') ?></div>
                <h3>Wallet and salary history</h3>
                <p>View your balance, the current salary credit, recent transactions and every past salary period in one place.</p>
            </article>
            <article class="feature">
                <div class="feature__icon"><?= icon_svg('transfer') ?></div>
                <h3>GCash transfers and withdrawals</h3>
                <p>Link your GCash account, review the details, then confirm. Withdrawal requests reserve the amount until the payroll office reviews them.</p>
            </article>
            <article class="feature">
                <div class="feature__icon"><?= icon_svg('salary') ?></div>
                <h3>Salary on schedule</h3>
                <p>Your monthly salary is posted by the payroll office and appears in your wallet and salary history.</p>
            </article>
            <article class="feature">
                <div class="feature__icon"><?= icon_svg('profile') ?></div>
                <h3>Your account, your records</h3>
                <p>Keep your contact details, linked GCash account and notification preferences up to date in one place.</p>
            </article>
            <article class="feature">
                <div class="feature__icon"><?= icon_svg('bell') ?></div>
                <h3>Alerts and receipts</h3>
                <p>Get an in-app notification and an optional e-mail receipt when a salary is credited, a transfer is completed or a withdrawal is submitted.</p>
            </article>
            <article class="feature">
                <div class="feature__icon"><?= icon_svg('info') ?></div>
                <h3>Help when you need it</h3>
                <p>Contact the school payroll office for salary corrections, account changes or questions about a withdrawal.</p>
            </article>
        </div>
    </div>
</section>

<section class="landing-section landing-section--alt">
    <div class="container">
        <div class="section-head">
            <p class="eyebrow"><span class="eyebrow__dot"></span> Getting started</p>
            <h2>Three steps to your first salary credit</h2>
        </div>
        <div class="grid-3 mt-3">
            <div class="card">
                <h3>1. Register your account</h3>
                <p class="muted small">Complete your faculty profile, choose your account questions and accept the Privacy Notice.</p>
            </div>
            <div class="card">
                <h3>2. Confirm your e-mail</h3>
                <p class="muted small">Enter the six-digit code we send to your school e-mail to activate your account.</p>
            </div>
            <div class="card">
                <h3>3. Use your wallet</h3>
                <p class="muted small">Sign in to view your balance, transfer to GCash or request a withdrawal.</p>
            </div>
        </div>
    </div>
</section>

<section class="landing-section">
    <div class="container">
        <div class="card">
            <div class="row row--between">
                <div>
                    <h2 class="mb-1">Ready to open your UriosPay account?</h2>
                    <p class="muted mb-0">Use your school e-mail inbox — that is where we send your verification code.</p>
                </div>
                <div class="row">
                    <a class="btn btn-primary" href="<?= e(url('register.php')) ?>">Register</a>
                    <a class="btn btn-outline" href="<?= e(url('login.php')) ?>">Log in</a>
                </div>
            </div>
        </div>
    </div>
</section>

<?php layout_end(); ?>
