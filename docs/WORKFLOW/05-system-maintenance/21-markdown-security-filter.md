# 21. Markdown 安全过滤流程

```mermaid
flowchart TD
    A([开始]) --> B[接收 Markdown 内容]
    B --> C[解析 Markdown]
    C --> D[识别 HTML 内容]
    D --> E[读取系统安全配置]
    E --> F{是否允许 raw HTML}

    F -- 否 --> G[转义或移除 raw HTML]
    F -- 是 --> H[进入 HTML 白名单过滤]

    G --> I[过滤危险链接]
    H --> I

    I --> J[过滤 javascript 链接]
    J --> K[过滤危险标签]
    K --> L[过滤危险属性]
    L --> M[过滤危险 img 属性]
    M --> N[生成安全 Markdown 或 HTML]
    N --> O[返回安全内容]
    O --> Z([结束])
```

---
