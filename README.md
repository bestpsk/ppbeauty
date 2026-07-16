# PPbeauty - 美容院 SaaS 多租户收银管理系统

基于 [madong-sass](https://gitee.com/motion-code/madong) 内测版构建的美容院行业 SaaS 管理平台，支持多租户隔离、订阅套餐、插件市场等功能。

## 技术栈

| 层级 | 技术 | 版本 |
|------|------|------|
| 后端框架 | Webman (Workerman) | ~2.2 |
| 后端语言 | PHP | >=8.2 |
| ORM | illuminate/database (Laravel) | ^11.33 |
| 前端框架(管理端) | Vue 3 + Vite + TypeScript | Vben Admin 5.7.0 |
| 前端框架(C端) | Nuxt.js | - |
| 数据库 | MySQL | 8.0+ |
| 缓存 | Redis | 6.0+ |
| API 文档 | Swagger (OpenAPI) | webman-tech/swagger ^2.1 |
| 权限 | Casbin RBAC | ^4.0 |
| 多租户 | 字段隔离 / 库隔离 | 可配置 |

## 三大平台

| 平台 | 说明 | 后端路由 | 前端位置 | 端口 |
|------|------|---------|---------|------|
| **SaaS 管理平台** | 超级管理员，管理租户/套餐/插件 | `/platformapi` | `mono/apps/platform/` | 5500 |
| **租户端管理平台** | 租户管理员，管理系统/会员/内容 | `/adminapi` | `mono/apps/admin/` | 5777 |
| **C端用户前台** | 终端用户，登录/会员中心 | `/api` | `web-nuxt-main/` | - |

## 目录结构

```
PPbeauty/
├── backend/                        # 后端 (Webman)
│   ├── app/
│   │   ├── adminapi/               # 租户端入口 (路由 /adminapi)
│   │   │   ├── config/route.php    # 路由+Swagger扫描配置
│   │   │   ├── CurrentUser.php     # 租户管理员上下文(JWT+权限+租户)
│   │   │   └── controller/         # 控制器 (auth/system/member/content/ops/devtools/plugin/web)
│   │   ├── api/                    # C端入口 (路由 /api)
│   │   │   ├── config/route.php
│   │   │   ├── CurrentMember.php   # 会员上下文(JWT+会员信息)
│   │   │   ├── controller/Base.php # 基础控制器(通用格式化方法)
│   │   │   └── controller/         # (auth/member/site/system/upload)
│   │   ├── platform/               # SaaS平台端入口 (路由 /platformapi)
│   │   │   ├── config/route.php
│   │   │   └── controller/         # (auth/tenant/system/plugin/menu/database/content/devtools/monitor)
│   │   ├── service/                # 业务逻辑层(按端分)
│   │   │   ├── admin/              # 租户端业务
│   │   │   ├── api/                # C端业务
│   │   │   ├── platform/           # 平台端业务
│   │   │   └── core/               # 核心共享(插件/租户迁移/枚举/多语言)
│   │   ├── dao/                    # 数据访问层(共享)
│   │   │   ├── member/ system/ tenant/ plugin/ content/ site/ web/ devtools/ ops/
│   │   ├── model/                  # 数据模型(共享)
│   │   │   ├── member/ system/ tenant/ plugin/ sync/ web/ content/ devtools/ ops/
│   │   ├── enum/                   # 枚举(共享)
│   │   │   ├── common/ member/ system/ web/
│   │   ├── middleware/             # 中间件
│   │   │   ├── global/             # 全局(跨域/多语言/清理/站点开关)
│   │   │   ├── admin/              # 租户端(租户上下文/订阅验证)
│   │   │   └── api/                # C端(租户识别/站点开关)
│   │   ├── schema/                 # Swagger响应Schema
│   │   └── scope/                  # 查询作用域
│   ├── config/                     # 配置文件
│   │   ├── tenant.php              # 多租户配置(模式/隔离/订阅/缓存)
│   │   ├── database.php            # 数据库配置
│   │   ├── middleware.php          # 中间件分组配置
│   │   ├── morph_map.php           # 多态关联映射
│   │   ├── recycle_bin.php         # 回收站配置
│   │   └── storage.php             # 文件存储配置(本地/OSS/COS/七牛/S3)
│   ├── core/                       # 核心库
│   │   ├── foundation/             # 基础工具(Json/Sse/Util)
│   │   ├── security/               # JWT认证
│   │   ├── io/                     # 上传/UUID/雪花ID
│   │   ├── business/               # 租户上下文
│   │   └── infrastructure/         # 缓存/日志/调度器
│   ├── plugin/                     # 插件目录
│   └── resource/                   # 数据种子/迁移
│
├── mono/                           # 前端 Monorepo (pnpm workspace)
│   ├── apps/
│   │   ├── admin/                  # 租户端管理后台 (@madong/admin, 端口5777)
│   │   │   └── src/
│   │   │       ├── api/            # API接口定义(按模块)
│   │   │       ├── views/          # 页面视图
│   │   │       ├── router/         # 路由(后端动态菜单)
│   │   │       ├── store/          # Pinia状态管理
│   │   │       ├── components/     # 业务组件(crud/dialog/form)
│   │   │       └── lang/           # 业务国际化
│   │   ├── platform/               # SaaS平台管理端 (@madong/platform, 端口5500)
│   │   │   └── src/                # 结构同admin
│   │   ├── install/                # 安装向导
│   │   └── backend-mock/           # Nitro Mock服务
│   │       └── api/                # (admin/ platform/ mock数据)
│   └── packages/                   # 共享包
│       ├── @core/                  # 核心UI(design-tokens/form-ui/layout-ui/shadcn-ui等)
│       ├── constants/              # 常量
│       ├── effects/                # 效果(access/common-ui)
│       ├── icons/ locales/ stores/ styles/ types/ utils/
│
└── web-nuxt-main/                 # C端用户前台 (Nuxt.js SSR)
    └── src/
        ├── api/                    # API请求
        ├── pages/                  # 页面
        ├── stores/                 # 状态(app/config/member)
        └── plugins/                # 插件(i18n/icon)
```

## 后端分层架构

```
请求 → Controller(按端分) → Service(按端分) → DAO(共享) → Model(共享)
              ↓                    ↓
         CurrentUser/         Service/core/
         CurrentMember        (插件/租户迁移等)
```

- **Controller**：按端隔离，每端独立目录（adminapi/api/platform）
- **Service**：按端隔离，共享 core 目录
- **DAO**：不按端分，跨端共享
- **Model**：不按端分，跨端共享，统一多态映射

## 多租户架构

通过 `.env` 中 `APP_TENANT_ENABLED=true` 启用，支持两种隔离模式：

| 模式 | 说明 | 适用场景 |
|------|------|---------|
| `field` | 字段隔离(共享表，tenant_id区分) | 默认，轻量租户 |
| `database` | 库隔离(独立数据库) | 敏感数据，大型租户 |

中间件链：
- **平台端** (`/platformapi`)：无租户中间件，可管理所有租户
- **租户端** (`/adminapi`)：`TenantMiddleware`(注入租户上下文) + `SubscriptionMiddleware`(验证订阅)
- **C端** (`/api`)：`TenantIdentifyMiddleware`(仅识别租户，不强制登录)

## 启动步骤

### 环境要求

- PHP >= 8.2 (含 redis/pdo/gd/zip 扩展)
- Node.js >= 20.19
- pnpm >= 10.0
- MySQL 8.0+
- Redis 6.0+
- Composer 2.x

### 后端启动

```bash
cd backend
cp .example.env .env
# 编辑 .env 配置数据库、Redis等
composer install
php windows.bat    # Windows
# 或 php start.php start  # Linux/Mac
```

后端默认监听 `http://0.0.0.0:8500`

### 前端启动

```bash
cd mono
pnpm install

# 启动租户端 (端口5777)
pnpm -F @madong/admin dev

# 启动平台端 (端口5500)
pnpm -F @madong/platform dev

# 启动安装向导
pnpm -F @madong/install dev
```

### C端前台启动

```bash
cd web-nuxt-main
pnpm install
pnpm dev
```

## API 文档

Swagger 已集成，启动后端后访问：

| 平台 | 地址 |
|------|------|
| 租户端 | `http://localhost:8500/adminapi/openapi` |
| C端 | `http://localhost:8500/api/openapi` |
| 平台端 | `http://localhost:8500/platformapi/openapi` |

## 关键配置说明

| 配置文件 | 说明 |
|---------|------|
| `backend/.env` | 数据库/Redis/功能开关 |
| `backend/config/tenant.php` | 多租户(隔离模式/订阅/缓存/安全) |
| `backend/config/middleware.php` | 中间件分组 |
| `backend/config/storage.php` | 文件存储(本地/OSS/COS/S3) |
| `mono/apps/admin/.env.development` | 租户端API地址/Mock开关 |
| `mono/apps/platform/.env.development` | 平台端API地址/Mock开关 |

### Mock 服务

前端开发可独立于后端，使用 Nitro Mock 服务：
- admin 端 `.env.development` 中 `VITE_NITRO_MOCK=true` 开启
- 对接真实后端时改为 `false`
