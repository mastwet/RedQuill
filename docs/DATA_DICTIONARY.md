# 赤羽博客框架 数据字典

这一版默认你的最终架构是：

```text
前台：Hyperf 生成静态 HTML
后台：Nuxt + Vuetify
API：Hyperf
存储：Redis + JSON / Markdown
部署：Nginx / CDN
评论：第一阶段不做
图片：支持本地存储 / 外部图片存储
```

> **内容数据 JSON 化，文章内容 Markdown 化，发布时生成静态 HTML，访问时由 Nginx/CDN 直接分发。**

---

# 一、最终版数据字典

## 1. 管理员 Admin

用于后台登录、内容发布和站点管理。

| 字段名           |       类型 | 是否必需 | 说明                       |
| ------------- | -------: | ---: | ------------------------ |
| admin_id      |   string |    是 | 管理员唯一 ID                 |
| username      |   string |    是 | 登录用户名                    |
| password_hash |   string |    是 | 加密后的密码                   |
| nickname      |   string |    否 | 显示名称                     |
| avatar        |   string |    否 | 头像地址                     |
| role          |   string |    是 | 角色，例如 super_admin、editor |
| status        |   string |    是 | 状态，例如 active、disabled    |
| last_login_at | datetime |    否 | 最近登录时间                   |
| created_at    | datetime |    是 | 创建时间                     |
| updated_at    | datetime |    是 | 更新时间                     |

示例：

```json
{
  "admin_id": "admin_001",
  "username": "admin",
  "password_hash": "$2y$...",
  "nickname": "赤羽管理员",
  "avatar": "/assets/avatar/admin.png",
  "role": "super_admin",
  "status": "active",
  "last_login_at": "2026-05-04 20:30:00",
  "created_at": "2026-05-01 10:00:00",
  "updated_at": "2026-05-04 20:30:00"
}
```

---

## 2. 文章 Article

系统核心数据。文章可以用 Markdown 保存正文，用 JSON 保存元数据。

| 字段名             |       类型 | 是否必需 | 说明                     |
| --------------- | -------: | ---: | ---------------------- |
| article_id      |   string |    是 | 文章唯一 ID                |
| title           |   string |    是 | 文章标题                   |
| slug            |   string |    是 | URL 别名                 |
| summary         |   string |    否 | 摘要                     |
| content_path    |   string |    是 | Markdown 文件路径          |
| content_format  |   string |    是 | 内容格式，默认 markdown       |
| cover_image     |   string |    否 | 封面图地址                  |
| category_id     |   string |    否 | 所属分类 ID                |
| tag_ids         |    array |    否 | 标签 ID 列表               |
| status          |   string |    是 | draft、published、hidden |
| is_top          |  boolean |    否 | 是否置顶                   |
| sort_order      |  integer |    否 | 排序权重                   |
| view_count      |  integer |    否 | 浏览次数，可从 Redis 统计       |
| seo_title       |   string |    否 | SEO 标题                 |
| seo_keywords    |    array |    否 | SEO 关键词                |
| seo_description |   string |    否 | SEO 描述                 |
| published_at    | datetime |    否 | 发布时间                   |
| created_at      | datetime |    是 | 创建时间                     |
| updated_at      | datetime |    是 | 更新时间                     |
| generated_path  |   string |    否 | 生成后的静态 HTML 路径         |

示例：

```json
{
  "article_id": "art_20260504_001",
  "title": "赤羽博客框架设计说明",
  "slug": "akabane-blog-framework-design",
  "summary": "介绍赤羽博客框架的整体设计方案。",
  "content_path": "/content/articles/akabane-blog-framework-design.md",
  "content_format": "markdown",
  "cover_image": "/uploads/images/cover.png",
  "category_id": "cat_backend",
  "tag_ids": ["tag_php", "tag_hyperf", "tag_static"],
  "status": "published",
  "is_top": false,
  "sort_order": 0,
  "view_count": 1024,
  "seo_title": "赤羽博客框架设计说明",
  "seo_keywords": ["Hyperf", "静态博客", "PHP博客"],
  "seo_description": "一个基于 Hyperf 静态生成的高性能博客框架。",
  "published_at": "2026-05-04 21:00:00",
  "created_at": "2026-05-04 19:00:00",
  "updated_at": "2026-05-04 21:00:00",
  "generated_path": "/public/articles/akabane-blog-framework-design.html"
}
```

---

## 3. 分类 Category

用于组织文章，每篇文章建议只属于一个主分类。

| 字段名            |       类型 | 是否必需 | 说明        |
| -------------- | -------: | ---: | --------- |
| category_id    |   string |    是 | 分类唯一 ID   |
| name           |   string |    是 | 分类名称      |
| slug           |   string |    是 | 分类 URL 别名 |
| description    |   string |    否 | 分类描述      |
| parent_id      |   string |    否 | 父分类 ID，可选 |
| sort_order     |  integer |    否 | 排序值       |
| article_count  |  integer |    否 | 分类下文章数量   |
| generated_path |   string |    否 | 分类页静态路径   |
| created_at     | datetime |    是 | 创建时间      |
| updated_at     | datetime |    是 | 更新时间      |

示例：

```json
{
  "category_id": "cat_backend",
  "name": "后端开发",
  "slug": "backend",
  "description": "后端技术相关文章",
  "parent_id": null,
  "sort_order": 1,
  "article_count": 12,
  "generated_path": "/public/categories/backend.html",
  "created_at": "2026-05-01 10:00:00",
  "updated_at": "2026-05-04 21:00:00"
}
```

---

## 4. 标签 Tag

用于文章的多维标记。一篇文章可以有多个标签。

| 字段名            |       类型 | 是否必需 | 说明        |
| -------------- | -------: | ---: | --------- |
| tag_id         |   string |    是 | 标签唯一 ID   |
| name           |   string |    是 | 标签名称      |
| slug           |   string |    是 | 标签 URL 别名 |
| description    |   string |    否 | 标签描述      |
| article_count  |  integer |    否 | 标签下文章数量   |
| generated_path |   string |    否 | 标签页静态路径   |
| created_at     | datetime |    是 | 创建时间      |
| updated_at     | datetime |    是 | 更新时间      |

示例：

```json
{
  "tag_id": "tag_hyperf",
  "name": "Hyperf",
  "slug": "hyperf",
  "description": "Hyperf 框架相关文章",
  "article_count": 5,
  "generated_path": "/public/tags/hyperf.html",
  "created_at": "2026-05-01 10:00:00",
  "updated_at": "2026-05-04 21:00:00"
}
```

---

## 5. 文章标签关系 ArticleTag

因为文章和标签是多对多关系，所以需要一个关系结构。

即使你不使用 MySQL，也建议在 JSON 中保留这个关系索引。

| 字段名        |     类型 | 是否必需 | 说明    |
| ---------- | -----: | ---: | ----- |
| article_id | string |    是 | 文章 ID |
| tag_id     | string |    是 | 标签 ID |

示例：

```json
[
  {
    "article_id": "art_20260504_001",
    "tag_id": "tag_hyperf"
  },
  {
    "article_id": "art_20260504_001",
    "tag_id": "tag_static"
  }
]
```

---

## 6. 图片资源 ImageAsset

用于记录文章内引用或上传的图片。

| 字段名                |       类型 | 是否必需 | 说明               |
| ------------------ | -------: | ---: | ---------------- |
| image_id           |   string |    是 | 图片唯一 ID          |
| filename           |   string |    是 | 文件名              |
| original_name      |   string |    否 | 原始文件名            |
| storage_type       |   string |    是 | local 或 external |
| local_path         |   string |    否 | 本地存储路径           |
| external_url       |   string |    否 | 外部图片 URL         |
| public_url         |   string |    是 | 最终访问地址           |
| mime_type          |   string |    否 | 图片类型             |
| size               |  integer |    否 | 文件大小，单位 byte     |
| width              |  integer |    否 | 图片宽度             |
| height             |  integer |    否 | 图片高度             |
| related_article_id |   string |    否 | 关联文章 ID          |
| created_at         | datetime |    是 | 上传时间             |

示例：

```json
{
  "image_id": "img_20260504_001",
  "filename": "cover.png",
  "original_name": "my-cover.png",
  "storage_type": "local",
  "local_path": "/public/uploads/images/cover.png",
  "external_url": null,
  "public_url": "/uploads/images/cover.png",
  "mime_type": "image/png",
  "size": 204800,
  "width": 1200,
  "height": 600,
  "related_article_id": "art_20260504_001",
  "created_at": "2026-05-04 20:00:00"
}
```

---

## 7. 站点配置 SiteConfig

用于保存全站设置。

| 字段名                |       类型 | 是否必需 | 说明               |
| ------------------ | -------: | ---: | ---------------- |
| site_name          |   string |    是 | 网站名称             |
| site_subtitle      |   string |    否 | 网站副标题            |
| site_url           |   string |    是 | 网站根地址            |
| logo               |   string |    否 | Logo 地址          |
| favicon            |   string |    否 | 网站图标             |
| description        |   string |    否 | 网站描述             |
| keywords           |    array |    否 | 默认 SEO 关键词       |
| theme              |   string |    否 | 主题名称             |
| author_name        |   string |    否 | 作者名称             |
| navigation         |    array |    否 | 导航菜单             |
| footer_text        |   string |    否 | 页脚文字             |
| image_storage_mode |   string |    是 | local 或 external |
| updated_at         | datetime |    是 | 更新时间             |

示例：

```json
{
  "site_name": "赤羽博客",
  "site_subtitle": "轻如羽，快如刃",
  "site_url": "https://example.com",
  "logo": "/assets/logo.png",
  "favicon": "/favicon.ico",
  "description": "一个基于 Hyperf 的高性能静态博客系统。",
  "keywords": ["Hyperf", "PHP", "静态博客", "赤羽博客"],
  "theme": "default",
  "author_name": "Mastwet",
  "navigation": [
    {
      "name": "首页",
      "url": "/"
    },
    {
      "name": "归档",
      "url": "/archive.html"
    }
  ],
  "footer_text": "Powered by Akabane Blog",
  "image_storage_mode": "local",
  "updated_at": "2026-05-04 21:00:00"
}
```

---

## 8. 静态页面 StaticPage

记录生成后的 HTML 页面。

| 字段名           |       类型 | 是否必需 | 说明                                 |
| ------------- | -------: | ---: | ---------------------------------- |
| page_id       |   string |    是 | 页面唯一 ID                            |
| page_type     |   string |    是 | index、article、category、tag、archive |
| source_id     |   string |    否 | 来源数据 ID，例如文章 ID、分类 ID              |
| output_path   |   string |    是 | 生成后的文件路径                           |
| public_url    |   string |    是 | 页面访问 URL                           |
| template_name |   string |    否 | 使用的模板                              |
| hash          |   string |    否 | 文件内容 hash，用于判断是否需要重新生成             |
| generated_at  | datetime |    是 | 生成时间                               |
| status        |   string |    是 | success、failed、pending             |

示例：

```json
{
  "page_id": "page_article_001",
  "page_type": "article",
  "source_id": "art_20260504_001",
  "output_path": "/public/articles/akabane-blog-framework-design.html",
  "public_url": "/articles/akabane-blog-framework-design.html",
  "template_name": "article",
  "hash": "7f83b1657ff1fc53b92dc18148a1d65d",
  "generated_at": "2026-05-04 21:00:00",
  "status": "success"
}
```

---

## 9. 生成任务 GenerateTask

用于记录发布时触发的静态生成任务。

| 字段名         |       类型 | 是否必需 | 说明                                           |
| ----------- | -------: | ---: | -------------------------------------------- |
| task_id     |   string |    是 | 任务 ID                                        |
| task_type   |   string |    是 | generate_article、generate_index、generate_all |
| source_id   |   string |    否 | 来源 ID，例如文章 ID                                |
| status      |   string |    是 | pending、running、success、failed               |
| message     |   string |    否 | 任务说明或错误信息                                    |
| created_by  |   string |    否 | 操作管理员 ID                                     |
| created_at  | datetime |    是 | 创建时间                                         |
| started_at  | datetime |    否 | 开始时间                                         |
| finished_at | datetime |    否 | 完成时间                                         |

示例：

```json
{
  "task_id": "task_20260504_001",
  "task_type": "generate_article",
  "source_id": "art_20260504_001",
  "status": "success",
  "message": "文章页、首页、标签页、分类页、归档页生成完成",
  "created_by": "admin_001",
  "created_at": "2026-05-04 20:59:00",
  "started_at": "2026-05-04 20:59:01",
  "finished_at": "2026-05-04 21:00:00"
}
```

---

## 10. Redis 缓存 Cache

Redis 不一定需要在 E-R 图里作为实体出现，但数据字典里可以说明。

| Key 类型 | 示例                        | 内容       |
| ------ | ------------------------- | -------- |
| 文章缓存   | article:{article_id}      | 文章元数据    |
| 文章列表缓存 | article:list:published    | 已发布文章列表  |
| 分类缓存   | category:list             | 分类列表     |
| 标签缓存   | tag:list                  | 标签列表     |
| 归档缓存   | archive:index             | 归档索引     |
| 生成任务状态 | generate:task:{task_id}   | 静态生成任务状态 |
| 浏览量统计  | view:article:{article_id} | 文章浏览量    |

---

# 二、推荐的 JSON 文件组织方式

你可以这样组织最终存储。

```text
/content
  /articles
    akabane-blog-framework-design.md
    hyperf-static-generator.md

/data
  articles.json
  categories.json
  tags.json
  article_tags.json
  images.json
  site_config.json
  static_pages.json
  generate_tasks.json

/public
  index.html
  archive.html
  /articles
    akabane-blog-framework-design.html
  /categories
    backend.html
  /tags
    hyperf.html
  /uploads
    /images
      cover.png
```
