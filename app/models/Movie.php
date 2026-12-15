<?php

const SCREENING_SLOTS = ['14:00', '17:00', '20:00'];
const SCREENING_BUFFER_MINUTES = 15;

class Movie {
    private $connection;

    // Stores the PDO connection used for movie and genre CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Reads active movies that have future screenings (Read).
    public function getActiveMovies($searchTitle = '') {
        // Select movie information and its age rating.
        $query = "SELECT movieId, title, description, durationMinutes, posterUrl,
                         ageRatings.rating AS ageRating,
                         EXISTS (
                             SELECT screeningId
                             FROM screenings
                             WHERE movieId = movies.movieId
                               AND DATE(startsAt) = CURRENT_DATE
                         ) AS streamsToday
                  FROM movies
                  LEFT JOIN ageRatings ON ageRatings.ageRatingId = movies.ageRatingId
                  WHERE movies.isActive = 1";
        // Only include movies that have an upcoming screening.
        $query .= " AND EXISTS (
                        SELECT 1
                        FROM screenings
                        WHERE screenings.movieId = movies.movieId
                          AND screenings.startsAt >= NOW()
                    )";
        $parameters = [];
        // Add a title search condition if a search phrase was entered.
        $query = $this->appendTitleSearch($query, $parameters, $searchTitle, true);

         // Sort movies by creation date, newest first.
        $query .= " ORDER BY movies.createdAt DESC, movies.movieId DESC";

        // Prepare and execute the query.
        $statement = $this->connection->prepare($query);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reads one active movie by ID (Read).
    public function getActiveMovieById($movieId) {
        $query = "SELECT movieId, title, description, durationMinutes, posterUrl,
                         ageRatings.rating AS ageRating
                  FROM movies
                  LEFT JOIN ageRatings ON ageRatings.ageRatingId = movies.ageRatingId
                  WHERE movies.movieId = :movieId AND movies.isActive = 1";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Reads the genre names assigned to a movie (Read).
    public function getGenresByMovieId($movieId) {
        $query = "SELECT genres.genreName
                  FROM movieGenres
                  INNER JOIN genres ON genres.genreId = movieGenres.genreId
                  WHERE movieGenres.movieId = :movieId
                  ORDER BY genres.genreName";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    // Reads future screenings for a movie (Read).
    public function getScreeningsByMovieId($movieId) {
        $query = "SELECT screeningId, startsAt, endsAt, ticketPrice,
                         auditoriums.name AS auditoriumName
                  FROM screenings
                  INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId
                  WHERE screenings.movieId = :movieId
                    AND screenings.startsAt >= NOW()
                  ORDER BY screenings.startsAt";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reads all movies, optionally filtered by title (Read).
    public function getAllMovies($searchTitle = '') {
        $parameters = [];
        $query = "SELECT movies.movieId, movies.title, movies.description,
                         movies.durationMinutes, movies.posterUrl, movies.ageRatingId,
                         movies.isActive,
                         ageRatings.rating AS ageRating
                  FROM movies
                  LEFT JOIN ageRatings ON ageRatings.ageRatingId = movies.ageRatingId";
        $query = $this->appendTitleSearch($query, $parameters, $searchTitle, false);
        $query .= " ORDER BY movies.createdAt DESC, movies.movieId DESC";
        $statement = $this->connection->prepare($query);
        $statement->execute($parameters);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Adds a title LIKE clause to a movie query when a search term is supplied.
    private function appendTitleSearch($query, &$parameters, $searchTitle, $hasWhereClause) {
        if ($searchTitle === '') {
            return $query;
        }

        $wherePrefix = $hasWhereClause ? ' AND ' : ' WHERE ';
        $query .= $wherePrefix . 'LOWER(movies.title) LIKE LOWER(:searchTitle)';
        $parameters['searchTitle'] = '%' . $searchTitle . '%';

        return $query;
    }

    // Reads one movie and its age rating by ID (Read).
    public function getMovieById($movieId) {
        $query = "SELECT movies.movieId, movies.title, movies.description,
                         movies.durationMinutes, movies.posterUrl, movies.ageRatingId,
                         movies.isActive, ageRatings.rating AS ageRating
                  FROM movies
                  LEFT JOIN ageRatings ON ageRatings.ageRatingId = movies.ageRatingId
                  WHERE movies.movieId = :movieId";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Inserts a movie and returns its new ID (Create).
    public function createMovie($title, $description, $durationMinutes, $posterUrl, $ageRatingId, $isActive) {
        $query = "INSERT INTO movies
                      (title, description, durationMinutes, posterUrl, ageRatingId, isActive)
                  VALUES
                      (:title, :description, :durationMinutes, :posterUrl, :ageRatingId, :isActive)";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            'title' => $title,
            'description' => $description,
            'durationMinutes' => $durationMinutes,
            'posterUrl' => $posterUrl,
            'ageRatingId' => $ageRatingId,
            'isActive' => $isActive
        ]);

        return (int) $this->connection->lastInsertId();
    }

    // Updates a movie's details and active status (Update).
    public function updateMovie($movieId, $title, $description, $durationMinutes, $posterUrl, $ageRatingId, $isActive) {
        $query = "UPDATE movies
                  SET title = :title, description = :description,
                      durationMinutes = :durationMinutes, posterUrl = :posterUrl,
                      ageRatingId = :ageRatingId, isActive = :isActive
                  WHERE movieId = :movieId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            'movieId' => $movieId,
            'title' => $title,
            'description' => $description,
            'durationMinutes' => $durationMinutes,
            'posterUrl' => $posterUrl,
            'ageRatingId' => $ageRatingId,
            'isActive' => $isActive
        ]);
    }

    // Deletes a movie and its dependent records as defined by database constraints (Delete).
    public function deleteMovie($movieId) {
        $query = "DELETE FROM movies WHERE movieId = :movieId";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);
    }

    // Updates only the movie's active status (Update).
    public function setActive($movieId, $isActive) {
        $query = "UPDATE movies SET isActive = :isActive WHERE movieId = :movieId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            'movieId' => $movieId,
            'isActive' => $isActive
        ]);
    }

    // Reads all available age ratings (Read).
    public function getAgeRatings() {
        $query = "SELECT ageRatingId, rating
                  FROM ageRatings
                  ORDER BY rating";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reads all available genres (Read).
    public function getAllGenres() {
        $query = "SELECT genreId, genreName
                  FROM genres
                  ORDER BY genreName";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reads the genre IDs assigned to a movie (Read).
    public function getGenreIdsByMovieId($movieId) {
        $query = "SELECT genreId
                  FROM movieGenres
                  WHERE movieId = :movieId
                  ORDER BY genreId";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);

        return $statement->fetchAll(PDO::FETCH_COLUMN);
    }

    // Replaces a movie's genre links with the supplied genre IDs (Delete and Create).
    public function replaceGenres($movieId, $genreIds) {
        $genreIds = array_values(array_unique(array_map('intval', $genreIds)));
        $this->connection->beginTransaction();

        try {
            $deleteStatement = $this->connection->prepare(
                'DELETE FROM movieGenres WHERE movieId = :movieId'
            );
            $deleteStatement->execute(['movieId' => $movieId]);

            $insertStatement = $this->connection->prepare(
                'INSERT INTO movieGenres (movieId, genreId)
                 VALUES (:movieId, :genreId)'
            );
            foreach ($genreIds as $genreId) {
                $insertStatement->execute([
                    'movieId' => $movieId,
                    'genreId' => $genreId
                ]);
            }

            $this->connection->commit();
        } catch (PDOException $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

}
