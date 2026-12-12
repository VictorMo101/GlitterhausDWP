<?php
// Handles user account database reads and writes.
class User {
    private $connection;

    // Stores the PDO connection used for user account CRUD.
    public function __construct($connection) {
        $this->connection = $connection;
    }

    // Creates a user account by inserting a row (Create).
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

    // Finds an account by username (Read).
    public function findByUsername($username) {
        $query = "SELECT userId, username, passwordHash, isAdmin
                  FROM users WHERE username = :username LIMIT 1";
        $statement = $this->connection->prepare($query);
        $statement->execute([':username' => $username]);
        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Finds an account by user ID (Read).
    public function findById($userId) {
        $query = "SELECT userId, username, email, passwordHash, isAdmin
                  FROM users WHERE userId = :userId LIMIT 1";
        $statement = $this->connection->prepare($query);
        $statement->execute([':userId' => $userId]);

        return $statement->fetch(PDO::FETCH_ASSOC);
    }

    // Checks whether another account already uses the submitted username (Read).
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

    // Updates a user's username, email, and optional password (Update).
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

    // Deletes a user account and reports whether a row was removed (Delete).
    public function deleteAccount($userId) {
        $query = "DELETE FROM users WHERE userId = :userId";
        $statement = $this->connection->prepare($query);
        $statement->execute([':userId' => $userId]);

        return $statement->rowCount() > 0;
    }
}
