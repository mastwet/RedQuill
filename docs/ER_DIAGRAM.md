# 赤羽博客框架 E-R 图与实体关系说明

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

> **系统数据实体之间的逻辑关系，而不是强制要求使用关系型数据库。**

---

# 一、最终版 E-R 图

## 1. 完整版 E-R 图 (Mermaid)

```mermaid
erDiagram
    ADMIN ||--o{ ARTICLE : creates
    ADMIN ||--o{ GENERATE_TASK : triggers

    ARTICLE }o--|| CATEGORY : belongs_to
    ARTICLE ||--o{ ARTICLE_TAG : has
    TAG ||--o{ ARTICLE_TAG : used_by

    ARTICLE ||--o{ IMAGE_ASSET : references
    ARTICLE ||--o{ STATIC_PAGE : generates

    CATEGORY ||--o{ STATIC_PAGE : generates
    TAG ||--o{ STATIC_PAGE : generates

    SITE_CONFIG ||--o{ STATIC_PAGE : affects
    GENERATE_TASK }o--|| ARTICLE : source_article

    ADMIN {
        string admin_id PK
        string username
        string password_hash
        string nickname
        string avatar
        string role
        string status
        datetime last_login_at
        datetime created_at
        datetime updated_at
    }

    ARTICLE {
        string article_id PK
        string title
        string slug
        string summary
        string content_path
        string content_format
        string cover_image
        string category_id FK
        string status
        boolean is_top
        int sort_order
        int view_count
        string seo_title
        array seo_keywords
        string seo_description
        datetime published_at
        datetime created_at
        datetime updated_at
        string generated_path
    }

    CATEGORY {
        string category_id PK
        string name
        string slug
        string description
        string parent_id
        int sort_order
        int article_count
        string generated_path
        datetime created_at
        datetime updated_at
    }

    TAG {
        string tag_id PK
        string name
        string slug
        string description
        int article_count
        string generated_path
        datetime created_at
        datetime updated_at
    }

    ARTICLE_TAG {
        string article_id FK
        string tag_id FK
    }

    IMAGE_ASSET {
        string image_id PK
        string filename
        string original_name
        string storage_type
        string local_path
        string external_url
        string public_url
        string mime_type
        int size
        int width
        int height
        string related_article_id FK
        datetime created_at
    }

    SITE_CONFIG {
        string site_name
        string site_subtitle
        string site_url
        string logo
        string favicon
        string description
        array keywords
        string theme
        string author_name
        array navigation
        string footer_text
        string image_storage_mode
        datetime updated_at
    }

    STATIC_PAGE {
        string page_id PK
        string page_type
        string source_id
        string output_path
        string public_url
        string template_name
        string hash
        datetime generated_at
        string status
    }

    GENERATE_TASK {
        string task_id PK
        string task_type
        string source_id
        string status
        string message
        string created_by FK
        datetime created_at
        datetime started_at
        datetime finished_at
    }
```

---

## 2. 简化版 E-R 图

如果你觉得上面那张太工程化，可以用这一版。

```mermaid
erDiagram
    ADMIN ||--o{ ARTICLE : manages
    ARTICLE }o--|| CATEGORY : belongs_to
    ARTICLE }o--o{ TAG : has
    ARTICLE ||--o{ IMAGE_ASSET : uses
    ARTICLE ||--o{ STATIC_PAGE : generates
    CATEGORY ||--o{ STATIC_PAGE : generates
    TAG ||--o{ STATIC_PAGE : generates
    SITE_CONFIG ||--o{ STATIC_PAGE : configures
    ADMIN ||--o{ GENERATE_TASK : triggers
    GENERATE_TASK ||--o{ STATIC_PAGE : produces

    ADMIN {
        string admin_id PK
        string username
        string password_hash
        string role
        string status
    }

    ARTICLE {
        string article_id PK
        string title
        string slug
        string content_path
        string category_id FK
        string status
        datetime published_at
        string generated_path
    }

    CATEGORY {
        string category_id PK
        string name
        string slug
    }

    TAG {
        string tag_id PK
        string name
        string slug
    }

    IMAGE_ASSET {
        string image_id PK
        string storage_type
        string public_url
        string related_article_id FK
    }

    SITE_CONFIG {
        string site_name
        string site_url
        string theme
        string image_storage_mode
    }

    STATIC_PAGE {
        string page_id PK
        string page_type
        string source_id
        string output_path
        datetime generated_at
    }

    GENERATE_TASK {
        string task_id PK
        string task_type
        string status
        string source_id
    }
```

---

# 二、最终实体关系说明

## 1. 管理员与文章
一个管理员可以管理多篇文章；一篇文章由一个管理员创建或维护。
关系：**Admin 1 : N Article**

## 2. 文章与分类
一篇文章属于一个分类；一个分类下可以有多篇文章。
关系：**Category 1 : N Article**

## 3. 文章与标签
一篇文章可以有多个标签；一个标签也可以被多篇文章使用。
关系：**Article N : N Tag** (通过 ArticleTag 中间关系实现)

## 4. 文章与图片
一篇文章可以引用多张图片；一张图片通常关联一篇文章。
关系：**Article 1 : N ImageAsset**

## 5. 文章与静态页面
一篇已发布文章会生成一个 article.html。
关系：**Article 1 : 1 StaticPage** (或扩展为 1 : N)

## 6. 分类、标签、归档与静态页面
分类、标签、归档本身也会生成静态页面。
关系：**Category / Tag / SiteConfig 1 : N StaticPage**

## 7. 生成任务与静态页面
当管理员发布文章时，会创建生成任务，进而产生静态页面。
关系：**GenerateTask 1 : N StaticPage**

---

# 三、最终版核心数据流

```text
管理员
  ↓
文章 Article
  ↓
分类 Category / 标签 Tag / 图片 ImageAsset / 站点配置 SiteConfig
  ↓
生成任务 GenerateTask
  ↓
静态页面 StaticPage
  ↓
Nginx / CDN
  ↓
访问用户
```

---

# 四、最终结论

赤羽博客框架的核心特点是：**JSON 内容管理 + Hyperf 静态生成 + Nginx/CDN 静态分发**。
系统设计不是为了实时查询，而是为了“发布时批量生成”。
把文章提前炼成 HTML，像把羽毛铸成刀片一样，访问时直接飞出去。
