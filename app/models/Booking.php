<?php

class Booking {
    private $connection;

    // Stores the PDO connection used for booking CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Reads a user's bookings with movie, screening, and seat details (Read).
    public function getForUser($userId) {
        $query = "SELECT bookings.bookingId, bookings.totalPrice,
                movies.title, movies.posterUrl,
                screenings.startsAt, auditoriums.name AS auditoriumName,
                (SELECT GROUP_CONCAT(CONCAT(seats.rowLabel, seats.seatNumber)
                ORDER BY seats.rowLabel, seats.seatNumber)
                FROM bookingSeats
                INNER JOIN seats ON seats.seatId = bookingSeats.seatId
                WHERE bookingSeats.bookingId = bookings.bookingId) AS seatNames
                FROM bookings
        INNER JOIN screenings ON screenings.screeningId = bookings.screeningId
        INNER JOIN movies ON movies.movieId = screenings.movieId
        INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId
        WHERE bookings.userId = :userId
        ORDER BY screenings.startsAt ASC";
        $statement = $this->connection->prepare($query);
        $statement->execute(['userId' => $userId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Deletes a booking only when it belongs to the authenticated user (Delete).
    public function deleteForUser($bookingId, $userId) {
        $statement = $this->connection->prepare(
            'DELETE FROM bookings
             WHERE bookingId = :bookingId AND userId = :userId'
        );
        $statement->execute([
            'bookingId' => $bookingId,
            'userId' => $userId
        ]);

        return $statement->rowCount() > 0;
    }

    // Reads booking and seat data for a user's invoice (Read).
    public function getInvoiceForUser($bookingId, $userId) {
        $bookingStatement = $this->connection->prepare(
            "SELECT bookings.bookingId, bookings.createdAt, bookings.totalPrice,
                    users.username AS customerName, users.email AS customerEmail,
                    movies.title, screenings.startsAt, auditoriums.name AS auditoriumName,
                    (
                        SELECT address
                        FROM companyInfo
                        ORDER BY companyInfoId
                        LIMIT 1
                    ) AS cinemaAddress
             FROM bookings
             INNER JOIN users ON users.userId = bookings.userId
             INNER JOIN screenings ON screenings.screeningId = bookings.screeningId
             INNER JOIN movies ON movies.movieId = screenings.movieId
             INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId
             WHERE bookings.bookingId = :bookingId
               AND bookings.userId = :userId
             LIMIT 1");
        $bookingStatement->execute([
            'bookingId' => $bookingId,
            'userId' => $userId
        ]);
        $booking = $bookingStatement->fetch(PDO::FETCH_ASSOC);

        if (!$booking) {
            return false;
        }

        $seatStatement = $this->connection->prepare(
            "SELECT seats.rowLabel, seats.seatNumber, bookingSeats.priceAtBooking
             FROM bookingSeats
             INNER JOIN seats ON seats.seatId = bookingSeats.seatId
                 AND seats.auditoriumId = bookingSeats.auditoriumId
             WHERE bookingSeats.bookingId = :bookingId
             ORDER BY seats.rowLabel, seats.seatNumber"
        );
        $seatStatement->execute(['bookingId' => $bookingId]);

        return [
            'booking' => $booking,
            'seats' => $seatStatement->fetchAll(PDO::FETCH_ASSOC)
        ];
    }

    // Reads a screening with auditorium seat availability (Read).
    public function getScreeningSeats($screeningId) {
        $query = "SELECT screenings.screeningId, screenings.movieId, screenings.startsAt,
                         screenings.endsAt, screenings.ticketPrice,
                         movies.title, auditoriums.name AS auditoriumName,
                         seats.seatId, seats.rowLabel, seats.seatNumber,
                         bookingSeats.seatId IS NOT NULL AS isBooked
                  FROM screenings
                  INNER JOIN movies ON movies.movieId = screenings.movieId
                  INNER JOIN auditoriums ON auditoriums.auditoriumId = screenings.auditoriumId
                  INNER JOIN seats ON seats.auditoriumId = screenings.auditoriumId
                  LEFT JOIN bookingSeats
                      ON bookingSeats.screeningId = screenings.screeningId
                      AND bookingSeats.seatId = seats.seatId
                  WHERE screenings.screeningId = :screeningId
                    AND screenings.startsAt >= NOW()
                  ORDER BY seats.rowLabel, seats.seatNumber";
        $statement = $this->connection->prepare($query);
        $statement->execute(['screeningId' => $screeningId]);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Creates a booking and linked seat records inside a transaction (Create).
    public function create($userId, $screeningId, $seatIds) {
        $seatIds = array_values(array_unique(array_filter(array_map('intval', $seatIds))));

        if (empty($seatIds)) {
            throw new InvalidArgumentException('Select at least one seat.');
        }

        $this->connection->beginTransaction();

        try {
            $screeningStatement = $this->connection->prepare(
                'SELECT auditoriumId, ticketPrice
                 FROM screenings
                 WHERE screeningId = :screeningId AND startsAt >= NOW()
                 FOR UPDATE'
            );
            $screeningStatement->execute(['screeningId' => $screeningId]);
            $screening = $screeningStatement->fetch(PDO::FETCH_ASSOC);

            if (!$screening) {
                throw new InvalidArgumentException('The selected screening is not available.');
            }

            $placeholders = implode(',', array_fill(0, count($seatIds), '?'));
            $seatStatement = $this->connection->prepare(
                "SELECT seatId
                 FROM seats
                 WHERE auditoriumId = ? AND seatId IN ($placeholders)"
            );
            $seatStatement->execute(array_merge([(int) $screening['auditoriumId']], $seatIds));
            $validSeatIds = array_map('intval', $seatStatement->fetchAll(PDO::FETCH_COLUMN));

            if (count($validSeatIds) !== count($seatIds)) {
                throw new InvalidArgumentException('One or more selected seats are invalid.');
            }

            $bookedStatement = $this->connection->prepare(
                "SELECT seatId
                 FROM bookingSeats
                 WHERE screeningId = ? AND seatId IN ($placeholders)
                 FOR UPDATE"
            );
            $bookedStatement->execute(array_merge([$screeningId], $seatIds));

            if ($bookedStatement->fetchColumn() !== false) {
                throw new InvalidArgumentException('One or more selected seats have already been booked.');
            }

            $totalPrice = count($seatIds) * (float) $screening['ticketPrice'];
            $bookingStatement = $this->connection->prepare(
                'INSERT INTO bookings (userId, screeningId, totalPrice)
                 VALUES (:userId, :screeningId, :totalPrice)'
            );
            $bookingStatement->execute([
                'userId' => $userId,
                'screeningId' => $screeningId,
                'totalPrice' => $totalPrice
            ]);
            $bookingId = $this->connection->lastInsertId();

            $seatInsertStatement = $this->connection->prepare(
                'INSERT INTO bookingSeats
                    (bookingId, screeningId, seatId, auditoriumId, priceAtBooking)
                 VALUES (:bookingId, :screeningId, :seatId, :auditoriumId, :priceAtBooking)'
            );

            foreach ($seatIds as $seatId) {
                $seatInsertStatement->execute([
                    'bookingId' => $bookingId,
                    'screeningId' => $screeningId,
                    'seatId' => $seatId,
                    'auditoriumId' => $screening['auditoriumId'],
                    'priceAtBooking' => $screening['ticketPrice']
                ]);
            }

            $this->connection->commit();
        } catch (InvalidArgumentException | PDOException $exception) {
            if ($this->connection->inTransaction()) {
                $this->connection->rollBack();
            }

            throw $exception;
        }
    }
}
