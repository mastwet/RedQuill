# 赤羽博客框架：JSON Schema 详细设计 V1

## 0. 设计目标

你这个系统的存储核心是：

```text id="i97v2w"
Redis Key + JSON Document
```

所以 JSON Schema 的作用相当于传统数据库里的：

```text id="xzyfw8"
表结构
字段类型
约束规则
枚举值
版本迁移依据
```

由于不使用关系数据库，所有数据一致性都要靠：

```text id="xsf4vd"
1. JSON Schema 校验
2. Service 层业务规则
3. Repository 层索引维护
4. 静态生成流程校验
```

一句话：

> Redis 是仓库，JSON 是档案，Schema 是档案格式法典。

---

# 1. 通用 JSON 规范

所有核心 JSON 文档都必须包含：

```json id="vo9nbb"
{
  "schema_version": 1,
  "id": "string",
  "created_at": 1710000000,
  "updated_at": 1710000000
}
```

## 1.1 通用字段说明

| 字段               | 类型     | 必填 | 说明               |
| ---------------- | ------ | -- | ---------------- |
| `schema_version` | int    | 是  | JSON 结构版本，用于未来迁移 |
| `id`             | string | 是  | 实体唯一 ID          |
| `created_at`     | int    | 是  | 创建时间，Unix 时间戳    |
| `updated_at`     | int    | 是  | 更新时间，Unix 时间戳    |

---

## 1.2 通用规则

```text id="v2my8q"
BR-JSON-001 所有 JSON 必须包含 schema_version。
BR-JSON-002 所有核心实体必须包含 id。
BR-JSON-003 时间统一使用 Unix timestamp。
BR-JSON-004 不允许前端直接决定 author_id、created_at、updated_at 等关键字段。
BR-JSON-005 所有枚举字段必须使用系统预定义值。
BR-JSON-006 所有 slug 字段必须经过 slugify 和唯一性校验。
BR-JSON-007 所有 JSON 写入 Redis 前必须通过 Schema 校验。
```

---

# 2. User JSON 设计

## 2.1 Redis Key

```text id="qerf83"
akabane:{env}:user:data:{user_id}
```

## 2.2 示例

```json id="kr4nks"
{
  "schema_version": 1,
  "id": "user_1",
  "username": "admin",
  "display_name": "管理员",
  "email": "admin@example.com",
  "password_hash": "$argon2id$v=19$m=65536,t=4,p=1$...",
  "role": "admin",
  "status": "active",
  "avatar_image_id": null,
  "bio": "",
  "created_at": 1710000000,
  "updated_at": 1710000300,
  "last_login_at": 1710000400
}
```

## 2.3 字段说明

| 字段                | 类型          | 必填 | 默认值      | 说明        |
| ----------------- | ----------- | -: | -------- | --------- |
| `schema_version`  | int         |  是 | 1        | Schema 版本 |
| `id`              | string      |  是 | 无        | 用户 ID     |
| `username`        | string      |  是 | 无        | 用户名，唯一    |
| `display_name`    | string      |  是 | username | 显示名       |
| `email`           | string      |  是 | 无        | 邮箱，唯一     |
| `password_hash`   | string      |  是 | 无        | 密码哈希      |
| `role`            | string      |  是 | `author` | 用户角色      |
| `status`          | string      |  是 | `active` | 用户状态      |
| `avatar_image_id` | string/null |  否 | null     | 头像图片 ID   |
| `bio`             | string      |  否 | 空字符串     | 简介        |
| `created_at`      | int         |  是 | 服务端生成    | 创建时间      |
| `updated_at`      | int         |  是 | 服务端生成    | 更新时间      |
| `last_login_at`   | int/null    |  否 | null     | 最近登录时间    |

## 2.4 枚举值

```text id="upbj0c"
role:
- admin
- author

status:
- active
- disabled
```

## 2.5 校验规则

```text id="3q22ly"
1. username 必须唯一。
2. email 必须唯一。
3. password_hash 不能为空。
4. role 只能是 admin 或 author。
5. status 只能是 active 或 disabled。
6. disabled 用户不能登录。
7. email 映射 Key 使用 email_hash，不建议明文邮箱直接进入 Redis Key。
```

---

# 3. Post JSON 设计

这是系统最核心的 JSON。

## 3.1 Redis Key

```text id="rkmshl"
akabane:{env}:post:data:{post_id}
```

## 3.2 示例

```json id="56ehrf"
{
  "schema_version": 1,
  "id": "post_10001",
  "title": "我的第一篇文章",
  "slug": "my-first-post",
  "summary": "这是一篇关于 Redis JSON 静态博客的文章。",
  "content_type": "markdown",
  "markdown_content": "# 我的第一篇文章\n\n正文内容...",
  "rendered_html_cache": "",
  "author_id": "user_1",
  "category_id": "cat_backend",
  "tag_ids": ["tag_php", "tag_redis"],
  "image_ids": ["img_001", "img_002"],
  "cover_image_id": "img_001",
  "status": "published",
  "visibility": "public",
  "seo": {
    "title": "我的第一篇文章",
    "description": "Redis JSON 静态博客文章",
    "keywords": ["Redis", "JSON", "Hyperf"]
  },
  "static": {
    "output_path": "/articles/my-first-post.html",
    "public_url": "/articles/my-first-post.html",
    "last_generated_at": 1710000500,
    "generation_status": "success"
  },
  "created_at": 1710000000,
  "updated_at": 1710000300,
  "published_at": 1710000400,
  "version": 1
}
```

---

## 3.3 字段说明

| 字段                    | 类型          | 必填 | 默认值        | 说明            |
| --------------------- | ----------- | -: | ---------- | ------------- |
| `schema_version`      | int         |  是 | 1          | Schema 版本     |
| `id`                  | string      |  是 | 无          | 文章 ID         |
| `title`               | string      |  是 | 无          | 文章标题          |
| `slug`                | string      |  是 | 自动生成       | URL 标识        |
| `summary`             | string      |  否 | 自动截取       | 摘要            |
| `content_type`        | string      |  是 | `markdown` | 内容格式          |
| `markdown_content`    | string      |  是 | 空字符串       | Markdown 正文   |
| `rendered_html_cache` | string      |  否 | 空字符串       | 渲染 HTML 缓存，可选 |
| `author_id`           | string      |  是 | 当前用户       | 作者 ID         |
| `category_id`         | string/null |  否 | null       | 分类 ID         |
| `tag_ids`             | array       |  否 | []         | 标签 ID 列表      |
| `image_ids`           | array       |  否 | []         | 图片 ID 列表      |
| `cover_image_id`      | string/null |  否 | null       | 封面图 ID        |
| `status`              | string      |  是 | `draft`    | 文章状态          |
| `visibility`          | string      |  是 | `public`   | 可见性           |
| `seo`                 | object      |  否 | 空对象        | SEO 信息        |
| `static`              | object      |  否 | 空对象        | 静态生成信息        |
| `created_at`          | int         |  是 | 服务端生成      | 创建时间          |
| `updated_at`          | int         |  是 | 服务端生成      | 更新时间          |
| `published_at`        | int/null    |  否 | null       | 发布时间          |
| `version`             | int         |  是 | 1          | 乐观锁版本         |

---

## 3.4 状态枚举

```text id="d61sai"
status:
- draft
- published_pending_generate
- published
- hidden
- deleted
```

说明：

| 状态                           | 含义     | 是否生成静态页 | 是否进入 published 索引 |
| ---------------------------- | ------ | ------: | ----------------: |
| `draft`                      | 草稿     |       否 |                 否 |
| `published_pending_generate` | 等待静态生成 |       否 |                 否 |
| `published`                  | 已发布    |       是 |                 是 |
| `hidden`                     | 隐藏     |       否 |                 否 |
| `deleted`                    | 软删除    |       否 |                 否 |

---

## 3.5 visibility 枚举

```text id="ihn67k"
visibility:
- public
- private
```

第一阶段建议：

```text id="mv3js6"
只使用 public。
private 可以预留。
```

---

## 3.6 SEO 对象

```json id="85cpik"
{
  "title": "SEO 标题",
  "description": "SEO 描述",
  "keywords": ["Redis", "Hyperf", "Blog"]
}
```

字段说明：

| 字段            | 类型            | 必填 | 说明                  |
| ------------- | ------------- | -: | ------------------- |
| `title`       | string        |  否 | SEO 标题，默认使用文章标题     |
| `description` | string        |  否 | SEO 描述，默认使用 summary |
| `keywords`    | array<string> |  否 | SEO 关键词             |

---

## 3.7 static 对象

```json id="0g2unr"
{
  "output_path": "/articles/my-first-post.html",
  "public_url": "/articles/my-first-post.html",
  "last_generated_at": 1710000500,
  "generation_status": "success"
}
```

字段说明：

| 字段                  | 类型       | 必填 | 说明       |
| ------------------- | -------- | -: | -------- |
| `output_path`       | string   |  否 | 静态文件输出路径 |
| `public_url`        | string   |  否 | 前台访问 URL |
| `last_generated_at` | int/null |  否 | 最近生成时间   |
| `generation_status` | string   |  否 | 静态生成状态   |

枚举：

```text id="2cc1rk"
generation_status:
- none
- pending
- running
- success
- failed
```

---

## 3.8 Post 校验规则

```text id="4s8n8x"
1. id 必须唯一。
2. slug 必须唯一。
3. title 在发布时不能为空。
4. markdown_content 在发布时不能为空。
5. draft 可以允许正文为空。
6. author_id 必须指向有效用户。
7. category_id 如果存在，必须指向有效分类。
8. tag_ids 中每个 tag_id 必须指向有效标签。
9. image_ids 中每个 image_id 必须指向有效图片元信息。
10. status 只能使用系统枚举。
11. version 每次保存必须递增。
12. published 文章必须存在 published_at。
13. published 文章必须已经成功生成静态页面。
14. deleted 状态文章不得进入游客可见索引。
```

---

# 4. Category JSON 设计

## 4.1 Redis Key

```text id="wvgd84"
akabane:{env}:category:data:{category_id}
```

## 4.2 示例

```json id="jfkz50"
{
  "schema_version": 1,
  "id": "cat_backend",
  "name": "后端开发",
  "slug": "backend",
  "description": "后端技术相关文章",
  "sort_order": 100,
  "status": "active",
  "created_at": 1710000000,
  "updated_at": 1710000300
}
```

## 4.3 字段说明

| 字段               | 类型     | 必填 | 默认值      | 说明        |
| ---------------- | ------ | -: | -------- | --------- |
| `schema_version` | int    |  是 | 1        | Schema 版本 |
| `id`             | string |  是 | 无        | 分类 ID     |
| `name`           | string |  是 | 无        | 分类名称      |
| `slug`           | string |  是 | 自动生成     | 分类 URL 标识 |
| `description`    | string |  否 | 空字符串     | 分类描述      |
| `sort_order`     | int    |  否 | 100      | 排序值       |
| `status`         | string |  是 | `active` | 分类状态      |
| `created_at`     | int    |  是 | 服务端生成    | 创建时间      |
| `updated_at`     | int    |  是 | 服务端生成    | 更新时间      |

## 4.4 枚举值

```text id="q0kgop"
status:
- active
- disabled
```

## 4.5 校验规则

```text id="c5zlyj"
1. name 不能为空。
2. slug 必须唯一。
3. disabled 分类不应出现在前台导航中。
4. 被文章引用的分类第一阶段建议禁止删除。
5. 修改 slug 后必须重新生成分类页。
```

---

# 5. Tag JSON 设计

## 5.1 Redis Key

```text id="gbr0r8"
akabane:{env}:tag:data:{tag_id}
```

## 5.2 示例

```json id="s1go4j"
{
  "schema_version": 1,
  "id": "tag_redis",
  "name": "Redis",
  "slug": "redis",
  "description": "Redis 相关文章",
  "status": "active",
  "usage_count": 12,
  "created_at": 1710000000,
  "updated_at": 1710000300
}
```

## 5.3 字段说明

| 字段               | 类型     | 必填 | 默认值      | 说明         |
| ---------------- | ------ | -: | -------- | ---------- |
| `schema_version` | int    |  是 | 1        | Schema 版本  |
| `id`             | string |  是 | 无        | 标签 ID      |
| `name`           | string |  是 | 无        | 标签名称       |
| `slug`           | string |  是 | 自动生成     | 标签 URL 标识  |
| `description`    | string |  否 | 空字符串     | 标签描述       |
| `status`         | string |  是 | `active` | 标签状态       |
| `usage_count`    | int    |  否 | 0        | 使用次数，可异步统计 |
| `created_at`     | int    |  是 | 服务端生成    | 创建时间       |
| `updated_at`     | int    |  是 | 服务端生成    | 更新时间       |

## 5.4 校验规则

```text id="gthasl"
1. name 不能为空。
2. slug 必须唯一。
3. status 只能是 active 或 disabled。
4. 被文章引用的标签第一阶段禁止删除。
5. 修改标签 slug 后必须重新生成标签页。
```

---

# 6. ImageResource JSON 设计

## 6.1 Redis Key

```text id="ytdfh1"
akabane:{env}:image:data:{image_id}
```

## 6.2 示例

```json id="ufxps5"
{
  "schema_version": 1,
  "id": "img_001",
  "storage_type": "local",
  "owner_post_id": "post_10001",
  "original_source": "markdown_upload",
  "original_name": "cover.png",
  "mime_type": "image/png",
  "size": 245760,
  "width": 1200,
  "height": 800,
  "hash": "sha256:abc123...",
  "local_path": "/storage/images/2026/05/img_001.png",
  "object_key": null,
  "public_url": "/images/2026/05/img_001.png",
  "status": "active",
  "created_at": 1710000000,
  "updated_at": 1710000300
}
```

---

## 6.3 字段说明

| 字段                | 类型          | 必填 | 默认值      | 说明         |
| ----------------- | ----------- | -: | -------- | ---------- |
| `schema_version`  | int         |  是 | 1        | Schema 版本  |
| `id`              | string      |  是 | 无        | 图片 ID      |
| `storage_type`    | string      |  是 | 无        | 存储方式       |
| `owner_post_id`   | string/null |  否 | null     | 所属文章 ID    |
| `original_source` | string      |  否 | `upload` | 图片来源       |
| `original_name`   | string      |  否 | 空字符串     | 原始文件名      |
| `mime_type`       | string      |  是 | 无        | MIME 类型    |
| `size`            | int         |  是 | 无        | 文件大小       |
| `width`           | int/null    |  否 | null     | 图片宽度       |
| `height`          | int/null    |  否 | null     | 图片高度       |
| `hash`            | string/null |  否 | null     | 文件 hash    |
| `local_path`      | string/null |  否 | null     | 本地路径       |
| `object_key`      | string/null |  否 | null     | 外部对象存储 key |
| `public_url`      | string      |  是 | 无        | 公开访问 URL   |
| `status`          | string      |  是 | `active` | 图片状态       |
| `created_at`      | int         |  是 | 服务端生成    | 创建时间       |
| `updated_at`      | int         |  是 | 服务端生成    | 更新时间       |

---

## 6.4 枚举值

```text id="3abkgo"
storage_type:
- local
- external

status:
- active
- orphan
- deleted

original_source:
- upload
- markdown_upload
- remote_import
```

---

## 6.5 校验规则

```text id="fgqrm7"
1. storage_type 必须是 local 或 external。
2. storage_type = local 时，local_path 必须存在。
3. storage_type = external 时，object_key 必须存在。
4. public_url 必须存在。
5. mime_type 必须在允许列表中。
6. size 不得超过系统配置的 max_image_size。
7. 图片二进制不得写入 Redis。
8. owner_post_id 可以为空，用于未绑定图片或孤儿图片。
```

---

# 7. SystemConfig JSON 设计

## 7.1 Redis Key

```text id="d8j1ul"
akabane:{env}:config:system
```

## 7.2 示例

```json id="hrwtcf"
{
  "schema_version": 1,
  "site": {
    "title": "赤羽博客",
    "description": "一个基于 Hyperf + Redis + JSON 的高性能静态博客框架",
    "base_url": "https://example.com",
    "language": "zh-CN",
    "timezone": "Asia/Shanghai"
  },
  "features": {
    "comment_enabled": false,
    "tag_enabled": true,
    "category_enabled": true,
    "rss_enabled": true,
    "sitemap_enabled": true,
    "view_counter_enabled": false
  },
  "image_storage": {
    "default": "local",
    "local_enabled": true,
    "external_enabled": false,
    "local_base_path": "/var/www/akabane/storage/images",
    "local_public_base_url": "/images",
    "external_provider": null,
    "external_bucket": null,
    "external_base_url": null,
    "max_image_size": 5242880,
    "allowed_mime_types": ["image/jpeg", "image/png", "image/webp", "image/gif"]
  },
  "security": {
    "allow_raw_html": false,
    "csrf_enabled": true,
    "login_rate_limit_enabled": true,
    "max_login_attempts": 5
  },
  "static": {
    "output_dir": "/var/www/akabane/public",
    "article_path_pattern": "/articles/{slug}.html",
    "tag_path_pattern": "/tags/{slug}/index.html",
    "category_path_pattern": "/categories/{slug}/index.html",
    "archive_path_pattern": "/archive/{year}/index.html",
    "index_page_size": 10,
    "atomic_write_enabled": true
  },
  "cdn": {
    "enabled": false,
    "provider": null,
    "purge_on_publish": false
  },
  "updated_at": 1710000300
}
```

---

## 7.3 site 配置

| 字段            | 类型     | 必填 | 说明      |
| ------------- | ------ | -: | ------- |
| `title`       | string |  是 | 站点标题    |
| `description` | string |  否 | 站点描述    |
| `base_url`    | string |  是 | 站点根 URL |
| `language`    | string |  否 | 语言      |
| `timezone`    | string |  否 | 时区      |

---

## 7.4 features 配置

| 字段                     | 类型   | 默认值   | 说明            |
| ---------------------- | ---- | ----- | ------------- |
| `comment_enabled`      | bool | false | 第一阶段固定 false  |
| `tag_enabled`          | bool | true  | 是否启用标签        |
| `category_enabled`     | bool | true  | 是否启用分类        |
| `rss_enabled`          | bool | true  | 是否生成 RSS      |
| `sitemap_enabled`      | bool | true  | 是否生成 sitemap  |
| `view_counter_enabled` | bool | false | 是否启用阅读量统计 API |

---

## 7.5 image_storage 配置

| 字段                      | 类型          |   必填 | 说明          |
| ----------------------- | ----------- | ---: | ----------- |
| `default`               | string      |    是 | 默认存储方式      |
| `local_enabled`         | bool        |    是 | 是否启用本地存储    |
| `external_enabled`      | bool        |    是 | 是否启用外部对象存储  |
| `local_base_path`       | string/null | 条件必填 | 本地保存路径      |
| `local_public_base_url` | string/null | 条件必填 | 本地公开 URL 前缀 |
| `external_provider`     | string/null |    否 | 外部存储服务商     |
| `external_bucket`       | string/null | 条件必填 | bucket 名    |
| `external_base_url`     | string/null | 条件必填 | 外部访问 URL    |
| `max_image_size`        | int         |    是 | 最大图片大小      |
| `allowed_mime_types`    | array       |    是 | 允许的图片类型     |

枚举：

```text id="lgjipu"
default:
- local
- external
```

校验规则：

```text id="gjwd7z"
1. default 必须指向已启用的存储方式。
2. local_enabled = true 时，local_base_path 必须存在且可写。
3. external_enabled = true 时，external_provider、external_bucket、external_base_url 必须完整。
4. 至少启用一种图片存储方式。
```

---

## 7.6 static 配置

| 字段                      | 类型     | 必填 | 说明       |
| ----------------------- | ------ | -: | -------- |
| `output_dir`            | string |  是 | 静态输出目录   |
| `article_path_pattern`  | string |  是 | 文章页路径规则  |
| `tag_path_pattern`      | string |  是 | 标签页路径规则  |
| `category_path_pattern` | string |  是 | 分类页路径规则  |
| `archive_path_pattern`  | string |  是 | 归档页路径规则  |
| `index_page_size`       | int    |  是 | 首页每页文章数  |
| `atomic_write_enabled`  | bool   |  是 | 是否启用原子写入 |

校验规则：

```text id="qsfyrs"
1. output_dir 必须存在或可创建。
2. output_dir 必须可写。
3. 路径 pattern 不允许包含未经处理的用户输入。
4. slug 必须先经过安全处理再进入路径。
```

---

# 8. GenerationTask JSON 设计

用于记录静态生成任务。

## 8.1 Redis Key

```text id="vo1e5r"
akabane:{env}:gen:task:{task_id}
```

## 8.2 示例

```json id="s8ikds"
{
  "schema_version": 1,
  "id": "gen_10001",
  "type": "incremental_generate",
  "status": "success",
  "trigger": "publish_post",
  "triggered_by": "user_1",
  "target": {
    "post_id": "post_10001",
    "tag_ids": ["tag_php", "tag_redis"],
    "category_id": "cat_backend"
  },
  "pages": [
    {
      "type": "post",
      "path": "/articles/my-first-post.html",
      "status": "success",
      "message": ""
    },
    {
      "type": "index",
      "path": "/index.html",
      "status": "success",
      "message": ""
    }
  ],
  "summary": {
    "total": 6,
    "success": 6,
    "failed": 0,
    "skipped": 0
  },
  "started_at": 1710000400,
  "finished_at": 1710000450,
  "created_at": 1710000390,
  "updated_at": 1710000450
}
```

---

## 8.3 字段说明

| 字段               | 类型          | 必填 | 说明        |
| ---------------- | ----------- | -: | --------- |
| `schema_version` | int         |  是 | Schema 版本 |
| `id`             | string      |  是 | 任务 ID     |
| `type`           | string      |  是 | 任务类型      |
| `status`         | string      |  是 | 任务状态      |
| `trigger`        | string      |  是 | 触发来源      |
| `triggered_by`   | string/null |  否 | 触发用户      |
| `target`         | object      |  否 | 目标资源      |
| `pages`          | array       |  否 | 生成页面列表    |
| `summary`        | object      |  否 | 生成统计      |
| `started_at`     | int/null    |  否 | 开始时间      |
| `finished_at`    | int/null    |  否 | 结束时间      |
| `created_at`     | int         |  是 | 创建时间      |
| `updated_at`     | int         |  是 | 更新时间      |

---

## 8.4 type 枚举

```text id="5nucf0"
type:
- generate_post
- generate_index
- generate_tag
- generate_category
- generate_archive
- generate_sitemap
- generate_rss
- generate_all
- incremental_generate
```

## 8.5 status 枚举

```text id="3u8y9t"
status:
- pending
- running
- success
- partial_failed
- failed
```

## 8.6 trigger 枚举

```text id="sacy1p"
trigger:
- publish_post
- edit_post
- hide_post
- delete_post
- rebuild_all
- restore_data
- manual
```

---

# 9. StaticPageMeta JSON 设计，可选

第一阶段可不强制实现，但建议保留设计。

## 9.1 Redis Key

```text id="34fxjb"
akabane:{env}:static:page:{page_id}
```

## 9.2 示例

```json id="y9cagi"
{
  "schema_version": 1,
  "id": "page_post_10001",
  "type": "post",
  "resource_id": "post_10001",
  "path": "/articles/my-first-post.html",
  "public_url": "/articles/my-first-post.html",
  "content_hash": "sha256:abc123...",
  "generated_by_task_id": "gen_10001",
  "generated_at": 1710000450,
  "status": "active",
  "created_at": 1710000400,
  "updated_at": 1710000450
}
```

## 9.3 type 枚举

```text id="i5j8xq"
type:
- index
- post
- tag
- category
- archive
- sitemap
- rss
- not_found
- gone
```

## 9.4 status 枚举

```text id="cq9h8q"
status:
- active
- stale
- deleted
- failed
```

用途：

```text id="8vrjy0"
1. 记录静态页面生成状态。
2. 支持后台查看页面是否过期。
3. 支持 CDN 精准刷新 URL。
```

---

# 10. PostStats JSON / Hash 设计

统计数据建议使用 Redis Hash，而不是 JSON String。

## 10.1 Redis Key

```text id="bgat65"
akabane:{env}:stats:post:{post_id}
```

## 10.2 Hash 字段

```text id="ah0hir"
views = 0
likes = 0
image_count = 0
tag_count = 0
last_viewed_at = 0
```

## 10.3 规则

```text id="507sgg"
1. 统计数据不写入 Post JSON 主体。
2. 访问量更新不得导致文章 JSON 重写。
3. 如果前台完全静态访问，views 可以通过异步 API 或日志统计。
4. 第一阶段可以只初始化，不展示实时阅读量。
```

---

# 11. BackupTask JSON 设计

## 11.1 Redis Key

```text id="1gkkhm"
akabane:{env}:backup:task:{task_id}
```

## 11.2 示例

```json id="3wyuwo"
{
  "schema_version": 1,
  "id": "backup_10001",
  "status": "success",
  "triggered_by": "user_1",
  "backup_file": "/backups/akabane_backup_20260504.zip",
  "included": {
    "users": true,
    "posts": true,
    "tags": true,
    "categories": true,
    "images_meta": true,
    "system_config": true,
    "redis_indexes": false,
    "local_images": true
  },
  "summary": {
    "user_count": 2,
    "post_count": 120,
    "tag_count": 18,
    "category_count": 6,
    "image_count": 240
  },
  "created_at": 1710000000,
  "started_at": 1710000001,
  "finished_at": 1710000030,
  "updated_at": 1710000030
}
```

## 11.3 status 枚举

```text id="uyllov"
status:
- pending
- running
- success
- failed
```

---

# 12. RestoreTask JSON 设计

## 12.1 Redis Key

```text id="3cya6r"
akabane:{env}:restore:task:{task_id}
```

## 12.2 示例

```json id="msr4ua"
{
  "schema_version": 1,
  "id": "restore_10001",
  "status": "success",
  "triggered_by": "user_1",
  "backup_file": "/backups/akabane_backup_20260504.zip",
  "precheck": {
    "schema_compatible": true,
    "file_valid": true,
    "local_images_valid": true
  },
  "summary": {
    "restored_users": 2,
    "restored_posts": 120,
    "restored_tags": 18,
    "restored_categories": 6,
    "restored_images": 240,
    "index_rebuild_status": "success",
    "static_rebuild_status": "success"
  },
  "created_at": 1710000000,
  "started_at": 1710000001,
  "finished_at": 1710000060,
  "updated_at": 1710000060
}
```

---

# 13. JSON Schema 校验伪代码

可以在设计文档里这样描述：

```php id="lx7hnx"
final class JsonSchemaValidator
{
    public function validate(string $type, array $data): ValidationResult
    {
        $schema = $this->schemaRegistry->get($type);

        if (! isset($data['schema_version'])) {
            return ValidationResult::error('schema_version is required');
        }

        foreach ($schema->requiredFields as $field) {
            if (! array_key_exists($field, $data)) {
                return ValidationResult::error("{$field} is required");
            }
        }

        foreach ($schema->fieldTypes as $field => $type) {
            if (array_key_exists($field, $data) && ! $this->typeMatches($data[$field], $type)) {
                return ValidationResult::error("{$field} type mismatch");
            }
        }

        foreach ($schema->enums as $field => $allowedValues) {
            if (isset($data[$field]) && ! in_array($data[$field], $allowedValues, true)) {
                return ValidationResult::error("{$field} enum invalid");
            }
        }

        return ValidationResult::ok();
    }
}
```

---

# 14. JSON Schema 总表

| 实体                  | Redis Key                     | 是否第一阶段必须 | 用途       |
| ------------------- | ----------------------------- | -------: | -------- |
| User JSON           | `user:data:{user_id}`         |        是 | 用户、登录、权限 |
| Post JSON           | `post:data:{post_id}`         |        是 | 文章主数据    |
| Category JSON       | `category:data:{category_id}` |        是 | 分类       |
| Tag JSON            | `tag:data:{tag_id}`           |        是 | 标签       |
| ImageResource JSON  | `image:data:{image_id}`       |        是 | 图片元信息    |
| SystemConfig JSON   | `config:system`               |        是 | 系统配置     |
| GenerationTask JSON | `gen:task:{task_id}`          |        是 | 静态生成任务   |
| StaticPageMeta JSON | `static:page:{page_id}`       |       可选 | 静态页面元信息  |
| BackupTask JSON     | `backup:task:{task_id}`       |       可选 | 备份任务     |
| RestoreTask JSON    | `restore:task:{task_id}`      |       可选 | 恢复任务     |
| PostStats Hash      | `stats:post:{post_id}`        |       可选 | 文章统计     |

---

# 15. 第一阶段推荐最小 JSON 集合

如果控制开发复杂度，第一阶段只需要强制实现这些：

```text id="qkkclb"
1. User JSON
2. Post JSON
3. Category JSON
4. Tag JSON
5. ImageResource JSON
6. SystemConfig JSON
7. GenerationTask JSON
8. PostStats Hash，简版
```

暂缓：

```text id="s1f4fh"
1. StaticPageMeta JSON
2. BackupTask JSON 高级报告
3. RestoreTask JSON 高级报告
4. 图片 hash 去重字段的强依赖
5. 复杂 SEO 自动化字段
```

---

# 16. 设计结论

这套 JSON Schema 的核心逻辑是：

```text id="uc0r4c"
User JSON 管人
Post JSON 管文章
Category JSON 管分类
Tag JSON 管标签
ImageResource JSON 管图片元信息
SystemConfig JSON 管系统规则
GenerationTask JSON 管静态生成过程
PostStats Hash 管高频统计
```

最关键的两个 JSON 是：

```text id="m99h13"
Post JSON
SystemConfig JSON
```

因为：

```text id="oxzl3h"
Post JSON 决定文章能否发布、生成、索引和访问。
SystemConfig JSON 决定图片存储、静态输出、安全策略和 CDN 行为。
```

一句话总结：

> 赤羽博客框架的 JSON Schema 不是普通数据格式，而是整个无 SQL 博客系统的“内容宪法”。Redis 只是保管它，Hyperf 按它执法，静态生成器根据它铸造页面。
