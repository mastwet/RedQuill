接下来进入 **MVC / 分层架构设计**。

我们已经把“数据怎么存”和“静态页面怎么生成”定下来了：

```text
已完成：
1. Redis Key 详细设计
2. JSON Schema 详细设计
3. 静态生成系统设计

下一步：
4. MVC / 分层架构设计
```

这一阶段要解决的问题是：

```text
代码怎么分层？
每一层负责什么？
Nuxt 后台怎么调用 Hyperf？
Hyperf 内部 Controller / Service / Repository 怎么配合？
静态生成器、Redis、图片存储、Markdown 渲染放在哪里？
```

---

# 赤羽博客框架：MVC / 分层架构设计 V1

## 1. 总体架构

```text
管理员 / 作者
    ↓
Nuxt + Vuetify 后台
    ↓ HTTP API
Hyperf API
    ↓
Controller 层
    ↓
Application Service 层
    ↓
Domain Service / Validator 层
    ↓
Repository / Generator / Storage 层
    ↓
Redis + JSON / 文件系统 / 对象存储 / 静态 HTML 目录
    ↓
Nginx / CDN
    ↓
游客访问静态页面
```

也可以理解成两条链路。

---

## 2. 后台写入链路

```text
Nuxt 后台
→ Hyperf API
→ Controller
→ Service
→ Validator
→ Repository
→ Redis JSON
→ Static Generator
→ public 静态目录
→ Nginx / CDN
```

这个链路负责：

```text
登录
写文章
保存草稿
发布文章
编辑文章
删除文章
管理标签
管理分类
上传图片
修改配置
全站重建
备份恢复
```

---

## 3. 前台访问链路

```text
游客
→ CDN
→ Nginx
→ public 静态 HTML
→ 返回页面
```

注意：

```text
游客访问前台时，原则上不经过 Hyperf。
```

除非你启用了：

```text
阅读量统计 API
搜索 API
订阅 API
```

第一阶段可以不做动态前台 API。

---

# 4. 后端分层结构

建议 Hyperf 后端分为这些层：

```text
Controller 层
Application Service 层
Domain 层
Repository 层
Generator 层
Storage 层
Infrastructure 层
Validator 层
DTO / VO 层
```

具体职责如下。

---

# 5. Controller 层

## 职责

Controller 只负责：

```text
接收 HTTP 请求
解析参数
调用 Service
返回 JSON 响应
```

Controller 不应该做：

```text
业务判断
Redis Key 拼接
JSON Schema 校验细节
Markdown 渲染
静态文件生成
图片存储细节
```

也就是说，Controller 是门卫，不是厨房大厨。

---

## 建议目录

```text
app/Controller/
├─ AuthController.php
├─ PostController.php
├─ TagController.php
├─ CategoryController.php
├─ ImageController.php
├─ ConfigController.php
├─ StaticGenerateController.php
├─ MaintenanceController.php
└─ BackupController.php
```

---

## 示例职责

### PostController

```text
POST   /api/posts
PUT    /api/posts/{id}
POST   /api/posts/{id}/draft
POST   /api/posts/{id}/publish
POST   /api/posts/{id}/hide
DELETE /api/posts/{id}
GET    /api/posts
GET    /api/posts/{id}
```

它只调用：

```text
PostApplicationService
```

不直接访问 Redis。

---

# 6. Application Service 层

## 职责

Application Service 是业务流程编排层。

它负责把多个子服务串起来，例如：

```text
发布文章流程：
1. 校验权限
2. 校验文章字段
3. 处理 Markdown 图片
4. 生成 Post JSON
5. 写入 Redis
6. 调用静态生成
7. 更新索引
8. 返回发布结果
```

这些流程不应该写在 Controller 中，而应该写在 Service。

---

## 建议目录

```text
app/Application/
├─ Auth/
│  └─ AuthApplicationService.php
├─ Post/
│  └─ PostApplicationService.php
├─ Tag/
│  └─ TagApplicationService.php
├─ Category/
│  └─ CategoryApplicationService.php
├─ Image/
│  └─ ImageApplicationService.php
├─ Config/
│  └─ ConfigApplicationService.php
├─ StaticGenerate/
│  └─ StaticGenerateApplicationService.php
└─ Maintenance/
   ├─ IndexRebuildApplicationService.php
   └─ BackupApplicationService.php
```

---

## 典型服务

### PostApplicationService

负责：

```text
创建文章
保存草稿
发布文章
编辑文章
隐藏文章
删除文章
```

它会调用：

```text
AuthService
PostValidator
MarkdownService
ImageApplicationService
PostRepository
IndexRepository
StaticGenerateApplicationService
GenerationTaskRepository
```

---

# 7. Domain 层

## 职责

Domain 层保存核心业务概念。

包括：

```text
Post
User
Tag
Category
ImageResource
GenerationTask
SystemConfig
```

这些不一定是传统 ORM Entity，因为我们不用关系数据库。它们更像：

```text
领域对象
JSON 文档模型
业务规则载体
```

---

## 建议目录

```text
app/Domain/
├─ Post/
│  ├─ Post.php
│  ├─ PostStatus.php
│  ├─ PostVisibility.php
│  └─ PostPolicy.php
├─ User/
│  ├─ User.php
│  ├─ UserRole.php
│  └─ UserStatus.php
├─ Tag/
│  └─ Tag.php
├─ Category/
│  └─ Category.php
├─ Image/
│  ├─ ImageResource.php
│  └─ ImageStorageType.php
├─ StaticGenerate/
│  ├─ GenerationTask.php
│  ├─ GenerationTaskStatus.php
│  └─ GenerationTaskType.php
└─ Config/
   └─ SystemConfig.php
```

---

## 示例：PostStatus

```text
draft
published_pending_generate
published
hidden
deleted
```

这类枚举不要到处写字符串，应该集中定义。

否则后面代码里会长出：

```text
publish
published
Published
pubished
```

最后系统会进入拼写地狱。

---

# 8. Validator 层

## 职责

Validator 负责校验。

包括：

```text
JSON Schema 校验
业务字段校验
权限前置校验
Markdown 安全过滤
配置合法性校验
slug 合法性校验
```

---

## 建议目录

```text
app/Validator/
├─ JsonSchemaValidator.php
├─ PostValidator.php
├─ UserValidator.php
├─ TagValidator.php
├─ CategoryValidator.php
├─ ImageValidator.php
├─ ConfigValidator.php
├─ SlugValidator.php
└─ MarkdownSecurityValidator.php
```

---

## 示例：PostValidator 负责

```text
标题发布时不能为空
正文发布时不能为空
slug 必须合法
slug 必须唯一
tag_ids 必须有效
category_id 必须有效
version 必须一致
status 必须合法
```

---

# 9. Repository 层

## 职责

Repository 是 Redis 访问层。

它负责：

```text
生成 Redis Key
读写 JSON
维护索引
封装 Redis 类型
隐藏 Redis 操作细节
```

Service 不应该直接写 Redis 命令。

---

## 建议目录

```text
app/Repository/
├─ UserRepository.php
├─ PostRepository.php
├─ TagRepository.php
├─ CategoryRepository.php
├─ ImageRepository.php
├─ ConfigRepository.php
├─ PostStatsRepository.php
├─ GenerationTaskRepository.php
├─ StaticPageMetaRepository.php
├─ BackupTaskRepository.php
└─ IndexRepository.php
```

---

## 关键 Repository

### PostRepository

负责：

```text
findById
save
delete
updateStatus
findBySlug
saveSlugMapping
removeSlugMapping
listByAuthor
listByStatus
```

### IndexRepository

负责：

```text
addPublishedPost
removePublishedPost
addPostToTagIndex
removePostFromTagIndex
addPostToCategoryIndex
removePostFromCategoryIndex
rebuildAllIndexes
```

### ConfigRepository

负责：

```text
getSystemConfig
saveSystemConfig
getImageStorageConfig
getStaticGenerateConfig
```

---

# 10. RedisKeyBuilder

这是整个系统里非常关键的基础类。

## 职责

```text
统一生成所有 Redis Key
避免业务层手写 Key
避免用户输入污染 Key
集中管理命名空间
```

---

## 建议目录

```text
app/Infrastructure/Redis/
├─ RedisKeyBuilder.php
├─ RedisJsonStore.php
└─ RedisLock.php
```

---

## 示例方法

```php
final class RedisKeyBuilder
{
    public function postData(string $postId): string {}

    public function postSlug(string $slug): string {}

    public function publishedPostIndex(): string {}

    public function tagData(string $tagId): string {}

    public function tagPostIndex(string $tagId): string {}

    public function categoryData(string $categoryId): string {}

    public function categoryPostIndex(string $categoryId): string {}

    public function generationTask(string $taskId): string {}

    public function staticGenerateAllLock(): string {}
}
```

---

# 11. Generator 层

## 职责

Generator 层专门负责静态生成。

包括：

```text
生成文章页
生成首页
生成标签页
生成分类页
生成归档页
生成 sitemap
生成 RSS
生成 404 / 410 页面
全站重建
增量生成
```

---

## 建议目录

```text
app/Generator/
├─ StaticGenerator.php
├─ PostPageGenerator.php
├─ IndexPageGenerator.php
├─ TagPageGenerator.php
├─ CategoryPageGenerator.php
├─ ArchivePageGenerator.php
├─ SitemapGenerator.php
├─ RssGenerator.php
├─ ErrorPageGenerator.php
├─ TemplateRenderer.php
├─ MarkdownRenderer.php
└─ StaticFileWriter.php
```

---

## Generator 不应该负责

```text
登录权限
后台 API 响应
Redis Key 细节
用户管理
图片上传
```

它只管一件事：

```text
拿数据，套模板，写文件。
```

像一台安静的页面铸造机。

---

# 12. Storage 层

## 职责

Storage 层负责文件和外部存储。

包括：

```text
本地图片保存
外部对象存储上传
静态 HTML 文件写入
备份文件写入
恢复文件读取
```

---

## 建议目录

```text
app/Storage/
├─ ImageStorageInterface.php
├─ LocalImageStorage.php
├─ ObjectImageStorage.php
├─ StaticFileStorage.php
├─ BackupStorage.php
└─ StoragePathSanitizer.php
```

---

## 图片存储接口

```php
interface ImageStorageInterface
{
    public function save(ImageUpload $upload): StoredImage;
}
```

两个实现：

```text
LocalImageStorage
ObjectImageStorage
```

由系统配置决定使用哪个。

---

# 13. Infrastructure 层

## 职责

Infrastructure 层是外部技术细节。

包括：

```text
Redis 客户端
文件系统
对象存储 SDK
CDN SDK
日志
配置读取
队列
锁
时间服务
ID 生成
```

---

## 建议目录

```text
app/Infrastructure/
├─ Redis/
│  ├─ RedisClient.php
│  ├─ RedisKeyBuilder.php
│  ├─ RedisJsonStore.php
│  └─ RedisLock.php
├─ FileSystem/
│  ├─ AtomicFileWriter.php
│  └─ PathResolver.php
├─ ObjectStorage/
│  ├─ ObjectStorageClientInterface.php
│  └─ S3ObjectStorageClient.php
├─ Cdn/
│  ├─ CdnPurgeService.php
│  └─ NullCdnPurgeService.php
├─ Id/
│  └─ RedisSequenceIdGenerator.php
└─ Clock/
   └─ Clock.php
```

---

# 14. DTO / Request / Response 层

## 职责

DTO 用于在层与层之间传递结构化数据。

不要把原始请求数组到处传。

---

## 建议目录

```text
app/DTO/
├─ Auth/
│  ├─ LoginRequest.php
│  └─ LoginResult.php
├─ Post/
│  ├─ SaveDraftCommand.php
│  ├─ PublishPostCommand.php
│  ├─ UpdatePostCommand.php
│  └─ PostResult.php
├─ Image/
│  ├─ ImageUploadCommand.php
│  └─ ImageUploadResult.php
├─ StaticGenerate/
│  ├─ GeneratePostCommand.php
│  ├─ GenerateAllCommand.php
│  └─ GenerationResult.php
└─ Common/
   ├─ PageRequest.php
   └─ PageResult.php
```

---

# 15. 推荐后端目录总结构

```text
app/
├─ Controller/
│  ├─ AuthController.php
│  ├─ PostController.php
│  ├─ TagController.php
│  ├─ CategoryController.php
│  ├─ ImageController.php
│  ├─ ConfigController.php
│  ├─ StaticGenerateController.php
│  └─ MaintenanceController.php
│
├─ Application/
│  ├─ Auth/
│  ├─ Post/
│  ├─ Tag/
│  ├─ Category/
│  ├─ Image/
│  ├─ Config/
│  ├─ StaticGenerate/
│  └─ Maintenance/
│
├─ Domain/
│  ├─ Post/
│  ├─ User/
│  ├─ Tag/
│  ├─ Category/
│  ├─ Image/
│  ├─ Config/
│  └─ StaticGenerate/
│
├─ Repository/
│  ├─ PostRepository.php
│  ├─ UserRepository.php
│  ├─ TagRepository.php
│  ├─ CategoryRepository.php
│  ├─ ImageRepository.php
│  ├─ ConfigRepository.php
│  ├─ IndexRepository.php
│  └─ GenerationTaskRepository.php
│
├─ Validator/
│  ├─ JsonSchemaValidator.php
│  ├─ PostValidator.php
│  ├─ TagValidator.php
│  ├─ CategoryValidator.php
│  ├─ ImageValidator.php
│  ├─ ConfigValidator.php
│  └─ MarkdownSecurityValidator.php
│
├─ Generator/
│  ├─ StaticGenerator.php
│  ├─ PostPageGenerator.php
│  ├─ IndexPageGenerator.php
│  ├─ TagPageGenerator.php
│  ├─ CategoryPageGenerator.php
│  ├─ ArchivePageGenerator.php
│  ├─ SitemapGenerator.php
│  ├─ RssGenerator.php
│  ├─ MarkdownRenderer.php
│  ├─ TemplateRenderer.php
│  └─ StaticFileWriter.php
│
├─ Storage/
│  ├─ ImageStorageInterface.php
│  ├─ LocalImageStorage.php
│  ├─ ObjectImageStorage.php
│  ├─ StaticFileStorage.php
│  └─ BackupStorage.php
│
├─ Infrastructure/
│  ├─ Redis/
│  ├─ FileSystem/
│  ├─ ObjectStorage/
│  ├─ Cdn/
│  ├─ Id/
│  └─ Clock/
│
└─ DTO/
   ├─ Auth/
   ├─ Post/
   ├─ Image/
   ├─ StaticGenerate/
   └─ Common/
```

---

# 16. 核心调用链示例：发布文章

```text
PostController::publish()
    ↓
PostApplicationService::publishPost()
    ↓
AuthService::assertCanPublish()
    ↓
PostValidator::validatePublish()
    ↓
MarkdownRenderer / MarkdownSecurityValidator
    ↓
ImageApplicationService::processMarkdownImages()
    ↓
PostRepository::saveAsPendingGenerate()
    ↓
StaticGenerateApplicationService::generateForPost()
    ↓
PostPageGenerator::generate()
    ↓
IndexPageGenerator::generate()
    ↓
TagPageGenerator::generateAffected()
    ↓
CategoryPageGenerator::generateAffected()
    ↓
SitemapGenerator::generate()
    ↓
PostRepository::markPublished()
    ↓
IndexRepository::addPublishedPost()
    ↓
GenerationTaskRepository::markSuccess()
```

这条链路是系统主脉搏。

---

# 17. 核心调用链示例：游客访问文章

```text
游客
    ↓
CDN
    ↓
Nginx
    ↓
/public/articles/{slug}.html
    ↓
返回静态 HTML
```

如果开启阅读统计：

```text
浏览器 JS
    ↓
POST /api/posts/{id}/view
    ↓
PostStatsController
    ↓
PostStatsRepository::incrementViews()
```

这条链路不应该影响页面主加载速度。

---

# 18. 架构边界规则

## Controller 层规则

```text
1. 不写业务逻辑。
2. 不拼 Redis Key。
3. 不直接读写 Redis。
4. 不直接生成 HTML。
```

## Service 层规则

```text
1. 编排业务流程。
2. 可以调用多个 Repository / Generator / Validator。
3. 不直接拼 Redis Key。
4. 不关心底层 Redis 命令细节。
```

## Repository 层规则

```text
1. 封装 Redis 读写。
2. 维护 JSON 文档。
3. 维护 Redis 索引。
4. 所有 Key 由 RedisKeyBuilder 生成。
```

## Generator 层规则

```text
1. 只负责静态页面生成。
2. 不负责权限。
3. 不负责用户登录。
4. 不直接处理后台请求。
```

## Storage 层规则

```text
1. 负责文件和对象存储。
2. 所有路径必须安全处理。
3. 静态文件写入必须支持原子替换。
```

---

# 19. 这一阶段的结论

MVC / 分层架构设计完成后，系统已经从“业务模型”进入“代码组织模型”。

你现在已经知道：

```text
Controller 接请求
Application Service 编排业务
Domain 定义核心概念
Validator 负责校验
Repository 管 Redis
Generator 管静态 HTML
Storage 管图片和文件
Infrastructure 管底层技术
DTO 管数据传递
```

一句话总结：

> 赤羽博客框架的后端不是一个大 Controller 炒一锅 Redis，而是一座分层工坊：Controller 接单，Service 排产，Repository 管仓库，Generator 烘焙页面，Nginx/CDN 负责把成品送到用户面前。
