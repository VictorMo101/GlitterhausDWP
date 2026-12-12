<?php
class OpeningHours {
    private $connection;

    // Stores the PDO connection used for opening-hours CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Reads opening and closing times for all days (Read).
    public function getOpeningHours() {
        $query = "SELECT openingHoursId, dayOfTheWeek, openTime, closeTime
                  FROM openingHours
                  ORDER BY openingHoursId";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Updates one day's opening and closing times (Update).
    public function update($openingHoursId, $openTime, $closeTime) {
        $query = "UPDATE openingHours
                  SET openTime = :openTime, closeTime = :closeTime
                  WHERE openingHoursId = :openingHoursId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':openingHoursId' => $openingHoursId,
            ':openTime' => $openTime,
            ':closeTime' => $closeTime
        ]);
    }
}
