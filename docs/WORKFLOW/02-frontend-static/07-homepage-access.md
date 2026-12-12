# 7. 游客访问首页流程，静态访问

```mermaid
flowchart TD
    A([开始]) --> B[游客访问首页]
    B --> C[请求到达 CDN]
    C --> D{CDN 是否命中缓存}

    D -- 是 --> D1[CDN 直接返回 index.html]
    D1 --> Z([结束])

    D -- 否 --> E[CDN 回源 Nginx]
    E --> F[Nginx 查找静态首页文件]
    F --> G{index.html 是否存在}

    G -- 否 --> G1[返回 404 页面]
    G1 --> Z

    G -- 是 --> H[Nginx 返回 index.html]
    H --> I[CDN 缓存首页]
    I --> J[游客看到首页文章列表]
    J --> Z
```

---
