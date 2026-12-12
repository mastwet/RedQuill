# 8. 游客访问文章详情流程，静态访问

```mermaid
flowchart TD
    A([开始]) --> B[游客访问文章 URL]
    B --> C[请求到达 CDN]
    C --> D{CDN 是否命中 article.html}

    D -- 是 --> D1[CDN 直接返回文章静态 HTML]
    D1 --> Z([结束])

    D -- 否 --> E[CDN 回源 Nginx]
    E --> F[Nginx 查找 article.html]
    F --> G{静态文章页是否存在}

    G -- 否 --> G1[返回 404.html]
    G1 --> Z

    G -- 是 --> H[Nginx 返回 article.html]
    H --> I[CDN 缓存文章页]
    I --> J[游客阅读文章]
    J --> K{是否启用阅读统计 API}

    K -- 否 --> Z
    K -- 是 --> L[浏览器异步请求 view API]
    L --> M[Hyperf 更新文章统计]
    M --> Z
```

---
