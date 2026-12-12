对，**API 设计 V1 已经完成**。

目前 API 已覆盖：

```text
1. 认证 API
2. 文章 API
3. 标签 API
4. 分类 API
5. 图片 API
6. 系统配置 API
7. 静态生成 API
8. 维护 API
9. 权限表
10. 第一阶段最小 API 集合
```

接下来开始做 UML。建议顺序是：

```text
1. UML 类图
2. UML 时序图
3. UML 状态图
4. 测试用例 / TDD 设计
```

先做 **UML 类图**。

---

# 赤羽博客框架：UML 类图设计 V1

下面用 Mermaid 表达。

---

# 1. 总体类图

```mermaid
classDiagram
    class AuthController
    class PostController
    class TagController
    class CategoryController
    class ImageController
    class ConfigController
    class StaticGenerateController
    class MaintenanceController

    class AuthApplicationService
    class PostApplicationService
    class TagApplicationService
    class CategoryApplicationService
    class ImageApplicationService
    class ConfigApplicationService
    class StaticGenerateApplicationService
    class MaintenanceApplicationService

    class UserRepository
    class PostRepository
    class TagRepository
    class CategoryRepository
    class ImageRepository
    class ConfigRepository
    class IndexRepository
    class GenerationTaskRepository

    class JsonSchemaValidator
    class PostValidator
    class TagValidator
    class CategoryValidator
    class ImageValidator
    class ConfigValidator
    class MarkdownSecurityValidator

    class StaticGenerator
    class PostPageGenerator
    class IndexPageGenerator
    class TagPageGenerator
    class CategoryPageGenerator
    class ArchivePageGenerator
    class SitemapGenerator
    class RssGenerator
    class StaticFileWriter

    class RedisKeyBuilder
    class RedisJsonStore
    class RedisLock
    class LocalImageStorage
    class ObjectImageStorage

    AuthController --> AuthApplicationService
    PostController --> PostApplicationService
    TagController --> TagApplicationService
    CategoryController --> CategoryApplicationService
    ImageController --> ImageApplicationService
    ConfigController --> ConfigApplicationService
    StaticGenerateController --> StaticGenerateApplicationService
    MaintenanceController --> MaintenanceApplicationService

    AuthApplicationService --> UserRepository
    PostApplicationService --> PostRepository
    PostApplicationService --> IndexRepository
    PostApplicationService --> PostValidator
    PostApplicationService --> ImageApplicationService
    PostApplicationService --> StaticGenerateApplicationService

    TagApplicationService --> TagRepository
    TagApplicationService --> TagValidator
    TagApplicationService --> IndexRepository

    CategoryApplicationService --> CategoryRepository
    CategoryApplicationService --> CategoryValidator
    CategoryApplicationService --> IndexRepository

    ImageApplicationService --> ImageRepository
    ImageApplicationService --> ImageValidator
    ImageApplicationService --> LocalImageStorage
    ImageApplicationService --> ObjectImageStorage

    ConfigApplicationService --> ConfigRepository
    ConfigApplicationService --> ConfigValidator

    StaticGenerateApplicationService --> StaticGenerator
    StaticGenerateApplicationService --> GenerationTaskRepository
    StaticGenerateApplicationService --> PostRepository
    StaticGenerateApplicationService --> IndexRepository

    MaintenanceApplicationService --> IndexRepository
    MaintenanceApplicationService --> PostRepository
    MaintenanceApplicationService --> StaticGenerateApplicationService

    StaticGenerator --> PostPageGenerator
    StaticGenerator --> IndexPageGenerator
    StaticGenerator --> TagPageGenerator
    StaticGenerator --> CategoryPageGenerator
    StaticGenerator --> ArchivePageGenerator
    StaticGenerator --> SitemapGenerator
    StaticGenerator --> RssGenerator

    PostPageGenerator --> StaticFileWriter
    IndexPageGenerator --> StaticFileWriter
    TagPageGenerator --> StaticFileWriter
    CategoryPageGenerator --> StaticFileWriter
    ArchivePageGenerator --> StaticFileWriter
    SitemapGenerator --> StaticFileWriter
    RssGenerator --> StaticFileWriter

    UserRepository --> RedisJsonStore
    PostRepository --> RedisJsonStore
    TagRepository --> RedisJsonStore
    CategoryRepository --> RedisJsonStore
    ImageRepository --> RedisJsonStore
    ConfigRepository --> RedisJsonStore
    GenerationTaskRepository --> RedisJsonStore
    IndexRepository --> RedisKeyBuilder

    RedisJsonStore --> RedisKeyBuilder
    RedisLock --> RedisKeyBuilder
```

---

# 2. 领域对象类图

这部分描述核心业务实体。

```mermaid
classDiagram
    class User {
        +string id
        +string username
        +string displayName
        +string email
        +string passwordHash
        +UserRole role
        +UserStatus status
        +int createdAt
        +int updatedAt
        +bool isAdmin()
        +bool isAuthor()
        +bool isActive()
    }

    class Post {
        +string id
        +string title
        +string slug
        +string summary
        +string markdownContent
        +string authorId
        +string categoryId
        +string[] tagIds
        +string[] imageIds
        +string status
        +int version
        +int createdAt
        +int updatedAt
        +int publishedAt
        +bool isDraft()
        +bool isPublished()
        +bool canGenerateStaticPage()
        +void increaseVersion()
        +void markPendingGenerate()
        +void markPublished()
        +void hide()
        +void softDelete()
    }

    class Tag {
        +string id
        +string name
        +string slug
        +string description
        +string status
        +int usageCount
        +bool isActive()
    }

    class Category {
        +string id
        +string name
        +string slug
        +string description
        +int sortOrder
        +string status
        +bool isActive()
    }

    class ImageResource {
        +string id
        +string storageType
        +string ownerPostId
        +string mimeType
        +int size
        +string localPath
        +string objectKey
        +string publicUrl
        +string status
        +bool isLocal()
        +bool isExternal()
    }

    class SystemConfig {
        +SiteConfig site
        +FeatureConfig features
        +ImageStorageConfig imageStorage
        +StaticConfig static
        +CdnConfig cdn
        +SecurityConfig security
    }

    class GenerationTask {
        +string id
        +string type
        +string status
        +string trigger
        +string triggeredBy
        +array pages
        +int startedAt
        +int finishedAt
        +void markRunning()
        +void markSuccess()
        +void markFailed()
        +void markPartialFailed()
    }

    User "1" --> "many" Post : writes
    Post "many" --> "many" Tag : has
    Post "many" --> "1" Category : belongs to
    Post "1" --> "many" ImageResource : references
    GenerationTask "1" --> "many" Post : generates
    SystemConfig --> ImageResource : controls storage
```

---

# 3. Controller 与 Application Service 类图

```mermaid
classDiagram
    class AuthController {
        +login(request)
        +logout(request)
        +me(request)
    }

    class PostController {
        +index(request)
        +show(postId)
        +store(request)
        +update(postId, request)
        +publish(postId, request)
        +hide(postId, request)
        +delete(postId, request)
    }

    class TagController {
        +index(request)
        +store(request)
        +update(tagId, request)
        +delete(tagId)
    }

    class CategoryController {
        +index(request)
        +store(request)
        +update(categoryId, request)
        +delete(categoryId)
    }

    class ImageController {
        +upload(request)
        +index(request)
        +delete(imageId)
    }

    class ConfigController {
        +show()
        +update(request)
    }

    class StaticGenerateController {
        +generatePost(postId)
        +generateAll()
        +showTask(taskId)
    }

    class MaintenanceController {
        +rebuildIndex()
        +backup()
        +restore(request)
    }

    class AuthApplicationService {
        +login(command)
        +logout(command)
        +getCurrentUser(token)
    }

    class PostApplicationService {
        +listPosts(query)
        +getPost(postId)
        +createDraft(command)
        +updatePost(postId, command)
        +publishPost(postId, command)
        +hidePost(postId, command)
        +deletePost(postId, command)
    }

    class TagApplicationService {
        +listTags(query)
        +createTag(command)
        +updateTag(tagId, command)
        +deleteTag(tagId)
    }

    class CategoryApplicationService {
        +listCategories(query)
        +createCategory(command)
        +updateCategory(categoryId, command)
        +deleteCategory(categoryId)
    }

    class ImageApplicationService {
        +uploadImage(command)
        +processMarkdownImages(markdown, postId, option)
        +deleteImage(imageId)
    }

    class ConfigApplicationService {
        +getSystemConfig()
        +updateSystemConfig(command)
    }

    class StaticGenerateApplicationService {
        +generatePost(postId, reason)
        +generateIncremental(postId, reason)
        +generateAll()
        +getTask(taskId)
    }

    class MaintenanceApplicationService {
        +rebuildIndex()
        +backup()
        +restore(command)
    }

    AuthController --> AuthApplicationService
    PostController --> PostApplicationService
    TagController --> TagApplicationService
    CategoryController --> CategoryApplicationService
    ImageController --> ImageApplicationService
    ConfigController --> ConfigApplicationService
    StaticGenerateController --> StaticGenerateApplicationService
    MaintenanceController --> MaintenanceApplicationService
```

---

# 4. 文章发布相关类图

这是系统最核心的一组类。

```mermaid
classDiagram
    class PostApplicationService {
        +publishPost(postId, command)
        +updatePost(postId, command)
        +hidePost(postId, command)
        +deletePost(postId, command)
    }

    class AuthApplicationService {
        +assertCanPublish(userId, postId)
        +assertCanEdit(userId, postId)
    }

    class PostValidator {
        +validatePublish(post)
        +validateUpdate(post, command)
        +validateVersion(post, version)
        +validateSlug(slug)
        +validateTags(tagIds)
        +validateCategory(categoryId)
    }

    class MarkdownSecurityValidator {
        +sanitize(markdown)
        +removeDangerousHtml(markdown)
        +removeJavascriptLinks(markdown)
    }

    class ImageApplicationService {
        +processMarkdownImages(markdown, postId, option)
    }

    class PostRepository {
        +findById(postId)
        +save(post)
        +updateStatus(postId, status)
        +markPendingGenerate(postId)
        +markPublished(postId)
        +markGenerationFailed(postId)
    }

    class IndexRepository {
        +addPublishedPost(post)
        +removePublishedPost(postId)
        +updatePostStatusIndex(postId, status)
        +updateTagPostIndexes(postId, oldTags, newTags)
        +updateCategoryPostIndex(postId, oldCategory, newCategory)
    }

    class StaticGenerateApplicationService {
        +generateIncremental(postId, reason)
    }

    class GenerationTaskRepository {
        +create(task)
        +markRunning(taskId)
        +markSuccess(taskId, result)
        +markFailed(taskId, errors)
    }

    PostApplicationService --> AuthApplicationService
    PostApplicationService --> PostValidator
    PostApplicationService --> MarkdownSecurityValidator
    PostApplicationService --> ImageApplicationService
    PostApplicationService --> PostRepository
    PostApplicationService --> IndexRepository
    PostApplicationService --> StaticGenerateApplicationService
    StaticGenerateApplicationService --> GenerationTaskRepository
```

---

# 5. Redis Repository 类图

```mermaid
classDiagram
    class RedisKeyBuilder {
        +postData(postId)
        +postSlug(slug)
        +publishedPostIndex()
        +postStatusIndex(status)
        +authorPostIndex(authorId)
        +tagData(tagId)
        +tagSlug(slug)
        +tagPostIndex(tagId)
        +categoryData(categoryId)
        +categorySlug(slug)
        +categoryPostIndex(categoryId)
        +imageData(imageId)
        +postImageIndex(postId)
        +systemConfig()
        +generationTask(taskId)
        +generationTaskIndex()
        +lockPostPublish(postId)
        +lockGenerateAll()
    }

    class RedisJsonStore {
        +get(key)
        +set(key, data)
        +delete(key)
        +exists(key)
        +mget(keys)
    }

    class PostRepository {
        +findById(postId)
        +findBySlug(slug)
        +save(post)
        +saveSlugMapping(slug, postId)
        +removeSlugMapping(slug)
        +listByStatus(status, page, pageSize)
    }

    class TagRepository {
        +findById(tagId)
        +findBySlug(slug)
        +save(tag)
        +delete(tagId)
        +listAll()
    }

    class CategoryRepository {
        +findById(categoryId)
        +findBySlug(slug)
        +save(category)
        +delete(categoryId)
        +listAll()
    }

    class ImageRepository {
        +findById(imageId)
        +save(image)
        +delete(imageId)
        +listByPost(postId)
    }

    class ConfigRepository {
        +getSystemConfig()
        +saveSystemConfig(config)
    }

    class IndexRepository {
        +addPublishedPost(post)
        +removePublishedPost(postId)
        +addPostToTag(tagId, postId, score)
        +removePostFromTag(tagId, postId)
        +addPostToCategory(categoryId, postId, score)
        +removePostFromCategory(categoryId, postId)
        +rebuildAll()
    }

    PostRepository --> RedisJsonStore
    PostRepository --> RedisKeyBuilder

    TagRepository --> RedisJsonStore
    TagRepository --> RedisKeyBuilder

    CategoryRepository --> RedisJsonStore
    CategoryRepository --> RedisKeyBuilder

    ImageRepository --> RedisJsonStore
    ImageRepository --> RedisKeyBuilder

    ConfigRepository --> RedisJsonStore
    ConfigRepository --> RedisKeyBuilder

    IndexRepository --> RedisKeyBuilder
```

---

# 6. 静态生成类图

```mermaid
classDiagram
    class StaticGenerateApplicationService {
        +generatePost(postId, reason)
        +generateIncremental(postId, reason)
        +generateAll()
        +getTask(taskId)
    }

    class StaticGenerator {
        +generatePostPage(postId)
        +generateIndexPages()
        +generateTagPages(tagIds)
        +generateCategoryPages(categoryIds)
        +generateArchivePages()
        +generateSitemap()
        +generateRss()
        +generateErrorPages()
        +generateAll()
    }

    class PostPageGenerator {
        +generate(post)
    }

    class IndexPageGenerator {
        +generate()
        +generatePage(page)
    }

    class TagPageGenerator {
        +generate(tagId)
        +generateMany(tagIds)
    }

    class CategoryPageGenerator {
        +generate(categoryId)
        +generateMany(categoryIds)
    }

    class ArchivePageGenerator {
        +generate()
        +generateByYear(year)
    }

    class SitemapGenerator {
        +generate()
    }

    class RssGenerator {
        +generate()
    }

    class ErrorPageGenerator {
        +generate404()
        +generate410()
    }

    class TemplateRenderer {
        +render(template, data)
    }

    class MarkdownRenderer {
        +render(markdown)
    }

    class StaticFileWriter {
        +write(path, content)
        +writeAtomic(path, content)
        +delete(path)
    }

    class CdnPurgeService {
        +purgeUrls(urls)
    }

    StaticGenerateApplicationService --> StaticGenerator

    StaticGenerator --> PostPageGenerator
    StaticGenerator --> IndexPageGenerator
    StaticGenerator --> TagPageGenerator
    StaticGenerator --> CategoryPageGenerator
    StaticGenerator --> ArchivePageGenerator
    StaticGenerator --> SitemapGenerator
    StaticGenerator --> RssGenerator
    StaticGenerator --> ErrorPageGenerator

    PostPageGenerator --> TemplateRenderer
    PostPageGenerator --> MarkdownRenderer
    PostPageGenerator --> StaticFileWriter

    IndexPageGenerator --> TemplateRenderer
    IndexPageGenerator --> StaticFileWriter

    TagPageGenerator --> TemplateRenderer
    TagPageGenerator --> StaticFileWriter

    CategoryPageGenerator --> TemplateRenderer
    CategoryPageGenerator --> StaticFileWriter

    ArchivePageGenerator --> TemplateRenderer
    ArchivePageGenerator --> StaticFileWriter

    SitemapGenerator --> StaticFileWriter
    RssGenerator --> StaticFileWriter
    ErrorPageGenerator --> StaticFileWriter

    StaticGenerateApplicationService --> CdnPurgeService
```

---

# 7. 图片处理类图

```mermaid
classDiagram
    class ImageApplicationService {
        +uploadImage(command)
        +processMarkdownImages(markdown, postId, option)
        +deleteImage(imageId)
    }

    class ImageValidator {
        +validateMimeType(file)
        +validateSize(file)
        +validateStorageOption(option)
    }

    class ImageStorageResolver {
        +resolve(option, config)
    }

    class ImageStorageInterface {
        <<interface>>
        +save(file)
        +delete(image)
    }

    class LocalImageStorage {
        +save(file)
        +delete(image)
    }

    class ObjectImageStorage {
        +save(file)
        +delete(image)
    }

    class ImageRepository {
        +save(imageResource)
        +findById(imageId)
        +delete(imageId)
    }

    class ConfigRepository {
        +getSystemConfig()
        +getImageStorageConfig()
    }

    class MarkdownImageExtractor {
        +extract(markdown)
        +replace(markdown, imageMap)
    }

    ImageApplicationService --> ImageValidator
    ImageApplicationService --> ImageStorageResolver
    ImageApplicationService --> ImageRepository
    ImageApplicationService --> ConfigRepository
    ImageApplicationService --> MarkdownImageExtractor

    ImageStorageResolver --> ImageStorageInterface
    ImageStorageInterface <|.. LocalImageStorage
    ImageStorageInterface <|.. ObjectImageStorage
```

---

# 8. 配置与安全校验类图

```mermaid
classDiagram
    class ConfigApplicationService {
        +getSystemConfig()
        +updateSystemConfig(command)
    }

    class ConfigRepository {
        +getSystemConfig()
        +saveSystemConfig(config)
    }

    class ConfigValidator {
        +validateSystemConfig(config)
        +validateImageStorageConfig(config)
        +validateStaticConfig(config)
        +validateSecurityConfig(config)
    }

    class JsonSchemaValidator {
        +validate(type, data)
    }

    class MarkdownSecurityValidator {
        +sanitize(markdown)
        +filterRawHtml(markdown)
        +filterJavascriptLinks(markdown)
        +filterDangerousAttributes(markdown)
    }

    class SlugValidator {
        +validateFormat(slug)
        +ensureUniquePostSlug(slug)
        +ensureUniqueTagSlug(slug)
        +ensureUniqueCategorySlug(slug)
    }

    ConfigApplicationService --> ConfigRepository
    ConfigApplicationService --> ConfigValidator
    ConfigValidator --> JsonSchemaValidator
    MarkdownSecurityValidator --> ConfigRepository
    SlugValidator --> PostRepository
    SlugValidator --> TagRepository
    SlugValidator --> CategoryRepository
```

---

# 9. 维护类图

```mermaid
classDiagram
    class MaintenanceApplicationService {
        +rebuildIndex()
        +backup()
        +restore(command)
    }

    class IndexRebuildService {
        +rebuildAll()
        +rebuildPostIndexes()
        +rebuildTagIndexes()
        +rebuildCategoryIndexes()
        +rebuildSlugMappings()
    }

    class BackupService {
        +backupAll()
        +backupJsonDocuments()
        +backupLocalImages()
        +createBackupArchive()
    }

    class RestoreService {
        +precheck(backupFile)
        +restoreJsonDocuments()
        +restoreLocalImages()
        +restoreSystemConfig()
    }

    class StaticGenerateApplicationService {
        +generateAll()
    }

    class PostRepository
    class TagRepository
    class CategoryRepository
    class ImageRepository
    class ConfigRepository
    class IndexRepository
    class BackupStorage

    MaintenanceApplicationService --> IndexRebuildService
    MaintenanceApplicationService --> BackupService
    MaintenanceApplicationService --> RestoreService

    IndexRebuildService --> PostRepository
    IndexRebuildService --> TagRepository
    IndexRebuildService --> CategoryRepository
    IndexRebuildService --> ImageRepository
    IndexRebuildService --> IndexRepository

    BackupService --> PostRepository
    BackupService --> TagRepository
    BackupService --> CategoryRepository
    BackupService --> ImageRepository
    BackupService --> ConfigRepository
    BackupService --> BackupStorage

    RestoreService --> BackupStorage
    RestoreService --> PostRepository
    RestoreService --> TagRepository
    RestoreService --> CategoryRepository
    RestoreService --> ImageRepository
    RestoreService --> ConfigRepository
    RestoreService --> IndexRebuildService
    RestoreService --> StaticGenerateApplicationService
```

---

# 10. 类图阶段结论

这版 UML 类图表达了赤羽博客框架的核心结构：

```text
Controller：
负责接收后台 API 请求。

Application Service：
负责编排业务流程。

Domain：
负责表达用户、文章、标签、分类、图片、配置、生成任务等核心概念。

Validator：
负责 JSON Schema、字段、slug、Markdown 安全等校验。

Repository：
负责 Redis JSON 和索引读写。

Generator：
负责静态 HTML、sitemap、RSS 生成。

Storage：
负责图片、本地文件、对象存储、备份文件。

Infrastructure：
负责 Redis Key、锁、文件系统、CDN、ID 生成等底层设施。
```

这一步完成后，下一步建议做：

```text
UML 时序图
```

优先画这几张：

```text
1. 发布文章时序图
2. 编辑已发布文章时序图
3. 游客访问静态文章页时序图
4. Markdown 图片处理时序图
5. 全站静态重建时序图
6. Redis 索引重建时序图
```

其中最重要的是：**发布文章时序图**。
