# 赛事功能实现总结

## 1. 数据库表结构

已创建 SQL 文件：`database/sql/create_md_tournaments_table.sql`

**字段说明**：
- `id`: 主键
- `tid`: 来源ID (唯一)
- `name`: 赛事名称
- `logo_url`: 赛事Logo (本地路径)
- `grade`: 赛事级别
- `start_date`: 开始日期
- `end_date`: 结束日期
- `location`: 举办地点
- `prize_money`: 奖金

**操作**：请运行 SQL 文件创建表。

## 2. Model (`App\Models\Tournament`)

- 对应 `md_tournaments` 表。
- 包含 `getLogoUrlAttribute` 访问器，自动将本地图片路径转换为完整 URL。
- 包含 `createOrUpdateByTid` 等辅助方法。

## 3. Controller (`TournamentController`)

路径：`app/Http/Controllers/Api/Badminton/MatchCenter/TournamentController.php`

**API 接口**：
- `GET /api/tournament/index`: 列表 (支持搜索、筛选级别、排序)
- `GET /api/tournament/show/{id}`: 详情
- `POST /api/tournament/store`: 创建
- `POST /api/tournament/update/{id}`: 更新
- `DELETE /api/tournament/destroy/{id}`: 删除

## 4. 爬虫功能

**服务**：`App\Services\Spider\TournamentSpiderService`
- 自动解析赛事页面 (名称、图片、级别、时间、地点、奖金)。
- 自动下载图片到 `storage/app/public/uploads/tournaments/`。

**命令行**：`php artisan spider:fetch-tournament`
- 选项：`--max-fails=10` (连续失败次数), `--cookie` (设置Cookie)
- 逻辑：从数据库最大 tid + 1 开始抓取。

**定时任务**：
- 已在 `app/Console/Kernel.php` 中配置。
- 时间：每周一凌晨 03:00。

## 5. 使用方法

### 5.1 初始化数据库
请将 `database/sql/create_md_tournaments_table.sql` 导入数据库。

### 5.2 运行爬虫
```bash
php artisan spider:fetch-tournament
```

### 5.3 查看结果
API 地址：`http://your-domain/api/tournament/index`

