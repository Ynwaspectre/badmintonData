# API 测试指南

## 快速测试

### 1. 测试后台管理 API（需要认证）

#### 步骤1: 登录获取 Token
```bash
POST http://localhost/api/admin/auth/login
Content-Type: application/json

{
    "email": "admin@example.com",
    "password": "password"
}
```

#### 步骤2: 使用 Token 访问后台接口
```bash
GET http://localhost/api/admin/user/index
Authorization: Bearer {your_token_here}
```

#### 后台接口示例

**获取工厂列表**
```bash
GET http://localhost/api/admin/factory/index?pageSize=10&pageNo=1
Authorization: Bearer {token}
```

**创建比赛**
```bash
POST http://localhost/api/admin/match/store
Authorization: Bearer {token}
Content-Type: application/json

{
    "title": "2024春季羽毛球赛",
    "match_date": "2024-03-15",
    "location": "体育馆",
    "description": "春季友谊赛",
    "status": 1
}
```

**获取比赛列表**
```bash
GET http://localhost/api/admin/match/index?pageSize=10&pageNo=1
Authorization: Bearer {token}
```

---

### 2. 测试前端公开 API（无需认证）

#### 前端接口示例

**获取比赛列表（公开）**
```bash
GET http://localhost/api/frontend/badminton/match/list?pageSize=10&pageNo=1
```

**获取比赛详情（公开）**
```bash
GET http://localhost/api/frontend/badminton/match/detail/1
```

**获取工厂列表（公开）**
```bash
GET http://localhost/api/frontend/badminton/factory/list
```

**获取部门列表（公开）**
```bash
GET http://localhost/api/frontend/badminton/department/list
```

---

## 接口对比

| 功能 | 后台管理接口 | 前端公开接口 | 说明 |
|------|------------|------------|------|
| 比赛列表 | `/api/admin/match/index` | `/api/frontend/badminton/match/list` | 后台包含更多管理字段 |
| 比赛详情 | `/api/admin/match/show/{id}` | `/api/frontend/badminton/match/detail/{id}` | 后台包含更多管理信息 |
| 创建比赛 | `/api/admin/match/store` | ❌ 无 | 仅后台可创建 |
| 更新比赛 | `/api/admin/match/update/{id}` | ❌ 无 | 仅后台可更新 |
| 删除比赛 | `/api/admin/match/destroy/{id}` | ❌ 无 | 仅后台可删除 |

---

## Postman 导入

### 环境变量设置
```json
{
    "base_url": "http://localhost",
    "admin_token": "",
    "api_admin_prefix": "/api/admin",
    "api_frontend_prefix": "/api/frontend"
}
```

### 请求示例

**后台接口请求头**
```
Authorization: Bearer {{admin_token}}
Content-Type: application/json
```

**前端接口请求头**
```
Content-Type: application/json
```

---

## 常见问题

### Q1: 后台接口返回 401 Unauthorized
**A:** 检查是否携带了正确的 Token，确保 Token 未过期

### Q2: 前端接口是否需要 Token？
**A:** 不需要，前端公开接口无需任何认证

### Q3: 如何区分后台和前端接口？
**A:** 
- 后台接口: `/api/admin/*` - 需要认证
- 前端接口: `/api/frontend/*` - 无需认证

### Q4: 原有的 `/api/*` 接口还能用吗？
**A:** 原有接口已迁移到 `/api/admin/*`，需要更新客户端请求路径

---

## 路由列表命令

查看所有路由：
```bash
php artisan route:list
```

查看后台管理路由：
```bash
php artisan route:list --path=api/admin
```

查看前端公开路由：
```bash
php artisan route:list --path=api/frontend
```

