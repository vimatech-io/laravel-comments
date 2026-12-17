<?php

declare(strict_types=1);

namespace Vimatech\Comments;

use Illuminate\Support\ServiceProvider;

final class CommentsServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->mergeConfigFrom(__DIR__.'/../config/comments.php', 'comments');
    }

    public function boot(): void
    {
        if (! $this->app->runningInConsole()) {
            return;
        }

        $this->publishes([
            __DIR__.'/../config/comments.php' => config_path('comments.php'),
        ], 'comments-config');

        $this->publishes([
            __DIR__.'/../database/migrations/create_comments_table.php' => database_path(
                'migrations/'.date('Y_m_d_His').'_create_comments_table.php'
            ),
        ], 'comments-migrations');
    }
}
