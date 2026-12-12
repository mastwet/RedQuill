# 2. 保存草稿流程

```mermaid
flowchart TD
    A([开始]) --> B[作者进入文章编辑器]
    B --> C[输入标题 Markdown 标签 图片选项]
    C --> D[点击保存草稿]
    D --> E[Nuxt 后台提交保存草稿 API]
    E --> F[Hyperf 校验登录状态]
    F --> G{是否已登录}

    G -- 否 --> G1[返回 401 未登录]
    G1 --> Z([结束])

    G -- 是 --> H[校验作者权限]
    H --> I{是否有 author 或 admin 权限}

    I -- 否 --> I1[返回 403 无权限]
    I1 --> Z

    I -- 是 --> J[基础字段校验]
    J --> K[解析 Markdown]
    K --> L{Markdown 中是否有图片}

    L -- 否 --> M[跳过图片处理]
    L -- 是 --> N[进入图片提取与存储流程]

    N --> O[返回 image_ids 和更新后的 Markdown]
    M --> P[生成文章 JSON]
    O --> P

    P --> Q[设置 status 为 draft]
    Q --> R[执行 JSON Schema 校验]
    R --> S{JSON 是否合法}

    S -- 否 --> S1[返回校验错误]
    S1 --> Z

    S -- 是 --> T[写入 Redis 文章 JSON]
    T --> U[更新作者草稿索引]
    U --> V[返回草稿保存成功]
    V --> Z
```

---
