<?php
class About {
    private $connection;

    // Stores the PDO connection used for about-section CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Reads all about sections, ordered by display position (Read).
    public function getSections() {
        $query = "SELECT aboutId, title, content, displayOrder
                  FROM about
                  ORDER BY displayOrder, aboutId";
        $statement = $this->connection->prepare($query);
        $statement->execute();

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    // Inserts a new about section (Create).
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

    // Updates an existing about section (Update).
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

    // Deletes an about section by ID (Delete).
    public function deleteSection($aboutId) {
        $query = "DELETE FROM about WHERE aboutId = :aboutId";
        $statement = $this->connection->prepare($query);
        $statement->execute([':aboutId' => $aboutId]);
    }
}
