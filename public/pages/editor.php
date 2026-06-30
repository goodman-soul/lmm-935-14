<?php
if (!isset($_SESSION['user_id'])) {
    header('Location: /login');
    exit;
}

require_once __DIR__ . '/../../src/FileManager.php';

$fileId = $_GET['file_id'] ?? 0;
$fileManager = new FileManager();
$file = $fileManager->getFileById($fileId, $_SESSION['user_id']);

if (!$file) {
    echo '文件不存在';
    exit;
}

$config = require __DIR__ . '/../../config/config.php';
$onlyofficeUrl = $config['onlyoffice']['url'];
$documentType = getDocumentType($file['file_extension']);
?>
<!DOCTYPE html>
<html lang="zh-CN" class="h-full">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>编辑文档 - <?php echo htmlspecialchars($file['original_name']); ?></title>
    <script src="https://cdn.tailwindcss.com"></script>
    <style>
        html, body {
            height: 100%;
            margin: 0;
            padding: 0;
            overflow: hidden;
        }
        #editor-container {
            position: fixed;
            top: 56px;
            left: 0;
            right: 0;
            bottom: 0;
        }
        #editor {
            width: 100%;
            height: 100%;
        }
        #editor iframe {
            width: 100% !important;
            height: 100% !important;
        }
    </style>
</head>
<body class="h-full bg-gray-50">
    <nav class="bg-white shadow-lg fixed top-0 left-0 right-0 z-50 h-14">
        <div class="max-w-full mx-auto px-4">
            <div class="flex justify-between items-center h-14">
                <div class="flex items-center">
                    <a href="/dashboard" class="text-blue-600 hover:text-blue-700 mr-4">
                        <i class="fas fa-arrow-left"></i> ← 返回
                    </a>
                    <span class="text-lg font-bold text-gray-800 truncate max-w-md"><?php echo htmlspecialchars($file['original_name']); ?></span>
                </div>
            </div>
        </div>
    </nav>

    <div id="editor-container">
        <div id="editor"></div>
    </div>
    <div id="errorMessage" class="hidden fixed inset-0 flex items-center justify-center bg-gray-100">
        <div class="text-center p-8">
            <div class="text-6xl mb-4">⚠️</div>
            <h2 class="text-2xl font-bold text-gray-800 mb-4">OnlyOffice 服务未启动</h2>
            <p class="text-gray-600 mb-4">请先启动 OnlyOffice 服务：</p>
            <code class="bg-gray-200 px-4 py-2 rounded">docker-compose up -d onlyoffice</code>
            <br><br>
            <a href="/dashboard" class="text-blue-600 hover:text-blue-700">返回文件列表</a>
        </div>
    </div>

    <script>
        function handleOnlyOfficeError() {
            document.getElementById('editor').classList.add('hidden');
            document.getElementById('errorMessage').classList.remove('hidden');
        }
    </script>
    <script src="<?php echo $onlyofficeUrl; ?>/web-apps/apps/api/documents/api.js" onerror="handleOnlyOfficeError()"></script>
    <script>
        if (typeof DocsAPI === 'undefined') {
            handleOnlyOfficeError();
        } else {
            // 每次打开都生成新的 key，避免缓存问题
            const documentKey = "doc<?php echo $file['id']; ?>_" + Date.now();
            
            const config = {
            "document": {
                "fileType": "<?php echo $file['file_extension']; ?>",
                "key": documentKey,
                "title": "<?php echo htmlspecialchars($file['original_name']); ?>",
                "url": "http://host.docker.internal:8080/api/download/<?php echo $file['id']; ?>?t=" + Date.now(),
                "permissions": {
                    "edit": true,
                    "download": true,
                    "print": true,
                    "review": true
                }
            },
            "documentType": "<?php echo $documentType; ?>",
            "editorConfig": {
                "mode": "edit",
                "lang": "zh-CN",
                "callbackUrl": "http://host.docker.internal:8080/api/save-document?file_id=<?php echo $file['id']; ?>",
                "user": {
                    "id": "<?php echo $_SESSION['user_id']; ?>",
                    "name": "<?php echo $_SESSION['username']; ?>"
                },
                "customization": {
                    "goback": {
                        "url": "/dashboard"
                    }
                }
            },
            "width": "100%",
            "height": "100%"
        };

        const docEditor = new DocsAPI.DocEditor("editor", config);
        }
    </script>
</body>
</html>

<?php
function getDocumentType($extension) {
    $types = [
        'doc' => 'word',
        'docx' => 'word',
        'xls' => 'cell',
        'xlsx' => 'cell',
        'ppt' => 'slide',
        'pptx' => 'slide'
    ];
    return $types[$extension] ?? 'word';
}
?>
