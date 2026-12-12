<?php
require_once("constants.php");

try {
    // Connect to MySQL through PDO.
    $dsn = "mysql:host=" . DB_SERVER . ";dbname=" . DB_NAME;
    $connection = new PDO($dsn, DB_USER, DB_PASS);

    // Convert PDO database errors into exceptions.
    $connection->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

} catch (PDOException $e) {
    // Stop application startup and show a database connection failure.
    die("Failed to connect to MySQL: " . $e->getMessage());
}