# 赤羽博客框架：Redis Key 详细设计 V1

## 0. 设计目标

当前最终架构：

```text id="jkm14q"
前台：Hyperf 生成静态 HTML
后台：Nuxt + Vuetify
API：Hyperf
存储：Redis + JSON
部署：Nginx / CDN
```

系统核心链路：

```text id="hryeua"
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

所以 Redis 的职责不是直接服务游客页面，而是承担：

```text id="wmjseq"
1. 后台内容数据存储
2. 文章、标签、分类、用户等 JSON 文档存储
3. 静态生成所需的索引存储
4. 发布、重建、备份、恢复等任务状态存储
5. 后台管理和 API 查询的数据源
```

一句话：

> Redis 是后台内容仓库和静态生成数据源，不是游客前台的实时渲染数据库。

---

# 1. Redis Key 命名总规范

统一前缀：

```text id="klqg1u"
akabane:{env}:{module}:{resource}:{id}
```

其中：

| 部分           | 含义     | 示例                              |
| ------------ | ------ | ------------------------------- |
| `akabane`    | 项目命名空间 | 赤羽博客框架                          |
| `{env}`      | 环境     | `dev`、`test`、`prod`             |
| `{module}`   | 模块     | `user`、`post`、`tag`、`idx`、`gen` |
| `{resource}` | 资源类型   | `profile`、`slug`、`published`    |
| `{id}`       | 具体 ID  | `post_10001`、`tag_php`          |

示例：

```text id="xssr8j"
akabane:prod:post:data:post_10001
akabane:prod:user:data:user_1
akabane:prod:idx:post:published
akabane:prod:slug:post:my-first-post
```

---

# 2. 命名规则

## 2.1 禁止业务层手写 Key

所有 Redis Key 必须通过统一的 `RedisKeyBuilder` 生成。

禁止：

```php
$key = "akabane:prod:post:data:" . $postId;
```

推荐：

```php
$key = RedisKeyBuilder::postData($postId);
```

原因：

```text id="h100of"
1. 防止 Key 命名混乱
2. 防止用户输入污染 Key
3. 方便未来改命名空间
4. 方便测试和迁移
```

---

## 2.2 用户输入不能直接进入 Key

例如 slug、tag_slug、category_slug 都可能来自用户输入。

必须先经过：

```text id="s7m6rk"
1. trim
2. lowercase
3. slugify
4. 长度限制
5. 字符白名单
6. 冲突检测
```

允许字符建议：

```text id="a52lhj"
a-z
0-9
-
_
```

不允许：

```text id="1e3opi"
空格
/
\
*
:
..
中文原文直接入 Key
控制字符
```

中文标题可以生成拼音 slug，或者用 hash slug。

---

# 3. Redis 数据分区总览

```text id="pr6mdv"
akabane:{env}:user:*        用户数据
akabane:{env}:post:*        文章数据
akabane:{env}:tag:*         标签数据
akabane:{env}:category:*    分类数据
akabane:{env}:image:*       图片元信息
akabane:{env}:config:*      系统配置
akabane:{env}:idx:*         各类索引
akabane:{env}:slug:*        slug 映射
akabane:{env}:stats:*       统计数据
akabane:{env}:gen:*         静态生成任务
akabane:{env}:backup:*      备份恢复任务
akabane:{env}:lock:*        锁
akabane:{env}:seq:*         ID 序列
```

---

# 4. 用户相关 Key

## 4.1 用户 JSON

```text id="zqdjua"
Key：
akabane:{env}:user:data:{user_id}

类型：
String

值：
User JSON
```

示例：

```text id="e78r6x"
akabane:prod:user:data:user_1
```

用途：

```text id="t6mjz7"
保存用户账号、密码哈希、角色、状态、创建时间等。
```

读取场景：

```text id="cfce8x"
1. 用户登录
2. 权限校验
3. 后台用户管理
4. 文章作者信息展示
```

写入场景：

```text id="zdnlgg"
1. 创建用户
2. 修改用户资料
3. 修改密码
4. 禁用用户
```

一致性规则：

```text id="f6uanb"
1. user_id 必须唯一。
2. username / email 需要单独建立映射。
3. 用户被禁用后，不允许登录后台。
```

---

## 4.2 用户名映射

```text id="ssn28v"
Key：
akabane:{env}:user:username:{username}

类型：
String

值：
user_id
```

示例：

```text id="ohxfm3"
akabane:prod:user:username:admin = user_1
```

用途：

```text id="fcyg8s"
根据 username 查 user_id。
```

业务规则：

```text id="0ygqxr"
username 必须唯一。
```

---

## 4.3 邮箱映射

```text id="zibzlt"
Key：
akabane:{env}:user:email:{email_hash}

类型：
String

值：
user_id
```

示例：

```text id="md25s0"
akabane:prod:user:email:8b1a9953c4611296a827abf8c47804d7 = user_1
```

建议邮箱不要直接明文进 Key，可以使用规范化邮箱的小写值 hash。

用途：

```text id="hznczj"
根据 email 查 user_id。
```

---

## 4.4 用户索引

```text id="d1q5s0"
Key：
akabane:{env}:idx:user:all

类型：
Sorted Set

Member：
user_id

Score：
created_at
```

用途：

```text id="6x67s3"
后台用户列表分页。
```

---

# 5. 文章相关 Key

## 5.1 文章 JSON

```text id="v08e4g"
Key：
akabane:{env}:post:data:{post_id}

类型：
String

值：
Post JSON
```

示例：

```text id="y0ac94"
akabane:prod:post:data:post_10001
```

用途：

```text id="khk60t"
保存文章主体数据，包括标题、slug、Markdown、标签、分类、图片引用、状态、版本号等。
```

重要字段：

```text id="cpbwv7"
id
title
slug
summary
markdown_content
author_id
tag_ids
category_id
image_ids
status
created_at
updated_at
published_at
version
schema_version
```

读取场景：

```text id="srzd8y"
1. 后台编辑文章
2. 发布文章
3. 静态生成文章页
4. 全站重建
5. 备份导出
```

写入场景：

```text id="j0vbhy"
1. 保存草稿
2. 发布文章
3. 编辑文章
4. 隐藏文章
5. 删除文章
```

业务规则：

```text id="cxwlxq"
1. 文章 JSON 是文章的唯一主数据源。
2. 静态 HTML 可以删除后重建，文章 JSON 不能随意丢失。
3. version 用于乐观锁。
4. status 决定是否进入前台静态生成流程。
```

---

## 5.2 文章 slug 映射

```text id="tco4lk"
Key：
akabane:{env}:slug:post:{slug}

类型：
String

值：
post_id
```

示例：

```text id="qkqu18"
akabane:prod:slug:post:my-first-post = post_10001
```

用途：

```text id="cy8atf"
根据文章 slug 查找 post_id。
```

写入场景：

```text id="8yv1nq"
1. 创建文章时生成 slug
2. 发布文章时确认 slug
3. 修改 slug 时更新映射
```

删除场景：

```text id="mxh18l"
1. 文章硬删除时删除
2. 修改 slug 时删除旧映射
```

建议：

```text id="npgcy8"
软删除文章时可以保留 slug 映射，也可以指向 deleted 状态文章。
如果要防止旧 URL 被新文章占用，建议保留映射。
```

推荐策略：

```text id="m5w23z"
软删除不释放 slug。
硬删除才释放 slug。
```

---

## 5.3 全部文章索引

```text id="zulwc9"
Key：
akabane:{env}:idx:post:all

类型：
Sorted Set

Member：
post_id

Score：
created_at
```

用途：

```text id="dqhvmp"
后台文章列表，包含 draft、published、hidden、deleted。
```

---

## 5.4 已发布文章索引

```text id="fua2vw"
Key：
akabane:{env}:idx:post:published

类型：
Sorted Set

Member：
post_id

Score：
published_at
```

用途：

```text id="t1eqdk"
1. 首页静态生成
2. 归档页静态生成
3. sitemap.xml 生成
4. RSS 生成
```

规则：

```text id="4twqr6"
只有 status = published 的文章可以进入该索引。
```

进入时机：

```text id="gymuj2"
静态生成成功，并且文章状态变为 published 后。
```

移除时机：

```text id="4iqiqg"
1. 文章隐藏
2. 文章删除
3. 文章退回草稿
```

---

## 5.5 待生成发布索引，可选但推荐

```text id="dq6uih"
Key：
akabane:{env}:idx:post:pending_generate

类型：
Sorted Set

Member：
post_id

Score：
updated_at
```

用途：

```text id="iimkeh"
记录已经保存但静态生成尚未成功的文章。
```

适用状态：

```text id="jf2tmw"
published_pending_generate
```

好处：

```text id="ml0uxv"
如果发布时静态生成失败，可以后续重试。
```

---

## 5.6 作者文章索引

```text id="pdn2gm"
Key：
akabane:{env}:idx:author:{author_id}:posts

类型：
Sorted Set

Member：
post_id

Score：
updated_at
```

用途：

```text id="fpf2b3"
后台查看某作者全部文章。
```

包含：

```text id="m0qwai"
draft
published
hidden
deleted
```

如果你想区分状态，可以再加状态索引。

---

## 5.7 作者草稿索引

```text id="v5mbur"
Key：
akabane:{env}:idx:author:{author_id}:drafts

类型：
Sorted Set

Member：
post_id

Score：
updated_at
```

用途：

```text id="9032po"
作者后台草稿箱。
```

规则：

```text id="el5thx"
只有 draft 状态文章进入。
```

---

## 5.8 文章状态索引

```text id="qnqefr"
Key：
akabane:{env}:idx:post:status:{status}

类型：
Sorted Set

Member：
post_id

Score：
updated_at
```

示例：

```text id="zre0gw"
akabane:prod:idx:post:status:draft
akabane:prod:idx:post:status:published
akabane:prod:idx:post:status:hidden
akabane:prod:idx:post:status:deleted
akabane:prod:idx:post:status:published_pending_generate
```

用途：

```text id="yx4xl1"
后台按状态筛选文章。
```

---

# 6. 分类相关 Key

虽然你一开始重点说标签，但最终静态生成里已经出现分类页，所以分类也应该纳入一等实体。

## 6.1 分类 JSON

```text id="z3jeyp"
Key：
akabane:{env}:category:data:{category_id}

类型：
String

值：
Category JSON
```

示例：

```text id="nlw13y"
akabane:prod:category:data:cat_backend
```

用途：

```text id="6hqwk2"
保存分类名称、slug、描述、排序、状态等。
```

---

## 6.2 分类 slug 映射

```text id="qz1lxb"
Key：
akabane:{env}:slug:category:{category_slug}

类型：
String

值：
category_id
```

示例：

```text id="rfuerx"
akabane:prod:slug:category:backend = cat_backend
```

---

## 6.3 全部分类索引

```text id="xm594s"
Key：
akabane:{env}:idx:category:all

类型：
Sorted Set

Member：
category_id

Score：
sort_order 或 created_at
```

用途：

```text id="khlbc2"
后台分类列表、前台导航生成。
```

---

## 6.4 分类文章索引

```text id="hf0vuh"
Key：
akabane:{env}:idx:category:{category_id}:posts

类型：
Sorted Set

Member：
post_id

Score：
published_at
```

用途：

```text id="mrrpy2"
生成分类页静态 HTML。
```

规则：

```text id="wj881r"
只有 published 文章进入该索引。
```

修改规则：

```text id="uiv6fj"
文章分类变化时：
1. 从旧分类索引移除 post_id
2. 加入新分类索引
3. 重新生成旧分类页和新分类页
```

---

# 7. 标签相关 Key

## 7.1 标签 JSON

```text id="r0krsj"
Key：
akabane:{env}:tag:data:{tag_id}

类型：
String

值：
Tag JSON
```

示例：

```text id="etglcn"
akabane:prod:tag:data:tag_redis
```

---

## 7.2 标签 slug 映射

```text id="hj8ltg"
Key：
akabane:{env}:slug:tag:{tag_slug}

类型：
String

值：
tag_id
```

示例：

```text id="l5sivi"
akabane:prod:slug:tag:redis = tag_redis
```

---

## 7.3 全部标签索引

```text id="vb212s"
Key：
akabane:{env}:idx:tag:all

类型：
Sorted Set

Member：
tag_id

Score：
created_at 或 usage_count
```

用途：

```text id="2mfoxp"
1. 后台标签列表
2. 前台标签云静态生成
3. 标签页全量生成
```

---

## 7.4 标签文章索引

```text id="2lr9xg"
Key：
akabane:{env}:idx:tag:{tag_id}:posts

类型：
Sorted Set

Member：
post_id

Score：
published_at
```

用途：

```text id="5f58sh"
生成标签页静态 HTML。
```

规则：

```text id="a5f6i6"
只有 published 文章进入。
```

文章标签变化时：

```text id="ycysbk"
1. 从移除的标签索引中删除 post_id
2. 向新增的标签索引中添加 post_id
3. 重新生成受影响标签页
```

---

# 8. 图片资源相关 Key

## 8.1 图片元信息 JSON

```text id="vaacyg"
Key：
akabane:{env}:image:data:{image_id}

类型：
String

值：
ImageResource JSON
```

示例：

```text id="fj5ibk"
akabane:prod:image:data:img_001
```

用途：

```text id="yfkkxv"
保存图片的存储类型、路径、URL、object_key、所属文章、hash、大小等信息。
```

注意：

```text id="tpjav8"
图片二进制不进入 Redis。
Redis 只保存图片元信息。
```

---

## 8.2 文章图片索引

```text id="mnyob4"
Key：
akabane:{env}:idx:post:{post_id}:images

类型：
Set

Member：
image_id
```

用途：

```text id="x1knsq"
查询某篇文章引用了哪些图片。
```

---

## 8.3 图片 hash 去重索引，可选

```text id="va5l16"
Key：
akabane:{env}:image:hash:{sha256}

类型：
String

值：
image_id
```

用途：

```text id="bug02i"
图片去重。
```

第一阶段可以不做，后面再加。

---

## 8.4 全部图片索引

```text id="g3fd2r"
Key：
akabane:{env}:idx:image:all

类型：
Sorted Set

Member：
image_id

Score：
created_at
```

用途：

```text id="szs8u4"
后台图片资源管理、备份导出。
```

---

# 9. 系统配置相关 Key

## 9.1 系统配置 JSON

```text id="tab8vm"
Key：
akabane:{env}:config:system

类型：
String

值：
SystemConfig JSON
```

用途：

```text id="r0mdhz"
保存站点标题、描述、域名、图片存储配置、功能开关、安全配置等。
```

重要内容：

```text id="cwaay6"
site.title
site.description
site.base_url
image_storage.default
image_storage.local_enabled
image_storage.external_enabled
security.allow_raw_html
static.output_dir
static.public_base_url
cdn.enabled
```

---

## 9.2 主题配置 JSON

```text id="frrmi4"
Key：
akabane:{env}:config:theme

类型：
String

值：
ThemeConfig JSON
```

用途：

```text id="l1ku0s"
保存前台静态页面生成所需主题配置。
```

如果第一阶段只有一个主题，可以并入 `config:system`。

---

# 10. 统计相关 Key

由于前台是静态 HTML，统计要谨慎设计。

## 10.1 文章统计 Hash

```text id="v8k16y"
Key：
akabane:{env}:stats:post:{post_id}

类型：
Hash
```

字段：

```text id="b1ul2j"
views
likes
image_count
tag_count
last_viewed_at
```

用途：

```text id="d2238r"
后台查看统计，或前台通过轻量 API 异步上报。
```

注意：

```text id="s8pmz3"
如果游客访问完全走 CDN/Nginx，不经过 Hyperf，则无法自动更新 views。
```

可选方案：

```text id="vc7fwc"
1. 第一阶段不做实时 views
2. 前台 HTML 内嵌 /api/view/{post_id} 异步上报
3. 通过 Nginx/CDN 日志离线统计
```

推荐第一阶段：

```text id="x0rp2k"
保留 stats Key，但阅读量可以暂不作为核心功能。
```

---

# 11. 静态生成相关 Key

这是新架构必须新增的部分。

## 11.1 静态生成任务 JSON

```text id="ymvth4"
Key：
akabane:{env}:gen:task:{task_id}

类型：
String

值：
GenerationTask JSON
```

示例：

```text id="6kyhax"
akabane:prod:gen:task:gen_20260504_0001
```

用途：

```text id="7atrrv"
保存静态生成任务状态。
```

任务类型：

```text id="70rxiq"
generate_post
generate_index
generate_tag
generate_category
generate_archive
generate_sitemap
generate_rss
generate_all
incremental_generate
```

任务状态：

```text id="5tkeyd"
pending
running
success
partial_failed
failed
```

---

## 11.2 静态生成任务索引

```text id="g3mbln"
Key：
akabane:{env}:idx:gen:task:all

类型：
Sorted Set

Member：
task_id

Score：
created_at
```

用途：

```text id="7xuc3h"
后台查看静态生成历史。
```

---

## 11.3 待执行生成队列，可选

```text id="3dydwd"
Key：
akabane:{env}:queue:gen:pending

类型：
List 或 Stream
```

推荐类型：

```text id="ot7fnr"
Redis Stream
```

如果第一阶段想简单点：

```text id="qoz5jg"
直接同步生成，不先做队列。
```

但你的架构后期很适合异步生成：

```text id="cepb28"
XADD akabane:prod:queue:gen:pending * task_id gen_001 type generate_post post_id post_10001
```

---

## 11.4 最近一次生成报告

```text id="ybe5io"
Key：
akabane:{env}:gen:last_report

类型：
String

值：
GenerationReport JSON
```

用途：

```text id="c80nuj"
后台快速查看最近一次静态生成结果。
```

---

## 11.5 静态页面元信息，可选

```text id="rvujcd"
Key：
akabane:{env}:static:page:{page_id}

类型：
String

值：
StaticPageMeta JSON
```

用途：

```text id="mk1h72"
记录某个静态页面文件路径、生成时间、关联资源、hash 等。
```

示例：

```text id="4vv0qv"
page_id = post:post_10001
page_id = tag:tag_redis
page_id = category:cat_backend
page_id = index:1
```

第一阶段可以不强制做，但我建议保留设计位。

---

# 12. 备份恢复相关 Key

## 12.1 备份任务 JSON

```text id="t8h63z"
Key：
akabane:{env}:backup:task:{task_id}

类型：
String

值：
BackupTask JSON
```

用途：

```text id="zocqz7"
记录备份任务状态、备份文件路径、备份结果。
```

---

## 12.2 备份任务索引

```text id="ri6o6v"
Key：
akabane:{env}:idx:backup:task:all

类型：
Sorted Set

Member：
backup_task_id

Score：
created_at
```

---

## 12.3 恢复任务 JSON

```text id="m07lao"
Key：
akabane:{env}:restore:task:{task_id}

类型：
String

值：
RestoreTask JSON
```

用途：

```text id="kki8bj"
记录恢复任务状态、恢复报告。
```

---

# 13. ID 序列 Key

如果不用数据库自增 ID，可以用 Redis 自增计数器。

## 13.1 文章 ID 序列

```text id="e3eqn1"
Key：
akabane:{env}:seq:post

类型：
String / Integer Counter
```

生成：

```text id="mmb3fm"
INCR akabane:prod:seq:post
```

得到：

```text id="he83lh"
post_10001
```

---

## 13.2 用户 ID 序列

```text id="mrekl7"
akabane:{env}:seq:user
```

## 13.3 标签 ID 序列

```text id="5z3y01"
akabane:{env}:seq:tag
```

## 13.4 分类 ID 序列

```text id="c91t2a"
akabane:{env}:seq:category
```

## 13.5 图片 ID 序列

```text id="ku2ie3"
akabane:{env}:seq:image
```

## 13.6 生成任务 ID 序列

```text id="x05gme"
akabane:{env}:seq:gen
```

---

# 14. 锁相关 Key

为了避免并发发布、重复生成、同时重建索引，需要锁。

## 14.1 文章编辑锁，可选

```text id="thxxvj"
Key：
akabane:{env}:lock:post:edit:{post_id}

类型：
String

值：
user_id

TTL：
300 秒
```

用途：

```text id="l0xlcn"
防止多人同时编辑文章。
```

不过更推荐用 `version` 乐观锁，编辑锁可以作为增强。

---

## 14.2 文章发布锁

```text id="5xn5q2"
Key：
akabane:{env}:lock:post:publish:{post_id}

类型：
String

值：
task_id 或 user_id

TTL：
300 秒
```

用途：

```text id="kbbvte"
防止同一篇文章重复发布或重复静态生成。
```

---

## 14.3 全站重建锁

```text id="9cxwsa"
Key：
akabane:{env}:lock:static:generate_all

类型：
String

值：
task_id

TTL：
3600 秒
```

用途：

```text id="iluu36"
防止多个全站重建任务同时执行。
```

---

## 14.4 索引重建锁

```text id="uwyzme"
Key：
akabane:{env}:lock:index:rebuild

类型：
String

值：
task_id

TTL：
1800 秒
```

用途：

```text id="w51fbj"
防止索引重建并发执行。
```

---

# 15. 核心写入一致性设计

## 15.1 发布文章时涉及的 Key

发布一篇文章不是只写一个 Key，而是涉及：

```text id="f3eis9"
akabane:{env}:post:data:{post_id}
akabane:{env}:slug:post:{slug}
akabane:{env}:idx:post:published
akabane:{env}:idx:post:status:published
akabane:{env}:idx:author:{author_id}:posts
akabane:{env}:idx:tag:{tag_id}:posts
akabane:{env}:idx:category:{category_id}:posts
akabane:{env}:stats:post:{post_id}
akabane:{env}:gen:task:{task_id}
akabane:{env}:idx:gen:task:all
```

如果中途失败，系统会出现“文章存在但页面不生成”“页面存在但索引没有”的幽灵小剧场。

所以推荐发布流程分两阶段。

---

## 15.2 两阶段发布状态

文章状态建议增加：

```text id="hsywl3"
draft
published_pending_generate
published
hidden
deleted
```

发布流程：

```text id="jo3yc0"
1. 写入文章 JSON，status = published_pending_generate
2. 创建静态生成任务
3. 生成 article.html、首页、标签页、分类页、归档页
4. 静态生成成功
5. 更新文章 JSON，status = published
6. 写入 published 索引
7. 写入 slug / tag / category / author 索引
8. 返回发布成功
```

如果第 3 步失败：

```text id="kw7tak"
文章保持 published_pending_generate
不进入 published 索引
前台游客不可访问
后台提示静态生成失败，可重试
```

这个设计非常稳。

---

# 16. 删除 / 隐藏文章一致性设计

隐藏或删除文章时，需要同步：

```text id="ovy7ql"
1. 更新文章 JSON status
2. 从 published 索引移除
3. 从标签文章索引移除
4. 从分类文章索引移除
5. 更新状态索引
6. 删除或替换静态 article.html
7. 更新首页 / 标签页 / 分类页 / 归档页
8. 更新 sitemap.xml
9. 刷新 CDN，可选
```

推荐：

```text id="lq0o3l"
Redis 状态更新成功后，必须触发增量静态生成任务。
```

如果静态文件删除失败：

```text id="qqjypw"
后台必须显示“内容状态已更新，但静态文件同步失败”。
```

这能防止旧文章在 CDN/Nginx 里阴魂不散。

---

# 17. Redis Key 总表

| 模块   | Key                                              | 类型          | 用途                          |
| ---- | ------------------------------------------------ | ----------- | --------------------------- |
| 用户   | `akabane:{env}:user:data:{user_id}`              | String      | 用户 JSON                     |
| 用户   | `akabane:{env}:user:username:{username}`         | String      | username 到 user_id          |
| 用户   | `akabane:{env}:user:email:{email_hash}`          | String      | email 到 user_id             |
| 用户   | `akabane:{env}:idx:user:all`                     | ZSet        | 用户列表                        |
| 文章   | `akabane:{env}:post:data:{post_id}`              | String      | 文章 JSON                     |
| 文章   | `akabane:{env}:slug:post:{slug}`                 | String      | slug 到 post_id              |
| 文章   | `akabane:{env}:idx:post:all`                     | ZSet        | 全部文章                        |
| 文章   | `akabane:{env}:idx:post:published`               | ZSet        | 已发布文章                       |
| 文章   | `akabane:{env}:idx:post:pending_generate`        | ZSet        | 待生成文章                       |
| 文章   | `akabane:{env}:idx:post:status:{status}`         | ZSet        | 状态文章                        |
| 作者   | `akabane:{env}:idx:author:{author_id}:posts`     | ZSet        | 作者文章                        |
| 作者   | `akabane:{env}:idx:author:{author_id}:drafts`    | ZSet        | 作者草稿                        |
| 标签   | `akabane:{env}:tag:data:{tag_id}`                | String      | 标签 JSON                     |
| 标签   | `akabane:{env}:slug:tag:{tag_slug}`              | String      | tag_slug 到 tag_id           |
| 标签   | `akabane:{env}:idx:tag:all`                      | ZSet        | 全部标签                        |
| 标签   | `akabane:{env}:idx:tag:{tag_id}:posts`           | ZSet        | 标签文章                        |
| 分类   | `akabane:{env}:category:data:{category_id}`      | String      | 分类 JSON                     |
| 分类   | `akabane:{env}:slug:category:{category_slug}`    | String      | category_slug 到 category_id |
| 分类   | `akabane:{env}:idx:category:all`                 | ZSet        | 全部分类                        |
| 分类   | `akabane:{env}:idx:category:{category_id}:posts` | ZSet        | 分类文章                        |
| 图片   | `akabane:{env}:image:data:{image_id}`            | String      | 图片元信息 JSON                  |
| 图片   | `akabane:{env}:idx:post:{post_id}:images`        | Set         | 文章图片                        |
| 图片   | `akabane:{env}:idx:image:all`                    | ZSet        | 全部图片                        |
| 配置   | `akabane:{env}:config:system`                    | String      | 系统配置 JSON                   |
| 配置   | `akabane:{env}:config:theme`                     | String      | 主题配置 JSON                   |
| 统计   | `akabane:{env}:stats:post:{post_id}`             | Hash        | 文章统计                        |
| 静态生成 | `akabane:{env}:gen:task:{task_id}`               | String      | 生成任务 JSON                   |
| 静态生成 | `akabane:{env}:idx:gen:task:all`                 | ZSet        | 生成任务索引                      |
| 静态生成 | `akabane:{env}:queue:gen:pending`                | Stream/List | 待生成队列                       |
| 静态生成 | `akabane:{env}:gen:last_report`                  | String      | 最近生成报告                      |
| 静态页面 | `akabane:{env}:static:page:{page_id}`            | String      | 静态页面元信息                     |
| 备份   | `akabane:{env}:backup:task:{task_id}`            | String      | 备份任务 JSON                   |
| 备份   | `akabane:{env}:idx:backup:task:all`              | ZSet        | 备份任务索引                      |
| 恢复   | `akabane:{env}:restore:task:{task_id}`           | String      | 恢复任务 JSON                   |
| 序列   | `akabane:{env}:seq:post`                         | Counter     | 文章 ID                       |
| 序列   | `akabane:{env}:seq:user`                         | Counter     | 用户 ID                       |
| 序列   | `akabane:{env}:seq:tag`                          | Counter     | 标签 ID                       |
| 序列   | `akabane:{env}:seq:category`                     | Counter     | 分类 ID                       |
| 序列   | `akabane:{env}:seq:image`                        | Counter     | 图片 ID                       |
| 锁    | `akabane:{env}:lock:post:publish:{post_id}`      | String+TTL  | 发布锁                         |
| 锁    | `akabane:{env}:lock:static:generate_all`         | String+TTL  | 全站生成锁                       |
| 锁    | `akabane:{env}:lock:index:rebuild`               | String+TTL  | 索引重建锁                       |

---

# 18. 第一阶段建议保留与暂缓

## 第一阶段必须实现

```text id="n4c132"
1. post:data
2. slug:post
3. idx:post:all
4. idx:post:published
5. idx:post:status
6. idx:author:posts
7. tag:data
8. slug:tag
9. idx:tag:all
10. idx:tag:posts
11. category:data
12. slug:category
13. idx:category:all
14. idx:category:posts
15. image:data
16. idx:post:images
17. config:system
18. gen:task
19. idx:gen:task:all
20. seq:*
21. lock:post:publish
22. lock:static:generate_all
```

## 第一阶段可以暂缓

```text id="kjgz6w"
1. image:hash 去重
2. static:page 页面元信息
3. queue:gen:pending 异步队列
4. 复杂 stats 阅读统计
5. config:theme 独立主题配置
6. backup / restore 任务索引的高级报表
```

---

# 19. Redis Key 设计结论

这一版 Key 设计的核心原则是：

```text id="kzxch0"
1. JSON 文档是主数据
2. Redis 索引是查询和静态生成辅助数据
3. 静态 HTML 不进 Redis，而是写入文件系统
4. 游客访问不依赖 Redis
5. 发布流程必须保证 Redis 数据、索引、静态文件三者一致
6. 所有 Key 必须统一生成
7. published 索引只收录真正可被静态访问的文章
```

当前架构下最重要的三类 Key 是：

```text id="emdlui"
1. 内容主数据：
   post:data / tag:data / category:data / image:data / config:system

2. 静态生成索引：
   idx:post:published / idx:tag:{id}:posts / idx:category:{id}:posts

3. 生成任务状态：
   gen:task / idx:gen:task:all / lock:static:generate_all
```

一句话总结：

> Redis 负责保存“内容宇宙的真相”，Hyperf 负责把真相铸造成静态 HTML，Nginx/CDN 负责把这些 HTML 像传单一样极速分发出去。
