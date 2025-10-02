<?php
class Database {

    public $host = 'localhost';
    public $db_name = 'donex';
    public $username = 'root';
    public $password = '';
    public $conn;

    public function connect() {
        $this->conn = null;
        try {
            $this->conn = new PDO(
                "mysql:host=" . $this->host . ";dbname=" . $this->db_name,
                $this->username, $this->password 
            );
            $this->conn->exec("set names utf8mb4");
        } catch(PDOException$e) {
            echo "Error de conexion: " . $e->getMessage();
        }
        return $this->conn;    
    }
}