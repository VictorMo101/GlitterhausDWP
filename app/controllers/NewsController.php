<?php

Class NewsController {
    private $news;

        // Stores the news model used to read article data.
        public function __construct($news) {
        $this->news = $news;
    }

    // Reads all articles and renders the news overview (Read).
    public function news() {
        $articles = $this->news->getNews();
        require __DIR__ . '/../views/newsOverview.php';
    }

    // Validates an article ID, reads the article, and renders it or a 404 page (Read).
    public function newsArticle() {
        $newsId = filter_input(INPUT_GET, 'newsId', FILTER_VALIDATE_INT);
        $article = $newsId ? $this->news->getNewsById($newsId) : false;

        if (!$article) {
            http_response_code(404);
            require __DIR__ . '/../views/404.php';
            exit;
        }

        require __DIR__ . '/../views/newsArticle.php';
    }
}