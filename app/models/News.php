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

    public function createArticle($title, $content, $author, $image) {
        $query = "INSERT INTO news (newsTitle, newsText, newsAuthor, newsImage)
                  VALUES (:title, :content, :author, :image)";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            'title' => $title,
            'content' => $content,
            'author' => $author,
            'image' => $image
        ]);
    }

    public function updateArticle($newsId, $title, $content, $author, $image) {
        $query = "UPDATE news
                  SET newsTitle = :title, newsText = :content,
                      newsAuthor = :author, newsImage = :image
                  WHERE newsId = :newsId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            'newsId' => $newsId,
            'title' => $title,
            'content' => $content,
            'author' => $author,
            'image' => $image
        ]);
    }

    public function deleteArticle($newsId) {
        $query = "DELETE FROM news WHERE newsId = :newsId";
        $statement = $this->connection->prepare($query);
        $statement->execute(['newsId' => $newsId]);
    }
}