<?php
$pageTitle = 'Profile - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>
<div class="profile-page">
    <h1>Hi <?= htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8') ?>!</h1>
    <p class="profile-intro">Change user settings?</p>

    <?php if ($message !== null): ?>
        <p class="profile-message" role="status"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
    <?php endif; ?>

    <form class="profile-form" action="index.php?page=profile" method="post">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">

        <div class="profile-fields">
            <div class="profile-field">
                <label for="username">Username</label>
                <input id="username" name="username" type="text" maxlength="50" required
                       value="<?= htmlspecialchars($account['username'], ENT_QUOTES, 'UTF-8') ?>">
            </div>

            <div class="profile-field">
                <label for="email">Email</label>
                <input id="email" name="email" type="email" maxlength="255" required
                       value="<?= htmlspecialchars($account['email'], ENT_QUOTES, 'UTF-8') ?>">
            </div>
        </div>

        <div class="profile-fields">
            <div class="profile-field">
                <label for="new-password">New password</label>
                <input id="new-password" name="new_password" type="password"
                       minlength="8"
                       pattern="(?=.*[A-Z])(?=.*[0-9])(?=.*[^A-Za-z0-9\s]).{8,}"
                       title="At least 8 characters, including an uppercase letter, a number, and a special symbol."
                       autocomplete="new-password">
            </div>

            <div class="profile-field">
                <label for="confirm-password">Confirm new password</label>
                <input id="confirm-password" name="confirm_password" type="password"
                       minlength="8" autocomplete="new-password">
            </div>
        </div>

        <p class="profile-help">
            Use at least 8 characters with an uppercase letter, a number, and a special symbol.
            Leave both fields blank to keep your current password.
        </p>

        <div class="profile-actions">
            <div class="profile-field profile-current-password">
                <label for="current-password">Current password</label>
                <input id="current-password" name="current_password" type="password"
                       autocomplete="current-password" required>
            </div>

            <div class="profile-buttons">
                <button class="button" type="submit" name="action" value="save_changes">
                    Confirm changes
                </button>
                <button class="button button-danger" type="submit" name="action" value="delete_account"
                        onclick="return confirm('Delete your account? This will also get rid of your bookings.');">
                    Delete account
                </button>
            </div>
        </div>
    </form>
</div>

<?php require __DIR__ . '/partials/footer.php'; ?>