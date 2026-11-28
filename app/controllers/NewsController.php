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
}