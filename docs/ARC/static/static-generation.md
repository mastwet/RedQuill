# 赤羽博客框架：静态生成系统设计 V1

## 0. 当前进度

目前已经完成：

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
```

现在进入：

```text
10. 静态生成系统设计
```

---

# 1. 静态生成系统的定位

最终架构是：

```text
后台：Nuxt + Vuetify
API：Hyperf
存储：Redis + JSON
前台：Hyperf 生成静态 HTML
访问：Nginx / CDN 返回静态文件
```

所以静态生成系统的核心职责是：

```text
从 Redis JSON 中读取内容
↓
经过 Markdown 渲染、安全过滤、模板渲染
↓
生成静态 HTML 文件
↓
写入 public 静态目录
↓
更新首页、文章页、标签页、分类页、归档页、sitemap、RSS
↓
由 Nginx / CDN 对外提供访问
```

一句话：

> Hyperf 不负责前台实时渲染，而负责“发布时铸造页面”。

---

# 2. 静态生成系统的核心模块

建议拆成这些模块：

```text
StaticGenerator 静态生成总控
├─ PostPageGenerator        文章页生成器
├─ IndexPageGenerator       首页生成器
├─ TagPageGenerator         标签页生成器
├─ CategoryPageGenerator    分类页生成器
├─ ArchivePageGenerator     归档页生成器
├─ SitemapGenerator         sitemap 生成器
├─ RssGenerator             RSS 生成器
├─ NotFoundPageGenerator    404 页面生成器
├─ TemplateRenderer         模板渲染器
├─ MarkdownRenderer         Markdown 渲染器
├─ StaticFileWriter         静态文件写入器
└─ CdnPurgeService          CDN 刷新服务，可选
```

---

# 3. 静态输出目录结构

建议静态目录：

```text
/public
├─ index.html
├─ page/
│  └─ 2/
│     └─ index.html
│
├─ articles/
│  └─ my-first-post.html
│
├─ tags/
│  └─ redis/
│     └─ index.html
│
├─ categories/
│  └─ backend/
│     └─ index.html
│
├─ archive/
│  └─ 2026/
│     └─ index.html
│
├─ assets/
│  ├─ css/
│  ├─ js/
│  └─ images/
│
├─ images/
│  └─ 2026/
│     └─ 05/
│        └─ img_001.png
│
├─ sitemap.xml
├─ rss.xml
├─ 404.html
└─ 410.html
```

说明：

```text
/articles/{slug}.html       文章详情页
/tags/{tag_slug}/index.html 标签页
/categories/{slug}/index.html 分类页
/archive/{year}/index.html 归档页
/page/{page}/index.html     首页分页
/sitemap.xml                搜索引擎地图
/rss.xml                    RSS 订阅源
/404.html                   不存在页面
/410.html                   已删除页面
```

---

# 4. 页面路径规则

## 4.1 首页

```text
/public/index.html
```

首页分页：

```text
/public/page/2/index.html
/public/page/3/index.html
```

访问 URL：

```text
/
 /page/2/
 /page/3/
```

---

## 4.2 文章页

```text
/public/articles/{slug}.html
```

示例：

```text
/public/articles/my-first-post.html
```

访问 URL：

```text
/articles/my-first-post.html
```

如果希望更优雅，也可以使用目录型：

```text
/public/articles/{slug}/index.html
```

访问 URL：

```text
/articles/my-first-post/
```

我建议第一阶段用：

```text
/articles/{slug}.html
```

原因：

```text
简单
直观
Nginx 配置容易
文件路径明确
```

---

## 4.3 标签页

```text
/public/tags/{tag_slug}/index.html
```

示例：

```text
/public/tags/redis/index.html
```

访问 URL：

```text
/tags/redis/
```

---

## 4.4 分类页

```text
/public/categories/{category_slug}/index.html
```

示例：

```text
/public/categories/backend/index.html
```

访问 URL：

```text
/categories/backend/
```

---

## 4.5 归档页

按年份生成：

```text
/public/archive/2026/index.html
/public/archive/2025/index.html
```

访问 URL：

```text
/archive/2026/
```

第一阶段按年归档即可。

后续可以扩展为：

```text
/archive/2026/05/
```

---

# 5. 静态生成类型

静态生成分两类：

```text
1. 增量生成
2. 全站重建
```

---

## 5.1 增量生成

触发场景：

```text
发布文章
编辑已发布文章
隐藏文章
删除文章
修改标签
修改分类
修改系统配置
```

增量生成只更新受影响页面。

例如发布文章时，需要生成：

```text
当前文章详情页
首页第一页
相关标签页
相关分类页
归档页
sitemap.xml
rss.xml，可选
```

---

## 5.2 全站重建

触发场景：

```text
模板修改
系统配置大改
数据恢复后
Redis 索引重建后
管理员手动点击全站重建
静态目录损坏
```

全站重建生成：

```text
所有文章页
所有首页分页
所有标签页
所有分类页
所有归档页
sitemap.xml
rss.xml
404.html
410.html
```

---

# 6. 发布文章时的静态生成规则

发布文章完整流程：

```text
1. 文章保存为 published_pending_generate
2. Hyperf 读取 Post JSON
3. 校验文章内容
4. 渲染 Markdown
5. 套用文章页模板
6. 写入 article.html
7. 更新首页
8. 更新标签页
9. 更新分类页
10. 更新归档页
11. 更新 sitemap.xml
12. 更新 RSS，可选
13. 生成成功后，将文章状态改为 published
14. 写入 published 索引
15. 返回发布成功
```

关键规则：

```text
只有静态生成成功后，文章才能正式进入 published 状态。
```

也就是说：

```text
published_pending_generate
    ↓ 静态生成成功
published
```

如果生成失败：

```text
published_pending_generate
    ↓ 生成失败
published_pending_generate + generation_status = failed
```

后台应显示：

```text
文章保存成功，但静态生成失败，请重试生成。
```

---

# 7. 编辑文章时的静态生成规则

编辑已发布文章时，需要更新：

```text
当前文章页
首页
旧标签页
新标签页
旧分类页
新分类页
归档页
sitemap.xml
rss.xml
```

如果 slug 修改了，还需要：

```text
删除旧 article.html
生成新 article.html
更新 slug 映射
可选生成旧路径跳转页
刷新旧 URL 和新 URL 的 CDN 缓存
```

slug 修改策略建议：

```text
第一阶段：不建议频繁修改已发布文章 slug。
如果修改，旧 slug 对应静态文件删除，并返回 404 或 410。
```

后续可以支持：

```text
旧 URL 301 跳转到新 URL
```

---

# 8. 隐藏 / 删除文章时的静态生成规则

隐藏文章：

```text
1. status = hidden
2. 从 published 索引移除
3. 删除文章静态页或替换为 404/410
4. 更新首页
5. 更新标签页
6. 更新分类页
7. 更新归档页
8. 更新 sitemap.xml
9. 刷新 CDN
```

删除文章，软删除：

```text
1. status = deleted
2. 保留 Post JSON
3. 从游客可见索引移除
4. 删除静态文章页或生成 410 页面
5. 更新相关列表页
6. 更新 sitemap.xml
```

建议：

```text
hidden → 404
deleted → 410
```

含义：

```text
404：当前不可访问或不存在
410：该内容已被移除
```

---

# 9. 首页生成规则

首页数据来源：

```text
akabane:{env}:idx:post:published
```

生成逻辑：

```text
1. 读取 published 索引
2. 按 published_at 倒序排序
3. 按 index_page_size 分页
4. 批量读取 Post JSON
5. 读取 Tag / Category / Image 元信息
6. 渲染首页模板
7. 写入 /public/index.html
8. 写入 /public/page/{n}/index.html
```

规则：

```text
首页只展示 published 文章。
draft、hidden、deleted 不出现。
```

---

# 10. 文章页生成规则

数据来源：

```text
Post JSON
Tag JSON
Category JSON
ImageResource JSON
SystemConfig JSON
```

生成逻辑：

```text
1. 读取 Post JSON
2. 校验 status 是否允许生成
3. 读取作者信息
4. 读取分类信息
5. 读取标签信息
6. 读取图片元信息
7. Markdown 安全过滤
8. Markdown 转 HTML
9. 套用文章模板
10. 写入 /public/articles/{slug}.html
```

文章页模板至少需要：

```text
文章标题
发布时间
作者
分类
标签
正文 HTML
封面图
SEO title
SEO description
上一篇 / 下一篇，可选
```

---

# 11. 标签页生成规则

数据来源：

```text
akabane:{env}:idx:tag:{tag_id}:posts
```

生成逻辑：

```text
1. 读取 Tag JSON
2. 读取该标签下 published 文章索引
3. 按 published_at 倒序排序
4. 批量读取 Post JSON
5. 渲染标签页模板
6. 写入 /public/tags/{tag_slug}/index.html
```

如果标签下没有文章：

```text
仍然可以生成空标签页
或者不生成该标签页
```

第一阶段建议：

```text
没有文章的标签不生成前台标签页。
后台仍保留标签。
```

---

# 12. 分类页生成规则

数据来源：

```text
akabane:{env}:idx:category:{category_id}:posts
```

生成逻辑：

```text
1. 读取 Category JSON
2. 读取该分类下 published 文章索引
3. 批量读取文章 JSON
4. 渲染分类页模板
5. 写入 /public/categories/{category_slug}/index.html
```

如果分类下没有文章：

```text
后台保留分类
前台可不生成该分类页
```

---

# 13. 归档页生成规则

第一阶段按年份归档。

数据来源：

```text
akabane:{env}:idx:post:published
```

生成逻辑：

```text
1. 读取所有 published 文章
2. 按 published_at 提取年份
3. 按年份分组
4. 每年生成一个归档页
5. 写入 /public/archive/{year}/index.html
```

示例：

```text
/archive/2026/
/archive/2025/
```

后续扩展：

```text
/archive/2026/05/
```

---

# 14. Sitemap 生成规则

输出文件：

```text
/public/sitemap.xml
```

包含：

```text
首页
文章页
标签页
分类页
归档页
```

不包含：

```text
draft
hidden
deleted
published_pending_generate
后台页面
API 地址
```

每个 URL 包含：

```text
loc
lastmod
changefreq，可选
priority，可选
```

示例：

```xml
<url>
  <loc>https://example.com/articles/my-first-post.html</loc>
  <lastmod>2026-05-04</lastmod>
</url>
```

---

# 15. RSS 生成规则

输出文件：

```text
/public/rss.xml
```

数据来源：

```text
最近 N 篇 published 文章
```

建议 N：

```text
20
```

RSS 包含：

```text
站点标题
站点描述
文章标题
文章链接
文章摘要
发布时间
作者
```

第一阶段 RSS 可以做简版。

---

# 16. 404 / 410 页面规则

## 16.1 404 页面

输出：

```text
/public/404.html
```

用途：

```text
访问不存在页面时返回。
```

Nginx 配置可指向：

```text
error_page 404 /404.html;
```

---

## 16.2 410 页面

输出：

```text
/public/410.html
```

用途：

```text
文章已删除时可返回。
```

Nginx 可以根据规则返回，也可以把删除文章的旧 HTML 替换成一页说明。

第一阶段可选。

---

# 17. 静态文件写入策略

静态文件写入必须避免“半写入”。

不推荐：

```text
直接写 /public/articles/a.html
```

推荐：

```text
1. 写入临时文件：
   /public/articles/a.html.tmp

2. 写入完成后 rename：
   a.html.tmp → a.html

3. rename 在同一文件系统内通常是原子操作
```

这可以避免游客访问到半截 HTML。

---

# 18. 静态生成失败处理

可能失败点：

```text
Post JSON 不合法
Markdown 渲染失败
模板渲染失败
文件目录不可写
图片 URL 缺失
标签或分类引用缺失
sitemap 写入失败
CDN 刷新失败
```

建议处理规则：

```text
文章页生成失败：
发布失败，文章不进入 published。

关联页面生成失败：
发布可标记为 partial_failed，由后台提示管理员重试。

CDN 刷新失败：
不阻断发布，但记录告警。
```

更稳妥的第一阶段策略：

```text
文章页 + 首页 + 相关标签/分类页生成成功，才算发布成功。
sitemap / RSS / CDN 失败不阻断发布，但记录 warning。
```

---

# 19. CDN 刷新规则

如果启用 CDN，发布文章后刷新：

```text
当前文章 URL
首页 URL
相关标签页 URL
相关分类页 URL
归档页 URL
sitemap.xml
rss.xml
```

示例：

```text
/articles/my-first-post.html
/
/tags/redis/
/categories/backend/
/archive/2026/
/sitemap.xml
/rss.xml
```

CDN 刷新失败策略：

```text
不直接回滚文章发布
记录任务 warning
后台提示“页面已生成，CDN 刷新失败”
```

---

# 20. 静态生成任务状态

对应 `GenerationTask JSON`。

任务状态：

```text
pending
running
success
partial_failed
failed
```

状态流转：

```text
pending
  ↓
running
  ↓
success
```

或：

```text
pending
  ↓
running
  ↓
partial_failed
```

或：

```text
pending
  ↓
running
  ↓
failed
```

每次生成任务都应记录：

```text
任务 ID
任务类型
触发者
触发原因
目标文章
生成页面列表
成功数量
失败数量
错误信息
开始时间
结束时间
```

---

# 21. 增量生成影响范围表

| 操作        | 需要更新的静态页面                              |
| --------- | -------------------------------------- |
| 发布文章      | 文章页、首页、标签页、分类页、归档页、sitemap、RSS         |
| 编辑文章正文    | 文章页、首页，可选 RSS                          |
| 修改文章标题    | 文章页、首页、标签页、分类页、归档页、sitemap、RSS         |
| 修改文章 slug | 新文章页、删除旧文章页、首页、标签页、分类页、sitemap         |
| 修改文章标签    | 文章页、旧标签页、新标签页、首页、sitemap               |
| 修改文章分类    | 文章页、旧分类页、新分类页、首页、sitemap               |
| 隐藏文章      | 删除文章页、首页、标签页、分类页、归档页、sitemap、RSS       |
| 删除文章      | 删除或 410 文章页、首页、标签页、分类页、归档页、sitemap、RSS |
| 修改标签 slug | 标签页路径、文章页标签链接、sitemap                  |
| 修改分类 slug | 分类页路径、文章页分类链接、sitemap                  |
| 修改站点配置    | 全站重建                                   |
| 修改主题模板    | 全站重建                                   |
| 数据恢复      | Redis 索引重建 + 全站重建                      |

---

# 22. 静态生成伪代码

```php
final class StaticGenerateService
{
    public function publishPost(string $postId, string $operatorId): GenerationResult
    {
        $post = $this->postRepository->find($postId);

        $this->postValidator->assertPublishable($post);

        $this->postRepository->updateStatus($postId, 'published_pending_generate');

        $task = $this->generationTaskService->create([
            'type' => 'incremental_generate',
            'trigger' => 'publish_post',
            'triggered_by' => $operatorId,
            'target' => [
                'post_id' => $postId,
            ],
        ]);

        try {
            $result = $this->generateIncrementalForPost($postId, $task->id);

            if (! $result->postPageSuccess()) {
                $this->postRepository->markGenerationFailed($postId);
                return GenerationResult::failed($result->errors());
            }

            $this->postRepository->markPublished($postId);
            $this->indexService->addPublishedPost($post);

            $this->generationTaskService->markSuccess($task->id, $result);

            return GenerationResult::success();
        } catch (\Throwable $e) {
            $this->generationTaskService->markFailed($task->id, $e);
            $this->postRepository->markGenerationFailed($postId);

            return GenerationResult::failed([$e->getMessage()]);
        }
    }
}
```

---

# 23. 模板设计建议

Hyperf 生成静态 HTML 时需要模板引擎。

可选方案：

```text
1. 原生 PHP 模板
2. Plates
3. Twig
4. Blade-like 模板
```

第一阶段建议：

```text
Plates 或原生 PHP 模板
```

理由：

```text
轻量
不依赖 Node SSR
和 PHP 生态贴合
容易输出静态 HTML
```

模板目录建议：

```text
/resources/templates/default
├─ layout.php
├─ index.php
├─ post.php
├─ tag.php
├─ category.php
├─ archive.php
├─ 404.php
├─ 410.php
└─ partials/
   ├─ header.php
   ├─ footer.php
   ├─ post-card.php
   └─ pagination.php
```

---

# 24. 静态生成与 Redis 的关系

Redis 提供：

```text
文章 JSON
标签 JSON
分类 JSON
图片元信息
系统配置
发布索引
生成任务记录
```

静态生成器输出：

```text
HTML 文件
XML 文件
RSS 文件
本地静态资源引用
```

注意：

```text
HTML 不存 Redis。
Redis 只存生成任务和内容源数据。
```

这是很重要的边界。

---

# 25. 第一阶段建议实现范围

## 必须实现

```text
1. 文章页生成
2. 首页生成
3. 标签页生成
4. 分类页生成
5. 归档页生成
6. sitemap.xml 生成
7. 404.html 生成
8. 增量生成
9. 全站重建
10. 静态文件原子写入
11. GenerationTask 记录
```

## 可以简化

```text
1. RSS 可以先做简版
2. CDN 刷新可以先预留接口
3. 410 页面可以先不细做
4. StaticPageMeta 可以暂不落 Redis
5. 阅读统计可以暂不做实时
```

---

# 26. 静态生成设计结论

这套静态生成设计的核心原则是：

```text
1. 写入时动态，访问时静态。
2. Redis JSON 是内容真源。
3. 静态 HTML 是可重建产物。
4. published 状态必须以静态生成成功为前提。
5. 删除、隐藏、编辑文章时必须同步更新关联静态页。
6. 全站重建是系统的维修总闸。
7. 静态文件写入必须使用原子替换，避免半成品页面。
```

一句话总结：

> 赤羽博客框架的前台不是“实时煮面”，而是“提前烘焙”。Redis 保存配方，Hyperf 负责烘焙，Nginx/CDN 把刚出炉的静态页面装进闪电快递盒。
