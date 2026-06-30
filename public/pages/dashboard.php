<!DOCTYPE html>
<html lang="zh-CN">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>我的网盘</title>
    <script src="https://cdn.tailwindcss.com"></script>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .toast {
            position: fixed;
            top: 20px;
            right: 20px;
            padding: 16px 24px;
            border-radius: 8px;
            color: white;
            font-weight: 500;
            box-shadow: 0 4px 12px rgba(0, 0, 0, 0.15);
            z-index: 9999;
            animation: slideIn 0.3s ease-out;
            display: flex;
            align-items: center;
            gap: 8px;
        }
        .toast.success { background: #10b981; }
        .toast.error { background: #ef4444; }
        .toast.info { background: #3b82f6; }
        @keyframes slideIn {
            from { transform: translateX(400px); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        @keyframes slideOut {
            to { transform: translateX(400px); opacity: 0; }
        }
    </style>
</head>
<body class="bg-gray-50">
    <div id="toastContainer"></div>
    <!-- 顶部导航栏 -->
    <nav class="bg-white shadow-lg">
        <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8">
            <div class="flex justify-between items-center h-16">
                <div class="flex items-center">
                    <i class="fas fa-cloud text-blue-600 text-3xl mr-3"></i>
                    <span class="text-xl font-bold text-gray-800">我的网盘</span>
                </div>
                
                <div class="flex items-center space-x-4">
                    <div class="text-sm text-gray-600">
                        <span>存储空间：</span>
                        <span id="storageInfo" class="font-semibold">加载中...</span>
                    </div>
                    <span class="text-gray-700 font-semibold" id="username"></span>
                    <button onclick="logout()" class="bg-red-500 hover:bg-red-600 text-white px-4 py-2 rounded-lg transition">
                        <i class="fas fa-sign-out-alt mr-2"></i>退出
                    </button>
                </div>
            </div>
        </div>
    </nav>

    <!-- 主要内容区 -->
    <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 py-8">
        <!-- 操作栏 -->
        <div class="bg-white rounded-lg shadow-md p-4 mb-6">
            <div class="flex flex-wrap gap-4 items-center">
                <button onclick="openUploadModal()" class="bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition flex items-center">
                    <i class="fas fa-upload mr-2"></i>上传文件
                </button>
                
                <button onclick="openCreateFolderModal()" class="bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition flex items-center">
                    <i class="fas fa-folder-plus mr-2"></i>新建文件夹
                </button>
                
                <div class="flex-1 max-w-md">
                    <div class="relative">
                        <input type="text" id="searchInput" placeholder="搜索文件..."
                            class="w-full px-4 py-2 pl-10 border border-gray-300 rounded-lg focus:ring-2 focus:ring-blue-500 focus:border-transparent">
                        <i class="fas fa-search absolute left-3 top-3 text-gray-400"></i>
                    </div>
                </div>
                
                <button onclick="refreshFiles()" class="bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition flex items-center">
                    <i class="fas fa-sync-alt mr-2"></i>刷新
                </button>
            </div>
        </div>

        <!-- 文件列表 -->
        <div class="bg-white rounded-lg shadow-md overflow-hidden">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-gray-200">
                    <thead class="bg-gray-100">
                        <tr>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">文件名</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">大小</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">修改时间</th>
                            <th class="px-6 py-3 text-left text-xs font-medium text-gray-500 uppercase tracking-wider">操作</th>
                        </tr>
                    </thead>
                    <tbody id="fileList" class="bg-white divide-y divide-gray-200">
                        <!-- 文件列表将通过 JavaScript 动态加载 -->
                    </tbody>
                </table>
            </div>
            <div id="emptyState" class="hidden text-center py-12">
                <i class="fas fa-folder-open text-gray-300 text-6xl mb-4"></i>
                <p class="text-gray-500 text-lg">暂无文件，开始上传吧！</p>
            </div>
        </div>
    </div>

    <!-- 上传文件模态框 -->
    <div id="uploadModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full">
            <h2 class="text-2xl font-bold mb-4">上传文件</h2>
            <form id="uploadForm">
                <input type="file" name="file" id="fileInput" class="mb-4 w-full border border-gray-300 rounded-lg p-2">
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-blue-600 hover:bg-blue-700 text-white px-6 py-2 rounded-lg transition">
                        上传
                    </button>
                    <button type="button" onclick="closeUploadModal()" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition">
                        取消
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 新建文件夹模态框 -->
    <div id="createFolderModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full">
            <h2 class="text-2xl font-bold mb-4">新建文件夹</h2>
            <form id="createFolderForm">
                <input type="text" name="name" placeholder="文件夹名称" required
                    class="mb-4 w-full px-4 py-2 border border-gray-300 rounded-lg focus:ring-2 focus:ring-green-500">
                <div class="flex gap-4">
                    <button type="submit" class="flex-1 bg-green-600 hover:bg-green-700 text-white px-6 py-2 rounded-lg transition">
                        创建
                    </button>
                    <button type="button" onclick="closeCreateFolderModal()" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition">
                        取消
                    </button>
                </div>
            </form>
        </div>
    </div>

    <!-- 确认删除模态框 -->
    <div id="confirmModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">确认删除</h2>
            <p class="text-gray-600 mb-6">确定要删除该文件吗？此操作无法撤销。</p>
            <div class="flex gap-4">
                <button id="confirmDeleteBtn" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition">
                    确认删除
                </button>
                <button onclick="closeConfirmModal()" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition">
                    取消
                </button>
            </div>
        </div>
    </div>

    <!-- 确认退出模态框 -->
    <div id="logoutModal" class="hidden fixed inset-0 bg-black bg-opacity-50 flex items-center justify-center z-50">
        <div class="bg-white rounded-lg p-8 max-w-md w-full">
            <h2 class="text-2xl font-bold mb-4 text-gray-800">确认退出</h2>
            <p class="text-gray-600 mb-6">确定要退出登录吗？</p>
            <div class="flex gap-4">
                <button id="confirmLogoutBtn" class="flex-1 bg-red-600 hover:bg-red-700 text-white px-6 py-2 rounded-lg transition">
                    确认退出
                </button>
                <button onclick="closeLogoutModal()" class="flex-1 bg-gray-600 hover:bg-gray-700 text-white px-6 py-2 rounded-lg transition">
                    取消
                </button>
            </div>
        </div>
    </div>

    <script>
        function showToast(message, type = 'info') {
            const container = document.getElementById('toastContainer');
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            
            const icon = type === 'success' ? '✓' : type === 'error' ? '✕' : 'ℹ';
            toast.innerHTML = `<span style="font-size: 18px;">${icon}</span><span>${message}</span>`;
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease-out';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }

        let currentParentId = 0;

        // 加载用户信息
        async function loadUserInfo() {
            const response = await fetch('/api/user-info');
            const result = await response.json();
            if (result.success) {
                document.getElementById('username').textContent = result.user.username;
                const used = (result.user.storage_used / 1024 / 1024 / 1024).toFixed(2);
                const total = (result.user.storage_quota / 1024 / 1024 / 1024).toFixed(2);
                document.getElementById('storageInfo').textContent = `${used}GB / ${total}GB`;
            }
        }

        // 加载文件列表
        async function loadFiles(parentId = 0) {
            const response = await fetch(`/api/files?parent_id=${parentId}`);
            const result = await response.json();
            
            const fileList = document.getElementById('fileList');
            const emptyState = document.getElementById('emptyState');
            
            if (result.success && result.files.length > 0) {
                let fileRows = [];
                
                // 如果不是根目录，添加返回上一级行
                if (parentId > 0) {
                    fileRows.push(`
                        <tr class="hover:bg-gray-50 cursor-pointer" onclick="goBack()">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <i class="fas fa-arrow-left text-orange-500 text-2xl mr-3"></i>
                                    <span class="text-sm font-medium text-orange-600 hover:text-orange-700">..（返回上一级）</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <span class="text-gray-400">返回</span>
                            </td>
                        </tr>
                    `);
                }
                
                // 添加文件列表
                fileRows.push(...result.files.map(file => {
                    const isFolder = file.is_directory == 1;
                    const icon = isFolder ? 'fa-folder' : getFileIcon(file.file_extension);
                    const size = isFolder ? '-' : formatFileSize(file.file_size);
                    const date = new Date(file.created_at).toLocaleString('zh-CN');
                    
                    // 确保 file.id 存在且有效
                    if (!file.id) {
                        console.error('文件缺少ID:', file);
                        return '';
                    }
                    
                    return `
                        <tr class="hover:bg-gray-50">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center cursor-pointer" onclick="${isFolder ? `openFolder(${file.id})` : ''}">
                                    <i class="fas ${icon} text-blue-500 text-2xl mr-3"></i>
                                    <span class="text-sm font-medium text-gray-900 ${isFolder ? 'hover:text-blue-600 hover:underline' : ''}">${file.original_name}</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${size}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${date}</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                ${!isFolder ? `
                                    <a href="/api/download/${file.id}" class="text-blue-600 hover:text-blue-900">
                                        <i class="fas fa-download"></i> 下载
                                    </a>
                                    ${isOfficeFile(file.file_extension) ? `
                                        <a href="/editor/${file.id}" class="text-green-600 hover:text-green-900">
                                            <i class="fas fa-edit"></i> 编辑
                                        </a>
                                    ` : ''}
                                ` : ''}
                                <button onclick="deleteFile('${file.id}')" class="text-red-600 hover:text-red-900">
                                    <i class="fas fa-trash"></i> 删除
                                </button>
                            </td>
                        </tr>
                    `;
                }).filter(row => row !== ''));
                
                fileList.innerHTML = fileRows.join('');
                fileList.classList.remove('hidden');
                emptyState.classList.add('hidden');
            } else {
                // 如果没有文件但不是根目录，仍然显示返回按钮
                if (parentId > 0) {
                    fileList.innerHTML = `
                        <tr class="hover:bg-gray-50 cursor-pointer" onclick="goBack()">
                            <td class="px-6 py-4 whitespace-nowrap">
                                <div class="flex items-center">
                                    <i class="fas fa-arrow-left text-orange-500 text-2xl mr-3"></i>
                                    <span class="text-sm font-medium text-orange-600 hover:text-orange-700">..（返回上一级）</span>
                                </div>
                            </td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">-</td>
                            <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                <span class="text-gray-400">返回</span>
                            </td>
                        </tr>
                    `;
                    fileList.classList.remove('hidden');
                    emptyState.classList.add('hidden');
                } else {
                    fileList.classList.add('hidden');
                    emptyState.classList.remove('hidden');
                }
            }
        }

        function getFileIcon(extension) {
            const icons = {
                'pdf': 'fa-file-pdf',
                'doc': 'fa-file-word', 'docx': 'fa-file-word',
                'xls': 'fa-file-excel', 'xlsx': 'fa-file-excel',
                'ppt': 'fa-file-powerpoint', 'pptx': 'fa-file-powerpoint',
                'jpg': 'fa-file-image', 'jpeg': 'fa-file-image', 'png': 'fa-file-image', 'gif': 'fa-file-image',
                'zip': 'fa-file-archive', 'rar': 'fa-file-archive',
                'txt': 'fa-file-alt'
            };
            return icons[extension] || 'fa-file';
        }

        function isOfficeFile(extension) {
            return ['doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx'].includes(extension);
        }

        function formatFileSize(bytes) {
            if (bytes === 0) return '0 B';
            const k = 1024;
            const sizes = ['B', 'KB', 'MB', 'GB'];
            const i = Math.floor(Math.log(bytes) / Math.log(k));
            return parseFloat((bytes / Math.pow(k, i)).toFixed(2)) + ' ' + sizes[i];
        }

        // 打开文件夹
        function openFolder(folderId) {
            console.log('打开文件夹:', folderId);
            currentParentId = folderId;
            loadFiles(folderId);
        }
        
        // 返回上一级
        async function goBack() {
            if (currentParentId === 0) return;
            
            try {
                // 获取当前文件夹的父级信息
                const response = await fetch(`/api/folder-info?folder_id=${currentParentId}`);
                const result = await response.json();
                
                if (result.success && result.folder) {
                    const parentId = result.folder.parent_id || 0;
                    currentParentId = parentId;
                    loadFiles(parentId);
                } else {
                    // 如果获取失败，默认返回根目录
                    currentParentId = 0;
                    loadFiles(0);
                }
            } catch (error) {
                console.error('返回上一级失败:', error);
                currentParentId = 0;
                loadFiles(0);
            }
        }

        // 上传文件
        function openUploadModal() {
            document.getElementById('uploadModal').classList.remove('hidden');
        }

        function closeUploadModal() {
            document.getElementById('uploadModal').classList.add('hidden');
            document.getElementById('uploadForm').reset();
        }

        document.getElementById('uploadForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            formData.append('parent_id', currentParentId);

            try {
                const response = await fetch('/api/upload', {
                    method: 'POST',
                    body: formData
                });
                const result = await response.json();
                
                if (result.success) {
                    showToast('文件上传成功', 'success');
                    closeUploadModal();
                    loadFiles(currentParentId);
                    loadUserInfo();
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('上传失败', 'error');
            }
        });

        // 新建文件夹
        function openCreateFolderModal() {
            document.getElementById('createFolderModal').classList.remove('hidden');
        }

        function closeCreateFolderModal() {
            document.getElementById('createFolderModal').classList.add('hidden');
            document.getElementById('createFolderForm').reset();
        }

        document.getElementById('createFolderForm').addEventListener('submit', async (e) => {
            e.preventDefault();
            const formData = new FormData(e.target);
            const data = Object.fromEntries(formData);
            data.parent_id = currentParentId;

            try {
                const response = await fetch('/api/create-folder', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify(data)
                });
                const result = await response.json();
                
                if (result.success) {
                    showToast('文件夹创建成功', 'success');
                    closeCreateFolderModal();
                    loadFiles(currentParentId);
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('创建失败', 'error');
            }
        });

        // 确认模态框相关
        let pendingDeleteFileId = null;

        function openConfirmModal(fileId) {
            console.log('openConfirmModal 接收到的 fileId:', fileId, '类型:', typeof fileId);
            pendingDeleteFileId = fileId;
            console.log('设置 pendingDeleteFileId 为:', pendingDeleteFileId);
            document.getElementById('confirmModal').classList.remove('hidden');
        }

        function closeConfirmModal() {
            pendingDeleteFileId = null;
            document.getElementById('confirmModal').classList.add('hidden');
        }

        document.getElementById('confirmDeleteBtn').addEventListener('click', async () => {
            console.log('点击确认删除按钮，pendingDeleteFileId:', pendingDeleteFileId);
            
            if (!pendingDeleteFileId) {
                console.error('pendingDeleteFileId 为空，无法删除');
                closeConfirmModal();
                return;
            }
            
            // 先保存 fileId，因为 closeConfirmModal 会将其设为 null
            const fileIdToDelete = pendingDeleteFileId;
            closeConfirmModal();
            
            console.log('准备删除文件，ID:', fileIdToDelete);
            
            try {
                const response = await fetch('/api/delete', {
                    method: 'POST',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({file_id: fileIdToDelete})
                });
                const result = await response.json();
                
                if (result.success) {
                    showToast('删除成功', 'success');
                    loadFiles(currentParentId);
                    loadUserInfo();
                } else {
                    showToast(result.message, 'error');
                }
            } catch (error) {
                showToast('删除失败', 'error');
            }
        });

        // 退出登录弹窗相关
        function openLogoutModal() {
            document.getElementById('logoutModal').classList.remove('hidden');
        }

        function closeLogoutModal() {
            document.getElementById('logoutModal').classList.add('hidden');
        }

        document.getElementById('confirmLogoutBtn').addEventListener('click', async () => {
            closeLogoutModal();
            
            try {
                const response = await fetch('/api/logout');
                window.location.href = '/login';
            } catch (error) {
                showToast('退出失败', 'error');
            }
        });

        // 删除文件
        async function deleteFile(fileId) {
            console.log('删除文件ID:', fileId, '类型:', typeof fileId);
            
            // 检查 fileId 是否有效
            if (!fileId || fileId === 'null' || fileId === 'undefined') {
                showToast('文件ID无效，无法删除', 'error');
                return;
            }
            
            openConfirmModal(parseInt(fileId));
        }

        // 搜索文件
        let searchTimeout;
        document.getElementById('searchInput').addEventListener('input', (e) => {
            clearTimeout(searchTimeout);
            const keyword = e.target.value.trim();
            
            if (keyword === '') {
                loadFiles(currentParentId);
                return;
            }
            
            searchTimeout = setTimeout(async () => {
                const response = await fetch(`/api/search?keyword=${encodeURIComponent(keyword)}`);
                const result = await response.json();
                
                const fileList = document.getElementById('fileList');
                const emptyState = document.getElementById('emptyState');
                
                if (result.success && result.files.length > 0) {
                    fileList.innerHTML = result.files.map(file => {
                        const icon = file.is_directory == 1 ? 'fa-folder' : getFileIcon(file.file_extension);
                        const size = file.is_directory == 1 ? '-' : formatFileSize(file.file_size);
                        const date = new Date(file.created_at).toLocaleString('zh-CN');
                        
                        // 确保 file.id 存在且有效
                        if (!file.id) {
                            console.error('搜索结果中文件缺少ID:', file);
                            return '';
                        }
                        
                        return `
                            <tr class="hover:bg-gray-50">
                                <td class="px-6 py-4 whitespace-nowrap">
                                    <div class="flex items-center cursor-pointer" onclick="${file.is_directory == 1 ? `openFolder(${file.id})` : ''}">
                                        <i class="fas ${icon} text-blue-500 text-2xl mr-3"></i>
                                        <span class="text-sm font-medium text-gray-900 ${file.is_directory == 1 ? 'hover:text-blue-600 hover:underline' : ''}">${file.original_name}</span>
                                    </div>
                                </td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${size}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm text-gray-500">${date}</td>
                                <td class="px-6 py-4 whitespace-nowrap text-sm font-medium space-x-2">
                                    ${file.is_directory != 1 ? `<a href="/api/download/${file.id}" class="text-blue-600 hover:text-blue-900"><i class="fas fa-download"></i> 下载</a>` : ''}
                                    <button onclick="deleteFile('${file.id}')" class="text-red-600 hover:text-red-900"><i class="fas fa-trash"></i> 删除</button>
                                </td>
                            </tr>
                        `;
                    }).filter(row => row !== '').join('');
                    fileList.classList.remove('hidden');
                    emptyState.classList.add('hidden');
                } else {
                    fileList.classList.add('hidden');
                    emptyState.classList.remove('hidden');
                }
            }, 500);
        });

        // 刷新文件列表
        function refreshFiles() {
            loadFiles(currentParentId);
            loadUserInfo();
        }

        // 退出登录
        function logout() {
            openLogoutModal();
        }

        // 页面加载时初始化
        loadUserInfo();
        loadFiles();
    </script>
</body>
</html>
