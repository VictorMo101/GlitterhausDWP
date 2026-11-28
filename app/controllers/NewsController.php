<?php 

Class NewsController {
    private $news;

        public function __construct($news) {
        $this->news = $news;
    }

    public function news() {
        $articles = $this->news->getNews();
        require __DIR__ . '/../views/newsOverview.php';
    }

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