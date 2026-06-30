<?php

require_once __DIR__ . '/Database.php';
require_once __DIR__ . '/User.php';

class FileManager {
    private $db;
    private $config;
    private $uploadDir;

    public function __construct() {
        $this->db = Database::getInstance()->getConnection();
        $this->config = require __DIR__ . '/../config/config.php';
        $this->uploadDir = $this->config['app']['upload_dir'];
        
        if (!file_exists($this->uploadDir)) {
            mkdir($this->uploadDir, 0777, true);
        }
    }

    public function uploadFile($userId, $file, $parentId = 0) {
        // 检查文件
        if (!isset($file['error']) || $file['error'] !== UPLOAD_ERR_OK) {
            return ['success' => false, 'message' => '文件上传失败'];
        }

        $fileSize = $file['size'];
        $originalName = $file['name'];
        $extension = strtolower(pathinfo($originalName, PATHINFO_EXTENSION));

        // 检查存储空间
        $userManager = new User();
        if (!$userManager->checkStorageQuota($userId, $fileSize)) {
            return ['success' => false, 'message' => '存储空间不足'];
        }

        // 生成唯一文件名
        $filename = uniqid() . '_' . time() . '.' . $extension;
        $userDir = $this->uploadDir . $userId . '/';
        
        if (!file_exists($userDir)) {
            mkdir($userDir, 0777, true);
        }

        $filePath = $userDir . $filename;

        // 移动文件
        if (!move_uploaded_file($file['tmp_name'], $filePath)) {
            return ['success' => false, 'message' => '文件保存失败'];
        }

        // 保存到数据库
        $sql = "INSERT INTO files (user_id, filename, original_name, file_path, file_size, mime_type, file_extension, parent_id) 
                VALUES (:user_id, :filename, :original_name, :file_path, :file_size, :mime_type, :file_extension, :parent_id)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            'user_id' => $userId,
            'filename' => $filename,
            'original_name' => $originalName,
            'file_path' => $filePath,
            'file_size' => $fileSize,
            'mime_type' => $file['type'],
            'file_extension' => $extension,
            'parent_id' => $parentId
        ]);

        if ($result) {
            $userManager->updateStorageUsed($userId, $fileSize);
            return ['success' => true, 'message' => '文件上传成功', 'file_id' => $this->db->lastInsertId()];
        }

        return ['success' => false, 'message' => '数据库保存失败'];
    }

    public function getFiles($userId, $parentId = 0) {
        $sql = "SELECT * FROM files WHERE user_id = :user_id AND parent_id = :parent_id ORDER BY is_directory DESC, created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'parent_id' => $parentId]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }

    public function getFileById($fileId, $userId) {
        $sql = "SELECT * FROM files WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $fileId, 'user_id' => $userId]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }

    public function deleteFile($fileId, $userId) {
        $file = $this->getFileById($fileId, $userId);
        
        if (!$file) {
            return ['success' => false, 'message' => '文件不存在'];
        }

        // 删除物理文件（如果存在且不是文件夹）
        if (!$file['is_directory'] && $file['file_path'] && file_exists($file['file_path'])) {
            unlink($file['file_path']);
        }

        // 删除数据库记录
        $sql = "DELETE FROM files WHERE id = :id AND user_id = :user_id";
        $stmt = $this->db->prepare($sql);
        
        if ($stmt->execute(['id' => $fileId, 'user_id' => $userId])) {
            // 更新存储空间（仅对非文件夹）
            if (!$file['is_directory'] && $file['file_size'] > 0) {
                $userManager = new User();
                $userManager->updateStorageUsed($userId, -$file['file_size']);
            }
            return ['success' => true, 'message' => '删除成功'];
        }

        return ['success' => false, 'message' => '删除失败'];
    }

    public function createFolder($userId, $folderName, $parentId = 0) {
        $sql = "INSERT INTO files (user_id, filename, original_name, file_path, file_size, parent_id, is_directory) 
                VALUES (:user_id, :filename, :original_name, '', 0, :parent_id, 1)";
        
        $stmt = $this->db->prepare($sql);
        $result = $stmt->execute([
            'user_id' => $userId,
            'filename' => $folderName,
            'original_name' => $folderName,
            'parent_id' => $parentId
        ]);

        if ($result) {
            return ['success' => true, 'message' => '文件夹创建成功'];
        }

        return ['success' => false, 'message' => '创建失败'];
    }

    public function downloadFile($fileId, $userId) {
        $file = $this->getFileById($fileId, $userId);
        
        if (!$file || !file_exists($file['file_path'])) {
            return false;
        }

        header('Content-Description: File Transfer');
        header('Content-Type: ' . $file['mime_type']);
        header('Content-Disposition: attachment; filename="' . $file['original_name'] . '"');
        header('Content-Length: ' . $file['file_size']);
        header('Cache-Control: must-revalidate');
        
        readfile($file['file_path']);
        exit;
    }

    public function downloadFilePublic($fileId) {
        // 公开下载，不检查用户权限（用于 OnlyOffice 等外部服务）
        $sql = "SELECT * FROM files WHERE id = :id";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['id' => $fileId]);
        $file = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$file || !file_exists($file['file_path'])) {
            http_response_code(404);
            echo 'File not found';
            exit;
        }

        // 清除之前的输出
        if (ob_get_level()) {
            ob_end_clean();
        }

        // 正确编码文件名
        $filename = $file['original_name'];
        $encodedFilename = rawurlencode($filename);
        
        // 判断是否需要下载还是预览（OnlyOffice 文档需要 inline）
        $officeExtensions = ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'];
        $isOfficeFile = in_array(strtolower($file['file_extension']), $officeExtensions);
        $disposition = $isOfficeFile ? 'inline' : 'attachment';

        header('Content-Description: File Transfer');
        header('Content-Type: ' . ($file['mime_type'] ?: 'application/octet-stream'));
        header("Content-Disposition: {$disposition}; filename=\"{$filename}\"; filename*=UTF-8''{$encodedFilename}");
        header('Content-Length: ' . filesize($file['file_path']));
        header('Cache-Control: public, max-age=0');
        header('Access-Control-Allow-Origin: *');
        header('Accept-Ranges: bytes');
        
        // 直接读取并输出文件
        $handle = fopen($file['file_path'], 'rb');
        if ($handle) {
            while (!feof($handle)) {
                echo fread($handle, 8192);
                flush();
            }
            fclose($handle);
        }
        exit;
    }

    public function searchFiles($userId, $keyword) {
        $sql = "SELECT * FROM files WHERE user_id = :user_id AND original_name LIKE :keyword ORDER BY created_at DESC";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(['user_id' => $userId, 'keyword' => '%' . $keyword . '%']);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
