# 球员头像下载功能说明

## 1. 功能概述

本功能实现了自动将球员的远程头像下载到本地服务器，并在接口返回时提供完整的本地 URL。

## 2. 主要组件

### 2.1 图片下载服务 (`App\Services\FileService`)

- 提供 `downloadImage` 方法，用于下载远程图片并保存到 `storage/app/public` 目录。
- 自动处理文件名生成（支持自定义文件名）。
- 返回可访问的相对路径（例如 `/storage/uploads/players/1001.jpg`）。

### 2.2 命令行工具 (`App\Console\Commands\DownloadPlayerAvatars`)

- 命令：`php artisan player:download-avatars`
- 功能：批量处理数据库中仍使用远程头像链接的球员，将其下载到本地。
- 选项：
    - `--force`: 强制重新下载（需配合代码修改，目前主要用于处理远程链接）
    - `--limit=100`: 限制每次处理的数量

### 2.3 模型访问器 (`App\Models\Player`)

- 自动处理 `avatar_url` 字段。
- 如果是远程链接（http开头），直接返回。
- 如果是本地路径，自动补全为完整 URL（使用 `asset()`）。

### 2.4 爬虫集成 (`App\Services\Spider\BbsSpiderService`)

- 在抓取球员信息时，自动调用 `FileService` 下载头像。
- 下载成功后，将本地路径保存到数据库。
- 使用球员 `sid` 作为文件名，避免重复文件。

## 3. 使用方法

### 3.1 处理现有数据

如果数据库中已经存在大量远程图片链接，请运行以下命令进行下载：

```bash
php artisan player:download-avatars
```

建议首次运行时加上限制，观察效果：

```bash
php artisan player:download-avatars --limit=10
```

### 3.2 新增抓取

直接运行原来的抓取命令即可，系统会自动下载头像：

```bash
php artisan spider:fetch-player
```

### 3.3 接口调用

前端调用 API 获取球员信息时，`avatar_url` 字段会自动变为完整的 URL，例如：

```json
{
    "id": 1,
    "name_cn": "林丹",
    "avatar_url": "http://your-domain.com/storage/uploads/players/1001.jpg"
}
```

## 4. 注意事项

- 确保已运行 `php artisan storage:link`（已检查，当前环境已存在）。
- 图片保存路径为 `storage/app/public/uploads/players/`。
- 对应的公开访问路径为 `public/storage/uploads/players/`。

