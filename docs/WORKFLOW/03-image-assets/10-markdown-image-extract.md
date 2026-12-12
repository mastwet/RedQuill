# 10. Markdown 图片提取与存储流程

```mermaid
flowchart TD
    A([开始]) --> B[接收 Markdown 内容]
    B --> C[解析 Markdown]
    C --> D[提取图片引用]
    D --> E{是否存在图片引用}

    E -- 否 --> E1[返回空 image_ids]
    E1 --> Z([结束])

    E -- 是 --> F[读取系统图片存储配置]
    F --> G[读取作者上传时选择的图片存储选项]
    G --> H[进入图片存储方式决策流程]
    H --> I{最终存储方式}

    I -- local --> J[本地图片存储]
    I -- external --> K[外部对象存储上传]

    J --> L[生成 image_id]
    K --> L

    L --> M[生成图片资源元信息 JSON]
    M --> N[写入 Redis 图片元信息]
    N --> O[更新文章图片索引]
    O --> P[替换或记录 Markdown 图片引用]
    P --> Q[返回 image_ids 和更新后的 Markdown]
    Q --> Z
```

---
