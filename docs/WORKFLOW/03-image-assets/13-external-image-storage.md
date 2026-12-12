# 13. 外部对象存储图片流程

```mermaid
flowchart TD
    A([开始]) --> B[接收待上传图片]
    B --> C[校验 MIME 类型]
    C --> D{类型是否允许}

    D -- 否 --> D1[返回图片类型错误]
    D1 --> Z([结束])

    D -- 是 --> E[校验图片大小]
    E --> F{大小是否允许}

    F -- 否 --> F1[返回图片过大错误]
    F1 --> Z

    F -- 是 --> G[读取外部对象存储配置]
    G --> H{配置是否完整}

    H -- 否 --> H1[返回对象存储配置错误]
    H1 --> Z

    H -- 是 --> I[生成 image_id]
    I --> J[生成 object_key]
    J --> K[上传到外部对象存储]
    K --> L{上传是否成功}

    L -- 否 --> L1[返回上传失败]
    L1 --> Z

    L -- 是 --> M[获取 public_url]
    M --> N[生成图片元信息 JSON]
    N --> O[写入 Redis 图片元信息]
    O --> P[返回 image_id object_key public_url]
    P --> Z
```

---
