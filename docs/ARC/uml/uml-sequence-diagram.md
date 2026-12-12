# 赤羽博客框架：UML 时序图设计 V1

下面全部使用 **Mermaid sequenceDiagram**。

建议优先收录这 6 张：

```text
1. 发布文章时序图
2. 编辑已发布文章时序图
3. 游客访问静态文章页时序图
4. Markdown 图片处理时序图
5. 全站静态重建时序图
6. Redis 索引重建时序图
```

---

# 1. 发布文章时序图，核心主流程

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 作者/管理员
    participant Nuxt as Nuxt后台
    participant PostController as PostController
    participant PostService as PostApplicationService
    participant AuthService as AuthApplicationService
    participant PostValidator as PostValidator
    participant ImageService as ImageApplicationService
    participant PostRepo as PostRepository
    participant GenService as StaticGenerateApplicationService
    participant StaticGen as StaticGenerator
    participant TaskRepo as GenerationTaskRepository
    participant IndexRepo as IndexRepository
    participant Redis as Redis
    participant FileSystem as 静态文件目录
    participant CDN as CDN可选

    Admin->>Nuxt: 点击发布文章
    Nuxt->>PostController: POST /api/posts/{id}/publish
    PostController->>PostService: publishPost(postId, command)

    PostService->>AuthService: assertCanPublish(user, postId)
    AuthService-->>PostService: 权限通过

    PostService->>PostRepo: findById(postId)
    PostRepo->>Redis: GET post:data:{post_id}
    Redis-->>PostRepo: Post JSON
    PostRepo-->>PostService: Post

    PostService->>PostValidator: validatePublish(post)
    PostValidator-->>PostService: 校验通过

    PostService->>ImageService: processMarkdownImages(markdown, postId, option)
    ImageService-->>PostService: image_ids / updated_markdown

    PostService->>PostRepo: markPendingGenerate(postId)
    PostRepo->>Redis: SET post:data:{post_id}, status=published_pending_generate
    Redis-->>PostRepo: OK
    PostRepo-->>PostService: OK

    PostService->>TaskRepo: createGenerationTask(type=incremental_generate)
    TaskRepo->>Redis: SET gen:task:{task_id}
    Redis-->>TaskRepo: OK
    TaskRepo-->>PostService: taskId

    PostService->>GenService: generateIncremental(postId, taskId)
    GenService->>StaticGen: generatePostPage(postId)
    StaticGen->>PostRepo: findById(postId)
    PostRepo->>Redis: GET post:data:{post_id}
    Redis-->>PostRepo: Post JSON
    PostRepo-->>StaticGen: Post

    StaticGen->>FileSystem: writeAtomic /articles/{slug}.html
    FileSystem-->>StaticGen: 写入成功

    GenService->>StaticGen: generateIndexPages()
    StaticGen->>IndexRepo: getPublishedPosts()
    IndexRepo->>Redis: ZREVRANGE idx:post:published
    Redis-->>IndexRepo: post_id列表
    IndexRepo-->>StaticGen: post_id列表
    StaticGen->>FileSystem: writeAtomic /index.html
    FileSystem-->>StaticGen: 写入成功

    GenService->>StaticGen: generateAffectedTagPages()
    StaticGen->>FileSystem: writeAtomic /tags/{slug}/index.html
    FileSystem-->>StaticGen: 写入成功

    GenService->>StaticGen: generateAffectedCategoryPages()
    StaticGen->>FileSystem: writeAtomic /categories/{slug}/index.html
    FileSystem-->>StaticGen: 写入成功

    GenService->>StaticGen: generateArchivePages()
    StaticGen->>FileSystem: writeAtomic /archive/{year}/index.html
    FileSystem-->>StaticGen: 写入成功

    GenService->>StaticGen: generateSitemap()
    StaticGen->>FileSystem: writeAtomic /sitemap.xml
    FileSystem-->>StaticGen: 写入成功

    GenService-->>PostService: 静态生成成功

    PostService->>PostRepo: markPublished(postId)
    PostRepo->>Redis: SET post:data:{post_id}, status=published
    Redis-->>PostRepo: OK

    PostService->>IndexRepo: addPublishedPost(post)
    IndexRepo->>Redis: ZADD idx:post:published published_at post_id
    Redis-->>IndexRepo: OK

    PostService->>IndexRepo: updateSlugTagCategoryAuthorIndexes(post)
    IndexRepo->>Redis: SET slug:post:{slug}, ZADD tag/category/author indexes
    Redis-->>IndexRepo: OK

    PostService->>TaskRepo: markSuccess(taskId)
    TaskRepo->>Redis: SET gen:task:{task_id}, status=success
    Redis-->>TaskRepo: OK

    alt 启用CDN刷新
        PostService->>CDN: purgeUrls(文章页/首页/标签页/分类页/sitemap)
        CDN-->>PostService: 刷新结果
    end

    PostService-->>PostController: 发布成功
    PostController-->>Nuxt: JSON success
    Nuxt-->>Admin: 显示发布成功
```

---

# 2. 发布文章失败时序图，静态生成失败

这张很重要，因为静态生成架构最怕“Redis 已保存，但 HTML 没生成”。

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 作者/管理员
    participant Nuxt as Nuxt后台
    participant PostController as PostController
    participant PostService as PostApplicationService
    participant PostRepo as PostRepository
    participant GenService as StaticGenerateApplicationService
    participant StaticGen as StaticGenerator
    participant TaskRepo as GenerationTaskRepository
    participant Redis as Redis
    participant FileSystem as 静态文件目录

    Admin->>Nuxt: 点击发布文章
    Nuxt->>PostController: POST /api/posts/{id}/publish
    PostController->>PostService: publishPost(postId, command)

    PostService->>PostRepo: markPendingGenerate(postId)
    PostRepo->>Redis: SET status=published_pending_generate
    Redis-->>PostRepo: OK

    PostService->>TaskRepo: createGenerationTask()
    TaskRepo->>Redis: SET gen:task:{task_id}, status=running
    Redis-->>TaskRepo: OK

    PostService->>GenService: generateIncremental(postId, taskId)
    GenService->>StaticGen: generatePostPage(postId)

    StaticGen->>FileSystem: writeAtomic /articles/{slug}.html
    FileSystem-->>StaticGen: 写入失败

    StaticGen-->>GenService: 抛出生成异常
    GenService-->>PostService: generation failed

    PostService->>PostRepo: markGenerationFailed(postId)
    PostRepo->>Redis: SET static.generation_status=failed
    Redis-->>PostRepo: OK

    PostService->>TaskRepo: markFailed(taskId, errors)
    TaskRepo->>Redis: SET gen:task:{task_id}, status=failed
    Redis-->>TaskRepo: OK

    PostService-->>PostController: 返回 GENERATION_FAILED
    PostController-->>Nuxt: 发布失败，文章未正式 published
    Nuxt-->>Admin: 显示“静态生成失败，可重试”
```

核心规则：

```text
published_pending_generate 不进入 published 索引。
静态 HTML 生成失败时，游客不会看到半成品文章。
```

---

# 3. 编辑已发布文章时序图

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 作者/管理员
    participant Nuxt as Nuxt后台
    participant PostController as PostController
    participant PostService as PostApplicationService
    participant AuthService as AuthApplicationService
    participant PostValidator as PostValidator
    participant ImageService as ImageApplicationService
    participant PostRepo as PostRepository
    participant IndexRepo as IndexRepository
    participant GenService as StaticGenerateApplicationService
    participant Redis as Redis
    participant FileSystem as 静态文件目录
    participant CDN as CDN可选

    Admin->>Nuxt: 编辑已发布文章并保存
    Nuxt->>PostController: PUT /api/posts/{id}
    PostController->>PostService: updatePost(postId, command)

    PostService->>AuthService: assertCanEdit(user, postId)
    AuthService-->>PostService: 权限通过

    PostService->>PostRepo: findById(postId)
    PostRepo->>Redis: GET post:data:{post_id}
    Redis-->>PostRepo: oldPost
    PostRepo-->>PostService: oldPost

    PostService->>PostValidator: validateVersion(oldPost, command.version)
    PostValidator-->>PostService: version一致

    PostService->>PostValidator: validateUpdate(command)
    PostValidator-->>PostService: 字段合法

    PostService->>ImageService: processMarkdownImages(markdown, postId, option)
    ImageService-->>PostService: updatedMarkdown / imageIds

    PostService->>PostRepo: save(newPost with version+1)
    PostRepo->>Redis: SET post:data:{post_id}
    Redis-->>PostRepo: OK

    alt slug变化
        PostService->>IndexRepo: updateSlugMapping(oldSlug, newSlug, postId)
        IndexRepo->>Redis: DEL slug:post:{oldSlug}, SET slug:post:{newSlug}
        Redis-->>IndexRepo: OK
    end

    alt 标签变化
        PostService->>IndexRepo: updateTagPostIndexes(postId, oldTags, newTags)
        IndexRepo->>Redis: ZREM old tag indexes / ZADD new tag indexes
        Redis-->>IndexRepo: OK
    end

    alt 分类变化
        PostService->>IndexRepo: updateCategoryPostIndex(postId, oldCategory, newCategory)
        IndexRepo->>Redis: ZREM old category / ZADD new category
        Redis-->>IndexRepo: OK
    end

    alt 文章已发布
        PostService->>GenService: generateIncremental(postId, reason=edit_post)
        GenService->>FileSystem: 更新文章页/首页/标签页/分类页/归档页/sitemap
        FileSystem-->>GenService: 生成成功
    end

    alt 启用CDN刷新
        PostService->>CDN: purgeUrls(受影响URL)
        CDN-->>PostService: 刷新结果
    end

    PostService-->>PostController: 编辑成功
    PostController-->>Nuxt: JSON success
    Nuxt-->>Admin: 显示保存成功
```

---

# 4. 游客访问静态文章页时序图

这张图非常短，但它是性能强的根源。

```mermaid
sequenceDiagram
    autonumber

    actor Visitor as 游客
    participant Browser as 浏览器
    participant CDN as CDN
    participant Nginx as Nginx
    participant StaticFiles as public静态目录
    participant Hyperf as Hyperf API可选

    Visitor->>Browser: 打开 /articles/my-first-post.html
    Browser->>CDN: GET /articles/my-first-post.html

    alt CDN命中
        CDN-->>Browser: 返回 article.html
    else CDN未命中
        CDN->>Nginx: 回源请求 article.html
        Nginx->>StaticFiles: 读取 /public/articles/my-first-post.html
        StaticFiles-->>Nginx: HTML文件
        Nginx-->>CDN: 返回 HTML
        CDN-->>Browser: 缓存并返回 HTML
    end

    Browser-->>Visitor: 展示文章页面

    opt 启用阅读统计
        Browser->>Hyperf: POST /api/posts/{id}/view
        Hyperf-->>Browser: 204 No Content
    end
```

核心说明：

```text
游客主访问链路不经过 Redis。
游客主访问链路不经过 Hyperf 动态渲染。
Nginx/CDN 直接返回静态 HTML。
```

---

# 5. Markdown 图片处理时序图

```mermaid
sequenceDiagram
    autonumber

    participant PostService as PostApplicationService
    participant ImageService as ImageApplicationService
    participant Extractor as MarkdownImageExtractor
    participant ConfigRepo as ConfigRepository
    participant Resolver as ImageStorageResolver
    participant Validator as ImageValidator
    participant LocalStorage as LocalImageStorage
    participant ObjectStorage as ObjectImageStorage
    participant ImageRepo as ImageRepository
    participant IndexRepo as IndexRepository
    participant Redis as Redis
    participant FS as 本地文件系统
    participant OSS as 外部对象存储

    PostService->>ImageService: processMarkdownImages(markdown, postId, option)

    ImageService->>Extractor: extract(markdown)
    Extractor-->>ImageService: imageRefs[]

    alt 没有图片
        ImageService-->>PostService: 原 Markdown + 空 image_ids
    else 存在图片
        ImageService->>ConfigRepo: getSystemConfig()
        ConfigRepo->>Redis: GET config:system
        Redis-->>ConfigRepo: SystemConfig JSON
        ConfigRepo-->>ImageService: image_storage config

        ImageService->>Resolver: resolve(option, config)
        Resolver-->>ImageService: local 或 external

        loop 每一张图片
            ImageService->>Validator: validateMimeType / validateSize
            Validator-->>ImageService: 校验通过

            alt local
                ImageService->>LocalStorage: save(image)
                LocalStorage->>FS: 写入图片文件
                FS-->>LocalStorage: 写入成功
                LocalStorage-->>ImageService: StoredImage(public_url, local_path)
            else external
                ImageService->>ObjectStorage: save(image)
                ObjectStorage->>OSS: 上传图片
                OSS-->>ObjectStorage: object_key / public_url
                ObjectStorage-->>ImageService: StoredImage(public_url, object_key)
            end

            ImageService->>ImageRepo: save(ImageResource)
            ImageRepo->>Redis: SET image:data:{image_id}
            Redis-->>ImageRepo: OK

            ImageService->>IndexRepo: addImageToPost(postId, imageId)
            IndexRepo->>Redis: SADD idx:post:{post_id}:images image_id
            Redis-->>IndexRepo: OK
        end

        ImageService->>Extractor: replace(markdown, imageMap)
        Extractor-->>ImageService: updatedMarkdown
        ImageService-->>PostService: updatedMarkdown + image_ids
    end
```

---

# 6. 全站静态重建时序图

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 管理员
    participant Nuxt as Nuxt后台
    participant Controller as StaticGenerateController
    participant GenService as StaticGenerateApplicationService
    participant TaskRepo as GenerationTaskRepository
    participant Lock as RedisLock
    participant StaticGen as StaticGenerator
    participant PostRepo as PostRepository
    participant TagRepo as TagRepository
    participant CategoryRepo as CategoryRepository
    participant IndexRepo as IndexRepository
    participant Redis as Redis
    participant FileSystem as 静态文件目录
    participant CDN as CDN可选

    Admin->>Nuxt: 点击全站重建
    Nuxt->>Controller: POST /api/static/generate/all
    Controller->>GenService: generateAll()

    GenService->>Lock: acquire(lock:static:generate_all)
    Lock->>Redis: SET NX EX lock
    Redis-->>Lock: OK
    Lock-->>GenService: 获取锁成功

    GenService->>TaskRepo: createTask(type=generate_all)
    TaskRepo->>Redis: SET gen:task:{task_id}, status=running
    Redis-->>TaskRepo: OK

    GenService->>IndexRepo: getAllPublishedPostIds()
    IndexRepo->>Redis: ZREVRANGE idx:post:published
    Redis-->>IndexRepo: post_id列表
    IndexRepo-->>GenService: post_id列表

    GenService->>PostRepo: mget(post_ids)
    PostRepo->>Redis: MGET post:data:{ids}
    Redis-->>PostRepo: Post JSON 列表
    PostRepo-->>GenService: posts

    GenService->>TagRepo: listAllActive()
    TagRepo->>Redis: ZRANGE idx:tag:all + MGET tag:data
    Redis-->>TagRepo: tags
    TagRepo-->>GenService: tags

    GenService->>CategoryRepo: listAllActive()
    CategoryRepo->>Redis: ZRANGE idx:category:all + MGET category:data
    Redis-->>CategoryRepo: categories
    CategoryRepo-->>GenService: categories

    GenService->>StaticGen: generateAll(posts, tags, categories)

    loop 每篇 published 文章
        StaticGen->>FileSystem: writeAtomic /articles/{slug}.html
        FileSystem-->>StaticGen: OK
    end

    StaticGen->>FileSystem: writeAtomic /index.html and /page/{n}/index.html
    FileSystem-->>StaticGen: OK

    loop 每个有文章的标签
        StaticGen->>FileSystem: writeAtomic /tags/{slug}/index.html
        FileSystem-->>StaticGen: OK
    end

    loop 每个有文章的分类
        StaticGen->>FileSystem: writeAtomic /categories/{slug}/index.html
        FileSystem-->>StaticGen: OK
    end

    StaticGen->>FileSystem: writeAtomic /archive/{year}/index.html
    FileSystem-->>StaticGen: OK

    StaticGen->>FileSystem: writeAtomic /sitemap.xml
    FileSystem-->>StaticGen: OK

    StaticGen->>FileSystem: writeAtomic /rss.xml
    FileSystem-->>StaticGen: OK

    StaticGen->>FileSystem: writeAtomic /404.html
    FileSystem-->>StaticGen: OK

    GenService->>TaskRepo: markSuccess(taskId, report)
    TaskRepo->>Redis: SET gen:task:{task_id}, status=success
    Redis-->>TaskRepo: OK

    opt 启用 CDN 全站刷新
        GenService->>CDN: purgeAll 或 purgeUrls
        CDN-->>GenService: 刷新结果
    end

    GenService->>Lock: release(lock:static:generate_all)
    Lock->>Redis: DEL lock
    Redis-->>Lock: OK

    GenService-->>Controller: 全站重建结果
    Controller-->>Nuxt: JSON success
    Nuxt-->>Admin: 显示重建报告
```

---

# 7. Redis 索引重建时序图

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 管理员
    participant Nuxt as Nuxt后台
    participant Controller as MaintenanceController
    participant Maintenance as MaintenanceApplicationService
    participant Rebuild as IndexRebuildService
    participant Lock as RedisLock
    participant PostRepo as PostRepository
    participant TagRepo as TagRepository
    participant CategoryRepo as CategoryRepository
    participant ImageRepo as ImageRepository
    participant IndexRepo as IndexRepository
    participant Redis as Redis

    Admin->>Nuxt: 点击 Redis 索引重建
    Nuxt->>Controller: POST /api/maintenance/rebuild-index
    Controller->>Maintenance: rebuildIndex()

    Maintenance->>Lock: acquire(lock:index:rebuild)
    Lock->>Redis: SET NX EX lock
    Redis-->>Lock: OK
    Lock-->>Maintenance: 获取锁成功

    Maintenance->>Rebuild: rebuildAll()

    Rebuild->>IndexRepo: clearRebuildableIndexes()
    IndexRepo->>Redis: DEL idx:post:published / idx:tag:* / idx:category:* / slug maps...
    Redis-->>IndexRepo: OK

    Rebuild->>PostRepo: listAllPosts()
    PostRepo->>Redis: ZRANGE idx:post:all + MGET post:data
    Redis-->>PostRepo: 所有文章 JSON
    PostRepo-->>Rebuild: posts

    loop 每篇文章
        Rebuild->>Rebuild: 校验 Post JSON 基础字段

        alt JSON非法
            Rebuild->>Rebuild: 记录错误并跳过
        else JSON合法
            Rebuild->>IndexRepo: rebuildPostBaseIndexes(post)
            IndexRepo->>Redis: ZADD idx:post:all / idx:post:status:{status}
            Redis-->>IndexRepo: OK

            alt status == published
                Rebuild->>IndexRepo: addPublishedPost(post)
                IndexRepo->>Redis: ZADD idx:post:published
                Redis-->>IndexRepo: OK

                Rebuild->>IndexRepo: rebuildSlugMapping(post)
                IndexRepo->>Redis: SET slug:post:{slug}
                Redis-->>IndexRepo: OK

                Rebuild->>IndexRepo: rebuildTagIndexes(post)
                IndexRepo->>Redis: ZADD idx:tag:{tag_id}:posts
                Redis-->>IndexRepo: OK

                Rebuild->>IndexRepo: rebuildCategoryIndex(post)
                IndexRepo->>Redis: ZADD idx:category:{category_id}:posts
                Redis-->>IndexRepo: OK
            end

            Rebuild->>IndexRepo: rebuildAuthorIndex(post)
            IndexRepo->>Redis: ZADD idx:author:{author_id}:posts
            Redis-->>IndexRepo: OK

            Rebuild->>IndexRepo: rebuildPostImageIndex(post)
            IndexRepo->>Redis: SADD idx:post:{post_id}:images
            Redis-->>IndexRepo: OK
        end
    end

    Rebuild->>TagRepo: listAllTags()
    TagRepo->>Redis: MGET tag:data
    Redis-->>TagRepo: tags
    TagRepo-->>Rebuild: tags

    Rebuild->>CategoryRepo: listAllCategories()
    CategoryRepo->>Redis: MGET category:data
    Redis-->>CategoryRepo: categories
    CategoryRepo-->>Rebuild: categories

    Rebuild-->>Maintenance: 重建报告

    Maintenance->>Lock: release(lock:index:rebuild)
    Lock->>Redis: DEL lock
    Redis-->>Lock: OK

    Maintenance-->>Controller: 返回重建报告
    Controller-->>Nuxt: JSON success
    Nuxt-->>Admin: 显示索引重建结果
```

---

# 8. 备份流程时序图

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 管理员
    participant Nuxt as Nuxt后台
    participant Controller as MaintenanceController
    participant Maintenance as MaintenanceApplicationService
    participant Backup as BackupService
    participant UserRepo as UserRepository
    participant PostRepo as PostRepository
    participant TagRepo as TagRepository
    participant CategoryRepo as CategoryRepository
    participant ImageRepo as ImageRepository
    participant ConfigRepo as ConfigRepository
    participant BackupStorage as BackupStorage
    participant Redis as Redis
    participant FS as 文件系统

    Admin->>Nuxt: 点击数据备份
    Nuxt->>Controller: POST /api/maintenance/backup
    Controller->>Maintenance: backup()

    Maintenance->>Backup: backupAll()

    Backup->>UserRepo: listAll()
    UserRepo->>Redis: ZRANGE idx:user:all + MGET user:data
    Redis-->>UserRepo: users
    UserRepo-->>Backup: users

    Backup->>PostRepo: listAllPosts()
    PostRepo->>Redis: ZRANGE idx:post:all + MGET post:data
    Redis-->>PostRepo: posts
    PostRepo-->>Backup: posts

    Backup->>TagRepo: listAll()
    TagRepo->>Redis: ZRANGE idx:tag:all + MGET tag:data
    Redis-->>TagRepo: tags
    TagRepo-->>Backup: tags

    Backup->>CategoryRepo: listAll()
    CategoryRepo->>Redis: ZRANGE idx:category:all + MGET category:data
    Redis-->>CategoryRepo: categories
    CategoryRepo-->>Backup: categories

    Backup->>ImageRepo: listAll()
    ImageRepo->>Redis: ZRANGE idx:image:all + MGET image:data
    Redis-->>ImageRepo: images
    ImageRepo-->>Backup: images

    Backup->>ConfigRepo: getSystemConfig()
    ConfigRepo->>Redis: GET config:system
    Redis-->>ConfigRepo: config
    ConfigRepo-->>Backup: config

    opt 包含本地图片文件
        Backup->>FS: 读取 /storage/images
        FS-->>Backup: 图片文件列表
    end

    Backup->>BackupStorage: createBackupArchive(JSON数据 + 图片文件)
    BackupStorage-->>Backup: backup_file

    Backup-->>Maintenance: 备份结果
    Maintenance-->>Controller: 返回 backup_file
    Controller-->>Nuxt: JSON success
    Nuxt-->>Admin: 显示备份成功
```

---

# 9. 数据恢复时序图

```mermaid
sequenceDiagram
    autonumber

    actor Admin as 管理员
    participant Nuxt as Nuxt后台
    participant Controller as MaintenanceController
    participant Maintenance as MaintenanceApplicationService
    participant Restore as RestoreService
    participant BackupStorage as BackupStorage
    participant UserRepo as UserRepository
    participant PostRepo as PostRepository
    participant TagRepo as TagRepository
    participant CategoryRepo as CategoryRepository
    participant ImageRepo as ImageRepository
    participant ConfigRepo as ConfigRepository
    participant Rebuild as IndexRebuildService
    participant GenService as StaticGenerateApplicationService
    participant Redis as Redis
    participant FS as 文件系统

    Admin->>Nuxt: 选择备份文件并恢复
    Nuxt->>Controller: POST /api/maintenance/restore
    Controller->>Maintenance: restore(command)

    Maintenance->>Restore: precheck(backupFile)
    Restore->>BackupStorage: readBackupArchive(backupFile)
    BackupStorage-->>Restore: 备份内容

    Restore->>Restore: 校验格式和 schema_version

    alt 预检查失败
        Restore-->>Maintenance: precheck failed
        Maintenance-->>Controller: 返回恢复失败
        Controller-->>Nuxt: JSON error
        Nuxt-->>Admin: 显示失败原因
    else 预检查通过
        Maintenance->>Restore: restoreAll()

        Restore->>UserRepo: restoreUsers(users)
        UserRepo->>Redis: SET user:data / username / email indexes
        Redis-->>UserRepo: OK

        Restore->>PostRepo: restorePosts(posts)
        PostRepo->>Redis: SET post:data
        Redis-->>PostRepo: OK

        Restore->>TagRepo: restoreTags(tags)
        TagRepo->>Redis: SET tag:data
        Redis-->>TagRepo: OK

        Restore->>CategoryRepo: restoreCategories(categories)
        CategoryRepo->>Redis: SET category:data
        Redis-->>CategoryRepo: OK

        Restore->>ImageRepo: restoreImagesMeta(images)
        ImageRepo->>Redis: SET image:data
        Redis-->>ImageRepo: OK

        Restore->>ConfigRepo: saveSystemConfig(config)
        ConfigRepo->>Redis: SET config:system
        Redis-->>ConfigRepo: OK

        opt 恢复本地图片文件
            Restore->>FS: 写入 /storage/images
            FS-->>Restore: OK
        end

        Maintenance->>Rebuild: rebuildAll()
        Rebuild-->>Maintenance: Redis索引重建报告

        Maintenance->>GenService: generateAll()
        GenService-->>Maintenance: 静态全站重建报告

        Maintenance-->>Controller: 恢复成功报告
        Controller-->>Nuxt: JSON success
        Nuxt-->>Admin: 显示恢复成功
    end
```

---

# 10. 时序图阶段结论

这组时序图覆盖了赤羽博客框架最关键的运行链路：

```text
1. 发布文章：
   后台 API → Redis JSON → 静态生成 → 索引更新 → CDN 刷新

2. 编辑文章：
   乐观锁校验 → Redis 更新 → 关联页面增量生成

3. 游客访问：
   CDN / Nginx 直接返回静态 HTML

4. 图片处理：
   Markdown 提取 → 本地/外部存储 → Redis 图片元信息

5. 全站重建：
   Redis JSON 批量读取 → 全量静态页面生成

6. 索引重建：
   以 Post JSON 为真源重建 Redis 索引

7. 备份恢复：
   JSON 数据导出/导入 → 索引重建 → 静态重建
```

下一步建议做 **UML 状态图**，重点画：

```text
1. 文章状态图
2. 静态生成任务状态图
3. 图片资源状态图
4. 用户状态图
```

其中最重要的是 **文章状态图**，因为它直接决定文章能不能进入 published 索引、能不能生成静态页面、能不能被游客访问。
