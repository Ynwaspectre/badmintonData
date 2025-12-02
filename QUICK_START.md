# 🚀 快速开始

## 一分钟上手

### 1️⃣ 测试单个球员

```bash
php artisan spider:fetch-player --sid=1
```

**预期输出**：
```
✓ 抓取成功
+---------------+-----------------------------------------------+
| 字段          | 值                                            |
+---------------+-----------------------------------------------+
| sid           | 1                                             |
| name_cn       | 林丹                                          |
| name_en       | Lin Dan                                       |
| gender        | M                                             |
| date_of_birth | 1983-10-14                                    |
| country_code  | CHN                                           |
| height_cm     | 178                                           |
| playing_style | 男子单打                                      |
| avatar_url    | https://www.badmintoncn.com/cbo_star/upstar/1.jpg |
+---------------+-----------------------------------------------+
```

### 2️⃣ 批量抓取

```bash
php artisan spider:fetch-player --start=1 --end=10
```

**预期输出**：
```
开始批量抓取球员，SID范围: 1 - 10
[进度条]
✓ 批量抓取完成
总数: 10
成功: 8
失败: 2
```

### 3️⃣ 抓取新增球员

```bash
# 抓取大于数据库最大sid的球员并保存
php artisan spider:fetch-player --new --save
```

**预期输出**：
```
开始抓取新增球员（大于数据库最大sid）
✓ 抓取完成
数据库最大SID: 173
总数: 10
成功: 8
失败: 2
✓ 数据已保存到数据库
```

### 4️⃣ 测试连接

```bash
php artisan spider:fetch-player --test --sid=1
```

## 📋 常用命令

| 命令 | 说明 |
|------|------|
| `--sid=1` | 抓取指定球员 |
| `--start=1 --end=100` | 批量抓取 |
| `--new` | 抓取新增球员（大于数据库最大sid） |
| `--save` | 保存到数据库 |
| `--test` | 测试连接 |
| `--cookie="xxx"` | 设置Cookie |

## 🎯 推荐球员ID

| SID | 球员 | 国家 |
|-----|------|------|
| 1 | 林丹 | 中国 🇨🇳 |
| 173 | 李宗伟 | 马来西亚 🇲🇾 |
| 2 | 陶菲克 | 印尼 🇮🇩 |
| 299 | 谌龙 | 中国 🇨🇳 |

## 📊 数据字段

爬虫会提取以下信息：

- ✅ 中英文姓名
- ✅ 性别
- ✅ 出生日期
- ✅ 国家代码
- ✅ 身高
- ✅ 项目类型
- ✅ 头像URL

## 🔍 查看日志

```bash
tail -f storage/logs/laravel.log
```

## 📚 更多帮助

- 详细文档: `SPIDER_HELP.md`
- 开发状态: `SPIDER_STATUS.md`

## ⚠️ 注意事项

1. 批量抓取会自动限速（每次间隔1秒）
2. 如遇到反爬虫，使用 `--cookie` 参数
3. 使用 `--save` 参数可保存到数据库
4. 定时任务已配置：每周日凌晨2点自动抓取新增球员

## ⏰ 定时任务

系统已配置自动定时任务：

- **时间**: 每周日凌晨 2:00
- **任务**: 自动抓取新增球员并保存到数据库
- **配置文件**: `app/Console/Kernel.php`
- **详细说明**: 查看 `CRON_SETUP.md`

启动定时任务：
```bash
# 在 crontab 中添加
* * * * * cd /path/to/badmintonData && php artisan schedule:run >> /dev/null 2>&1
```

---

**快速测试**：
```bash
# 一键测试
php artisan spider:fetch-player --sid=1
```

就这么简单！🎉

