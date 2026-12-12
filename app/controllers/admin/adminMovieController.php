<?php
require_once __DIR__ . '/BaseAdminController.php';
require_once __DIR__ . '/../../helpers/ImageUploader.php';

class AdminMovieController extends BaseAdminController {
    private $movie;
    private $screening;
    private $imageUploader;

    // Stores the movie and screening models plus image uploader.
    public function __construct($movie, $screening) {
        $this->movie = $movie;
        $this->screening = $screening;
        $this->imageUploader = new ImageUploader(dirname(__DIR__, 3));
    }

    // Handles movie, genre, status, and screening Create, Update, and Delete actions.
    public function adminMovie() {
        $this->requireAdmin();
        $searchTitle = $_GET['search'] ?? '';
        if (!is_string($searchTitle)) {
            http_response_code(400);
            $searchTitle = '';
        } else {
            $searchTitle = trim($searchTitle);
        }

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
                } elseif ($action === 'scheduleScreenings') {
                    $movie = $movieId ? $this->movie->getMovieById($movieId) : false;
                    if (!$movie || (int) $movie['isActive'] !== 1) {
                        throw new InvalidArgumentException('Select an active movie.');
                    }

                    $schedule = $this->getScreeningScheduleFromPost();
                    $this->flash('admin_movie_message', $this->scheduleMovie($movieId, $schedule));
                } elseif ($action === 'deleteScreening') {
                    $screeningId = filter_input(INPUT_POST, 'screeningId', FILTER_VALIDATE_INT);
                    if (!$screeningId || !$this->screening->deleteScreening($screeningId)) {
                        throw new InvalidArgumentException('A valid screening is required.');
                    }

                    $this->flash('admin_movie_message', 'Screening deleted successfully.');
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

                    $schedule = $action === 'create'
                        ? $this->getScreeningScheduleFromPost()
                        : null;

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
                        try {
                            $this->movie->replaceGenres($newMovieId, $validatedGenreIds);
                            $screeningMessage = $this->scheduleMovie($newMovieId, $schedule);
                        } catch (InvalidArgumentException | PDOException $exception) {
                            try {
                                $this->movie->deleteMovie($newMovieId);
                            } catch (PDOException $cleanupException) {
                                error_log(
                                    'Failed to remove a new movie after screening setup failed: '
                                    . $cleanupException->getMessage()
                                );
                                throw $cleanupException;
                            }
                            throw $exception;
                        }
                        $uploadedPosterPath = null;
                        $this->flash(
                            'admin_movie_message',
                            'Movie added successfully. ' . $screeningMessage
                        );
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
                        ? 'The requested action could not be completed. Please try again.'
                        : ($exception instanceof RuntimeException
                            ? 'The poster image could not be uploaded. Please try again.'
                            : $exception->getMessage())
                );
            }

            redirect_to('index.php?page=adminMovie');
        }

        $movies = $this->movie->getAllMovies($searchTitle);
        $ageRatings = $this->movie->getAgeRatings();
        $genres = $this->movie->getAllGenres();
        $auditoriumTypes = $this->screening->getAuditoriumTypes();
        $screeningSlots = SCREENING_SLOTS;
        foreach ($movies as &$movie) {
            $movie['genreIds'] = $this->movie->getGenreIdsByMovieId($movie['movieId']);
            $movie['screenings'] = $this->screening->getByMovieId($movie['movieId']);
        }
        unset($movie);
        $adminMovieMessage = $this->pullFlash('admin_movie_message');

        require __DIR__ . '/../../views/admin/adminMovie.php';
    }

    // Validates submitted schedule fields and builds future screening start times.
    private function getScreeningScheduleFromPost() {
        $startDateValue = is_string($_POST['startDate'] ?? null)
            ? trim($_POST['startDate'])
            : '';
        $startDate = DateTimeImmutable::createFromFormat('!Y-m-d', $startDateValue);
        $dateErrors = DateTimeImmutable::getLastErrors();
        if (!$startDate || $startDate->format('Y-m-d') !== $startDateValue
            || ($dateErrors !== false
                && ($dateErrors['warning_count'] > 0 || $dateErrors['error_count'] > 0))) {
            throw new InvalidArgumentException('Enter a valid start date.');
        }
        if ($startDate < new DateTimeImmutable('today')) {
            throw new InvalidArgumentException('The start date cannot be in the past.');
        }

        $weeks = filter_var($_POST['weeks'] ?? null, FILTER_VALIDATE_INT);
        if ($weeks === false || !in_array($weeks, [1, 2, 3], true)) {
            throw new InvalidArgumentException('Select a schedule length of 1, 2, or 3 weeks.');
        }

        $weekdays = $_POST['weekdays'] ?? null;
        if (!is_array($weekdays) || $weekdays === []) {
            throw new InvalidArgumentException('Select at least one weekday.');
        }
        $selectedWeekdays = [];
        foreach ($weekdays as $weekday) {
            $weekday = filter_var($weekday, FILTER_VALIDATE_INT);
            if ($weekday === false || $weekday < 1 || $weekday > 7) {
                throw new InvalidArgumentException('Select valid weekdays.');
            }
            $selectedWeekdays[$weekday] = true;
        }

        $showingsPerDay = filter_var($_POST['showingsPerDay'] ?? null, FILTER_VALIDATE_INT);
        if ($showingsPerDay === false
            || $showingsPerDay < 1
            || $showingsPerDay > count(SCREENING_SLOTS)) {
            throw new InvalidArgumentException('Select a valid number of showings per day.');
        }

        $auditoriumTypeId = filter_var($_POST['auditoriumTypeId'] ?? null, FILTER_VALIDATE_INT);
        $auditoriumTypes = $this->screening->getAuditoriumTypes();
        $auditoriumTypeIds = array_map(
            'intval',
            array_column($auditoriumTypes, 'auditoriumTypeId')
        );
        if ($auditoriumTypeId === false
            || !in_array($auditoriumTypeId, $auditoriumTypeIds, true)) {
            throw new InvalidArgumentException('Select a valid auditorium type.');
        }

        $ticketPrice = is_string($_POST['ticketPrice'] ?? null)
            ? trim($_POST['ticketPrice'])
            : '';
        if (!preg_match('/^\d+(?:\.\d{1,2})?$/D', $ticketPrice)
            || (float) $ticketPrice <= 0
            || (float) $ticketPrice > 999999.99) {
            throw new InvalidArgumentException('Enter a positive ticket price with no more than two decimal places.');
        }

        $now = new DateTimeImmutable();
        $scheduleEnd = $startDate->modify('+' . ($weeks * 7) . ' days');
        $candidateStarts = [];
        for ($date = $startDate; $date < $scheduleEnd; $date = $date->modify('+1 day')) {
            if (!isset($selectedWeekdays[(int) $date->format('N')])) {
                continue;
            }

            foreach (array_slice(SCREENING_SLOTS, 0, $showingsPerDay) as $slot) {
                $candidate = new DateTimeImmutable($date->format('Y-m-d') . ' ' . $slot);
                if ($candidate >= $now) {
                    $candidateStarts[] = $candidate->format('Y-m-d H:i:s');
                }
            }
        }

        if ($candidateStarts === []) {
            throw new InvalidArgumentException('The selected schedule has no future showings.');
        }

        return [
            'auditoriumTypeId' => $auditoriumTypeId,
            'candidateStarts' => $candidateStarts,
            'ticketPrice' => $ticketPrice
        ];
    }

    // Calls the screening model and summarizes created or skipped screenings.
    private function scheduleMovie($movieId, array $schedule) {
        $scheduleResult = $this->screening->autoSchedule(
            $movieId,
            $schedule['auditoriumTypeId'],
            $schedule['candidateStarts'],
            $schedule['ticketPrice']
        );
        if ($scheduleResult['created'] === 0) {
            throw new InvalidArgumentException('No screenings could be created because no rooms were free.');
        }

        $message = 'Created ' . $scheduleResult['created'] . ' screenings.';
        if ($scheduleResult['skipped'] !== []) {
            $skippedStarts = array_slice($scheduleResult['skipped'], 0, 10);
            $message .= ' Skipped ' . count($scheduleResult['skipped'])
                . ' because no room was free: ' . implode(', ', $skippedStarts);
            if (count($scheduleResult['skipped']) > 10) {
                $message .= '...';
            }
        }

        return $message;
    }
}
