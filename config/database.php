<?php
class Database {
    private $host = "127.0.0.1";
    private $db_name = "lovemark";
    private $username = "root";
    private $password = "root";
    public $conn;

    public function getConnection() {
        $this->conn = null;
        try {
            $this->conn = new PDO("mysql:host=" . $this->host . ";dbname=" . $this->db_name, $this->username, $this->password);
            $this->conn->exec("set names utf8");
        } catch(PDOException $exception) {
            // En lugar de un echo, es mejor lanzar la excepción para que el script que llama la maneje.
            // Opcionalmente, puedes registrar el error en un log.
            throw new PDOException("Connection error: " . $exception->getMessage());
        }
        return $this->conn;
    }
}
