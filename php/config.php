<?php
// Database Configuration - Low coupling design
class Database {
    private $host = 'localhost';
    private $dbname = 'vector_heart_battle';
    private $username = 'root';
    private $password = '';
    private $conn = null;
    
    public function getConnection() {
        if ($this->conn === null) {
            try {
                $this->conn = new PDO(
                    "mysql:host={$this->host};dbname={$this->dbname}",
                    $this->username,
                    $this->password
                );
                $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            } catch (PDOException $e) {
                die(json_encode(['success' => false, 'message' => 'Database connection failed']));
            }
        }
        return $this->conn;
    }
}
?>
