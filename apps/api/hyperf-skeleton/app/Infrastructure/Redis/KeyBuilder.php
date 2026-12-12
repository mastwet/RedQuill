<?php

declare(strict_types=1);

namespace App\Infrastructure\Redis;

class KeyBuilder
{
    // Entities
    public static function user(string $userId): string { return "blog:user:{$userId}"; }
    public static function post(string $postId): string { return "blog:post:{$postId}"; }
    public static function tag(string $tagId): string { return "blog:tag:{$tagId}"; }
    public static function category(string $categoryId): string { return "blog:category:{$categoryId}"; }
    public static function image(string $imageId): string { return "blog:image:{$imageId}"; }
    public static function configSystem(): string { return "blog:config:system"; }
    
    // Stats
    public static function postStats(string $postId): string { return "blog:stats:post:{$postId}"; }

    // Indices
    public static function idxPostsPublished(): string { return "blog:idx:posts:published"; }
    public static function idxPostsDraft(string $authorId): string { return "blog:idx:posts:draft:{$authorId}"; }
    public static function idxAuthorPosts(string $authorId): string { return "blog:idx:author:{$authorId}:posts"; }
    public static function idxTagPosts(string $tagId): string { return "blog:idx:tag:{$tagId}:posts"; }
    public static function idxCategoryPosts(string $categoryId): string { return "blog:idx:category:{$categoryId}:posts"; }
    public static function idxImagesPost(string $postId): string { return "blog:idx:images:post:{$postId}"; }
    public static function idxTagsAll(): string { return "blog:idx:tags:all"; }
    public static function idxCategoriesAll(): string { return "blog:idx:categories:all"; }

    // Slugs mappings
    public static function slugPost(string $slug): string { return "blog:slug:post:{$slug}"; }
    public static function slugTag(string $slug): string { return "blog:slug:tag:{$slug}"; }
    public static function slugCategory(string $slug): string { return "blog:slug:category:{$slug}"; }

    // Static Generation Tasks
    public static function genTask(string $taskId): string { return "blog:gen:task:{$taskId}"; }
    public static function genQueue(): string { return "blog:gen:queue"; }
    public static function genLastReport(): string { return "blog:gen:last_report"; }
    public static function genPage(string $pageId): string { return "blog:gen:page:{$pageId}"; }
    public static function idxGenTasks(): string { return "blog:idx:gen:tasks"; }
}
