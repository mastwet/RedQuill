# RedQuill (赤羽)

极致轻量、简洁、高性能的 PHP 博客系统。

## 项目架构

- **前台 (Frontend)**: [Nuxt 3](https://nuxt.com/) - 极致的 SEO 与加载速度。
- **后台 (Admin)**: [Nuxt 3](https://nuxt.com/) + [Vuetify 3](https://vuetifyjs.com/) - 优雅的管理体验。
- **后端 (Backend)**: [Hyperf](https://hyperf.wiki/) - 基于 Swoole/Swow 的超高性能 PHP 协程框架。
- **存储 (Storage)**: Redis + JSON - 摆脱传统关系型数据库负担，实现极致读写性能。

## 目录结构

```text
RedQuill/
├── frontend/      # 前台 Nuxt 项目
├── admin/         # 后台 Nuxt + Vuetify 项目
└── backend/       # 后端 Hyperf API 项目
```

## 快速开始 (手动初始化清单)

请在项目根目录下依次执行以下命令：

### 1. 初始化后端 (Hyperf)
```bash
composer create-project hyperf/hyperf-skeleton backend
```
*初始化过程中建议选择：JSON RPC 序列化 (Json)、Redis 支持。*

### 2. 初始化前台 (Nuxt)
```bash
npx nuxi@latest init frontend
```

### 3. 初始化后台 (Nuxt + Vuetify)
```bash
npx nuxi@latest init admin
```
初始化完成后，进入 `admin` 目录安装 Vuetify：
```bash
cd admin
npm install vuetify sass
```

## 开发愿景
打造世界第一快的 PHP 博客系统，让文字回归纯粹。
