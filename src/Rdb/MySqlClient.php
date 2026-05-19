<?php

namespace App\Rdb;

use PDO;

class MySqlClient {
    public PDO $pdo;

    function __construct(string $host, string $user, string $pwd, string $db)
    {
        try {
            $this->pdo = new PDO("mysql:host=$host;port=3306;dbname=$db;charset=utf8mb4", $user, $pwd);
            $this->pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        } catch (\PDOException $e) {
            die("connection failed: " . $e->getMessage());
        }
    }

    function ping() : bool {
        try {
            $this->pdo->query("SELECT 1");
            return true;
        } catch (\PDOException $e) {
            return false;
        }
    }
}