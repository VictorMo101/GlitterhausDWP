<?php
$pageTitle = 'Contact - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Contact</p>
</section>

<section class="contact-result-card" aria-live="polite">
    <p class="kicker"><?= htmlspecialchars($result['code'], ENT_QUOTES, 'UTF-8') ?></p>
    <h1><?= htmlspecialchars($result['title'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="message">
        <?= htmlspecialchars($result['message'], ENT_QUOTES, 'UTF-8') ?>
        <?php if ($result['name'] !== null): ?>
            <strong><?= htmlspecialchars($result['name'], ENT_QUOTES, 'UTF-8') ?></strong><?= htmlspecialchars($result['messageSuffix'], ENT_QUOTES, 'UTF-8') ?>
        <?php endif; ?>
    </p>
    <a class="button" href="index.php?page=home">Return to home</a>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
