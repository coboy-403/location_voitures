<?php

class Database
{
    private $host = "localhost";
    private $port = "3306";
    private $db_name = "location_voitures";
    private $username = "root";
    private $password = "";
    private $charset = "utf8mb4";

    public $conn;

    public function getConnection()
    {
        $this->conn = null;

        try {

            $dsn = "mysql:host={$this->host};port={$this->port};dbname={$this->db_name};charset={$this->charset}";

            $this->conn = new PDO(
                $dsn,
                $this->username,
                $this->password,
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );

        } catch (PDOException $e) {

            http_response_code(500);

            header("Content-Type: application/json; charset=UTF-8");

            echo json_encode([
                "success" => false,
                "message" => "Erreur de connexion à la base de données.",
                "error" => $e->getMessage()
            ], JSON_UNESCAPED_UNICODE);

            exit;
        }

        return $this->conn;
    }
}