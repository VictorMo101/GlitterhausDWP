<?php
$pageTitle = 'Glitterhaus Cinema';
require __DIR__ . '/partials/header.php';
?>
    <section class="page-heading" id="home-program">
        <p class="eyebrow">Your next night out</p>
        <h1>Now showing</h1>
        <p>Discover something worth watching at Glitterhaus Cinema.</p>
    </section>
    <nav class="home-shortcuts" aria-label="Homepage sections">
        <a class="button" href="#home-program">Program</a>
        <a class="button" href="#home-news">Latest news</a>
        <a class="button" href="#home-about">About Glitterhaus</a>
    </nav>
    <form class="movie-search-form" action="index.php" method="get">
        <input type="hidden" name="page" value="home">
        <label class="movie-search-label" for="movie-search">
            Search movies by title
            <input id="movie-search" name="search" type="search" maxlength="150"
                   value="<?= htmlspecialchars($searchTitle, ENT_QUOTES, 'UTF-8') ?>"
                   placeholder="Enter a movie title">
        </label>
        <div class="movie-search-actions">
            <button class="button" type="submit">Search</button>
            <?php if ($searchTitle !== ''): ?>
                <a href="index.php?page=home">Clear</a>
            <?php endif; ?>
        </div>
    </form>
    <?php if (empty($movies)): ?>
        <div class="empty-state">
            <?php if ($searchTitle !== ''): ?>
                <p>No movies match "<?= htmlspecialchars($searchTitle, ENT_QUOTES, 'UTF-8') ?>".</p>
            <?php else: ?>
                <p>No movies are currently available.</p>
            <?php endif; ?>
        </div>
    <?php else: ?>
        <section class="movie-grid">
            <?php foreach ($movies as $movie): ?>
                <a class="movie-link" href="index.php?page=movieDetails&amp;movieId=<?= (int) $movie['movieId'] ?>">
                    <article class="movie-card">
                        <?php if (!empty($movie['posterUrl'])): ?>
                            <div class="poster-wrap">
                                <img src="<?= htmlspecialchars($movie['posterUrl'], ENT_QUOTES, 'UTF-8') ?>"
                                     alt="Poster for <?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?>">
                                <?php if (!empty($movie['streamsToday'])): ?>
                                    <p class="streaming-today">Showing today!</p>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                        <h3><?= htmlspecialchars($movie['title'], ENT_QUOTES, 'UTF-8') ?></h3>
                        <p class="movie-meta">
                            <?= (int) $movie['durationMinutes'] ?> min
                            <?php if ($movie['ageRating']): ?>
                                · Rated <?= htmlspecialchars($movie['ageRating'], ENT_QUOTES, 'UTF-8') ?>
                            <?php endif; ?>
                        </p>
                    </article>
                </a>
            <?php endforeach; ?>
        </section>
    <?php endif; ?>

    <section class="home-news" id="home-news">
        <div class="home-news__heading">
            <div>
                <p class="eyebrow">Stay up to date</p>
                <h2>Latest news</h2>
            </div>
            <a href="index.php?page=newsOverview">All news</a>
        </div>
        <?php if (empty($latestNews)): ?>
            <p class="home-news__empty">No news articles yet.</p>
        <?php else: ?>
            <ul class="home-news__list">
                <?php foreach ($latestNews as $article): ?>
                    <li>
                        <a href="index.php?page=newsArticle&amp;newsId=<?= (int) $article['newsId'] ?>">
                            <span><?= htmlspecialchars($article['title'], ENT_QUOTES, 'UTF-8') ?></span>
                            <time datetime="<?= htmlspecialchars($article['createdAt'], ENT_QUOTES, 'UTF-8') ?>">
                                <?= htmlspecialchars(date('M j, Y', strtotime($article['createdAt'])), ENT_QUOTES, 'UTF-8') ?>
                            </time>
                        </a>
                    </li>
                <?php endforeach; ?>
            </ul>
        <?php endif; ?>
    </section>

    <section class="home-about" id="home-about">
        <div class="home-news__heading">
            <div>
                <p class="eyebrow">Get to know us</p>
                <h2>About Glitterhaus</h2>
            </div>
        </div>
        <?php if (empty($aboutSections)): ?>
            <p class="home-news__empty">About information is currently unavailable.</p>
        <?php else: ?>
            <div class="home-about__grid">
                <?php foreach ($aboutSections as $section): ?>
                    <article class="about-card">
                        <h2><?= htmlspecialchars($section['title'], ENT_QUOTES, 'UTF-8') ?></h2>
                        <p><?= htmlspecialchars($section['content'], ENT_QUOTES, 'UTF-8') ?></p>
                    </article>
                <?php endforeach; ?>
            </div>
        <?php endif; ?>
    </section>
<?php require __DIR__ . '/partials/footer.php'; ?>
