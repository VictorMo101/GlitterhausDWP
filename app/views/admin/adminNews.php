<?php
$pageTitle = 'Manage news - Glitterhaus Cinema';
require __DIR__ . '/../partials/header.php';
?>
<section class="page-heading">
    <a href="index.php?page=admin" class="button button-small">↩ Back to Admin Dashboard</a>
    <h1>Manage News</h1>
</section>

<?php if (!empty($adminNewsMessage)): ?>
    <p class="alert"><?= htmlspecialchars($adminNewsMessage, ENT_QUOTES, 'UTF-8') ?></p>
<?php endif; ?>

<section class="admin-news-section">
    <h2>Add a news article</h2>
    <form action="index.php?page=adminNews" method="post" enctype="multipart/form-data" class="news-admin-form">
        <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
        <input type="hidden" name="action" value="create">

        <label for="create-news-title">Title</label>
        <input id="create-news-title" name="title" type="text" maxlength="150" required>

        <label for="create-news-content">Content</label>
        <textarea id="create-news-content" name="content" rows="6" required></textarea>

        <label for="create-news-author">Author</label>
        <input id="create-news-author" name="newsAuthor" type="text" maxlength="100" required>

        <label for="create-news-image">Image (optional, max 5 MB)</label>
        <input id="create-news-image"
               name="newsImageFile"
               type="file"
               accept="image/jpeg,image/png,image/gif,image/webp">

        <button class="button" type="submit">Add news article</button>
    </form>
</section>

<section class="admin-news-section">
    <h2>Existing news</h2>
    <?php if (empty($articles)): ?>
        <p class="empty-state">No news articles exist yet.</p>
    <?php else: ?>
        <?php foreach ($articles as $article): ?>
            <article class="news-admin-card">
                <form action="index.php?page=adminNews"
                      method="post"
                      enctype="multipart/form-data"
                      class="news-admin-form">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="newsId" value="<?= (int) $article['newsId'] ?>">

                    <label for="news-title-<?= (int) $article['newsId'] ?>">Title</label>
                    <input id="news-title-<?= (int) $article['newsId'] ?>"
                           name="title"
                           type="text"
                           maxlength="150"
                           value="<?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?>"
                           required>

                    <label for="news-content-<?= (int) $article['newsId'] ?>">Content</label>
                    <textarea id="news-content-<?= (int) $article['newsId'] ?>"
                              name="content"
                              rows="6"
                              required><?= htmlspecialchars($article['content'], ENT_QUOTES, 'UTF-8') ?></textarea>

                    <label for="news-author-<?= (int) $article['newsId'] ?>">Author</label>
                    <input id="news-author-<?= (int) $article['newsId'] ?>"
                           name="newsAuthor"
                           type="text"
                           maxlength="100"
                           value="<?= htmlspecialchars($article['newsAuthor'], ENT_QUOTES, 'UTF-8') ?>"
                           required>

                    <?php if (!empty($article['newsImage'])): ?>
                        <p class="news-admin-image-label">Current image</p>
                        <img class="news-admin-image"
                             src="<?= htmlspecialchars($article['newsImage'], ENT_QUOTES, 'UTF-8') ?>"
                             alt="Current image for <?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?>">
                        <label class="news-admin-remove-image">
                            <input type="checkbox" name="removeNewsImage" value="1">
                            Remove current image
                        </label>
                    <?php endif; ?>

                    <label for="news-image-<?= (int) $article['newsId'] ?>">Upload a new image (optional, max 5 MB)</label>
                    <input id="news-image-<?= (int) $article['newsId'] ?>"
                           name="newsImageFile"
                           type="file"
                           accept="image/jpeg,image/png,image/gif,image/webp">

                    <button class="button" type="submit">Save changes</button>
                </form>

                <form action="index.php?page=adminNews"
                      method="post"
                      class="news-delete-form"
                      onsubmit="return confirm('Delete this news article?');">
                    <input type="hidden" name="csrf_token" value="<?= htmlspecialchars(csrf_token(), ENT_QUOTES, 'UTF-8') ?>">
                    <input type="hidden" name="action" value="delete">
                    <input type="hidden" name="newsId" value="<?= (int) $article['newsId'] ?>">
                    <button class="button button-danger" type="submit">Delete</button>
                </form>
            </article>
        <?php endforeach; ?>
    <?php endif; ?>
</section>
<?php require __DIR__ . '/../partials/footer.php'; ?>