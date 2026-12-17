<?php

declare(strict_types=1);

use Vimatech\Comments\Exceptions\CommentHasNoTenant;
use Vimatech\Comments\Exceptions\CommentTenantConflict;
use Vimatech\Comments\Exceptions\InvalidCommentsConfiguration;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Project;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\Workspace;

beforeEach(function (): void {
    $this->workspace = Workspace::create(['name' => 'Acme']);
    $this->otherWorkspace = Workspace::create(['name' => 'Globex']);
});

it('stores the tenant passed to comment()', function (): void {
    $task = Task::create(['name' => 'Call Acme']);

    $comment = $task->comment(body: 'Hello', tenant: $this->workspace);

    expect($comment->fresh()?->tenant?->is($this->workspace))->toBeTrue();
});

it('stores no tenant when none is given', function (): void {
    $comment = Task::create(['name' => 'Call Acme'])->comment(body: 'Hello');

    expect($comment->tenant_type)->toBeNull()->and($comment->tenant_id)->toBeNull();
});

it('takes the tenant from a commented model that provides one', function (): void {
    $project = Project::create(['name' => 'Website', 'workspace_id' => $this->workspace->id]);

    $comment = $project->comment(body: 'Hello');

    expect($comment->fresh()?->tenant?->is($this->workspace))->toBeTrue();
});

it('takes the provided tenant when the comment is written through the relation', function (): void {
    $project = Project::create(['name' => 'Website', 'workspace_id' => $this->workspace->id]);

    $comment = $project->comments()->create(['body' => 'Hello']);

    expect($comment->fresh()?->tenant?->is($this->workspace))->toBeTrue();
});

it('accepts a tenant argument that matches the provided tenant', function (): void {
    $project = Project::create(['name' => 'Website', 'workspace_id' => $this->workspace->id]);

    $comment = $project->comment(body: 'Hello', tenant: $this->workspace);

    expect($comment->tenant?->is($this->workspace))->toBeTrue();
});

it('refuses a tenant argument that differs from the provided tenant', function (): void {
    $project = Project::create(['name' => 'Website', 'workspace_id' => $this->workspace->id]);

    expect(fn () => $project->comment(body: 'Hello', tenant: $this->otherWorkspace))
        ->toThrow(CommentTenantConflict::class);
    expect(Comment::query()->count())->toBe(0);
});

it('uses the tenant argument when the commented model provides none', function (): void {
    $project = Project::create(['name' => 'Website']);

    $comment = $project->comment(body: 'Hello', tenant: $this->workspace);

    expect($comment->tenant?->is($this->workspace))->toBeTrue();
});

it('refuses a comment without a tenant when a tenant is required', function (): void {
    config(['comments.require_tenant' => true]);

    expect(fn () => Task::create(['name' => 'Call Acme'])->comment(body: 'Hello'))
        ->toThrow(CommentHasNoTenant::class);
    expect(Comment::query()->count())->toBe(0);
});

it('accepts a provided tenant when a tenant is required', function (): void {
    config(['comments.require_tenant' => true]);
    $project = Project::create(['name' => 'Website', 'workspace_id' => $this->workspace->id]);

    $project->comment(body: 'Hello');

    expect(Comment::query()->count())->toBe(1);
});

it('refuses a require_tenant value that is not a boolean', function (): void {
    config(['comments.require_tenant' => 'yes']);

    expect(fn () => Task::create(['name' => 'Call Acme'])->comment(body: 'Hello'))
        ->toThrow(InvalidCommentsConfiguration::class, 'comments.require_tenant');
});
