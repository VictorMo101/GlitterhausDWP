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

    public function getLatestNews() {
        $query = "SELECT newsId, newsTitle AS title, createdAt
                  FROM news
                  ORDER BY createdAt DESC
                  LIMIT 3";
        $statement = $this->connection->query($query);

        return $statement->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getNewsById($newsId) {
        $query = "SELECT newsId, newsTitle AS title, newsText AS content,
                         newsAuthor, newsImage, createdAt
                  FROM news
                  WHERE newsId = :newsId";
        $statement = $this->connection->prepare($query);
        $statement->execute(['newsId' => $newsId]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }
}