# 赤羽博客框架：测试用例 / TDD 设计 V1

## 0. 当前进度

我们已经完成：

```text
1. 需求分析
2. DFD 数据流图
3. 数据字典
4. E-R 图 / Redis JSON 实体关系图
5. 功能分解图
6. Mini-Spec 处理说明
7. Mermaid 业务流程图
8. Redis Key 详细设计
9. JSON Schema 详细设计
10. 静态生成系统设计
11. MVC / 分层架构设计
12. 后台 API 接口设计
13. UML 类图
14. UML 时序图
15. UML 状态图
```

现在做：

```text
16. 测试用例 / TDD 设计
```

这一阶段的目标是：

> 把业务规则、状态流转、Redis 索引一致性、静态生成结果、安全校验变成可测试的清单。

---

# 1. 测试分层

建议测试分成 5 层。

```text
1. 单元测试 Unit Test
2. 服务测试 Service Test
3. Repository 测试
4. API 测试
5. 集成 / 端到端测试 Integration / E2E
```

对应关系：

| 测试层级          | 测什么           | 示例                          |
| ------------- | ------------- | --------------------------- |
| 单元测试          | 单个类、单个规则      | PostValidator、SlugValidator |
| Service 测试    | 一个业务流程        | 发布文章、隐藏文章                   |
| Repository 测试 | Redis Key 和索引 | published 索引、slug 映射        |
| API 测试        | HTTP 接口       | `/api/posts/{id}/publish`   |
| 集成测试          | 多模块协作         | 发布文章后生成 HTML 并可被 Nginx 访问   |

---

# 2. TDD 总原则

```text
先写失败测试
再写最小实现
再重构
```

也就是：

```text
Red → Green → Refactor
```

对赤羽博客框架来说，不必所有代码都严格 TDD，但这些核心部分必须测试优先：

```text
1. 文章发布流程
2. 文章状态流转
3. Redis 索引一致性
4. 静态 HTML 生成
5. slug 唯一性
6. JSON Schema 校验
7. 权限控制
8. 图片存储决策
9. 隐藏 / 删除文章后的静态页处理
10. 全站重建
```

这些地方是系统的承重梁，不能靠“感觉差不多”。

---

# 3. 测试目录建议

如果使用 Pest / PHPUnit，可以设计成：

```text
tests/
├─ Unit/
│  ├─ Domain/
│  │  ├─ PostStatusTest.php
│  │  ├─ UserRoleTest.php
│  │  └─ GenerationTaskStatusTest.php
│  │
│  ├─ Validator/
│  │  ├─ PostValidatorTest.php
│  │  ├─ JsonSchemaValidatorTest.php
│  │  ├─ SlugValidatorTest.php
│  │  ├─ ConfigValidatorTest.php
│  │  └─ MarkdownSecurityValidatorTest.php
│  │
│  └─ Infrastructure/
│     ├─ RedisKeyBuilderTest.php
│     └─ StaticPathResolverTest.php
│
├─ Feature/
│  ├─ Api/
│  │  ├─ AuthApiTest.php
│  │  ├─ PostApiTest.php
│  │  ├─ TagApiTest.php
│  │  ├─ CategoryApiTest.php
│  │  ├─ ImageApiTest.php
│  │  ├─ ConfigApiTest.php
│  │  └─ StaticGenerateApiTest.php
│  │
│  ├─ Service/
│  │  ├─ PublishPostServiceTest.php
│  │  ├─ EditPostServiceTest.php
│  │  ├─ HidePostServiceTest.php
│  │  ├─ DeletePostServiceTest.php
│  │  └─ StaticGenerateServiceTest.php
│  │
│  └─ Repository/
│     ├─ PostRepositoryTest.php
│     ├─ IndexRepositoryTest.php
│     ├─ TagRepositoryTest.php
│     └─ CategoryRepositoryTest.php
│
└─ Integration/
   ├─ PublishAndGenerateStaticPageTest.php
   ├─ RebuildIndexAndGenerateAllTest.php
   ├─ BackupAndRestoreTest.php
   └─ NginxStaticServingTest.php
```

---

# 4. 核心测试对象清单

## 必须重点测试

```text
PostApplicationService
StaticGenerateApplicationService
IndexRepository
PostRepository
JsonSchemaValidator
PostValidator
SlugValidator
ConfigValidator
StaticFileWriter
RedisKeyBuilder
```

## 第二优先级

```text
ImageApplicationService
MarkdownSecurityValidator
TagApplicationService
CategoryApplicationService
MaintenanceApplicationService
BackupService
RestoreService
```

---

# 5. 文章状态测试

## 5.1 草稿创建测试

```text
用例编号：
TC-POST-001

名称：
创建文章时默认状态为 draft

前置条件：
用户已登录，角色为 author

输入：
标题、Markdown 正文、标签、分类

期望：
1. 文章 JSON 被写入 Redis
2. status = draft
3. 文章进入 idx:post:all
4. 文章进入 idx:post:status:draft
5. 文章不进入 idx:post:published
6. 不生成静态 HTML
```

---

## 5.2 草稿发布成功测试

```text
用例编号：
TC-POST-002

名称：
发布草稿成功后文章进入 published 状态

前置条件：
存在 draft 文章

输入：
POST /api/posts/{id}/publish

期望：
1. 文章先进入 published_pending_generate
2. 静态文章页生成成功
3. 首页生成成功
4. 标签页生成成功
5. 分类页生成成功
6. 归档页生成成功
7. sitemap 生成成功
8. 文章最终状态为 published
9. 文章进入 idx:post:published
10. 返回 public_url
```

---

## 5.3 静态生成失败时不得 published

```text
用例编号：
TC-POST-003

名称：
静态生成失败时文章不能进入 published 状态

前置条件：
存在 draft 文章

模拟：
StaticFileWriter 写入失败

期望：
1. API 返回 GENERATION_FAILED
2. 文章状态保持 published_pending_generate
3. static.generation_status = failed
4. 不进入 idx:post:published
5. 不更新 slug/tag/category 的游客可见索引
6. 生成任务状态为 failed
```

这一条极其重要。

它防止出现：

```text
Redis 说文章已发布
但 Nginx 找不到 HTML
```

这种“幽灵发布”。

---

## 5.4 隐藏文章测试

```text
用例编号：
TC-POST-004

名称：
隐藏已发布文章时必须移除游客可见索引

前置条件：
存在 published 文章

输入：
POST /api/posts/{id}/hide

期望：
1. status = hidden
2. 从 idx:post:published 移除
3. 从 idx:tag:{tag_id}:posts 移除
4. 从 idx:category:{category_id}:posts 移除
5. 删除或替换静态文章页
6. 更新首页、标签页、分类页、归档页
7. 更新 sitemap
```

---

## 5.5 删除文章测试

```text
用例编号：
TC-POST-005

名称：
删除文章采用软删除

前置条件：
存在 published 文章

输入：
DELETE /api/posts/{id}

期望：
1. Post JSON 不被物理删除
2. status = deleted
3. 从所有游客可见索引移除
4. 静态文章页被删除或替换为 410 页面
5. 首页、标签页、分类页、归档页被重新生成
```

---

# 6. 权限测试

## 6.1 游客不能创建文章

```text
TC-AUTH-001

输入：
未登录请求 POST /api/posts

期望：
返回 401 UNAUTHORIZED
不写入 Redis
```

---

## 6.2 作者只能编辑自己的文章

```text
TC-AUTH-002

前置条件：
user_1 创建 post_1
user_2 登录

输入：
user_2 请求 PUT /api/posts/post_1

期望：
返回 403 FORBIDDEN
post_1 不变化
version 不变化
静态页面不重新生成
```

---

## 6.3 管理员可以编辑所有文章

```text
TC-AUTH-003

前置条件：
user_1 创建 post_1
admin 登录

输入：
admin 请求 PUT /api/posts/post_1

期望：
编辑成功
version + 1
如果文章为 published，触发增量静态生成
```

---

## 6.4 disabled 用户不能登录

```text
TC-AUTH-004

前置条件：
用户 status = disabled

输入：
POST /api/auth/login

期望：
登录失败
不生成 token/session
```

---

# 7. slug 测试

## 7.1 文章 slug 必须唯一

```text
TC-SLUG-001

前置条件：
已有 slug = my-first-post

输入：
创建另一篇文章，slug = my-first-post

期望：
返回 SLUG_CONFLICT
不创建 slug 映射
```

---

## 7.2 slug 不允许危险字符

```text
TC-SLUG-002

输入：
slug = ../../admin

期望：
校验失败
返回 VALIDATION_ERROR
不写入 Redis Key
```

---

## 7.3 修改 slug 时更新映射

```text
TC-SLUG-003

前置条件：
文章 old-slug 已发布

输入：
修改 slug 为 new-slug

期望：
1. 删除或保留旧 slug 映射，按策略执行
2. 新 slug 映射到 post_id
3. 生成新静态文章页
4. 删除旧静态文章页或生成跳转页
5. 更新 sitemap
```

---

# 8. Redis KeyBuilder 测试

## 8.1 Key 命名一致性

```text
TC-KEY-001

输入：
postId = post_10001

期望：
RedisKeyBuilder::postData(post_10001)
返回：
akabane:prod:post:data:post_10001
```

---

## 8.2 环境隔离

```text
TC-KEY-002

输入：
env = dev / prod

期望：
dev 和 prod 生成不同 Key 前缀
```

---

## 8.3 用户输入不能直接进 Key

```text
TC-KEY-003

输入：
slug = "Hello World!! /../../"

期望：
必须先经过 slugify
KeyBuilder 拒绝非法 slug
```

---

# 9. Redis 索引一致性测试

## 9.1 published 索引只包含 published 文章

```text
TC-IDX-001

前置条件：
存在 draft、published、hidden、deleted 四种文章

执行：
重建索引

期望：
idx:post:published 中只包含 published 文章
```

---

## 9.2 标签文章索引一致性

```text
TC-IDX-002

前置条件：
post_1 标签为 tag_redis

输入：
将标签改为 tag_php

期望：
1. post_1 从 idx:tag:tag_redis:posts 移除
2. post_1 加入 idx:tag:tag_php:posts
3. 重新生成 redis 标签页和 php 标签页
```

---

## 9.3 分类文章索引一致性

```text
TC-IDX-003

前置条件：
post_1 分类为 cat_backend

输入：
将分类改为 cat_frontend

期望：
1. post_1 从旧分类索引移除
2. post_1 加入新分类索引
3. 重新生成旧分类页和新分类页
```

---

## 9.4 索引重建以 Post JSON 为真源

```text
TC-IDX-004

前置条件：
手动破坏 Redis 索引
Post JSON 仍然正确

执行：
POST /api/maintenance/rebuild-index

期望：
1. 索引被清空并重建
2. 重建后索引与 Post JSON 状态一致
3. 输出重建报告
```

---

# 10. JSON Schema 测试

## 10.1 Post JSON 必须有 schema_version

```text
TC-SCHEMA-001

输入：
Post JSON 缺少 schema_version

期望：
校验失败
错误字段 schema_version
```

---

## 10.2 Post.status 枚举校验

```text
TC-SCHEMA-002

输入：
status = online

期望：
校验失败
只允许 draft / published_pending_generate / published / hidden / deleted
```

---

## 10.3 SystemConfig 图片配置校验

```text
TC-SCHEMA-003

输入：
local_enabled = false
external_enabled = false

期望：
校验失败
原因：至少启用一种图片存储方式
```

---

## 10.4 default 存储方式必须启用

```text
TC-SCHEMA-004

输入：
default = external
external_enabled = false

期望：
校验失败
```

---

# 11. Markdown 安全测试

## 11.1 禁止 raw script

```text
TC-MD-001

输入 Markdown：
<script>alert(1)</script>

期望：
script 被移除或转义
最终 HTML 不包含 <script>
```

---

## 11.2 禁止 javascript 链接

```text
TC-MD-002

输入：
[click](javascript:alert(1))

期望：
链接被移除、转义或 href 被清空
```

---

## 11.3 禁止 img onerror

```text
TC-MD-003

输入：
<img src=x onerror=alert(1)>

期望：
onerror 属性被移除
```

---

# 12. 图片处理测试

## 12.1 Markdown 无图片时不触发图片存储

```text
TC-IMG-001

输入：
Markdown 无图片引用

期望：
1. 不调用 LocalImageStorage
2. 不调用 ObjectImageStorage
3. image_ids = []
```

---

## 12.2 local 存储成功

```text
TC-IMG-002

前置条件：
local_enabled = true

输入：
上传 png 图片，storage_option = local

期望：
1. 图片写入本地目录
2. 生成 ImageResource JSON
3. storage_type = local
4. local_path 存在
5. public_url 存在
6. Redis 写入 image:data:{image_id}
```

---

## 12.3 external 存储成功

```text
TC-IMG-003

前置条件：
external_enabled = true

输入：
上传图片，storage_option = external

期望：
1. 调用对象存储上传
2. 生成 object_key
3. 生成 public_url
4. storage_type = external
5. 写入 ImageResource JSON
```

---

## 12.4 作者选择被禁用存储方式时失败

```text
TC-IMG-004

前置条件：
external_enabled = false

输入：
storage_option = external

期望：
返回配置错误
不上传图片
不写入 ImageResource JSON
```

---

## 12.5 active 图片被文章引用时禁止删除

```text
TC-IMG-005

前置条件：
img_001 被 post_10001 引用

输入：
DELETE /api/images/img_001

期望：
返回 VALIDATION_ERROR
图片不删除
```

---

# 13. 静态生成测试

## 13.1 文章页生成成功

```text
TC-GEN-001

前置条件：
存在 published Post JSON

执行：
generatePost(post_id)

期望：
1. 生成 /public/articles/{slug}.html
2. HTML 包含文章标题
3. HTML 包含正文渲染结果
4. HTML 包含 SEO title / description
5. 使用原子写入
```

---

## 13.2 首页生成成功

```text
TC-GEN-002

前置条件：
存在 25 篇 published 文章
index_page_size = 10

执行：
generateIndexPages()

期望：
1. 生成 /index.html
2. 生成 /page/2/index.html
3. 生成 /page/3/index.html
4. 文章按 published_at 倒序排列
5. 不包含 draft / hidden / deleted
```

---

## 13.3 标签页生成成功

```text
TC-GEN-003

前置条件：
tag_redis 下有 3 篇 published 文章

执行：
generateTagPage(tag_redis)

期望：
1. 生成 /tags/redis/index.html
2. 页面包含标签名称
3. 页面包含 3 篇文章
```

---

## 13.4 sitemap 不包含草稿

```text
TC-GEN-004

前置条件：
存在 draft、published、hidden、deleted 文章

执行：
generateSitemap()

期望：
sitemap.xml 只包含 published 文章 URL
```

---

## 13.5 全站重建成功

```text
TC-GEN-005

执行：
generateAll()

期望：
1. 所有 published 文章页生成
2. 首页生成
3. 标签页生成
4. 分类页生成
5. 归档页生成
6. sitemap.xml 生成
7. rss.xml 生成，可选
8. GenerationTask status = success
```

---

## 13.6 静态文件写入必须原子替换

```text
TC-GEN-006

模拟：
写入过程中异常

期望：
1. 不留下半成品目标文件
2. 旧文件仍然可用
3. 临时文件被清理或标记
```

---

# 14. GenerationTask 测试

## 14.1 新任务默认 pending

```text
TC-TASK-001

执行：
createGenerationTask()

期望：
status = pending
```

---

## 14.2 执行任务状态流转

```text
TC-TASK-002

执行：
pending → running → success

期望：
状态流转合法
started_at 和 finished_at 正确记录
```

---

## 14.3 失败任务允许重试

```text
TC-TASK-003

前置条件：
任务 status = failed

执行：
retryTask(task_id)

期望：
新建 retry 任务或将状态改为 running
重试成功后记录结果
```

建议：

```text
第一阶段更推荐“新建 retry 任务”，不要复用旧 task_id。
```

---

# 15. API 测试

## 15.1 发布文章 API 成功

```text
TC-API-POST-001

请求：
POST /api/posts/{id}/publish

期望：
HTTP 200
success = true
status = published
generation_task_id 存在
public_url 存在
```

---

## 15.2 发布文章未登录

```text
TC-API-POST-002

请求：
未带 token 调用 POST /api/posts/{id}/publish

期望：
HTTP 401
code = UNAUTHORIZED
```

---

## 15.3 version 冲突

```text
TC-API-POST-003

前置条件：
服务端 version = 3

请求：
PUT /api/posts/{id}
version = 2

期望：
HTTP 409
code = VERSION_CONFLICT
文章不变化
```

---

## 15.4 全站重建 API 仅管理员可用

```text
TC-API-GEN-001

用户：
author

请求：
POST /api/static/generate/all

期望：
HTTP 403
code = FORBIDDEN
```

---

# 16. 备份恢复测试

## 16.1 备份包含核心 JSON

```text
TC-BACKUP-001

执行：
backupAll()

期望备份包包含：
1. users.json
2. posts.json
3. tags.json
4. categories.json
5. images_meta.json
6. system_config.json
```

---

## 16.2 恢复后必须重建索引

```text
TC-RESTORE-001

执行：
restore(backup)

期望：
1. JSON 数据恢复成功
2. 自动执行 rebuildIndex
3. 自动执行 generateAll
4. 首页和文章页可访问
```

---

# 17. 推荐第一阶段必须完成的测试

如果开发时间有限，第一阶段至少完成这些：

```text
1. TC-POST-002 发布文章成功
2. TC-POST-003 静态生成失败不得 published
3. TC-POST-004 隐藏文章移除索引
4. TC-POST-005 软删除文章
5. TC-AUTH-001 游客不能创建文章
6. TC-AUTH-002 作者不能编辑他人文章
7. TC-SLUG-001 slug 唯一
8. TC-IDX-001 published 索引只包含 published
9. TC-IDX-004 索引重建以 Post JSON 为真源
10. TC-SCHEMA-003 图片配置至少启用一种
11. TC-MD-001 禁止 script
12. TC-IMG-004 禁用存储方式不可用
13. TC-GEN-001 文章页生成
14. TC-GEN-002 首页分页生成
15. TC-GEN-004 sitemap 不包含草稿
16. TC-GEN-006 原子写入
17. TC-API-POST-003 version 冲突
18. TC-RESTORE-001 恢复后重建索引和静态页
```

这 18 条是第一阶段的“护城河测试”。

---

# 18. 测试阶段结论

测试设计完成后，赤羽博客框架的核心风险都被覆盖了：

```text
1. 文章状态不会乱跳
2. 草稿不会出现在前台
3. 静态生成失败不会伪装成发布成功
4. Redis 索引可以被重建
5. slug 不会冲突
6. 作者不能越权
7. Markdown 不会携带明显 XSS
8. 图片不会绕过管理员配置
9. 静态页面不会半写入
10. 备份恢复后能重新生成整个站点
```

一句话总结：

> TDD 测试不是给项目贴“质量标签”，而是在系统周围架起一圈会发光的栅栏。以后每次改代码，谁踩到规则，测试就会亮红灯。
