<?php
session_start();

require_once __DIR__ . '/../src/Database.php';
require_once __DIR__ . '/../src/User.php';
require_once __DIR__ . '/../src/FileManager.php';

// 初始化数据库
Database::getInstance();

// 路由处理
$request = $_SERVER['REQUEST_URI'];
$method = $_SERVER['REQUEST_METHOD'];

// 去除查询参数
$request = strtok($request, '?');

// API 路由
if (strpos($request, '/api/') === 0) {
    header('Content-Type: application/json');
    
    switch ($request) {
        case '/api/login':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $userManager = new User();
                $user = $userManager->login($data['username'], $data['password']);
                
                if ($user) {
                    $_SESSION['user_id'] = $user['id'];
                    $_SESSION['username'] = $user['username'];
                    echo json_encode(['success' => true, 'message' => '登录成功', 'user' => $user]);
                } else {
                    echo json_encode(['success' => false, 'message' => '用户名或密码错误']);
                }
            }
            break;

        case '/api/register':
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $userManager = new User();
                $result = $userManager->register($data['username'], $data['password'], $data['email'] ?? null);
                
                if ($result) {
                    echo json_encode(['success' => true, 'message' => '注册成功']);
                } else {
                    echo json_encode(['success' => false, 'message' => '注册失败，用户名可能已存在']);
                }
            }
            break;

        case '/api/logout':
            session_destroy();
            echo json_encode(['success' => true, 'message' => '退出成功']);
            break;

        case '/api/files':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            if ($method === 'GET') {
                $parentId = $_GET['parent_id'] ?? 0;
                $fileManager = new FileManager();
                $files = $fileManager->getFiles($_SESSION['user_id'], $parentId);
                echo json_encode(['success' => true, 'files' => $files]);
            }
            break;

        case '/api/upload':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            if ($method === 'POST' && isset($_FILES['file'])) {
                $fileManager = new FileManager();
                $parentId = $_POST['parent_id'] ?? 0;
                $result = $fileManager->uploadFile($_SESSION['user_id'], $_FILES['file'], $parentId);
                echo json_encode($result);
            }
            break;

        case '/api/delete':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $fileManager = new FileManager();
                $result = $fileManager->deleteFile($data['file_id'], $_SESSION['user_id']);
                echo json_encode($result);
            }
            break;

        case '/api/create-folder':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            if ($method === 'POST') {
                $data = json_decode(file_get_contents('php://input'), true);
                $fileManager = new FileManager();
                $result = $fileManager->createFolder($_SESSION['user_id'], $data['name'], $data['parent_id'] ?? 0);
                echo json_encode($result);
            }
            break;

        case '/api/search':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            if ($method === 'GET') {
                $keyword = $_GET['keyword'] ?? '';
                $fileManager = new FileManager();
                $files = $fileManager->searchFiles($_SESSION['user_id'], $keyword);
                echo json_encode(['success' => true, 'files' => $files]);
            }
            break;

        case '/api/user-info':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            $userManager = new User();
            $user = $userManager->getUserById($_SESSION['user_id']);
            unset($user['password']);
            echo json_encode(['success' => true, 'user' => $user]);
            break;

        case '/api/folder-info':
            if (!isset($_SESSION['user_id'])) {
                echo json_encode(['success' => false, 'message' => '请先登录']);
                break;
            }
            
            if ($method === 'GET') {
                $folderId = $_GET['folder_id'] ?? 0;
                if ($folderId > 0) {
                    $fileManager = new FileManager();
                    $folder = $fileManager->getFileById($folderId, $_SESSION['user_id']);
                    if ($folder && $folder['is_directory'] == 1) {
                        echo json_encode(['success' => true, 'folder' => $folder]);
                    } else {
                        echo json_encode(['success' => false, 'message' => '文件夹不存在']);
                    }
                } else {
                    echo json_encode(['success' => true, 'folder' => ['id' => 0, 'parent_id' => 0, 'original_name' => '根目录']]);
                }
            }
            break;

        case '/api/save-document':
            if ($method === 'POST') {
                $fileId = $_GET['file_id'] ?? 0;
                $input = file_get_contents('php://input');
                $data = json_decode($input, true);
                
                error_log('OnlyOffice callback: ' . $input);
                
                if ($data['status'] == 2 || $data['status'] == 6) {
                    // 文档已保存或正在编辑
                    if (isset($data['url'])) {
                        $fileManager = new FileManager();
                        // 使用公开方法获取文件，不检查用户权限
                        $sql = "SELECT * FROM files WHERE id = :id";
                        $db = Database::getInstance()->getConnection();
                        $stmt = $db->prepare($sql);
                        $stmt->execute(['id' => $fileId]);
                        $file = $stmt->fetch(PDO::FETCH_ASSOC);
                        
                        if ($file) {
                            $downloadedFile = file_get_contents($data['url']);
                            if ($downloadedFile !== false) {
                                file_put_contents($file['file_path'], $downloadedFile);
                                // 更新文件修改时间
                                $updateSql = "UPDATE files SET updated_at = CURRENT_TIMESTAMP WHERE id = :id";
                                $updateStmt = $db->prepare($updateSql);
                                $updateStmt->execute(['id' => $fileId]);
                                echo json_encode(['error' => 0]);
                                exit;
                            }
                        }
                    }
                }
                echo json_encode(['error' => 0]);
            }
            break;

        default:
            if (preg_match('/^\/api\/download\/(\d+)$/', $request, $matches)) {
                $fileManager = new FileManager();
                // 允许无认证下载以支持 OnlyOffice
                $fileManager->downloadFilePublic($matches[1]);
            } else {
                echo json_encode(['success' => false, 'message' => 'API 不存在']);
            }
            break;
    }
    exit;
}

// 页面路由
if (!isset($_SESSION['user_id']) && $request !== '/' && $request !== '/login' && $request !== '/register') {
    header('Location: /login');
    exit;
}

switch ($request) {
    case '/':
    case '/login':
        include __DIR__ . '/pages/login.php';
        break;
    case '/register':
        include __DIR__ . '/pages/register.php';
        break;
    case '/dashboard':
        include __DIR__ . '/pages/dashboard.php';
        break;
    default:
        if (preg_match('/^\/editor\/(\d+)$/', $request, $matches)) {
            $_GET['file_id'] = $matches[1];
            include __DIR__ . '/pages/editor.php';
        } else {
            http_response_code(404);
            echo '404 - 页面不存在';
        }
        break;
}
