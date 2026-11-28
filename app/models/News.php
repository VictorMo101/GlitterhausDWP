<?php

class News {
    private $connection;

    public function __construct($connection) {
        $this->connection = $connection;
    }

    public function getNews() {
        $query = "SELECT newsId, newsTitle AS title, newsText AS content,
                         newsAuthor, newsImage, createdAt
                  FROM news
                  ORDER BY createdAt DESC";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }
}