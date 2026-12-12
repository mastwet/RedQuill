# 3. 发布文章与静态生成流程，核心主流程

```mermaid
flowchart TD
    A([开始]) --> B[作者点击发布文章]
    B --> C[Nuxt 后台提交发布 API]
    C --> D[Hyperf 校验登录状态]
    D --> E{是否已登录}

    E -- 否 --> E1[返回 401 未登录]
    E1 --> Z([结束])

    E -- 是 --> F[校验作者权限]
    F --> G{是否有发布权限}

    G -- 否 --> G1[返回 403 无权限]
    G1 --> Z

    G -- 是 --> H[校验标题 正文 slug 标签]
    H --> I{标题和正文是否合法}

    I -- 否 --> I1[返回字段错误]
    I1 --> Z

    I -- 是 --> J{slug 是否唯一}

    J -- 否 --> J1[返回 slug 冲突]
    J1 --> Z

    J -- 是 --> K{标签是否有效}

    K -- 否 --> K1[返回标签错误]
    K1 --> Z

    K -- 是 --> L[解析 Markdown]
    L --> M[执行 Markdown 安全过滤]
    M --> N{是否有图片引用}

    N -- 否 --> O[跳过图片处理]
    N -- 是 --> P[图片提取与存储流程]

    P --> Q[返回 image_ids]
    O --> R[生成文章 JSON]
    Q --> R

    R --> S[设置状态为 published_pending_generate]
    S --> T[写入 Redis 文章 JSON]
    T --> U[生成静态文章页 article.html]
    U --> V{文章页生成是否成功}

    V -- 否 --> V1[标记生成失败]
    V1 --> V2[返回发布失败或待生成]
    V2 --> Z

    V -- 是 --> W[更新首页 HTML]
    W --> X[更新标签页 HTML]
    X --> Y[更新分类页 HTML]
    Y --> AA[更新归档页 HTML]
    AA --> AB[更新 sitemap.xml]
    AB --> AC[更新 RSS 可选]
    AC --> AD{静态页面是否全部生成成功}

    AD -- 否 --> AD1[记录生成错误]
    AD1 --> AD2[返回部分失败]
    AD2 --> Z

    AD -- 是 --> AE[更新文章状态为 published]
    AE --> AF[更新 Redis published 索引]
    AF --> AG[更新 slug 映射]
    AG --> AH[更新作者文章索引]
    AH --> AI[更新标签文章索引]
    AI --> AJ[更新分类文章索引]
    AJ --> AK[初始化文章统计数据]
    AK --> AL{是否启用 CDN 刷新}

    AL -- 否 --> AM[返回发布成功]
    AL -- 是 --> AN[刷新 CDN 缓存]
    AN --> AO[记录 CDN 刷新结果]
    AO --> AM

    AM --> Z
```

---
