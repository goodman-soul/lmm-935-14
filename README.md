# 🚀 云盘系统 - 一键部署版

一个基于 **PHP + MySQL + OnlyOffice + TailwindCSS** 的现代化私人云盘系统，支持在线文档编辑。

![系统截图](https://img.shields.io/badge/PHP-8.2-blue) ![MySQL](https://img.shields.io/badge/MySQL-8.0-orange) ![OnlyOffice](https://img.shields.io/badge/OnlyOffice-7.5-green) ![Docker](https://img.shields.io/badge/Docker-Ready-brightgreen)

## 📋 功能特性

| 功能 | 状态 | 说明 |
|------|------|------|
| 👤 用户系统 | ✅ | 注册/登录、密码加密、会话管理 |
| 📁 文件管理 | ✅ | 上传/下载/删除、文件夹创建/管理 |
| 🔍 文件搜索 | ✅ | 实时搜索文件名 |
| 💾 存储配额 | ✅ | 用户存储空间限制（默认5GB） |
| 📝 在线编辑 | ✅ | Word/Excel/PPT 在线编辑 |
| 🎨 现代界面 | ✅ | TailwindCSS + 响应式设计 |
| 🐳 容器化 | ✅ | Docker 一键部署 |
| 🔒 安全性 | ✅ | 文件权限控制、SQL注入防护 |

## 🛠️ 技术栈

- **后端**: PHP 8.2 + Apache
- **数据库**: MySQL 8.0
- **前端**: TailwindCSS + Vanilla JavaScript
- **文档编辑**: OnlyOffice Document Server 7.5
- **容器化**: Docker + Docker Compose
- **Web服务器**: Apache with mod_rewrite

## ⚡ 快速部署

### 1️⃣ 环境准备

确保你的系统已安装：

**Windows:**
```powershell
# 安装 Docker Desktop
# 下载地址：https://www.docker.com/products/docker-desktop/

# 验证安装
docker --version
docker-compose --version
```

**macOS:**
```bash
# 使用 Homebrew
brew install docker docker-compose

# 或下载 Docker Desktop
# https://www.docker.com/products/docker-desktop/
```

**Linux (Ubuntu/Debian):**
```bash
# 安装 Docker
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh

# 安装 Docker Compose
sudo curl -L "https://github.com/docker/compose/releases/latest/download/docker-compose-$(uname -s)-$(uname -m)" -o /usr/local/bin/docker-compose
sudo chmod +x /usr/local/bin/docker-compose

# 验证安装
docker --version
docker-compose --version
```

### 2️⃣ 获取代码

```bash
# 方式1：直接下载并解压
# 下载项目压缩包并解压到任意目录

# 方式2：如果有 Git
git clone <repository-url>
cd 935
```

### 3️⃣ 一键启动

```bash
# 进入项目目录
cd 935

# 🚀 一键启动（首次运行会自动下载镜像和构建）
docker-compose up -d --build
```

### 4️⃣ 等待服务启动

```bash
# 查看服务状态（等待所有服务显示为 "Up"）
docker-compose ps

# 查看启动日志（可选）
docker-compose logs -f

# 检查 OnlyOffice 服务是否就绪（返回 "true" 表示正常）
docker-compose exec onlyoffice curl -s http://localhost/healthcheck
```

### 5️⃣ 访问系统

打开浏览器访问：

| 服务 | 地址 | 说明 |
|------|------|------|
| 🌐 **网盘系统** | http://localhost:8080 | 主要访问入口 |
| 📝 OnlyOffice | http://localhost:8081 | 文档编辑服务 |
| 🗄️ MySQL | localhost:3306 | 数据库（内部使用） |

## 👤 首次使用

### 注册第一个用户

1. 访问 http://localhost:8080
2. 点击"立即注册"
3. 填写用户信息：
   - 用户名：admin
   - 邮箱：admin@example.com
   - 密码：admin123
4. 注册完成后自动登录

### 上传文件

1. 登录后进入文件管理界面
2. 点击"选择文件"按钮上传文件
3. 支持的文件类型：
   - 📝 文档：.doc, .docx, .pdf, .txt
   - 📊 表格：.xls, .xlsx, .csv
   - 🎞️ 演示：.ppt, .pptx
   - 🖼️ 图片：.jpg, .png, .gif, .svg
   - 📦 压缩包：.zip, .rar, .tar.gz

### 在线编辑文档

1. 上传 Word/Excel/PPT 文件
2. 点击文件名进入编辑模式
3. 支持实时在线编辑和保存

## 🔧 配置说明

### 修改上传限制

编辑 `config/config.php`：

```php
return [
    // 上传配置
    'upload' => [
        'max_file_size' => 100 * 1024 * 1024, // 100MB
        'allowed_extensions' => ['txt', 'doc', 'docx', 'xls', 'xlsx', 'ppt', 'pptx', 'pdf', 'jpg', 'png', 'gif', 'zip'],
    ],
    
    // 存储配额（字节）
    'storage' => [
        'default_quota' => 5 * 1024 * 1024 * 1024, // 5GB
        'admin_quota' => 10 * 1024 * 1024 * 1024,  // 10GB
    ],
];
```

### 修改端口

编辑 `docker-compose.yml`：

```yaml
services:
  app:
    ports:
      - "8080:80"  # 改为 "你的端口:80"
  
  onlyoffice:
    ports:
      - "8081:80"  # 改为 "你的端口:80"
```

## 🗂️ 项目结构

```
📦 935/
├── 🐳 docker-compose.yml     # Docker 编排配置
├── 🐳 Dockerfile             # PHP 应用镜像
├── 📋 README.md              # 本说明文件
├── ⚙️ config/                # 配置文件目录
│   └── config.php           # 应用主配置
├── 💻 src/                   # 核心代码
│   ├── Database.php         # 数据库类（自动初始化）
│   ├── User.php             # 用户管理
│   └── FileManager.php      # 文件管理
├── 🌐 public/                # Web 根目录
│   ├── index.php            # 路由入口
│   ├── .htaccess           # Apache 重写规则
│   └── pages/              # 页面文件
│       ├── login.php       # 登录页面
│       ├── register.php    # 注册页面
│       ├── dashboard.php   # 文件管理主页
│       └── editor.php      # 在线编辑器
├── 📁 uploads/              # 文件上传目录
└── ⚙️ onlyoffice-config/    # OnlyOffice 配置
    └── local.json          # 私有IP访问配置
```

## 🚨 常见问题

### Q: OnlyOffice 无法访问文件？

**解决方案：**
```bash
# 检查 OnlyOffice 容器状态
docker-compose ps

# 重启 OnlyOffice 服务
docker-compose restart onlyoffice

# 查看 OnlyOffice 日志
docker-compose logs onlyoffice
```

### Q: 上传文件提示"文件太大"？

**解决方案：**
1. 检查 `config/config.php` 中的 `max_file_size` 设置
2. 重启服务：`docker-compose restart app`

### Q: 端口被占用？

**解决方案：**
```bash
# 查看端口占用
netstat -tlnp | grep 8080

# 修改 docker-compose.yml 中的端口映射
# 例如改为 "9080:80"
```

### Q: 数据库连接失败？

**解决方案：**
```bash
# 查看所有服务状态
docker-compose ps

# 重启数据库服务
docker-compose restart mysql

# 查看数据库日志
docker-compose logs mysql
```

### Q: 清理重新开始？

**解决方案：**
```bash
# 停止并删除所有容器和数据
docker-compose down -v

# 清理镜像（可选）
docker system prune -a

# 重新构建启动
docker-compose up -d --build
```

## 📊 系统监控

```bash
# 查看服务状态
docker-compose ps

# 查看资源使用情况
docker stats

# 查看磁盘使用
docker-compose exec app df -h

# 查看日志
docker-compose logs -f [service_name]
```

## 🔄 更新系统

```bash
# 停止服务
docker-compose down

# 拉取最新代码
git pull  # 或重新下载

# 重新构建启动
docker-compose up -d --build
```

## 🛑 停止服务

```bash
# 停止服务（保留数据）
docker-compose down

# 停止服务并删除所有数据
docker-compose down -v

# 清理不用的 Docker 资源
docker system prune
```

## 🔐 生产环境部署

### 安全配置

1. **修改默认密码**
2. **启用 HTTPS**
3. **配置防火墙**
4. **定期备份数据**

### 反向代理配置 (Nginx)

```nginx
server {
    listen 80;
    server_name your-domain.com;
    
    location / {
        proxy_pass http://localhost:8080;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
    
    location /onlyoffice/ {
        proxy_pass http://localhost:8081/;
        proxy_set_header Host $host;
        proxy_set_header X-Real-IP $remote_addr;
        proxy_set_header X-Forwarded-For $proxy_add_x_forwarded_for;
        proxy_set_header X-Forwarded-Proto $scheme;
    }
}
```

## 📞 技术支持

如果遇到问题：

1. 📚 查看本文档的"常见问题"部分
2. 🔍 检查系统日志：`docker-compose logs`
3. 🐛 提交 Issue 并附上错误日志

## 📄 许可证

MIT License - 可自由使用、修改和分发。

## 👨‍💻 致谢

本项目由 GitHub Copilot 辅助开发，采用现代化技术栈，追求简洁高效的部署体验。

---

**🎉 现在就开始使用吧！只需要三个命令：**

```bash
cd 935
docker-compose up -d --build
# 访问 http://localhost:8080
```
