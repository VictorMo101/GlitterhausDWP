<?php
require_once __DIR__ . '/Movie.php';

class Screening {
    private $connection;

    // Stores the PDO connection used for screening CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Reads screenings and booking counts for a movie (Read).
    public function getByMovieId($movieId) {
        $query = "SELECT screenings.screeningId, screenings.startsAt, screenings.endsAt,
                         screenings.ticketPrice, auditoriums.name AS auditoriumName,
                         COUNT(bookings.bookingId) AS bookingCount
                  FROM screenings
                  INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId
                  LEFT JOIN bookings ON bookings.screeningId = screenings.screeningId
                  WHERE screenings.movieId = :movieId
                  GROUP BY screenings.screeningId, screenings.startsAt, screenings.endsAt,
                           screenings.ticketPrice, auditoriums.name
                  ORDER BY screenings.startsAt";
        $statement = $this->connection->prepare($query);
        $statement->execute(['movieId' => $movieId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Reads all auditorium types (Read).
    public function getAuditoriumTypes() {
        $query = "SELECT auditoriumTypeId, auditoriumTypeName
                  FROM auditoriumTypes
                  ORDER BY auditoriumTypeId";
        $statement = $this->connection->prepare($query);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Creates screenings in available auditoriums and skips overlapping time slots (Create).
    public function autoSchedule($movieId, $auditoriumTypeId, array $candidateStarts, $ticketPrice) {
        sort($candidateStarts, SORT_STRING);
        $this->connection->beginTransaction();

        try {
            $auditoriumStatement = $this->connection->prepare(
                'SELECT auditoriumId, name
                 FROM auditoriums
                 WHERE auditoriumTypeId = :auditoriumTypeId
                 ORDER BY name
                 FOR UPDATE'
            );
            $auditoriumStatement->execute(['auditoriumTypeId' => $auditoriumTypeId]);
            $auditoriums = $auditoriumStatement->fetchAll(PDO::FETCH_ASSOC);

            $movieStatement = $this->connection->prepare(
                'SELECT durationMinutes
                 FROM movies
                 WHERE movieId = :movieId'
            );
            $movieStatement->execute(['movieId' => $movieId]);
            $movie = $movieStatement->fetch(PDO::FETCH_ASSOC);
            if (!$movie) {
                throw new InvalidArgumentException('A valid movie is required.');
            }

            if ($auditoriums === []) {
                $this->connection->commit();

                return ['created' => 0, 'skipped' => $candidateStarts];
            }

            $auditoriumIds = array_map('intval', array_column($auditoriums, 'auditoriumId'));
            $placeholders = implode(', ', array_fill(0, count($auditoriumIds), '?'));
            $existingStatement = $this->connection->prepare(
                "SELECT auditoriumId, startsAt, endsAt
                 FROM screenings
                 WHERE auditoriumId IN ($placeholders)
                 FOR UPDATE"
            );
            $existingStatement->execute($auditoriumIds);
            $existingScreenings = [];
            foreach ($existingStatement->fetchAll(PDO::FETCH_ASSOC) as $screening) {
                $existingScreenings[(int) $screening['auditoriumId']][] = [
                    'startsAt' => $screening['startsAt'],
                    'endsAt' => $screening['endsAt']
                ];
            }

            $insertStatement = $this->connection->prepare(
                'INSERT INTO screenings
                    (movieId, auditoriumId, startsAt, endsAt, ticketPrice)
                 VALUES
                    (:movieId, :auditoriumId, :startsAt, :endsAt, :ticketPrice)'
            );
            $created = 0;
            $skipped = [];
            $durationMinutes = (int) $movie['durationMinutes'];
            $bufferMinutes = SCREENING_BUFFER_MINUTES;

            foreach ($candidateStarts as $candidateStart) {
                $start = new DateTimeImmutable($candidateStart);
                $end = $start->modify('+' . $durationMinutes . ' minutes');
                $startWithBuffer = $start;
                $endWithBuffer = $end->modify('+' . $bufferMinutes . ' minutes');
                $assignedAuditoriumId = null;

                foreach ($auditoriums as $auditorium) {
                    $auditoriumId = (int) $auditorium['auditoriumId'];
                    $hasOverlap = false;
                    foreach ($existingScreenings[$auditoriumId] ?? [] as $existingScreening) {
                        $existingStart = new DateTimeImmutable($existingScreening['startsAt']);
                        $existingEndWithBuffer = (new DateTimeImmutable($existingScreening['endsAt']))
                            ->modify('+' . $bufferMinutes . ' minutes');
                        if ($startWithBuffer < $existingEndWithBuffer
                            && $endWithBuffer > $existingStart) {
                            $hasOverlap = true;
                            break;
                        }
                    }

                    if (!$hasOverlap) {
                        $assignedAuditoriumId = $auditoriumId;
                        break;
                    }
                }

                if ($assignedAuditoriumId === null) {
                    $skipped[] = $start->format('Y-m-d H:i');
                    continue;
                }

                $startsAt = $start->format('Y-m-d H:i:s');
                $endsAt = $end->format('Y-m-d H:i:s');
                $insertStatement->execute([
                    'movieId' => $movieId,
                    'auditoriumId' => $assignedAuditoriumId,
                    'startsAt' => $startsAt,
                    'endsAt' => $endsAt,
                    'ticketPrice' => $ticketPrice
                ]);
                $existingScreenings[$assignedAuditoriumId][] = [
                    'startsAt' => $startsAt,
                    'endsAt' => $endsAt
                ];
                $created++;
            }

            $this->connection->commit();

            return ['created' => $created, 'skipped' => $skipped];
        } catch (InvalidArgumentException | PDOException $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }

    // Deletes a screening and reports whether a row was removed (Delete).
    public function deleteScreening($screeningId) {
        $query = "DELETE FROM screenings WHERE screeningId = :screeningId";
        $statement = $this->connection->prepare($query);
        $statement->execute(['screeningId' => $screeningId]);

        return $statement->rowCount() > 0;
    }
}
