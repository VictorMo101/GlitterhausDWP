<?php
// This model contains database code for users.
class User {
    private $connection;

    // Store the database connection.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    public function create($username, $email, $password) {
        $query = "INSERT INTO users (username, email, passwordHash)
                  VALUES (:username, :email, :passwordHash)";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':username' => $username,
            ':email' => $email,
            ':passwordHash' => password_hash($password, PASSWORD_DEFAULT)
        ]);
    }

    public function findByUsername($username) {
        $query = "SELECT userId, username, passwordHash, isAdmin
                  FROM users WHERE username = :username LIMIT 1";
        $statement = $this->connection->prepare($query);
        $statement->execute([':username' => $username]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function findById($userId) {
        $query = "SELECT userId, username, email, passwordHash, isAdmin
                  FROM users WHERE userId = :userId LIMIT 1";
        $statement = $this->connection->prepare($query);
        $statement->execute([':userId' => $userId]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    public function usernameExistsForOtherUser($username, $userId) {
        $query = "SELECT COUNT(*)
                  FROM users
                  WHERE username = :username AND userId <> :userId";
        $statement = $this->connection->prepare($query);
        $statement->execute([
            ':username' => $username,
            ':userId' => $userId
        ]);

        return (int) $statement->fetchColumn() > 0;
    }

    public function updateAccount($userId, $username, $email, $password = null) {
        $query = "UPDATE users
                  SET username = :username, email = :email";
        $parameters = [
            ':username' => $username,
            ':email' => $email,
            ':userId' => $userId
        ];

        if ($password !== null) {
            $query .= ", passwordHash = :passwordHash";
            $parameters[':passwordHash'] = password_hash($password, PASSWORD_DEFAULT);
        }

        $query .= " WHERE userId = :userId";
        $statement = $this->connection->prepare($query);
        $statement->execute($parameters);
    }

    public function deleteAccount($userId) {
        $query = "DELETE FROM users WHERE userId = :userId";
        $statement = $this->connection->prepare($query);
        $statement->execute([':userId' => $userId]);

        return $statement->rowCount() > 0;
    }
}
