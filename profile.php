<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

require_login();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}
$id = (string) $user['id_number'];
$errors = [];

$editable = [
    'contact_number' => (string) $user['contact_number'],
    'street' => (string) $user['street'],
    'barangay' => (string) $user['barangay'],
    'city' => (string) $user['city'],
    'province' => (string) $user['province'],
    'country' => (string) $user['country'],
    'zip_code' => (string) $user['zip_code'],
    'job_position' => (string) $user['job_position'],
];

if (is_post()) {
    csrf_require('profile update');
    foreach (array_keys($editable) as $key) {
        $editable[$key] = post_str($key);
    }

    $checks = [
        'contact_number' => validate_contact_number($editable['contact_number']),
        'street' => validate_street($editable['street']),
        'barangay' => validate_place($editable['barangay'], 'Barangay'),
        'city' => validate_place($editable['city'], 'Municipality / City'),
        'province' => validate_place($editable['province'], 'Province'),
        'country' => validate_place($editable['country'], 'Country', 2, 60),
        'zip_code' => validate_zip($editable['zip_code']),
        'job_position' => validate_position($editable['job_position']),
    ];
    foreach ($checks as $field => $message) {
        if ($message !== null) {
            $errors[$field] = $message;
        }
    }

    if ($errors === []) {
        try {
            $stmt = db()->prepare(
                'UPDATE users SET contact_number = :contact_number, street = :street, barangay = :barangay,
                    city = :city, province = :province, country = :country, zip_code = :zip_code,
                    job_position = :job_position, updated_at = NOW()
                 WHERE id_number = :id'
            );
            $stmt->execute([
                ':contact_number' => $editable['contact_number'],
                ':street' => $editable['street'],
                ':barangay' => $editable['barangay'],
                ':city' => $editable['city'],
                ':province' => $editable['province'],
                ':country' => $editable['country'],
                ':zip_code' => $editable['zip_code'],
                ':job_position' => $editable['job_position'],
                ':id' => $id,
            ]);
            activity_log('PROFILE_UPDATED', 'Contact and address details updated', (string) $user['username'], $id);
            flash('success', 'Your profile was updated.');
            redirect('profile.php');
        } catch (Throwable $e) {
            private_log('Profile update failed: ' . $e->getMessage());
            $errors['general'] = 'Your profile could not be updated right now. Please try again.';
        }
    }
}

try {
    $salary = salary_readable($user);
} catch (Throwable $e) {
    $salary = '—';
}
$initials = mb_strtoupper(mb_substr((string) $user['first_name'], 0, 1) . mb_substr((string) $user['family_name'], 0, 1));

layout_start('Profile', [
    'active' => 'profile',
    'heading' => 'Profile',
    'subtitle' => 'Your account details',
]);
?>

<?php page_heading('Profile', 'Some details can be updated here. Contact the school administrator for name, birthdate, e-mail or role changes.',
    '<a class="btn btn-outline btn-sm" href="' . e(url('change_password.php')) . '">' . icon_svg('lock') . ' Change password</a>'); ?>

<?php if (isset($errors['general'])): ?>
    <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($errors['general']) ?></p></div>
<?php endif; ?>

<div class="grid-main">
    <div class="stack">
        <div class="card">
            <div class="profile-head">
                <span class="avatar"><?= e($initials) ?></span>
                <div>
                    <h2><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['middle_name'] ? $user['middle_name'] . ' ' : '') . ($user['family_name'] ?? ''))) ?><?= $user['name_extension'] ? ' ' . e($user['name_extension']) : '' ?></h2>
                    <p><?= e(employee_type_label((string) $user['employee_type'])) ?> · <?= e($user['job_position']) ?></p>
                    <p class="tiny muted">ID Number: <span class="mono"><?= e($user['id_number']) ?></span></p>
                </div>
                <span class="pill pill--gold"><?= e(role_label((string) $user['role'])) ?></span>
            </div>

            <h3 class="mb-1">Personal information</h3>
            <dl class="info-list mb-3">
                <div class="info-row"><dt>Full name</dt><dd><?= e(trim(($user['first_name'] ?? '') . ' ' . ($user['middle_name'] ?? '') . ' ' . ($user['family_name'] ?? ''))) ?></dd></div>
                <div class="info-row"><dt>Birthdate</dt><dd><?= e(pht((string) $user['birthdate'], 'F j, Y')) ?></dd></div>
                <div class="info-row"><dt>Email address</dt><dd><?= e($user['email']) ?> <span class="pill pill--success">Verified</span></dd></div>
                <div class="info-row"><dt>Username</dt><dd class="mono"><?= e($user['username']) ?></dd></div>
                <div class="info-row"><dt>Employee type</dt><dd><?= e(employee_type_label((string) $user['employee_type'])) ?></dd></div>
                <div class="info-row"><dt>Date hired</dt><dd><?= e(pht((string) $user['date_hired'], 'F j, Y')) ?></dd></div>
                <div class="info-row"><dt>Monthly salary</dt><dd><?= e($salary !== '—' ? peso($salary) : '—') ?></dd></div>
                <div class="info-row"><dt>Privacy consent</dt><dd><?= e(pht((string) $user['privacy_consent_at'], 'F j, Y g:i A')) ?></dd></div>
            </dl>
            <p class="hint">Contact the school administrator to correct your name, birthdate, e-mail or role.</p>
        </div>

        <div class="card">
            <div class="card__head"><div><h2>Contact and address</h2><p>Only these details can be edited</p></div></div>
            <form method="post" action="<?= e(url('profile.php')) ?>">
                <?= csrf_field() ?>
                <div class="form-grid">
                    <div class="field">
                        <label for="contact_number">Contact Number <span class="req">*</span></label>
                        <input type="tel" id="contact_number" name="contact_number" maxlength="11" inputmode="numeric"
                               value="<?= e($editable['contact_number']) ?>" required data-rule="contact">
                        <?php if (isset($errors['contact_number'])): ?><p class="hint hint--error"><?= e($errors['contact_number']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="job_position">Position <span class="req">*</span></label>
                        <input type="text" id="job_position" name="job_position" maxlength="50"
                               value="<?= e($editable['job_position']) ?>" required>
                        <?php if (isset($errors['job_position'])): ?><p class="hint hint--error"><?= e($errors['job_position']) ?></p><?php endif; ?>
                    </div>
                    <div class="field span-2">
                        <label for="street">Purok / Street <span class="req">*</span></label>
                        <input type="text" id="street" name="street" maxlength="50" value="<?= e($editable['street']) ?>" required>
                        <?php if (isset($errors['street'])): ?><p class="hint hint--error"><?= e($errors['street']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="barangay">Barangay <span class="req">*</span></label>
                        <input type="text" id="barangay" name="barangay" maxlength="50" value="<?= e($editable['barangay']) ?>"
                               required data-rule="place" data-label="Barangay">
                        <?php if (isset($errors['barangay'])): ?><p class="hint hint--error"><?= e($errors['barangay']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="city">Municipality / City <span class="req">*</span></label>
                        <input type="text" id="city" name="city" maxlength="50" value="<?= e($editable['city']) ?>"
                               required data-rule="place" data-label="Municipality / City">
                        <?php if (isset($errors['city'])): ?><p class="hint hint--error"><?= e($errors['city']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="province">Province <span class="req">*</span></label>
                        <input type="text" id="province" name="province" maxlength="50" value="<?= e($editable['province']) ?>"
                               required data-rule="place" data-label="Province">
                        <?php if (isset($errors['province'])): ?><p class="hint hint--error"><?= e($errors['province']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="country">Country <span class="req">*</span></label>
                        <input type="text" id="country" name="country" maxlength="60" value="<?= e($editable['country']) ?>"
                               required data-rule="place" data-label="Country">
                        <?php if (isset($errors['country'])): ?><p class="hint hint--error"><?= e($errors['country']) ?></p><?php endif; ?>
                    </div>
                    <div class="field">
                        <label for="zip_code">ZIP Code <span class="req">*</span></label>
                        <input type="text" id="zip_code" name="zip_code" maxlength="4" inputmode="numeric"
                               value="<?= e($editable['zip_code']) ?>" required>
                        <?php if (isset($errors['zip_code'])): ?><p class="hint hint--error"><?= e($errors['zip_code']) ?></p><?php endif; ?>
                    </div>
                </div>
                <div class="form-actions">
                    <button type="submit" class="btn btn-primary">Save changes <?= icon_svg('check') ?></button>
                </div>
            </form>
        </div>
    </div>

    <aside class="stack">
        <div class="card">
            <h2>Account</h2>
            <div class="account-facts">
                <div class="account-fact"><span>Status</span><strong><span class="status status--completed">Active</span></strong></div>
                <div class="account-fact"><span>Role</span><strong><?= e(role_label((string) $user['role'])) ?></strong></div>
                <div class="account-fact"><span>Verified</span><strong><?= $user['email_verified_at'] ? e(pht((string) $user['email_verified_at'], 'M j, Y')) : '—' ?></strong></div>
                <div class="account-fact"><span>Member since</span><strong><?= e(pht((string) $user['created_at'], 'M j, Y')) ?></strong></div>
            </div>
            <a class="btn btn-outline btn-sm btn-block mt-2" href="<?= e(url('change_password.php')) ?>">Change password</a>
            <a class="btn btn-ghost btn-sm btn-block mt-1" href="<?= e(url('settings.php')) ?>">Account settings</a>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
