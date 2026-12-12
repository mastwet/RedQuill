# 赤羽博客框架：UML 状态图设计 V1

建议先做 4 张核心状态图：

```text id="1ganzg"
1. 文章状态图
2. 静态生成任务状态图
3. 图片资源状态图
4. 用户状态图
```

其中最重要的是 **文章状态图**，因为它直接影响：

```text id="2dg51l"
是否生成静态 HTML
是否进入 published 索引
是否出现在首页 / 标签页 / 分类页 / 归档页
游客是否可访问
```

---

# 1. 文章状态图

文章状态：

```text id="oh6pjd"
draft
published_pending_generate
published
hidden
deleted
```

## Mermaid 状态图

```mermaid id="o9fwty"
stateDiagram-v2
    [*] --> draft: 创建文章 / 保存草稿

    draft --> draft: 编辑草稿 / 保存草稿
    draft --> published_pending_generate: 点击发布

    published_pending_generate --> published: 静态生成成功
    published_pending_generate --> draft: 取消发布 / 退回草稿
    published_pending_generate --> published_pending_generate: 静态生成失败 / 等待重试

    published --> published: 编辑文章并重新生成成功
    published --> published_pending_generate: 编辑已发布文章并触发重新生成
    published --> hidden: 隐藏文章
    published --> deleted: 删除文章

    hidden --> published_pending_generate: 重新发布 / 恢复显示
    hidden --> deleted: 删除文章

    deleted --> [*]: 归档结束
```

---

## 状态说明

| 状态                           | 含义     | 是否进入 published 索引 | 是否生成前台 HTML | 游客可访问 |
| ---------------------------- | ------ | ----------------: | ----------: | ----: |
| `draft`                      | 草稿     |                 否 |           否 |     否 |
| `published_pending_generate` | 等待静态生成 |                 否 |           否 |     否 |
| `published`                  | 已发布    |                 是 |           是 |     是 |
| `hidden`                     | 已隐藏    |                 否 |  否，或保留但不可访问 |     否 |
| `deleted`                    | 软删除    |                 否 |   否，或生成 410 |     否 |

---

## 关键规则

```text id="t8o3cj"
BR-POST-STATE-001 draft 不允许进入游客可见索引。
BR-POST-STATE-002 published_pending_generate 不允许进入 published 索引。
BR-POST-STATE-003 只有静态生成成功后，文章才能变为 published。
BR-POST-STATE-004 published 文章必须存在静态文章页。
BR-POST-STATE-005 hidden 文章必须从 published 索引移除。
BR-POST-STATE-006 deleted 文章必须从 published、tag、category 等游客可见索引移除。
BR-POST-STATE-007 deleted 是软删除，Post JSON 默认保留。
```

---

# 2. 文章发布失败状态图

可以单独补一张，用来强调静态生成失败时不直接 published。

```mermaid id="ed9vjf"
stateDiagram-v2
    [*] --> draft: 创建草稿

    draft --> validating: 点击发布
    validating --> draft: 校验失败
    validating --> pending_generate: 校验成功

    pending_generate --> generating: 创建生成任务
    generating --> published: 静态生成成功
    generating --> generate_failed: 静态生成失败

    generate_failed --> generating: 手动重试生成
    generate_failed --> draft: 退回草稿
    generate_failed --> deleted: 删除文章

    published --> [*]
```

这张图可以作为文章发布流程的补充说明。

---

# 3. 静态生成任务状态图

静态生成任务状态：

```text id="drsjef"
pending
running
success
partial_failed
failed
cancelled
```

其中 `cancelled` 可以预留，第一阶段也可以不实现。

## Mermaid 状态图

```mermaid id="o5nlxq"
stateDiagram-v2
    [*] --> pending: 创建生成任务

    pending --> running: 开始执行
    pending --> cancelled: 管理员取消 / 系统取消

    running --> success: 全部页面生成成功
    running --> partial_failed: 核心页面成功 / 非核心页面失败
    running --> failed: 核心页面生成失败

    partial_failed --> running: 重试失败页面
    partial_failed --> success: 重试成功
    partial_failed --> failed: 重试失败且核心页面受影响

    failed --> running: 手动重试
    failed --> cancelled: 放弃任务

    success --> [*]
    cancelled --> [*]
```

---

## 生成任务状态说明

| 状态               | 含义       | 是否成功 | 是否需要人工处理 |
| ---------------- | -------- | ---: | -------: |
| `pending`        | 已创建，等待执行 |    否 |        否 |
| `running`        | 正在执行     |    否 |        否 |
| `success`        | 全部成功     |    是 |        否 |
| `partial_failed` | 部分失败     |   部分 |        是 |
| `failed`         | 失败       |    否 |        是 |
| `cancelled`      | 已取消      |    否 |      视情况 |

---

## 关键规则

```text id="9am5k5"
BR-GEN-STATE-001 新建任务默认为 pending。
BR-GEN-STATE-002 执行时必须变为 running。
BR-GEN-STATE-003 文章页生成失败时，任务应标记为 failed。
BR-GEN-STATE-004 sitemap、RSS、CDN 刷新失败可标记为 partial_failed。
BR-GEN-STATE-005 failed 任务允许手动重试。
BR-GEN-STATE-006 success 任务不可再次执行，只能创建新任务。
```

---

# 4. 图片资源状态图

图片资源状态：

```text id="luy7f1"
active
orphan
deleted
```

含义：

```text id="jsukl0"
active：正在被文章引用，或可正常使用
orphan：图片存在，但暂时没有文章引用
deleted：图片已删除或标记删除
```

## Mermaid 状态图

```mermaid id="4tz4fh"
stateDiagram-v2
    [*] --> active: 上传图片并被文章引用

    active --> active: 被其他文章继续引用
    active --> orphan: 文章移除图片引用
    active --> deleted: 管理员强制删除 / 所属文章删除并选择清理图片

    orphan --> active: 被文章重新引用
    orphan --> deleted: 清理孤儿图片

    deleted --> [*]
```

---

## 图片资源状态说明

| 状态        | 含义     | 图片文件是否存在 | Redis 元信息是否保留 |
| --------- | ------ | -------: | ------------: |
| `active`  | 正常使用   |        是 |             是 |
| `orphan`  | 暂无文章引用 |        是 |             是 |
| `deleted` | 已删除    |   否或不可访问 |       可保留删除记录 |

---

## 关键规则

```text id="89l661"
BR-IMG-STATE-001 上传成功后默认 active。
BR-IMG-STATE-002 如果文章不再引用某图片，该图片可转为 orphan。
BR-IMG-STATE-003 第一阶段可禁止删除 active 图片。
BR-IMG-STATE-004 删除 orphan 图片时，应删除本地文件或外部对象，并更新 ImageResource JSON。
BR-IMG-STATE-005 Redis 不保存图片二进制，只保存图片元信息。
```

---

# 5. 用户状态图

用户状态：

```text id="nxxa1p"
active
disabled
deleted，可选
```

第一阶段建议只做：

```text id="yuxml4"
active
disabled
```

## Mermaid 状态图

```mermaid id="i780fh"
stateDiagram-v2
    [*] --> active: 创建用户

    active --> active: 修改资料 / 修改密码 / 正常登录
    active --> disabled: 管理员禁用用户

    disabled --> active: 管理员启用用户
    disabled --> deleted: 删除用户，可选

    deleted --> [*]
```

---

## 用户状态说明

| 状态         | 含义    | 是否允许登录 | 是否允许发布文章 |
| ---------- | ----- | -----: | -------: |
| `active`   | 正常用户  |      是 |    取决于角色 |
| `disabled` | 被禁用   |      否 |        否 |
| `deleted`  | 删除，可选 |      否 |        否 |

---

## 关键规则

```text id="2jg83v"
BR-USER-STATE-001 active 用户可以登录。
BR-USER-STATE-002 disabled 用户不能登录。
BR-USER-STATE-003 disabled 用户已有文章不自动删除。
BR-USER-STATE-004 删除用户前必须处理其文章归属。
BR-USER-STATE-005 第一阶段建议不做硬删除用户，只支持禁用。
```

---

# 6. 标签状态图

标签状态：

```text id="ckwwh7"
active
disabled
deleted，可选
```

## Mermaid 状态图

```mermaid id="82lhne"
stateDiagram-v2
    [*] --> active: 创建标签

    active --> active: 修改名称 / 修改描述
    active --> disabled: 禁用标签
    active --> deleted: 删除标签

    disabled --> active: 启用标签
    disabled --> deleted: 删除标签

    deleted --> [*]
```

---

## 标签状态说明

| 状态         | 是否后台可见 | 是否前台可见 | 是否可绑定文章 |
| ---------- | -----: | -----: | ------: |
| `active`   |      是 |      是 |       是 |
| `disabled` |      是 |      否 |       否 |
| `deleted`  |  否或仅日志 |      否 |       否 |

---

## 关键规则

```text id="4zl7rg"
BR-TAG-STATE-001 active 标签可以被文章绑定。
BR-TAG-STATE-002 disabled 标签不出现在前台标签页。
BR-TAG-STATE-003 disabled 标签不建议继续绑定新文章。
BR-TAG-STATE-004 被文章引用的标签第一阶段禁止删除。
BR-TAG-STATE-005 标签 slug 修改后必须重新生成标签页和相关文章页。
```

---

# 7. 分类状态图

分类和标签类似。

```mermaid id="bh9d0z"
stateDiagram-v2
    [*] --> active: 创建分类

    active --> active: 修改名称 / 修改描述 / 修改排序
    active --> disabled: 禁用分类
    active --> deleted: 删除分类

    disabled --> active: 启用分类
    disabled --> deleted: 删除分类

    deleted --> [*]
```

---

## 分类关键规则

```text id="7shnyw"
BR-CAT-STATE-001 active 分类可以被文章绑定。
BR-CAT-STATE-002 disabled 分类不出现在前台导航和分类页。
BR-CAT-STATE-003 被文章引用的分类第一阶段禁止删除。
BR-CAT-STATE-004 分类 slug 修改后必须重新生成分类页和相关文章页。
```

---

# 8. 系统配置状态图，可选

系统配置通常不是“状态流转对象”，但图片存储配置会影响发布流程，所以可以画一个配置有效性状态图。

```mermaid id="opwewp"
stateDiagram-v2
    [*] --> valid: 初始配置合法

    valid --> editing: 管理员修改配置
    editing --> validating: 提交配置
    validating --> valid: 校验通过并保存
    validating --> invalid: 校验失败

    invalid --> editing: 返回编辑
    valid --> needs_rebuild: 修改影响前台生成的配置
    needs_rebuild --> valid: 执行全站重建
```

---

## 配置规则

```text id="gkqeld"
BR-CONFIG-STATE-001 系统配置写入前必须通过 JSON Schema 校验。
BR-CONFIG-STATE-002 图片存储配置必须至少启用 local 或 external 中的一种。
BR-CONFIG-STATE-003 default 图片存储方式必须指向已启用项。
BR-CONFIG-STATE-004 修改 static 输出路径、站点 base_url、主题配置后，应提示全站重建。
```

---

# 9. 汇总：最重要的状态约束

真正需要开发者牢牢记住的是这几条：

```text id="tbf66t"
1. 文章只有 published 状态才允许进入前台可见索引。
2. 文章只有静态生成成功后才能从 published_pending_generate 进入 published。
3. hidden 和 deleted 必须移出所有游客可见索引。
4. failed 生成任务允许重试，但 success 任务不应重复执行。
5. disabled 用户不能登录，也不能继续发布文章。
6. active 图片如果仍被文章引用，第一阶段不允许直接删除。
7. 修改会影响前台页面结构的配置后，应执行全站重建。
```

---

# 10. 状态图阶段结论

状态图完成后，我们已经把系统的核心生命周期定义清楚了：

```text id="h8c0g3"
文章：
草稿 → 待生成 → 已发布 → 隐藏 / 删除

生成任务：
待执行 → 执行中 → 成功 / 部分失败 / 失败

图片：
使用中 → 孤儿 → 删除

用户：
正常 → 禁用

标签 / 分类：
启用 → 禁用 / 删除
```

这一步很关键，因为它会直接指导：

```text id="tvo3nk"
Service 层业务判断
Repository 索引维护
静态生成触发条件
API 返回错误码
TDD 测试用例
```

下一步建议进入最后一个大块：

```text id="26ne3w"
测试用例 / TDD 设计
```

也就是把前面这些业务规则变成可以验证的测试清单。
