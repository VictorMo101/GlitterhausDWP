<?php
$pageTitle = 'About - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">About Glitterhaus</p>
    <h1>Our story</h1>
</section>

<section class="about-details" aria-label="Contact information and opening hours">
    <div class="about-details__column about-details__contact">
        <?php if (!empty($contactInfo)): ?>
            <img class="about-details__logo"
                 src="<?= htmlspecialchars($contactInfo['logoKey'], ENT_QUOTES, 'UTF-8') ?>"
                 alt="Glitterhaus Cinema logo">
            <table class="about-details__table">
                <tbody>
                    <tr>
                        <th scope="row">Address</th>
                        <td><?= htmlspecialchars($contactInfo['address'], ENT_QUOTES, 'UTF-8') ?></td>
                    </tr>
                    <tr>
                        <th scope="row">Phone</th>
                        <td><a href="tel:<?= htmlspecialchars($contactInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactInfo['phoneNumber'], ENT_QUOTES, 'UTF-8') ?></a></td>
                    </tr>
                    <tr>
                        <th scope="row">Email</th>
                        <td><a href="mailto:<?= htmlspecialchars($contactInfo['email'], ENT_QUOTES, 'UTF-8') ?>"><?= htmlspecialchars($contactInfo['email'], ENT_QUOTES, 'UTF-8') ?></a></td>
                    </tr>
                </tbody>
            </table>
        <?php else: ?>
            <p class="about-details__empty">Contact information is currently unavailable.</p>
        <?php endif; ?>
    </div>

    <div class="about-details__column">
        <h2>Opening hours</h2>
        <?php if (!empty($openingHours)): ?>
            <table class="about-details__table">
                <tbody>
                    <?php foreach ($openingHours as $hours): ?>
                        <tr>
                            <th scope="row"><?= htmlspecialchars($hours['dayOfTheWeek'], ENT_QUOTES, 'UTF-8') ?></th>
                            <td>
                                <?php if ($hours['openTime'] === null || $hours['closeTime'] === null): ?>
                                    Closed
                                <?php else: ?>
                                    <?= htmlspecialchars(substr($hours['openTime'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                    &ndash;
                                    <?= htmlspecialchars(substr($hours['closeTime'], 0, 5), ENT_QUOTES, 'UTF-8') ?>
                                <?php endif; ?>
                            </td>
                        </tr>
                    <?php endforeach; ?>
                </tbody>
            </table>
        <?php else: ?>
            <p class="about-details__empty">Opening hours are currently unavailable.</p>
        <?php endif; ?>
    </div>
</section>

<?php if (empty($sections)): ?>
    <div class="empty-state">
        <p>About information is currently unavailable.</p>
    </div>
<?php else: ?>
    <section class="about-grid">
        <?php foreach ($sections as $section): ?>
            <article class="about-card">
                <h2><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                <p><?= htmlspecialchars($section['content'], ENT_QUOTES, 'UTF-8') ?></p>
            </article>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>