<?php
$pageTitle = $article['title'] . ' - News - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>

<a class="back-link" href="index.php?page=newsOverview">&larr; Back to news</a>
<article class="news-article">
    <?php if (!empty($article['newsImage'])): ?>
        <img
            class="news-card__image"
            src="<?= htmlspecialchars($article['newsImage'], ENT_QUOTES, 'UTF-8') ?>"
            alt="<?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?>"
        >
    <?php endif; ?>
    <h1><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></h1>
    <p class="news-article__meta">
        By <?= htmlspecialchars($article['newsAuthor'], ENT_QUOTES, 'UTF-8') ?>
        &middot;
        <time datetime="<?= htmlspecialchars($article['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
            <?= htmlspecialchars(date('F j, Y', strtotime($article['createdAt'])), ENT_QUOTES, 'UTF-8') ?>
        </time>
    </p>
    <div class="news-article__content">
        <p><?= nl2br(htmlspecialchars($article['content'], ENT_QUOTES, 'UTF-8')) ?></p>
    </div>
</article>

<?php require __DIR__ . '/partials/footer.php'; ?>