<?php

class MovieController {
    private $movie;
    private $news;
    private $about;

    // Stores the movie, news, and about models used by public pages.
    public function __construct($movie, $news, $about) {
        $this->movie = $movie;
        $this->news = $news;
        $this->about = $about;
    }

    // Reads active movies, latest news, and about sections, then renders the home page (Read).
    public function movie() {
        $searchTitle = $_GET['search'] ?? '';
        if (!is_string($searchTitle)) {
            http_response_code(400);
            $searchTitle = '';
        } else {
            $searchTitle = trim($searchTitle);
        }

        $movies = $this->movie->getActiveMovies($searchTitle);
        $latestNews = $this->news->getLatestNews();
        $aboutSections = $this->about->getSections();
        require __DIR__ . '/../views/home.php';
    }

    // Reads a movie, its genres, and future screenings, then renders details or a 404 page (Read).
    public function movieDetails() {
        $movieId = filter_input(INPUT_GET, 'movieId', FILTER_VALIDATE_INT);
        $movie = $movieId ? $this->movie->getActiveMovieById($movieId) : false;

        if (!$movie) {
            http_response_code(404);
            require __DIR__ . '/../views/404.php';
            exit;
        }

        $genres = $this->movie->getGenresByMovieId($movieId);
        $screenings = $this->movie->getScreeningsByMovieId($movieId);
        require __DIR__ . '/../views/movieDetails.php';
    }
}
