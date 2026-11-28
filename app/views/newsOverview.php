<?php
$pageTitle = 'News - Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>

<section class="page-heading">
    <p class="eyebrow">Glitterhaus Cinema</p>
    <h1>Latest news</h1>
</section>

<?php if (empty($articles)): ?>
    <div class="empty-state">
        <p>There are no news articles at the moment.</p>
    </div>
<?php else: ?>
    <section class="news-list">
        <?php foreach ($articles as $article): ?>
            <a class="news-card" href="index.php?page=newsArticle&amp;newsId=<?= (int) $article['newsId'] ?>">
                <?php if (!empty($article['newsImage'])): ?>
                    <img
                        class="news-card__image"
                        src="<?= htmlspecialchars($article['newsImage'], ENT_QUOTES, 'UTF-8') ?>"
                        alt="<?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?>"
                        loading="lazy"
                    >
                <?php endif; ?>
                <h2 class="news-card__title"><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                <div class="news-card__content">
                    <p class="news-card__excerpt"><?= nl2br(htmlspecialchars($article['content'], ENT_QUOTES, 'UTF-8')) ?></p>
                    <p class="news-card__meta">
                        <small>
                            By <?= htmlspecialchars($article['newsAuthor'], ENT_QUOTES, 'UTF-8') ?>
                            &middot;
                            <time datetime="<?= htmlspecialchars($article['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(date('F j, Y', strtotime($article['createdAt'])), ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </small>
                    </p>
                </div>
            </a>
        <?php endforeach; ?>
    </section>
<?php endif; ?>

<?php require __DIR__ . '/partials/footer.php'; ?>