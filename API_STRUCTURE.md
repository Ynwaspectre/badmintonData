# API 项目结构说明

## 项目概述

本项目提供两套独立的 API 接口：
1. **后台管理 API** - 需要认证，用于管理后台
2. **前端公开 API** - 不需要认证，用于前端应用

---

## 路由结构

### 1. 后台管理 API（需要认证）

**访问前缀**: `/api/admin`  
**路由文件**: `routes/api.php`  
**认证方式**: JWT Token (auth:api middleware)

#### 认证接口
- `POST /api/admin/auth/login` - 登录
- `POST /api/admin/auth/logout` - 登出
- `POST /api/admin/auth/refresh` - 刷新Token
- `POST /api/admin/auth/me` - 获取当前用户信息

#### 用户管理
- `GET /api/admin/user/index` - 用户列表
- `GET /api/admin/user/detail` - 用户详情
- `POST /api/admin/user/store` - 创建用户
- `POST /api/admin/user/update/{id}` - 更新用户
- `GET /api/admin/user/getEnableUsers` - 获取启用用户

#### 角色管理
- `GET /api/admin/role/index` - 角色列表
- `POST /api/admin/role/store` - 创建角色
- `POST /api/admin/role/update/{id}` - 更新角色
- `GET /api/admin/role/getEnableRoles` - 获取启用角色

#### 权限管理
- `GET /api/admin/permission/tree` - 权限树
- `GET /api/admin/permission/menuTree` - 菜单树
- `GET /api/admin/permission/button/{id}` - 按钮权限
- `POST /api/admin/permission/store` - 创建权限
- `POST /api/admin/permission/update/{id}` - 更新权限
- `POST /api/admin/permission/destroy/{id}` - 删除权限
- `GET /api/admin/permission/validateMenu` - 验证菜单

#### 文件管理
- `POST /api/admin/upload` - 文件上传
- `GET /api/admin/file/index` - 文件列表
- `GET /api/admin/file/getUploadedImages` - 获取已上传图片
- `GET /api/admin/file/getUploadedAttachments` - 获取已上传附件

#### 羽毛球业务管理

##### 工厂管理
- `GET /api/admin/factory/index` - 工厂列表
- `GET /api/admin/factory/show/{id}` - 工厂详情
- `POST /api/admin/factory/store` - 创建工厂
- `POST /api/admin/factory/update/{id}` - 更新工厂
- `POST /api/admin/factory/destroy/{id}` - 删除工厂
- `GET /api/admin/factory/getEnableFactory` - 获取启用工厂

##### 部门管理
- `GET /api/admin/department/index` - 部门列表（树形结构）
- `POST /api/admin/department/store` - 创建部门
- `POST /api/admin/department/update/{id}` - 更新部门
- `POST /api/admin/department/destroy/{id}` - 删除部门

##### 设备成员管理
- `GET /api/admin/device-member/index` - 设备成员列表
- `GET /api/admin/device-member/show/{id}` - 设备成员详情
- `POST /api/admin/device-member/store` - 创建设备成员
- `POST /api/admin/device-member/update/{id}` - 更新设备成员
- `POST /api/admin/device-member/destroy/{id}` - 删除设备成员

##### 比赛管理
- `GET /api/admin/match/index` - 比赛列表
- `GET /api/admin/match/show/{id}` - 比赛详情
- `POST /api/admin/match/store` - 创建比赛
- `POST /api/admin/match/update/{id}` - 更新比赛
- `POST /api/admin/match/destroy/{id}` - 删除比赛

---

### 2. 前端公开 API（无需认证）

**访问前缀**: `/api/frontend`  
**路由文件**: `routes/frontend.php`  
**认证方式**: 无需认证

#### 羽毛球相关接口

##### 比赛接口
- `GET /api/frontend/badminton/match/list` - 获取比赛列表（公开）
- `GET /api/frontend/badminton/match/detail/{id}` - 获取比赛详情（公开）

##### 工厂接口
- `GET /api/frontend/badminton/factory/list` - 获取启用工厂列表（公开）

##### 部门接口
- `GET /api/frontend/badminton/department/list` - 获取部门列表（公开）

---

## 目录结构

```
app/Http/Controllers/
├── Api/
│   ├── Admin/                      # 后台管理控制器
│   │   ├── FileController.php
│   │   ├── PermissionController.php
│   │   ├── RoleController.php
│   │   └── UserController.php
│   └── Badminton/                  # 羽毛球业务控制器
│       ├── DepartmentController.php
│       ├── DeviceMemberController.php
│       ├── FactoryController.php
│       └── Match/                  # 比赛相关控制器
│           └── MatchController.php
├── AuthController.php              # 认证控制器
└── Controller.php                  # 基础控制器

routes/
├── api.php                         # 后台管理API路由（需要认证）
├── frontend.php                    # 前端公开API路由（无需认证）
├── web.php                         # Web路由
└── channels.php                    # 广播频道
```

---

## 认证说明

### 后台管理 API
- 使用 JWT Token 认证
- 需要在请求头中携带: `Authorization: Bearer {token}`
- Token 通过 `/api/admin/auth/login` 接口获取

### 前端公开 API
- 无需认证
- 可直接访问

---

## 响应格式

所有接口统一使用 `ApiFormatResponse` 返回格式：

### 成功响应
```json
{
    "code": 200,
    "message": "操作成功",
    "data": {
        // 具体数据
    }
}
```

### 错误响应
```json
{
    "code": 400,
    "message": "错误信息",
    "data": null
}
```

---

## 开发指南

### 添加新的后台管理接口
1. 在 `app/Http/Controllers/Api/Admin` 或 `app/Http/Controllers/Api/Badminton` 创建控制器
2. 在 `routes/api.php` 中添加路由
3. 路由会自动添加 `/api/admin` 前缀和 `auth:api` 中间件

### 添加新的前端公开接口
1. 在 `app/Http/Controllers/Api/Badminton` 创建控制器或使用现有控制器
2. 在 `routes/frontend.php` 中添加路由
3. 路由会自动添加 `/api/frontend` 前缀，无需认证

---

## 注意事项

1. **路由前缀变更**: 原有的后台接口路径从 `/api/*` 变更为 `/api/admin/*`
2. **前端接口**: 新增前端公开接口，路径为 `/api/frontend/*`
3. **认证中间件**: 后台接口自动应用 `auth:api` 中间件，前端接口无认证
4. **控制器命名空间**: Device 已重命名为 Badminton，更符合业务场景

