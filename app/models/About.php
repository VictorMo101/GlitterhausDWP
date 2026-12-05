<?php
class About {
    private $connection;

    public function __construct($connection) {
        $this->connection = $connection;
    }

    public function getSections() {
        $query = "SELECT aboutId, title, content, displayOrder
                  FROM about
                  ORDER BY displayOrder, aboutId";
        $statement = $this->connection->prepare($query);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getContactInfo() {
        $query = "SELECT contactInfoId, address, phoneNumber, email, logoKey
                  FROM contactInfo
                  ORDER BY contactInfoId
                  LIMIT 1";
        $statement = $this->connection->query($query);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function getOpeningHours() {
        $query = "SELECT openingHoursId, dayOfTheWeek, openTime, closeTime
                  FROM openingHours
                  ORDER BY openingHoursId";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function updateContactInfo($contactInfoId, $address, $phoneNumber, $email, $logoKey) {
        $query = "UPDATE contactInfo
                  SET address = :address, phoneNumber = :phoneNumber,
                      email = :email, logoKey = :logoKey
                  WHERE contactInfoId = :contactInfoId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':contactInfoId' => $contactInfoId,
            ':address' => $address,
            ':phoneNumber' => $phoneNumber,
            ':email' => $email,
            ':logoKey' => $logoKey
        ]);
    }

    public function updateOpeningHours($openingHoursId, $openTime, $closeTime) {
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

    public function createSection($title, $content, $displayOrder) {
        $query = "INSERT INTO about (title, content, displayOrder)
                  VALUES (:title, :content, :displayOrder)";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':title' => $title,
            ':content' => $content,
            ':displayOrder' => $displayOrder
        ]);
    }

    public function updateSection($aboutId, $title, $content, $displayOrder) {
        $query = "UPDATE about
                  SET title = :title, content = :content, displayOrder = :displayOrder
                  WHERE aboutId = :aboutId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':aboutId' => $aboutId,
            ':title' => $title,
            ':content' => $content,
            ':displayOrder' => $displayOrder
        ]);
    }

    public function deleteSection($aboutId) {
        $query = "DELETE FROM about WHERE aboutId = :aboutId";
        $statement = $this->connection->prepare($query);
        $statement->execute([':aboutId' => $aboutId]);
    }
}