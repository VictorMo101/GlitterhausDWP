<?php
require_once __DIR__ . '/BaseAdminController.php';
require_once __DIR__ . '/../../helpers/ImageUploader.php';

class AdminMovieController extends BaseAdminController {
    private $movie;
    private $imageUploader;

        public function __construct($movie) {
        $this->movie = $movie;
        $this->imageUploader = new ImageUploader(dirname(__DIR__, 3));
    }

    public function adminMovie() {
        $this->requireAdmin();

        if ($_SERVER['REQUEST_METHOD'] === 'POST') {
            $this->requireValidCsrf();

            $action = $_POST['action'] ?? '';
            $movieId = filter_input(INPUT_POST, 'movieId', FILTER_VALIDATE_INT);
            $uploadedPosterPath = null;

            try {
                if ($action === 'delete') {
                    $existingMovie = $movieId ? $this->movie->getMovieById($movieId) : false;
                    if (!$existingMovie) {
                        throw new InvalidArgumentException('A valid movie is required.');
                    }

                    $this->movie->deleteMovie($movieId);
                    $this->imageUploader->delete($existingMovie['posterUrl']);
                    $this->flash('admin_movie_message', 'Movie deleted successfully.');
                } elseif ($action === 'toggleActive') {
                    $isActive = filter_var($_POST['isActive'] ?? null, FILTER_VALIDATE_INT);
                    if (!$movieId || !$this->movie->getMovieById($movieId)
                        || $isActive === false || !in_array($isActive, [0, 1], true)) {
                        throw new InvalidArgumentException('A valid movie status is required.');
                    }

                    $this->movie->setActive($movieId, $isActive);
                    $this->flash(
                        'admin_movie_message',
                        $isActive === 1 ? 'Movie activated successfully.' : 'Movie deactivated successfully.'
                    );
                } elseif ($action === 'create' || $action === 'update') {
                    $title = is_string($_POST['title'] ?? null) ? trim($_POST['title']) : '';
                    $description = is_string($_POST['description'] ?? null)
                        ? trim($_POST['description'])
                        : '';
                    $durationMinutes = filter_var($_POST['durationMinutes'] ?? null, FILTER_VALIDATE_INT);
                    $ageRatingId = filter_var($_POST['ageRatingId'] ?? null, FILTER_VALIDATE_INT);

                    if ($title === '') {
                        throw new InvalidArgumentException('A title is required.');
                    }
                    if (mb_strlen($title) > 150) {
                        throw new InvalidArgumentException('The title must not exceed 150 characters.');
                    }
                    if ($durationMinutes === false || $durationMinutes < 1) {
                        throw new InvalidArgumentException('Duration must be a positive whole number.');
                    }

                    $ageRatings = $this->movie->getAgeRatings();
                    $ageRatingIds = array_map('intval', array_column($ageRatings, 'ageRatingId'));
                    if ($ageRatingId === false || !in_array($ageRatingId, $ageRatingIds, true)) {
                        throw new InvalidArgumentException('Select a valid age rating.');
                    }

                    $genreIds = $_POST['genreIds'] ?? [];
                    if (!is_array($genreIds)) {
                        throw new InvalidArgumentException('Select valid genres.');
                    }
                    $availableGenreIds = array_map(
                        'intval',
                        array_column($this->movie->getAllGenres(), 'genreId')
                    );
                    $validatedGenreIds = [];
                    foreach ($genreIds as $genreId) {
                        $genreId = filter_var($genreId, FILTER_VALIDATE_INT);
                        if ($genreId === false || !in_array($genreId, $availableGenreIds, true)) {
                            throw new InvalidArgumentException('Select valid genres.');
                        }
                        $validatedGenreIds[] = $genreId;
                    }

                    $existingMovie = false;
                    if ($action === 'update') {
                        $existingMovie = $movieId ? $this->movie->getMovieById($movieId) : false;
                        if (!$existingMovie) {
                            throw new InvalidArgumentException('A valid movie is required.');
                        }
                    }

                    $removePoster = ($_POST['removePoster'] ?? '') === '1';
                    $uploadedPosterPath = $this->imageUploader->store('posterFile', 'movies');
                    $posterUrl = $uploadedPosterPath
                        ?? ($removePoster ? null : ($existingMovie['posterUrl'] ?? null));
                    $description = $description === '' ? null : $description;

                    if ($action === 'create') {
                        $newMovieId = $this->movie->createMovie(
                            $title,
                            $description,
                            $durationMinutes,
                            $posterUrl,
                            $ageRatingId,
                            1
                        );
                        $this->movie->replaceGenres($newMovieId, $validatedGenreIds);
                        $uploadedPosterPath = null;
                        $this->flash('admin_movie_message', 'Movie added successfully.');
                    } else {
                        $this->movie->updateMovie(
                            $movieId,
                            $title,
                            $description,
                            $durationMinutes,
                            $posterUrl,
                            $ageRatingId,
                            (int) $existingMovie['isActive']
                        );
                        $this->movie->replaceGenres($movieId, $validatedGenreIds);
                        $uploadedPosterPath = null;
                        if ($existingMovie['posterUrl'] !== $posterUrl) {
                            $this->imageUploader->delete($existingMovie['posterUrl']);
                        }
                        $this->flash('admin_movie_message', 'Movie updated successfully.');
                    }
                } else {
                    throw new InvalidArgumentException('Unknown action.');
                }
            } catch (InvalidArgumentException | PDOException | RuntimeException $exception) {
                if ($uploadedPosterPath !== null) {
                    $this->imageUploader->delete($uploadedPosterPath);
                }

                if ($exception instanceof RuntimeException && !($exception instanceof PDOException)) {
                    error_log('Movie poster upload failed: ' . $exception->getMessage());
                }
                $this->flash(
                    'admin_movie_message',
                    $exception instanceof PDOException
                        ? ($action === 'delete' && $exception->getCode() === '23000'
                            ? 'This movie has screenings or bookings and cannot be deleted. Deactivate it instead.'
                            : 'The movie could not be processed. Please try again.')
                        : ($exception instanceof RuntimeException
                            ? 'The poster image could not be uploaded. Please try again.'
                            : $exception->getMessage())
                );
            }

            redirect_to('index.php?page=adminMovie');
        }

        $movies = $this->movie->getAllMovies();
        $ageRatings = $this->movie->getAgeRatings();
        $genres = $this->movie->getAllGenres();
        foreach ($movies as &$movie) {
            $movie['genreIds'] = $this->movie->getGenreIdsByMovieId($movie['movieId']);
        }
        unset($movie);
        $adminMovieMessage = $this->pullFlash('admin_movie_message');

        require __DIR__ . '/../../views/admin/adminMovie.php';
    }
}
