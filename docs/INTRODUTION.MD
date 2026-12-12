# 赤羽博客框架完整介绍

## 一、项目定位

**赤羽博客框架** 是一个基于 **PHP Hyperf + Redis + JSON + 静态 HTML 生成** 的高性能轻量博客框架。

它不是传统意义上依赖 MySQL / PostgreSQL 的动态 CMS，也不是依赖 Node SSR 的前端博客系统，而是一套更偏“发布型内容引擎”的架构：

```text
后台负责管理内容
API 负责处理业务
Redis + JSON 负责保存内容数据
Hyperf 负责生成静态 HTML
Nginx / CDN 负责直接分发页面
```

一句话概括：

> 赤羽博客框架是一个以 Redis JSON 为内容核心、以 Hyperf 为生成引擎、以前台静态 HTML 为最终交付形态的高性能博客系统。

它的核心目标是：

```text
极快访问
极低服务器压力
优秀 SEO
部署简单
架构可控
不依赖关系数据库
不依赖 Node SSR
```

如果传统博客系统像“用户来了现炒一盘菜”，赤羽更像“发布时把菜做好、装盒、摆上货架”，游客访问时 Nginx/CDN 直接递过去，快得像页面自己长了翅膀。

---

# 二、整体架构

赤羽博客框架的最终选定架构如下：

```text
前台：Hyperf 生成静态 HTML
后台：Nuxt + Vuetify
API：Hyperf
存储：Redis + JSON
部署：Nginx / CDN
```

整体流程：

```text
管理员发布文章
  ↓
Hyperf 读取 Markdown / JSON
  ↓
生成 article.html
  ↓
更新首页 / 标签页 / 分类页 / 归档页
  ↓
Nginx / CDN 直接返回静态 HTML
```

也就是说，系统分为两条链路：

## 1. 写入链路：动态管理

```text
管理员 / 作者
  ↓
Nuxt + Vuetify 后台
  ↓
Hyperf API
  ↓
Redis + JSON
  ↓
静态 HTML 生成器
  ↓
静态文件目录
```

写入链路负责文章编辑、保存、发布、标签管理、图片处理、系统配置、备份恢复等操作。

---

## 2. 读取链路：静态访问

```text
游客
  ↓
CDN / Nginx
  ↓
静态 HTML 文件
  ↓
返回页面
```

读取链路不再经过 Hyperf 动态查询 Redis，也不需要实时渲染页面。

这正是赤羽博客框架性能强的关键：**读写分离，发布时生成，访问时直出。**

---

# 三、核心设计思想

赤羽博客框架采用的开发思想可以概括为：

```text
需求分析：结构化方法
系统建模：面向对象 + 面向数据结构
架构设计：MVC / 分层架构
开发过程：原型法 + 迭代开发
复杂业务：适度引入 DDD
质量保证：关键逻辑用 TDD
```

在需求分析阶段，系统使用了：

```text
DFD 数据流图
数据字典
E-R 图 / JSON 文档实体关系图
功能分解图
UML 活动图
Mini-Spec 处理说明
```

也就是说，赤羽不是先写代码再慢慢“长出来”的系统，而是先把业务流程、数据流、实体关系、存储结构和处理规则拆清楚，再进入实现阶段。

这让它更像一个小而锋利的工程作品，而不是一团会跑的 PHP 藤蔓。

---

# 四、为什么选择静态 HTML 生成？

赤羽博客框架最终选择“前台静态化”的原因很明确：

```text
1. 访问速度极快
2. 服务器压力最低
3. SEO 极好
4. 不需要 Node SSR
5. 不需要每次访问都查询 Redis
6. 更容易接入 CDN
7. 架构更稳定可控
```

传统动态博客访问文章时通常是：

```text
用户请求
  ↓
后端读取数据库
  ↓
后端渲染页面
  ↓
返回 HTML
```

赤羽的访问方式是：

```text
用户请求
  ↓
Nginx / CDN 找到现成 HTML
  ↓
直接返回
```

前者是“现场制作”，后者是“成品分发”。

对于博客这种以阅读为主、写入频率相对较低的系统来说，静态生成非常合适。文章发布不是每秒几千次，但文章访问可能很多次，所以把计算放到发布阶段，可以极大降低访问阶段的成本。

---

# 五、系统组成

## 1. 前台静态页面

前台不是 Nuxt SSR，也不是传统动态 PHP 页面，而是由 Hyperf 在发布阶段生成的静态 HTML。

主要静态页面包括：

```text
首页 index.html
文章详情页 article.html
标签页 tag/index.html
分类页 category/index.html
归档页 archive/index.html
站点地图 sitemap.xml
RSS feed，可选
404 页面
```

前台页面由 Nginx 或 CDN 直接返回。

---

## 2. 后台管理系统

后台使用：

```text
Nuxt + Vuetify
```

后台主要负责提供管理界面，包括：

```text
管理员登录
文章编辑
Markdown 写作
文章发布
草稿管理
标签管理
分类管理
图片存储选项
系统配置
静态生成触发
备份恢复
```

Nuxt 在这里不负责前台 SSR，只作为后台 SPA / 管理端框架使用。

这样可以避免 Node SSR 带来的运行复杂度，同时保留现代后台界面的开发体验。

---

## 3. Hyperf API 服务

Hyperf 是整个系统的业务核心。

它负责：

```text
用户认证
权限校验
文章管理
Markdown 解析
JSON 校验
安全过滤
Redis 读写
索引维护
图片处理
静态 HTML 生成
全站重建
增量生成
备份恢复
```

Hyperf 在赤羽中的定位不是简单 API 后端，而是：

> 内容管理 API + Redis JSON 数据访问层 + 静态站点生成器。

---

## 4. Redis + JSON 存储层

赤羽不使用关系数据库。

所有核心内容都以 JSON 文档形式保存在 Redis 中。

包括：

```text
用户 JSON
文章 JSON
标签 JSON
分类 JSON
图片资源元信息 JSON
系统配置 JSON
静态生成任务 JSON
备份记录 JSON
```

Redis 同时负责维护各种索引：

```text
已发布文章索引
作者文章索引
标签文章索引
分类文章索引
slug 映射
图片资源索引
生成任务索引
```

需要强调的是：

> Redis 不保存图片二进制文件，只保存图片资源元信息。

图片文件可以存储在本地文件系统，也可以上传到外部对象存储服务。

---

# 六、核心数据设计

## 1. 文章 JSON

文章是赤羽的核心数据对象。

一个文章 JSON 大致包含：

```json
{
  "schema_version": 1,
  "id": "post_10001",
  "title": "文章标题",
  "slug": "post-title",
  "summary": "文章摘要",
  "content_type": "markdown",
  "markdown_content": "# 正文",
  "rendered_html_cache": "",
  "author_id": "user_1",
  "category_id": "cat_tech",
  "tag_ids": ["tag_php", "tag_redis"],
  "image_ids": ["img_001", "img_002"],
  "cover_image_id": "img_001",
  "status": "published",
  "created_at": 1710000000,
  "updated_at": 1710000300,
  "published_at": 1710000400,
  "version": 1
}
```

文章状态包括：

```text
draft：草稿
published_pending_generate：已发布但等待生成
published：已发布并已生成静态页面
hidden：隐藏
deleted：删除
```

其中 `published_pending_generate` 是静态生成架构下非常重要的状态。

它用于避免出现：

```text
Redis 里显示文章已发布
但静态 HTML 还没有生成成功
```

这种“半发布”的尴尬状态。

---

## 2. 标签 JSON

标签用于组织文章。

```json
{
  "schema_version": 1,
  "id": "tag_redis",
  "name": "Redis",
  "slug": "redis",
  "description": "Redis 相关文章",
  "created_at": 1710000000,
  "updated_at": 1710000300
}
```

标签和文章之间不是通过关系表连接，而是通过：

```text
文章 JSON 中的 tag_ids
+
Redis 标签文章索引
```

实现关联。

---

## 3. 图片资源元信息 JSON

图片二进制不进入 Redis。

Redis 只保存图片资源元信息：

```json
{
  "schema_version": 1,
  "id": "img_001",
  "storage_type": "local",
  "local_path": "/storage/images/img_001.png",
  "public_url": "/images/img_001.png",
  "object_key": "",
  "mime_type": "image/png",
  "size": 102400,
  "hash": "abc123",
  "owner_post_id": "post_10001",
  "created_at": 1710000000
}
```

图片可以有两种存储方式：

```text
local：本地文件系统
external：外部对象存储服务
```

管理员可以配置默认图片存储方式，作者上传时也可以选择存储方式，但作者选择不能突破管理员禁用项。

---

## 4. 静态页面元信息

静态 HTML 不建议放 Redis，而是落盘到静态目录。

Redis 可以保存静态页面元信息或生成任务：

```json
{
  "schema_version": 1,
  "id": "page_001",
  "page_type": "article",
  "related_id": "post_10001",
  "path": "/articles/post-title.html",
  "generated_at": 1710000400,
  "status": "generated"
}
```

静态文件路径示例：

```text
/public/index.html
/public/articles/post-title.html
/public/tags/redis/index.html
/public/categories/backend/index.html
/public/archive/index.html
/public/sitemap.xml
/public/rss.xml
```

---

# 七、Redis Key 设计概览

赤羽中的 Redis Key 必须统一管理，不允许在业务代码中随意拼接。

建议由 `KeyBuilder` 统一生成。

常见 Key 包括：

```text
blog:user:{user_id}
blog:post:{post_id}
blog:tag:{tag_id}
blog:category:{category_id}
blog:image:{image_id}
blog:config:system
blog:stats:post:{post_id}
```

索引类 Key：

```text
blog:idx:posts:published
blog:idx:posts:draft:{author_id}
blog:idx:author:{author_id}:posts
blog:idx:tag:{tag_id}:posts
blog:idx:category:{category_id}:posts
blog:slug:post:{slug}
blog:idx:images:post:{post_id}
blog:idx:tags:all
blog:idx:categories:all
```

静态生成相关 Key：

```text
blog:gen:task:{task_id}
blog:gen:queue
blog:gen:last_report
blog:gen:page:{page_id}
blog:idx:gen:tasks
```

核心原则：

```text
文章 JSON 是核心数据源
Redis 索引可以重建
静态 HTML 可以重新生成
图片文件需要独立备份
```

这意味着系统的真正源头是 Redis 中的 JSON 文档，而静态页面是可再生结果。

---

# 八、核心业务流程

## 1. 文章发布流程

```text
管理员 / 作者提交发布请求
  ↓
Nuxt 后台调用 Hyperf API
  ↓
Hyperf 校验登录状态和发布权限
  ↓
校验标题、正文、slug、标签、分类
  ↓
解析 Markdown
  ↓
提取图片引用
  ↓
根据图片存储配置处理图片
  ↓
生成文章 JSON
  ↓
执行 JSON Schema 校验与安全过滤
  ↓
写入 Redis
  ↓
设置状态为 published_pending_generate
  ↓
触发静态 HTML 生成
  ↓
生成 article.html
  ↓
更新首页 / 标签页 / 分类页 / 归档页
  ↓
更新 sitemap.xml / RSS
  ↓
静态生成成功
  ↓
文章状态改为 published
  ↓
刷新 CDN，可选
  ↓
返回发布成功
```

这是赤羽最重要的主流程。

---

## 2. 游客访问文章流程

```text
游客访问文章 URL
  ↓
CDN 判断缓存是否命中
  ↓
命中：直接返回 HTML
  ↓
未命中：回源 Nginx
  ↓
Nginx 查找 article.html
  ↓
存在：返回静态 HTML
  ↓
不存在：返回 404 页面
```

这个流程中，游客访问不经过 Hyperf，不访问 Redis。

这是系统性能强的根本原因。

---

## 3. 全站重建流程

当模板发生变化、索引出现异常，或者管理员主动维护时，可以触发全站重建：

```text
管理员点击全站重建
  ↓
Hyperf 校验管理员权限
  ↓
读取所有 published 文章
  ↓
读取标签、分类、系统配置
  ↓
生成所有文章详情页
  ↓
生成首页分页
  ↓
生成标签页
  ↓
生成分类页
  ↓
生成归档页
  ↓
生成 sitemap.xml
  ↓
生成 RSS，可选
  ↓
生成 404 页面
  ↓
输出生成报告
  ↓
刷新 CDN，可选
```

全站重建是静态系统的“重铸世界”按钮。平时不用，但必须有。

---

## 4. 增量生成流程

文章发布、编辑、隐藏、删除时，不一定需要全站重建。

可以采用增量生成：

```text
文章发生变化
  ↓
生成当前文章页
  ↓
更新首页第一页
  ↓
更新相关标签页
  ↓
更新相关分类页
  ↓
更新归档页
  ↓
更新 sitemap.xml
  ↓
刷新相关 CDN URL
```

这样可以避免每次发布都生成全站页面，提高后台发布效率。

---

# 九、图片处理机制

赤羽支持 Markdown 图片提取与统一管理。

流程如下：

```text
作者编辑 Markdown
  ↓
系统解析 Markdown
  ↓
提取图片引用
  ↓
判断是否存在图片
  ↓
读取系统图片存储配置
  ↓
读取作者选择的图片存储方式
  ↓
决定最终存储方式
  ↓
本地保存或上传外部对象存储
  ↓
生成 image_id
  ↓
保存图片资源元信息 JSON
  ↓
文章 JSON 引用 image_id
```

图片存储规则：

```text
Markdown 中没有图片时，不触发图片处理
图片二进制不进入 Redis
Redis 只保存图片元信息
本地图片保存到文件系统
外部图片保存到对象存储
作者选择不能突破管理员配置
```

---

# 十、安全设计

赤羽因为不使用 SQL，所以天然规避传统 SQL 注入问题。

但这不代表系统天然安全。

它的安全重点转移到了：

```text
XSS 防护
CSRF 防护
权限校验
Markdown 安全过滤
HTML 标签过滤
Redis Key 污染防护
JSON 结构污染防护
后台接口鉴权
图片上传安全
静态文件路径安全
CDN 缓存一致性
```

特别是 Markdown 和静态 HTML 生成阶段，必须严格处理：

```text
<script> 标签
javascript: 链接
危险 HTML 属性
恶意 img 标签
非法文件路径
不安全外链
```

默认策略建议：

```text
默认禁用 raw HTML
默认过滤危险标签和属性
默认限制图片 MIME 类型
默认限制图片大小
默认所有后台 API 需要鉴权
默认所有 Redis Key 由 KeyBuilder 生成
```

---

# 十一、为什么不用关系数据库？

赤羽的设计目标不是做一个复杂多人社区，而是做一个轻量、高性能、架构可控的博客框架。

不使用关系数据库的好处：

```text
避免 SQL 注入类风险
部署更轻
数据结构更灵活
文章天然适合 JSON 文档
读写链路更短
和 Redis 索引配合紧密
更适合静态生成架构
```

但这也带来新的挑战：

```text
没有外键约束
没有复杂 SQL 查询
数据一致性需要应用层保证
索引维护需要自己处理
备份恢复要设计清楚
JSON Schema 必须严格
```

因此赤羽必须把以下部分作为一等公民：

```text
JSON Schema
Redis Key 规范
索引重建
数据备份
静态页面重建
权限校验
安全过滤
```

---

# 十二、分层架构设计

赤羽适合采用 MVC / 分层架构。

建议结构：

```text
Controller 层
  负责 HTTP 请求、参数接收、响应返回

Service 层
  负责业务逻辑、权限判断、发布流程、静态生成调度

Repository 层
  负责 Redis 数据访问、JSON 读写、索引维护

Domain 层
  负责文章、用户、标签、分类、图片资源等领域对象

Validator 层
  负责 JSON Schema 校验、字段校验、枚举校验

Generator 层
  负责 Markdown 渲染、模板渲染、静态 HTML 生成

Storage 层
  负责本地图片存储、外部对象存储

Infrastructure 层
  负责 Redis Client、KeyBuilder、日志、配置、CDN 刷新
```

可以进一步拆成：

```text
PostService
TagService
CategoryService
ImageService
AuthService
StaticGenerateService
BackupService

PostRepository
TagRepository
CategoryRepository
ImageRepository
ConfigRepository
IndexRepository
GenerationTaskRepository
```

最重要的原则：

```text
Controller 不直接操作 Redis
Service 不手写 Redis Key
Repository 统一管理 Redis 读写
KeyBuilder 统一生成 Key
Generator 统一负责静态页面生成
```

---

# 十三、核心模块

赤羽博客框架第一阶段可以拆成以下模块：

```text
1. 用户认证模块
2. 后台管理模块
3. 文章管理模块
4. 标签管理模块
5. 分类管理模块
6. Markdown 处理模块
7. 图片资源模块
8. Redis JSON 存储模块
9. Redis 索引维护模块
10. 静态 HTML 生成模块
11. 静态文件发布模块
12. CDN 刷新模块，可选
13. 数据备份恢复模块
14. 安全过滤模块
15. 系统配置模块
```

其中最关键的是：

```text
文章管理模块
Redis JSON 存储模块
静态 HTML 生成模块
图片资源模块
索引维护模块
```

这五个模块是赤羽的骨架和脊椎。

---

# 十四、相比传统博客系统的优势

## 1. 性能极强

游客访问前台时不经过动态后端。

```text
CDN / Nginx → 静态 HTML
```

这比每次访问都查数据库、渲染模板要快得多。

---

## 2. SEO 友好

前台输出的是完整静态 HTML。

搜索引擎无需等待客户端渲染，也不依赖 SSR 服务。

---

## 3. 部署轻量

不需要 MySQL，不需要 PostgreSQL，不需要 Node SSR。

核心部署组件：

```text
Hyperf
Redis
Nginx
CDN，可选
```

后台 Nuxt 可以构建成静态后台资源，也可以作为独立管理前端部署。

---

## 4. 架构可控

系统没有复杂的 SSR 链路，没有关系数据库迁移负担，也没有重型 CMS 的历史包袱。

文章数据是 JSON，结构清晰，可导入、可导出、可备份。

---

## 5. 安全边界清楚

由于不使用 SQL，传统 SQL 注入攻击面消失。

系统安全重点更明确：

```text
后台权限
Markdown 过滤
JSON 校验
Redis 访问控制
静态文件路径安全
图片上传安全
```

---

# 十五、需要注意的风险

赤羽虽然快，但不能忽略这些问题。

## 1. 静态生成一致性

文章发布后，必须确保：

```text
Redis JSON 已保存
静态 HTML 已生成
相关列表页已更新
CDN 缓存已刷新或过期
```

否则可能出现 Redis 和前台页面不一致。

---

## 2. 删除文章后的幽灵页面

如果文章删除或隐藏，但旧的 HTML 还在 Nginx/CDN 上，就会出现“幽灵页面”。

所以删除/隐藏文章时必须：

```text
移除或替换文章静态页
更新首页 / 标签页 / 分类页 / 归档页
更新 sitemap
刷新 CDN
```

---

## 3. Redis 持久化与备份

Redis 是主存储，所以必须认真配置：

```text
AOF
RDB
定期备份
恢复流程
索引重建
JSON 导出
```

不能把 Redis 当“临时缓存”用。

在赤羽里，Redis 是档案馆，不是便签板。

---

## 4. 搜索能力

静态站点下的搜索需要单独设计。

可选方案：

```text
生成本地 search-index.json
使用前端静态搜索
接入 Meilisearch / Typesense
使用 RedisSearch
暂不支持全文搜索
```

第一阶段建议先做简单标题、标签、摘要搜索，或者生成轻量搜索索引文件。

---

## 5. 阅读量统计

如果游客访问不经过 Hyperf，那么实时阅读量不能靠文章详情接口自然增加。

可选方案：

```text
不做实时阅读量
前台异步调用轻量统计 API
通过 Nginx / CDN 日志离线统计
```

第一阶段建议不要让统计破坏静态访问主链路。

---

# 十六、适用场景

赤羽博客框架适合：

```text
个人技术博客
开发者博客
轻量文档站
小型内容发布系统
高性能静态博客
不想维护数据库的博客系统
希望后台动态管理、前台静态输出的站点
```

不太适合第一阶段就做：

```text
大型多人社区
复杂评论系统
实时互动平台
复杂权限工作流系统
强搜索平台
大型内容审核平台
```

当然，后续可以扩展，但第一阶段应保持克制。

---

# 十七、项目一句话介绍

可以这样介绍：

> **赤羽博客框架是一个基于 Hyperf、Redis 和 JSON 的高性能静态生成型博客框架，采用 Nuxt + Vuetify 构建后台管理界面，通过 Hyperf API 管理内容，并在发布阶段生成静态 HTML，由 Nginx/CDN 直接分发，实现极快访问、低服务器压力和优秀 SEO。**

更短一点：

> **赤羽博客框架：一个 Redis JSON 驱动、Hyperf 生成静态 HTML 的高性能轻量博客引擎。**

更有宣传感一点：

> **赤羽不是传统 CMS，而是一支把 Markdown 写进 Redis、再把页面铸成静态 HTML 的轻量羽笔。后台动态，前台静态，发布即生成，访问即飞行。**

---

# 十八、推荐英文副标题

如果项目名叫 **赤羽 / RedQuill**，可以用：

```text
RedQuill Blog Framework
A Redis JSON static blog engine powered by Hyperf.
```

或者：

```text
Akabane Blog Framework
A lightweight Hyperf-powered static blog framework with Redis JSON storage.
```

中文副标题：

```text
赤羽博客框架
基于 Hyperf + Redis JSON 的高性能静态博客引擎
```

宣传语：

```text
后台动态管理，前台静态飞行。
```

或者：

```text
写入 Redis，生成 HTML，交给 CDN 飞。
```

---

# 十九、最终总结

赤羽博客框架的最终架构可以总结为：

```text
Nuxt + Vuetify 负责后台
Hyperf 负责 API 与静态生成
Redis + JSON 负责内容存储
Nginx / CDN 负责前台分发
Markdown 负责写作格式
静态 HTML 负责最终访问性能
```

它最大的特点是：

```text
不是访问时渲染，而是发布时生成。
不是数据库驱动页面，而是 JSON 驱动生成。
不是 Node SSR 前台，而是 Hyperf 静态输出。
不是重型 CMS，而是轻量内容引擎。
```

最终一句话：

> **赤羽博客框架是一套“后台动态、前台静态、Redis 存储、Hyperf 生成”的高性能博客系统。它把博客访问链路压缩到极致，让服务器从反复渲染页面的苦力，变成只在发布时挥笔一次的静态页面铸造师。**
