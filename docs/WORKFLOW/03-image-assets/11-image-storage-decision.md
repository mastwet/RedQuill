# 11. 图片存储方式决策流程

```mermaid
flowchart TD
    A([开始]) --> B[读取系统图片存储配置]
    B --> C[读取作者选择]
    C --> D{作者是否选择 default}

    D -- 是 --> E[使用系统默认存储方式]
    D -- 否 --> F[使用作者选择的存储方式]

    E --> G[得到候选存储方式]
    F --> G

    G --> H{候选方式是否为 local}
    H -- 是 --> I{local_enabled 是否为 true}
    I -- 否 --> I1[返回本地存储未启用错误]
    I1 --> Z([结束])
    I -- 是 --> J[返回 local]

    H -- 否 --> K{候选方式是否为 external}
    K -- 是 --> L{external_enabled 是否为 true}
    L -- 否 --> L1[返回外部存储未启用错误]
    L1 --> Z
    L -- 是 --> M[返回 external]

    K -- 否 --> N[返回非法存储方式错误]
    N --> Z

    J --> Z
    M --> Z
```

---
