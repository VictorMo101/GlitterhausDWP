<?php
class OpeningHours {
    private $connection;

    public function __construct($connection) {
        $this->connection = $connection;
    }

    public function getOpeningHours() {
        $query = "SELECT openingHoursId, dayOfTheWeek, openTime, closeTime
                  FROM openingHours
                  ORDER BY openingHoursId";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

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
