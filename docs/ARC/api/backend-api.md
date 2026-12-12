接下来进入 **后台 API 接口设计**。

我们前面已经完成：

```text id="tacy1g"
1. Redis Key 设计：数据放哪里
2. JSON Schema 设计：数据长什么样
3. 静态生成系统设计：页面怎么生成
4. MVC / 分层架构设计：代码怎么分层
```

现在要解决：

```text id="ic67az"
Nuxt + Vuetify 后台如何调用 Hyperf？
Hyperf 对外提供哪些 API？
每个 API 的请求参数是什么？
返回什么？
会触发哪些 Redis 写入和静态生成？
```

也就是：

# 赤羽博客框架：后台 API 接口设计

---

## 1. API 设计原则

```text id="7f2mvg"
1. 所有后台 API 统一以 /api 开头。
2. 游客前台原则上不走 API，直接访问静态 HTML。
3. 管理后台 Nuxt + Vuetify 通过 API 管理内容。
4. 所有写操作必须认证。
5. 管理类操作必须校验 admin 权限。
6. 返回统一 JSON 格式。
7. 发布文章会触发静态生成。
8. 隐藏、删除、编辑已发布文章会触发增量静态生成。
```

---

## 2. 统一响应格式

建议所有 API 返回：

```json id="78dvcq"
{
  "success": true,
  "code": "OK",
  "message": "success",
  "data": {}
}
```

错误返回：

```json id="e4c1la"
{
  "success": false,
  "code": "VALIDATION_ERROR",
  "message": "标题不能为空",
  "errors": {
    "title": ["标题不能为空"]
  }
}
```

常见错误码：

| code                | 含义         |
| ------------------- | ---------- |
| `OK`                | 成功         |
| `UNAUTHORIZED`      | 未登录        |
| `FORBIDDEN`         | 无权限        |
| `NOT_FOUND`         | 资源不存在      |
| `VALIDATION_ERROR`  | 参数校验失败     |
| `SLUG_CONFLICT`     | slug 冲突    |
| `VERSION_CONFLICT`  | 乐观锁版本冲突    |
| `GENERATION_FAILED` | 静态生成失败     |
| `REDIS_ERROR`       | Redis 操作失败 |
| `STORAGE_ERROR`     | 文件或对象存储失败  |

---

# 3. 认证 API

## 3.1 登录

```http id="hnx3vr"
POST /api/auth/login
```

请求：

```json id="c1w77c"
{
  "username": "admin",
  "password": "123456"
}
```

响应：

```json id="b2mjcl"
{
  "success": true,
  "code": "OK",
  "message": "登录成功",
  "data": {
    "token": "jwt_or_session_token",
    "user": {
      "id": "user_1",
      "username": "admin",
      "display_name": "管理员",
      "role": "admin"
    }
  }
}
```

触发：

```text id="7twxyn"
读取 user:username 映射
读取 user:data
校验 password_hash
更新 last_login_at
```

---

## 3.2 退出登录

```http id="0v9jnp"
POST /api/auth/logout
```

响应：

```json id="6bdiby"
{
  "success": true,
  "code": "OK",
  "message": "退出成功",
  "data": {}
}
```

---

## 3.3 获取当前用户

```http id="iw92hv"
GET /api/auth/me
```

响应：

```json id="8l1skp"
{
  "success": true,
  "code": "OK",
  "message": "success",
  "data": {
    "id": "user_1",
    "username": "admin",
    "display_name": "管理员",
    "role": "admin",
    "status": "active"
  }
}
```

---

# 4. 文章 API

## 4.1 获取文章列表，后台

```http id="z97bjr"
GET /api/posts
```

查询参数：

```text id="63q6cm"
page=1
page_size=20
status=published
keyword=redis
author_id=user_1
category_id=cat_backend
tag_id=tag_redis
```

响应：

```json id="a9qaed"
{
  "success": true,
  "code": "OK",
  "message": "success",
  "data": {
    "items": [
      {
        "id": "post_10001",
        "title": "我的第一篇文章",
        "slug": "my-first-post",
        "status": "published",
        "author_id": "user_1",
        "category_id": "cat_backend",
        "tag_ids": ["tag_redis"],
        "updated_at": 1710000300,
        "published_at": 1710000400
      }
    ],
    "pagination": {
      "page": 1,
      "page_size": 20,
      "total": 1
    }
  }
}
```

读取：

```text id="yajd1a"
idx:post:all
idx:post:status:{status}
post:data:{post_id}
```

---

## 4.2 获取文章详情，后台编辑用

```http id="1z0p0p"
GET /api/posts/{post_id}
```

响应：

```json id="95lcoq"
{
  "success": true,
  "code": "OK",
  "message": "success",
  "data": {
    "id": "post_10001",
    "title": "我的第一篇文章",
    "slug": "my-first-post",
    "markdown_content": "# 正文",
    "summary": "摘要",
    "status": "published",
    "category_id": "cat_backend",
    "tag_ids": ["tag_redis"],
    "image_ids": ["img_001"],
    "cover_image_id": "img_001",
    "version": 1
  }
}
```

---

## 4.3 创建文章草稿

```http id="s5o013"
POST /api/posts
```

请求：

```json id="0kfthw"
{
  "title": "新文章",
  "slug": "new-post",
  "markdown_content": "# 新文章",
  "summary": "",
  "category_id": "cat_backend",
  "tag_ids": ["tag_redis"],
  "image_storage_option": "default",
  "cover_image_id": null
}
```

响应：

```json id="6pj0um"
{
  "success": true,
  "code": "OK",
  "message": "草稿创建成功",
  "data": {
    "id": "post_10002",
    "status": "draft",
    "version": 1
  }
}
```

写入：

```text id="dnmwj2"
post:data:{post_id}
idx:post:all
idx:post:status:draft
idx:author:{author_id}:drafts
idx:author:{author_id}:posts
```

---

## 4.4 保存草稿 / 更新文章

```http id="2k0mzq"
PUT /api/posts/{post_id}
```

请求：

```json id="o8eoug"
{
  "title": "修改后的标题",
  "slug": "updated-post",
  "markdown_content": "# 修改后的正文",
  "summary": "摘要",
  "category_id": "cat_backend",
  "tag_ids": ["tag_php", "tag_redis"],
  "image_storage_option": "default",
  "cover_image_id": "img_001",
  "version": 1
}
```

响应：

```json id="kb5wrz"
{
  "success": true,
  "code": "OK",
  "message": "保存成功",
  "data": {
    "id": "post_10001",
    "status": "draft",
    "version": 2
  }
}
```

规则：

```text id="d0hhkb"
1. 检查 version。
2. 如果文章已 published，更新后需要触发增量静态生成。
3. 如果 slug 变化，需要更新 slug 映射。
4. 如果标签/分类变化，需要更新对应索引。
```

---

## 4.5 发布文章

```http id="vr53b9"
POST /api/posts/{post_id}/publish
```

请求：

```json id="bxvrlt"
{
  "version": 2
}
```

响应成功：

```json id="sm7kcr"
{
  "success": true,
  "code": "OK",
  "message": "发布成功",
  "data": {
    "id": "post_10001",
    "status": "published",
    "generation_task_id": "gen_10001",
    "public_url": "/articles/my-first-post.html"
  }
}
```

响应失败：

```json id="9o5ccl"
{
  "success": false,
  "code": "GENERATION_FAILED",
  "message": "文章页生成失败",
  "data": {
    "id": "post_10001",
    "status": "published_pending_generate",
    "generation_task_id": "gen_10001"
  }
}
```

触发：

```text id="8q8vrz"
1. 校验文章可发布。
2. status 改为 published_pending_generate。
3. 创建 GenerationTask。
4. 生成文章页、首页、标签页、分类页、归档页、sitemap、RSS。
5. 成功后 status 改为 published。
6. 写入 published 索引。
```

---

## 4.6 隐藏文章

```http id="8nkecd"
POST /api/posts/{post_id}/hide
```

请求：

```json id="9y6z2c"
{
  "version": 3
}
```

响应：

```json id="hfto4b"
{
  "success": true,
  "code": "OK",
  "message": "文章已隐藏",
  "data": {
    "id": "post_10001",
    "status": "hidden",
    "generation_task_id": "gen_10002"
  }
}
```

触发：

```text id="jue7se"
从 published 索引移除
更新标签/分类索引
删除或替换静态文章页
更新首页/标签/分类/归档/sitemap
刷新 CDN，可选
```

---

## 4.7 删除文章，软删除

```http id="fxv5b2"
DELETE /api/posts/{post_id}
```

请求：

```json id="damhhr"
{
  "version": 3
}
```

响应：

```json id="m7i6jf"
{
  "success": true,
  "code": "OK",
  "message": "文章已删除",
  "data": {
    "id": "post_10001",
    "status": "deleted",
    "generation_task_id": "gen_10003"
  }
}
```

规则：

```text id="rj07u3"
软删除，不删除 post:data:{post_id}
从游客可见索引中移除
静态页面删除或生成 410 页面
```

---

# 5. 标签 API

## 5.1 标签列表

```http id="kc3qh3"
GET /api/tags
```

响应：

```json id="pwf2gm"
{
  "success": true,
  "code": "OK",
  "message": "success",
  "data": {
    "items": [
      {
        "id": "tag_redis",
        "name": "Redis",
        "slug": "redis",
        "usage_count": 12,
        "status": "active"
      }
    ]
  }
}
```

---

## 5.2 创建标签

```http id="n1afh9"
POST /api/tags
```

请求：

```json id="yjw9jw"
{
  "name": "Redis",
  "slug": "redis",
  "description": "Redis 相关文章"
}
```

响应：

```json id="ufj11s"
{
  "success": true,
  "code": "OK",
  "message": "标签创建成功",
  "data": {
    "id": "tag_redis"
  }
}
```

---

## 5.3 修改标签

```http id="nd7u1m"
PUT /api/tags/{tag_id}
```

请求：

```json id="6mpmef"
{
  "name": "Redis",
  "slug": "redis",
  "description": "Redis 相关文章",
  "status": "active"
}
```

触发：

```text id="7m3ewv"
如果 slug 改变，需要重新生成标签页和相关文章页。
```

---

## 5.4 删除标签

```http id="auaqh0"
DELETE /api/tags/{tag_id}
```

规则：

```text id="hrudc5"
第一阶段：如果标签被文章引用，禁止删除。
```

错误响应：

```json id="ro33qz"
{
  "success": false,
  "code": "VALIDATION_ERROR",
  "message": "该标签仍被文章引用，不能删除",
  "data": {
    "related_post_count": 5
  }
}
```

---

# 6. 分类 API

## 6.1 分类列表

```http id="1r7lgu"
GET /api/categories
```

## 6.2 创建分类

```http id="xg6dbi"
POST /api/categories
```

请求：

```json id="9b22qu"
{
  "name": "后端开发",
  "slug": "backend",
  "description": "后端技术文章",
  "sort_order": 100
}
```

## 6.3 修改分类

```http id="32ky0l"
PUT /api/categories/{category_id}
```

## 6.4 删除分类

```http id="g0zkc4"
DELETE /api/categories/{category_id}
```

规则：

```text id="sgwfb3"
第一阶段：如果分类下仍有文章，禁止删除。
```

---

# 7. 图片 API

## 7.1 上传图片

```http id="to877p"
POST /api/images/upload
```

请求类型：

```text id="d34t6b"
multipart/form-data
```

字段：

```text id="i8f31q"
file
storage_option=default/local/external
post_id，可选
```

响应：

```json id="0ldqu7"
{
  "success": true,
  "code": "OK",
  "message": "上传成功",
  "data": {
    "image_id": "img_001",
    "public_url": "/images/2026/05/img_001.png",
    "storage_type": "local"
  }
}
```

触发：

```text id="rg3fmw"
校验图片类型
校验图片大小
根据配置决定本地或外部存储
写入 ImageResource JSON
更新 idx:image:all
```

---

## 7.2 图片列表

```http id="ienre3"
GET /api/images
```

查询参数：

```text id="1al1wz"
page
page_size
storage_type
status
post_id
```

---

## 7.3 删除图片

```http id="ufrmd6"
DELETE /api/images/{image_id}
```

规则：

```text id="j1pwk2"
如果图片仍被文章引用，第一阶段建议禁止删除。
```

---

# 8. 系统配置 API

## 8.1 获取系统配置

```http id="wy3yum"
GET /api/config/system
```

## 8.2 修改系统配置

```http id="z2fg7s"
PUT /api/config/system
```

请求：

```json id="n1x0v7"
{
  "site": {
    "title": "赤羽博客",
    "description": "高性能静态博客框架",
    "base_url": "https://example.com"
  },
  "image_storage": {
    "default": "local",
    "local_enabled": true,
    "external_enabled": false,
    "local_base_path": "/var/www/akabane/storage/images",
    "local_public_base_url": "/images",
    "max_image_size": 5242880,
    "allowed_mime_types": ["image/jpeg", "image/png", "image/webp"]
  },
  "static": {
    "output_dir": "/var/www/akabane/public",
    "index_page_size": 10
  }
}
```

规则：

```text id="ttifta"
只有 admin 可修改。
配置修改后，如果影响前台展示，建议提示管理员执行全站重建。
```

---

# 9. 静态生成 API

## 9.1 生成单篇文章

```http id="xm6plx"
POST /api/static/generate/post/{post_id}
```

响应：

```json id="ftbo03"
{
  "success": true,
  "code": "OK",
  "message": "文章静态页生成成功",
  "data": {
    "generation_task_id": "gen_10001",
    "generated_pages": [
      "/articles/my-first-post.html",
      "/index.html",
      "/tags/redis/index.html"
    ]
  }
}
```

---

## 9.2 增量生成

```http id="doywvd"
POST /api/static/generate/incremental
```

请求：

```json id="fvtnft"
{
  "post_id": "post_10001",
  "reason": "edit_post"
}
```

---

## 9.3 全站重建

```http id="i4h2yw"
POST /api/static/generate/all
```

响应：

```json id="p31yj2"
{
  "success": true,
  "code": "OK",
  "message": "全站重建完成",
  "data": {
    "generation_task_id": "gen_20001",
    "summary": {
      "total": 120,
      "success": 120,
      "failed": 0
    }
  }
}
```

---

## 9.4 获取生成任务详情

```http id="i5eb0l"
GET /api/static/tasks/{task_id}
```

响应：

```json id="zq7p5l"
{
  "success": true,
  "code": "OK",
  "message": "success",
  "data": {
    "id": "gen_10001",
    "type": "incremental_generate",
    "status": "success",
    "summary": {
      "total": 6,
      "success": 6,
      "failed": 0
    },
    "pages": []
  }
}
```

---

# 10. 维护 API

## 10.1 Redis 索引重建

```http id="bh5tk5"
POST /api/maintenance/rebuild-index
```

响应：

```json id="d1jpti"
{
  "success": true,
  "code": "OK",
  "message": "索引重建完成",
  "data": {
    "checked_posts": 120,
    "rebuilt_indexes": 12,
    "errors": []
  }
}
```

---

## 10.2 数据备份

```http id="qhvdmk"
POST /api/maintenance/backup
```

响应：

```json id="f0x1lk"
{
  "success": true,
  "code": "OK",
  "message": "备份完成",
  "data": {
    "backup_task_id": "backup_10001",
    "backup_file": "/backups/akabane_20260504.zip"
  }
}
```

---

## 10.3 数据恢复

```http id="6co8cf"
POST /api/maintenance/restore
```

请求：

```json id="69g2ru"
{
  "backup_file": "/backups/akabane_20260504.zip"
}
```

规则：

```text id="w4dv4i"
恢复后必须执行 Redis 索引重建。
恢复后必须执行全站静态重建。
```

---

# 11. API 权限表

| API 类型   | guest | author | admin |
| -------- | ----: | -----: | ----: |
| 登录       |     是 |      是 |     是 |
| 获取自己信息   |     否 |      是 |     是 |
| 查看后台文章列表 |     否 |   自己文章 |    全部 |
| 创建文章     |     否 |      是 |     是 |
| 编辑文章     |     否 |   自己文章 |    全部 |
| 发布文章     |     否 |   自己文章 |    全部 |
| 隐藏文章     |     否 |   自己文章 |    全部 |
| 删除文章     |     否 |   自己文章 |    全部 |
| 标签管理     |     否 |      否 |     是 |
| 分类管理     |     否 |      否 |     是 |
| 图片上传     |     否 |      是 |     是 |
| 系统配置     |     否 |      否 |     是 |
| 全站重建     |     否 |      否 |     是 |
| 索引重建     |     否 |      否 |     是 |
| 备份恢复     |     否 |      否 |     是 |

---

# 12. 第一阶段 API 最小集合

如果控制开发量，第一阶段最小 API 可以是：

```text id="3iiny5"
认证：
POST /api/auth/login
POST /api/auth/logout
GET  /api/auth/me

文章：
GET    /api/posts
POST   /api/posts
GET    /api/posts/{id}
PUT    /api/posts/{id}
POST   /api/posts/{id}/publish
POST   /api/posts/{id}/hide
DELETE /api/posts/{id}

标签：
GET    /api/tags
POST   /api/tags
PUT    /api/tags/{id}
DELETE /api/tags/{id}

分类：
GET    /api/categories
POST   /api/categories
PUT    /api/categories/{id}
DELETE /api/categories/{id}

图片：
POST /api/images/upload

配置：
GET /api/config/system
PUT /api/config/system

静态生成：
POST /api/static/generate/post/{id}
POST /api/static/generate/all
GET  /api/static/tasks/{id}

维护：
POST /api/maintenance/rebuild-index
POST /api/maintenance/backup
POST /api/maintenance/restore
```

---

# 13. 下一步做什么？

API 设计之后，下一阶段建议做：

```text id="zfzlev"
1. UML 类图
2. UML 时序图
3. 测试用例 / TDD 设计
```

我建议先做：

```text id="eqg33y"
UML 类图
```

因为我们已经有了：

```text id="6vv6n6"
Domain
Service
Repository
Generator
Storage
Validator
Controller
```

接下来要把这些类之间的关系画清楚。

一句话：**API 设计解决“前后端怎么说话”，UML 类图解决“后端内部角色怎么站队”。**
