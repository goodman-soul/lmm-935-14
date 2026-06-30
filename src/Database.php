<?php

require_once __DIR__ . '/../config/config.php';

class Database {
    private static $instance = null;
    private $conn;
    private $config;

    private function __construct() {
        $this->config = require __DIR__ . '/../config/config.php';
        $this->connect();
    }

    private function connect() {
        $db = $this->config['db'];
        $dsn = "mysql:host={$db['host']};port={$db['port']};charset={$db['charset']}";
        
        try {
            // 先连接到 MySQL（不指定数据库）
            $this->conn = new PDO($dsn, $db['user'], $db['password']);
            $this->conn->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
            
            // 创建数据库（如果不存在）
            $this->conn->exec("CREATE DATABASE IF NOT EXISTS `{$db['name']}` CHARACTER SET {$db['charset']} COLLATE {$db['charset']}_unicode_ci");
            
            // 选择数据库
            $this->conn->exec("USE `{$db['name']}`");
            
            // 初始化表结构
            $this->initializeTables();
            
        } catch(PDOException $e) {
            die("数据库连接失败: " . $e->getMessage());
        }
    }

    private function initializeTables() {
        // 创建用户表
        $sql = "CREATE TABLE IF NOT EXISTS users (
            id INT AUTO_INCREMENT PRIMARY KEY,
            username VARCHAR(50) UNIQUE NOT NULL,
            password VARCHAR(255) NOT NULL,
            email VARCHAR(100),
            storage_quota BIGINT DEFAULT 5368709120,
            storage_used BIGINT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            INDEX idx_username (username)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->conn->exec($sql);

        // 创建文件表
        $sql = "CREATE TABLE IF NOT EXISTS files (
            id INT AUTO_INCREMENT PRIMARY KEY,
            user_id INT NOT NULL,
            filename VARCHAR(255) NOT NULL,
            original_name VARCHAR(255) NOT NULL,
            file_path VARCHAR(500) NOT NULL,
            file_size BIGINT NOT NULL,
            mime_type VARCHAR(100),
            file_extension VARCHAR(20),
            parent_id INT DEFAULT 0,
            is_directory TINYINT(1) DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_user_id (user_id),
            INDEX idx_parent_id (parent_id)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->conn->exec($sql);

        // 创建分享表
        $sql = "CREATE TABLE IF NOT EXISTS shares (
            id INT AUTO_INCREMENT PRIMARY KEY,
            file_id INT NOT NULL,
            user_id INT NOT NULL,
            share_code VARCHAR(32) UNIQUE NOT NULL,
            password VARCHAR(255),
            expire_at DATETIME,
            downloads INT DEFAULT 0,
            created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
            FOREIGN KEY (file_id) REFERENCES files(id) ON DELETE CASCADE,
            FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
            INDEX idx_share_code (share_code)
        ) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci";
        $this->conn->exec($sql);

        // 检查是否存在默认管理员用户
        $stmt = $this->conn->query("SELECT COUNT(*) FROM users WHERE username = 'admin'");
        if ($stmt->fetchColumn() == 0) {
            // 创建默认管理员用户（密码：admin123）
            $hashedPassword = password_hash('admin123', PASSWORD_BCRYPT);
            $sql = "INSERT INTO users (username, password, email, storage_quota) 
                    VALUES ('admin', :password, 'admin@netdisk.com', 10737418240)";
            $stmt = $this->conn->prepare($sql);
            $stmt->execute(['password' => $hashedPassword]);
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->conn;
    }

    public function query($sql, $params = []) {
        try {
            $stmt = $this->conn->prepare($sql);
            $stmt->execute($params);
            return $stmt;
        } catch(PDOException $e) {
            error_log("数据库查询错误: " . $e->getMessage());
            return false;
        }
    }
}
