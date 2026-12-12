# 1. 作者 / 管理员登录流程

```mermaid
flowchart TD
    A([开始]) --> B[进入后台登录页]
    B --> C[输入账号和密码]
    C --> D[Nuxt 后台提交登录请求]
    D --> E[Hyperf API 接收请求]
    E --> F{账号或密码是否为空}

    F -- 是 --> F1[返回字段错误]
    F1 --> Z([结束])

    F -- 否 --> G[读取用户 JSON]
    G --> H{用户是否存在}

    H -- 否 --> H1[返回登录失败]
    H1 --> Z

    H -- 是 --> I{用户状态是否 active}

    I -- 否 --> I1[返回账号不可用]
    I1 --> Z

    I -- 是 --> J[校验 password_hash]
    J --> K{密码是否正确}

    K -- 否 --> K1[记录失败次数]
    K1 --> K2[返回登录失败]
    K2 --> Z

    K -- 是 --> L[生成 Token 或 Session]
    L --> M[返回登录成功]
    M --> N[进入 Nuxt + Vuetify 后台]
    N --> Z
```

---
