<?php
declare(strict_types=1);

require_once __DIR__ . '/php/bootstrap.php';
require_once __DIR__ . '/php/layout.php';

/**
 * security_questions.php
 * Lets the signed-in owner replace their three authentication questions and
 * answers after re-authenticating with the current password. Answers are
 * lowercased and hashed; they are never displayed again.
 */

require_login();
$user = current_user();
if ($user === null) {
    redirect('login.php');
}
$id = (string) $user['id_number'];
$errors = [];

$current = [];
$stmt = db()->prepare('SELECT question_id FROM security_answers WHERE id_number = :id ORDER BY question_id');
$stmt->execute([':id' => $id]);
foreach ($stmt->fetchAll() as $row) {
    $current[] = (int) $row['question_id'];
}

$selected = ['', '', ''];
$answers = ['', '', ''];

if (is_post()) {
    csrf_require('update security questions');
    $selected = array_values(array_map('strval', (array) ($_POST['question'] ?? ['', '', ''])));
    $answers = array_values(array_map('strval', (array) ($_POST['answer'] ?? ['', '', ''])));
    while (count($selected) < 3) { $selected[] = ''; }
    while (count($answers) < 3) { $answers[] = ''; }

    $currentPassword = (string) ($_POST['current_password'] ?? '');

    if (!verify_password($currentPassword, (string) $user['password_hash'])) {
        $errors['current_password'] = 'Your current password is incorrect.';
    }
    if (($questionError = validate_question_choice($selected)) !== null) {
        $errors['questions'] = $questionError;
    }
    foreach ($answers as $index => $answer) {
        if (($answerError = validate_answer($answer, 'Answer ' . ($index + 1))) !== null) {
            $errors['answer_' . $index] = $answerError;
        }
    }

    if ($errors === []) {
        try {
            $pdo = db();
            $pdo->beginTransaction();
            $pdo->prepare('DELETE FROM security_answers WHERE id_number = :id')->execute([':id' => $id]);
            $insert = $pdo->prepare(
                'INSERT INTO security_answers (id_number, question_id, answer_hash, created_at)
                 VALUES (:id, :question, :hash, NOW())'
            );
            foreach ($selected as $index => $questionId) {
                $insert->execute([
                    ':id' => $id,
                    ':question' => (int) $questionId,
                    ':hash' => hash_answer($answers[$index]),
                ]);
            }
            $pdo->commit();
        } catch (Throwable $e) {
            if (isset($pdo) && $pdo->inTransaction()) {
                $pdo->rollBack();
            }
            private_log('Security questions update failed: ' . $e->getMessage());
            $errors['general'] = 'The questions could not be saved right now. Please try again.';
        }

        if ($errors === []) {
            activity_log('SECURITY_QUESTIONS_UPDATED', 'Account questions replaced', (string) $user['username'], $id);
            notify($id, 'Account questions updated', 'Your account questions were changed. If this was not you, contact the school administrator.', 'security', 'settings.php');
            flash('success', 'Your account questions were updated.');
            redirect('settings.php');
        }
    }
}

layout_start('Account Questions', [
    'active' => 'settings',
    'heading' => 'Account Questions',
    'subtitle' => 'Choose three different questions',
]);
?>

<?php page_heading('Account Questions', 'Re-enter your password to confirm this change.'); ?>

<div class="grid-main">
    <div class="card">
        <?php if (isset($errors['general'])): ?>
            <div class="alert alert--error" role="alert"><?= icon_svg('alert', 'icon alert__icon') ?><p><?= e($errors['general']) ?></p></div>
        <?php endif; ?>

        <form method="post" action="<?= e(url('security_questions.php')) ?>">
            <?= csrf_field() ?>
            <div class="stack-sm">
                <div class="field">
                    <label for="current_password">Current password <span class="req">*</span></label>
                    <div class="input-group">
                        <input type="password" id="current_password" name="current_password" maxlength="64" required autocomplete="current-password">
                        <button type="button" class="input-group__button" data-toggle-password data-target="current_password"
                                aria-label="Show password" aria-pressed="false"><?= icon_svg('eye') ?></button>
                    </div>
                    <?php if (isset($errors['current_password'])): ?>
                        <p class="hint hint--error"><?= e($errors['current_password']) ?></p>
                    <?php endif; ?>
                </div>

                <?php if (isset($errors['questions'])): ?>
                    <p class="hint hint--error" data-question-hint><?= e($errors['questions']) ?></p>
                <?php else: ?>
                    <p class="hint" data-question-hint></p>
                <?php endif; ?>

                <?php for ($i = 0; $i < 3; $i++): ?>
                    <div class="grid-2">
                        <div class="field">
                            <label for="question_<?= $i ?>">Question <?= $i + 1 ?> <span class="req">*</span></label>
                            <select id="question_<?= $i ?>" name="question[]" data-question-select required>
                                <option value="">Select a question</option>
                                <?php foreach (QUESTION_BANK as $number => $text): ?>
                                    <option value="<?= e((string) $number) ?>"<?= (string) ($selected[$i] ?? '') === (string) $number ? ' selected' : '' ?>>
                                        Q<?= e((string) $number) ?>. <?= e($text) ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        <div class="field">
                            <label for="answer_<?= $i ?>">Answer <?= $i + 1 ?> <span class="req">*</span></label>
                            <input type="text" id="answer_<?= $i ?>" name="answer[]" maxlength="50" autocomplete="off"
                                   data-rule="answer" data-label="Answer <?= $i + 1 ?>" required>
                            <?php if (isset($errors['answer_' . $i])): ?>
                                <p class="hint hint--error"><?= e($errors['answer_' . $i]) ?></p>
                            <?php endif; ?>
                        </div>
                    </div>
                <?php endfor; ?>
            </div>

            <div class="form-actions">
                <button type="submit" class="btn btn-primary">Save questions <?= icon_svg('check') ?></button>
                <a class="btn btn-outline" href="<?= e(url('settings.php')) ?>">Cancel</a>
            </div>
        </form>
    </div>

    <aside class="stack">
        <div class="card">
            <h2>Currently selected questions</h2>
            <?php if ($current === []): ?>
                <p class="muted small mb-0">No questions are set on this account.</p>
            <?php else: ?>
                <ol class="small muted mb-0">
                    <?php foreach ($current as $questionId): ?>
                        <li><?= e(QUESTION_BANK[$questionId] ?? 'Question ' . $questionId) ?></li>
                    <?php endforeach; ?>
                </ol>
            <?php endif; ?>
        </div>
        <div class="card">
            <h2>Your answers</h2>
            <p class="muted small mb-0">Answers are private. They are never shown again and never appear in logs or e-mails.</p>
        </div>
    </aside>
</div>

<?php layout_end(); ?>
