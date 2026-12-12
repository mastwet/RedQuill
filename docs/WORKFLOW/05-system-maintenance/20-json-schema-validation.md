# 20. JSON Schema 校验流程

```mermaid
flowchart TD
    A([开始]) --> B[接收待校验 JSON]
    B --> C[判断实体类型]
    C --> D{实体类型}

    D -- User --> E[读取 User Schema]
    D -- Post --> F[读取 Post Schema]
    D -- Tag --> G[读取 Tag Schema]
    D -- Category --> H[读取 Category Schema]
    D -- Image --> I[读取 ImageResource Schema]
    D -- Config --> J[读取 SystemConfig Schema]

    E --> K[校验 schema_version]
    F --> K
    G --> K
    H --> K
    I --> K
    J --> K

    K --> L{schema_version 是否存在}
    L -- 否 --> L1[返回版本错误]
    L1 --> Z([结束])

    L -- 是 --> M[校验必填字段]
    M --> N{必填字段是否完整}

    N -- 否 --> N1[返回字段缺失错误]
    N1 --> Z

    N -- 是 --> O[校验字段类型]
    O --> P{字段类型是否正确}

    P -- 否 --> P1[返回类型错误]
    P1 --> Z

    P -- 是 --> Q[校验枚举值]
    Q --> R{枚举值是否合法}

    R -- 否 --> R1[返回枚举错误]
    R1 --> Z

    R -- 是 --> S[校验引用关系]
    S --> T{引用是否有效}

    T -- 否 --> T1[返回引用错误]
    T1 --> Z

    T -- 是 --> U[返回合法 JSON]
    U --> Z
```

---
