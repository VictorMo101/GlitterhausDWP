<?php
$pageTitle = 'Contact - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>
<section class="page-heading">
    <p class="eyebrow">Contact</p>
</section>

<section class="contact-result-card" aria-live="polite">
    <?= $result ?>
    <a class="button" href="index.php?page=home">Return to home</a>
</section>
<?php require __DIR__ . '/partials/footer.php'; ?>
