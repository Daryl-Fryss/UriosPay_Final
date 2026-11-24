<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

$user = current_user();
$options = $user
    ? ['active' => 'settings', 'heading' => 'Privacy Notice', 'subtitle' => 'How UriosPay handles your personal information']
    : ['layout' => 'public'];

layout_start('Privacy Notice', $options);
?>

<div class="container">
<div class="legal">
    <div class="card">
        <p class="eyebrow"><span class="eyebrow__dot"></span> Republic Act No. 10173</p>
        <h1>Privacy Notice</h1>
        <p class="muted">This notice explains what UriosPay collects, why it is needed, how it is kept, and who can see it.
            UriosPay is the faculty salary wallet of Fr. Urios Academy of Magallanes, Inc.</p>
        <p class="small muted mb-0"><strong>Last updated:</strong> 18 November 2026</p>
    </div>

    <h2>1. What we collect</h2>
    <p>Only information the system needs to create and manage a staff account:</p>
    <ul>
        <li><strong>Identity and contact details:</strong> ID Number, first, middle and family name, name extension,
            birthdate (age is calculated, not stored), complete address, e-mail address and contact number.</li>
        <li><strong>Account data:</strong> username, password, three account questions and answers, sign-in records and
            session activity.</li>
        <li><strong>Employment data:</strong> employee type, date hired, position and monthly salary.</li>
        <li><strong>Financial data:</strong> wallet balance, salary credits, GCash transfer records, withdrawal
            requests, linked GCash number and notification history.</li>
        <li><strong>Activity records:</strong> event type, IP address, browser, date and time. These records never contain
            passwords, account answers or sign-in codes.</li>
    </ul>

    <h2>2. Why each item is needed</h2>
    <ul>
        <li><strong>ID Number</strong> is the unique employee record key for the account.</li>
        <li><strong>Name and birthdate</strong> identify the account holder and prove the minimum age of 18.</li>
        <li><strong>Address and contact number</strong> let the school reach the employee about payroll matters.</li>
        <li><strong>E-mail address</strong> receives the registration code, sign-in code, password-reset code and account alerts.</li>
        <li><strong>Account questions</strong> help you recover access to your account.</li>
        <li><strong>Employment and salary fields</strong> support payroll and wallet operations.</li>
        <li><strong>Activity records and failed-attempt records</strong> help the school keep accounts safe and investigate
            unusual sign-ins. This is a legitimate interest under the Data Privacy Act.</li>
    </ul>

    <h2>3. How the information is protected</h2>
    <p>UriosPay uses appropriate technical and organizational safeguards to protect account and salary information.</p>
    <ul>
        <li>Passwords are stored securely and cannot be read back.</li>
        <li>Salary and linked GCash details are visible only to the account owner and authorized payroll staff.</li>
        <li>Access to personal information is limited to authorized school personnel.</li>
        <li>Sessions expire automatically after a period of inactivity.</li>
        <li>Activity records are kept for review and are not edited.</li>
    </ul>

    <h2>4. Who may access it</h2>
    <ul>
        <li>A teacher or staff member can see <strong>only their own</strong> wallet, salary, transactions and
            notifications. Ownership is checked on the server for every request.</li>
        <li>An administrator can review sign-in activity and payroll records. They cannot see your password,
            account answers or another user's salary.</li>
        <li>No third party receives personal data. The only external service is the school's e-mail account used to
            send sign-in codes and account alerts; the message contains the code and no password.</li>
    </ul>

    <h2>5. How long it is kept</h2>
    <p>Account records are kept while the account is active. Unverified registrations may be reviewed and removed after
        24 hours. Activity records are retained in accordance with school policy and are not edited.</p>

    <h2>6. Your rights</h2>
    <p>Under RA 10173 you have the right to be informed, to object, to access your data, to correct inaccurate data, to
        request erasure or blocking in the circumstances allowed by law, to damages, and to lodge a complaint with the
        National Privacy Commission. For this system, contact the school administrator to exercise these rights.</p>

    <h2>7. Consent</h2>
    <p>Registration requires an explicit, unticked consent checkbox using this wording:</p>
    <blockquote class="card">
        <p class="mb-0">I have read the Privacy Notice and agree to the collection and processing of my personal data in
            accordance with the Data Privacy Act of 2012 (RA 10173).</p>
    </blockquote>
    <p>The date and time of consent are stored with the account. Registration is refused if the box is not ticked.</p>

    <h2>8. Contact</h2>
    <p>UriosPay · Fr. Urios Academy of Magallanes, Inc.<br>
        Data protection contact: the school administrator.</p>
</div>
</div>

<?php layout_end(); ?>
