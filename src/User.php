<?php

require_once __DIR__ . '/Database.php';

class User {
    private $db;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
    }

    public function register($username, $password, $email = null) {
        $hashedPassword = password_hash($password, PASSWORD_BCRYPT);
        
        $sql = "INSERT INTO users (username, password, email) VALUES (:username, :password, :email)";
        $stmt = $this->db->prepare($sql);
        
        try {
            $stmt->execute([
                'username' => $username,
                'password' => $hashedPassword,
                'email' => $email
            ]);
            return true;
        } catch(PDOException $e) {
            return false;
        }
    }

    public function login($username, $password) {
        $sql = "SELECT * FROM users WHERE username = :username";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['username' => $username]);
        
        $user = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($user && password_verify($password, $user['password'])) {
            return $user;
        }
        return false;
    }

    public function getUserById($userId) {
        $sql = "SELECT * FROM users WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function updateStorageUsed($userId, $sizeChange) {
        $sql = "UPDATE users SET storage_used = storage_used + :size WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        return $stmt->execute(['size' => $sizeChange, 'id' => $userId]);
    }

    public function checkStorageQuota($userId, $additionalSize) {
        $user = $this->getUserById($userId);
        return ($user['storage_used'] + $additionalSize) <= $user['storage_quota'];
    }
}
