# 9. 游客访问标签页 / 分类页 / 归档页流程

```mermaid
flowchart TD
    A([开始]) --> B[游客访问标签页 分类页 或归档页]
    B --> C[请求到达 CDN]
    C --> D{CDN 是否命中静态页面}

    D -- 是 --> D1[CDN 直接返回静态 HTML]
    D1 --> Z([结束])

    D -- 否 --> E[CDN 回源 Nginx]
    E --> F[Nginx 查找对应 index.html]
    F --> G{静态页面是否存在}

    G -- 否 --> G1[返回 404.html]
    G1 --> Z

    G -- 是 --> H[Nginx 返回静态页面]
    H --> I[CDN 缓存页面]
    I --> J[游客看到文章列表]
    J --> Z
```

---
