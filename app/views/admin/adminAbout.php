<?php
$pageTitle = 'Manage About page - Glitterhaus Cinema';
require __DIR__ . '/../partials/header.php';
?>
<section class="page-heading">
    <a href="index.php?page=admin" class="button-small">&larr; Back to Admin Dashboard</a>
    <h1>Manage About page</h1>
</section>

<?php foreach ($adminAboutMessages as $message): ?>
    <p class="alert"><?= htmlspecialchars($message, ENT_QUOTES, 'UTF-8') ?></p>
<?php endforeach; ?>

<section class="admin-about-section contact-info-admin-section">
    <h2>Contact information</h2>
    <?php if (!empty($companyInfo)): ?>
        <article class="about-admin-card contact-admin-card">
            <form action="index.php?page=adminCompanyInfo"
                  method="post"
                  enctype="multipart/form-data"
                  class="about-admin-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="contact_update">
                <input type="hidden" name="companyInfoId" value="<?= (int) $companyInfo['companyInfoId'] ?>">

                <label for="contact-address">Address</label>
                <input id="contact-address"
                       name="address"
                       type="text"
                       maxlength="255"
                       value="<?= htmlspecialchars($companyInfo['address'], ENT_QUOTES, 'UTF-8') ?>"
                       required>

                <label for="contact-phone">Phone</label>
                <input id="contact-phone"
                       name="phoneNumber"
                       type="tel"
                       maxlength="20"
                       value="<?= htmlspecialchars($companyInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?>"
                       required>

                <label for="contact-email">Email</label>
                <input id="contact-email"
                       name="email"
                       type="email"
                       maxlength="100"
                       value="<?= htmlspecialchars($companyInfo['email'], ENT_QUOTES, 'UTF-8') ?>"
                       required>

                <p class="contact-admin-logo-label">Current logo</p>
                <img class="contact-admin-logo"
                     src="<?= htmlspecialchars($companyInfo['logoKey'], ENT_QUOTES, 'UTF-8') ?>"
                     alt="Current Glitterhaus Cinema logo">

                <label for="contact-logo-file">Upload a new logo (optional, max 5 MB)</label>
                <input id="contact-logo-file"
                       name="logoFile"
                       type="file"
                       accept="image/jpeg,image/png,image/gif,image/webp">

                <button class="button" type="submit">Update contact information</button>
            </form>
        </article>
    <?php else: ?>
        <p class="empty-state">No contact information exists to update.</p>
    <?php endif; ?>
</section>

<section class="admin-about-section opening-hours-admin-section">
    <h2>Opening hours</h2>
    <?php if (empty($openingHours)): ?>
        <p class="empty-state">No opening hours exist to update.</p>
    <?php else: ?>
        <article class="about-admin-card opening-hours-admin-card">
            <form action="index.php?page=adminOpeningHours" method="post" class="opening-hours-admin-form">
                <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                <input type="hidden" name="action" value="opening_hours_update">

                <?php foreach ($openingHours as $hours): ?>
                    <div class="opening-hours-admin-row">
                        <span class="opening-hours-admin-day"><?= htmlspecialchars($hours['dayOfTheWeek'], ENT_QUOTES, 'UTF-8') ?></span>

                        <div class="opening-hours-admin-field">
                            <label for="hours-open-<?= (int) $hours['openingHoursId'] ?>">Opens at</label>
                            <input id="hours-open-<?= (int) $hours['openingHoursId'] ?>"
                                   name="openingHours[<?= (int) $hours['openingHoursId'] ?>][openTime]"
                                   type="time"
                                   value="<?= $hours['openTime'] === null ? '' : htmlspecialchars(substr($hours['openTime'], 0, 5), ENT_QUOTES, 'UTF-8') ?>">
                        </div>

                        <div class="opening-hours-admin-field">
                            <label for="hours-close-<?= (int) $hours['openingHoursId'] ?>">Closes at</label>
                            <input id="hours-close-<?= (int) $hours['openingHoursId'] ?>"
                                   name="openingHours[<?= (int) $hours['openingHoursId'] ?>][closeTime]"
                                   type="time"
                                   value="<?= $hours['closeTime'] === null ? '' : htmlspecialchars(substr($hours['closeTime'], 0, 5), ENT_QUOTES, 'UTF-8') ?>">
                        </div>
                    </div>
                <?php endforeach; ?>
                <div class="opening-hours-admin-actions">
                    <button class="button" type="submit">Update opening hours</button>
                </div>
            </form>
        </article>
        <p class="form-footer">Leave both times blank to mark a day as closed.</p>
    <?php endif; ?>
</section>

<section class="admin-about-section">
    <h2>Add a section</h2>
    <form action="index.php?page=adminAbout" method="post" class="about-admin-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">

        <label for="create-title">Title</label>
        <input id="create-title" name="title" type="text" maxlength="150" required>

        <label for="create-content">Content</label>
        <textarea id="create-content" name="content" rows="6" required></textarea>

        <label for="create-order">Display order</label>
        <input id="create-order" name="displayOrder" type="number" min="0" value="0" required>

        <button class="button" type="submit">Add section</button>
    </form>
</section>

<section class="admin-about-section">
    <h2>Existing sections</h2>
    <?php if (empty($sections)): ?>
        <p class="empty-state">No About sections exist yet.</p>
    <?php else: ?>
        <?php foreach ($sections as $section): ?>
            <article class="about-admin-card">
                <form action="index.php?page=adminAbout" method="post" class="about-admin-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="aboutId" value="<?= (int) $section['aboutId'] ?>">

                    <label for="title-<?= (int) $section['aboutId'] ?>">Title</label>
                    <input id="title-<?= (int) $section['aboutId'] ?>"
                           name="title"
                           type="text"
                           maxlength="150"
                           value="<?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?>"
                           required>

                    <label for="content-<?= (int) $section['aboutId'] ?>">Content</label>
                    <textarea id="content-<?= (int) $section['aboutId'] ?>"
                              name="content"
                              rows="6"
                              required><?= htmlspecialchars($section['content'], ENT_QUOTES, 'UTF-8') ?></textarea>

                    <label for="order-<?= (int) $section['aboutId'] ?>">Display order</label>
                    <input id="order-<?= (int) $section['aboutId'] ?>"
                           name="displayOrder"
                           type="number"
                           min="0"
                           value="<?= (int) $section['displayOrder'] ?>"
                           required>

                    <button class="button" type="submit">Save changes</button>
                </form>

                <form action="index.php?page=adminAbout"
                      method="post"
                      class="about-delete-form"
                      onsubmit="return confirm('Delete this About section?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="aboutId" value="<?= (int) $section['aboutId'] ?>">
                    <button class="button button-danger" type="submit">Delete</button>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>

<?php require __DIR__ . '/../partials/footer.php'; ?>
