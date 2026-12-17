<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Vimatech\Comments\Support\CommentsConfig;
use Vimatech\Comments\Visibility;

return new class extends Migration
{
    public function up(): void
    {
        $tableName = CommentsConfig::table();
        $keyType = CommentsConfig::morphKeyType();

        Schema::create($tableName, function (Blueprint $table) use ($tableName, $keyType): void {
            $table->id();

            $table->string('tenant_type')->nullable();
            $keyType->column($table, 'tenant_id')->nullable();

            $table->string('commentable_type');
            $keyType->column($table, 'commentable_id');

            $table->string('author_type')->nullable();
            $keyType->column($table, 'author_id')->nullable();

            $table->foreignId('parent_id')->nullable()->constrained($tableName)->cascadeOnDelete();

            $table->string('visibility')->default(Visibility::Internal->value);
            $table->mediumText('body');
            $table->timestamp('edited_at')->nullable();
            $table->timestamps();
            $table->softDeletes();

            $table->index(['commentable_type', 'commentable_id', 'created_at']);
            $table->index(['tenant_type', 'tenant_id', 'created_at']);
            $table->index(['author_type', 'author_id']);
            $table->index('parent_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists(CommentsConfig::table());
    }
};
