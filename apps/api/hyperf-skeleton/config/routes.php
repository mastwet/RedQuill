<?php

declare(strict_types=1);

use Hyperf\HttpServer\Router\Router;

Router::addRoute(['GET', 'POST', 'HEAD'], '/', 'App\Controller\IndexController@index');

Router::get('/favicon.ico', function () {
    return '';
});

// Admin API Group
Router::addGroup('/api', function () {
    // Auth
    Router::addGroup('/auth', function () {
        Router::post('/login', 'App\Controller\Admin\AuthController@login');
        Router::post('/logout', 'App\Controller\Admin\AuthController@logout');
        Router::get('/me', 'App\Controller\Admin\AuthController@me');
    });

    // Admin routes
    Router::addGroup('/admin', function () {
        // Posts
        Router::addGroup('/posts', function () {
            Router::get('', 'App\Controller\Admin\PostController@index');
            Router::get('/{id}', 'App\Controller\Admin\PostController@show');
            Router::post('', 'App\Controller\Admin\PostController@store');
            Router::put('/{id}', 'App\Controller\Admin\PostController@update');
            Router::post('/{id}/save-draft', 'App\Controller\Admin\PostController@saveDraft');
            Router::post('/{id}/publish', 'App\Controller\Admin\PostController@publish');
            Router::post('/{id}/hide', 'App\Controller\Admin\PostController@hide');
            Router::post('/{id}/delete', 'App\Controller\Admin\PostController@delete');
        });

        // Tags
        Router::addGroup('/tags', function () {
            Router::get('', 'App\Controller\Admin\TagController@index');
            Router::post('', 'App\Controller\Admin\TagController@store');
            Router::put('/{id}', 'App\Controller\Admin\TagController@update');
            Router::delete('/{id}', 'App\Controller\Admin\TagController@delete');
        });

        // Categories
        Router::addGroup('/categories', function () {
            Router::get('', 'App\Controller\Admin\CategoryController@index');
            Router::post('', 'App\Controller\Admin\CategoryController@store');
            Router::put('/{id}', 'App\Controller\Admin\CategoryController@update');
            Router::delete('/{id}', 'App\Controller\Admin\CategoryController@delete');
        });

        // Images
        Router::addGroup('/images', function () {
            Router::post('/upload', 'App\Controller\Admin\ImageController@upload');
            Router::get('', 'App\Controller\Admin\ImageController@index');
            Router::get('/{id}', 'App\Controller\Admin\ImageController@show');
        });

        // Config
        Router::addGroup('/config', function () {
            Router::get('', 'App\Controller\Admin\ConfigController@index');
            Router::put('', 'App\Controller\Admin\ConfigController@update');
        });

        // Static Generation
        Router::addGroup('/generate', function () {
            Router::post('/post/{id}', 'App\Controller\Admin\GenerateController@generatePost');
            Router::post('/all', 'App\Controller\Admin\GenerateController@generateAll');
            Router::get('/tasks', 'App\Controller\Admin\GenerateController@tasks');
            Router::get('/report/latest', 'App\Controller\Admin\GenerateController@latestReport');
        });

        // Backup and Restore
        Router::addGroup('/backup', function () {
            Router::post('', 'App\Controller\Admin\BackupController@create');
            Router::get('s', 'App\Controller\Admin\BackupController@index'); // /api/admin/backups
            Router::post('/restore', 'App\Controller\Admin\BackupController@restore'); // Wait, usually this would be under /backups/restore, keeping it simple as /api/admin/restore
        });
        
        Router::post('/restore', 'App\Controller\Admin\BackupController@restore');
    });
});
