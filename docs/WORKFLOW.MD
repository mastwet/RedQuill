# WORKFLOW 文档索引（按文件夹拆分）

原 `WORKFLOW.MD` 已拆分为按业务域组织的分文件夹结构，便于维护与引用。

## 背景说明

我们现在的位置：

```text
已完成：
1. 需求分析
2. DFD 数据流图
3. 数据字典
4. E-R 图 / Redis JSON 实体关系图
5. 功能分解图
6. Mini-Spec 处理说明初版

现在要做：
7. 业务流程图，使用 Mermaid

由于最终架构改成：
后台 Nuxt + Vuetify
API Hyperf
存储 Redis + JSON
前台 Hyperf 生成静态 HTML
访问由 Nginx / CDN 返回

所以业务流程图必须围绕“发布时生成，访问时静态返回”来画。
```

下面给你一套**完整业务流程图 Mermaid 版**。

---

## 目录

### 00-overview
- [25. 系统总业务链路图](./WORKFLOW/00-overview/25-system-overall-flow.md)

### 01-admin-write
- [1. 作者 / 管理员登录流程](./WORKFLOW/01-admin-write/01-login.md)
- [2. 保存草稿流程](./WORKFLOW/01-admin-write/02-save-draft.md)
- [3. 发布文章与静态生成流程，核心主流程](./WORKFLOW/01-admin-write/03-publish-and-generate.md)
- [4. 编辑已发布文章流程](./WORKFLOW/01-admin-write/04-edit-published-article.md)
- [5. 隐藏文章流程](./WORKFLOW/01-admin-write/05-hide-article.md)
- [6. 删除文章流程，软删除](./WORKFLOW/01-admin-write/06-soft-delete-article.md)

### 02-frontend-static
- [7. 游客访问首页流程，静态访问](./WORKFLOW/02-frontend-static/07-homepage-access.md)
- [8. 游客访问文章详情流程，静态访问](./WORKFLOW/02-frontend-static/08-article-detail-access.md)
- [9. 游客访问标签页 / 分类页 / 归档页流程](./WORKFLOW/02-frontend-static/09-tag-category-archive-access.md)

### 03-image-assets
- [10. Markdown 图片提取与存储流程](./WORKFLOW/03-image-assets/10-markdown-image-extract.md)
- [11. 图片存储方式决策流程](./WORKFLOW/03-image-assets/11-image-storage-decision.md)
- [12. 本地图片存储流程](./WORKFLOW/03-image-assets/12-local-image-storage.md)
- [13. 外部对象存储图片流程](./WORKFLOW/03-image-assets/13-external-image-storage.md)

### 04-admin-management
- [14. 管理员修改图片存储配置流程](./WORKFLOW/04-admin-management/14-image-storage-config.md)
- [15. 标签管理流程，创建和修改](./WORKFLOW/04-admin-management/15-tag-management.md)
- [16. 删除标签流程](./WORKFLOW/04-admin-management/16-delete-tag.md)
- [17. 分类管理流程，创建和修改](./WORKFLOW/04-admin-management/17-category-management.md)

### 05-system-maintenance
- [18. 全站静态重建流程](./WORKFLOW/05-system-maintenance/18-full-site-rebuild.md)
- [19. 增量静态生成流程](./WORKFLOW/05-system-maintenance/19-incremental-static-generation.md)
- [20. JSON Schema 校验流程](./WORKFLOW/05-system-maintenance/20-json-schema-validation.md)
- [21. Markdown 安全过滤流程](./WORKFLOW/05-system-maintenance/21-markdown-security-filter.md)
- [22. 数据备份流程](./WORKFLOW/05-system-maintenance/22-data-backup.md)
- [23. 数据恢复流程](./WORKFLOW/05-system-maintenance/23-data-restore.md)
- [24. Redis 索引重建流程](./WORKFLOW/05-system-maintenance/24-redis-index-rebuild.md)

## 最终建议（原文保留）

```text
第一组：后台写入流程
1. 登录
2. 保存草稿
3. 发布文章
4. 编辑文章
5. 隐藏文章
6. 删除文章

第二组：前台静态访问流程
7. 首页访问
8. 文章详情访问
9. 标签页 / 分类页 / 归档页访问

第三组：图片资源流程
10. Markdown 图片提取
11. 图片存储方式决策
12. 本地图片存储
13. 外部对象存储

第四组：后台管理流程
14. 图片存储配置
15. 标签管理
16. 分类管理

第五组：系统维护流程
17. 全站静态重建
18. 增量静态生成
19. JSON Schema 校验
20. Markdown 安全过滤
21. 数据备份
22. 数据恢复
23. Redis 索引重建
```

## 更新后的分组（本次拆分）

- 后台写入流程：1-6
- 前台静态访问流程：7-9
- 图片资源流程：10-13
- 后台管理流程：14-17
- 系统维护流程：18-24
- 总链路图：25
