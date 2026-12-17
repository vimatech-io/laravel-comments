<?php

declare(strict_types=1);

use Vimatech\Comments\Exceptions\CommentHasNoTenant;
use Vimatech\Comments\Tests\Fixtures\CustomComment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\Workspace;

function simulateNextRequest(): void
{
    app()->forgetScopedInstances();
}

it('reads the configuration on every write, not once per worker', function (): void {
    $task = Task::create(['name' => 'Call Acme']);
    $task->comment(body: 'First request, no tenant required.');

    simulateNextRequest();
    config(['comments.require_tenant' => true]);

    expect(fn () => $task->comment(body: 'Second request.'))->toThrow(CommentHasNoTenant::class);
});

it('resolves the comment model on every call, not once per worker', function (): void {
    $task = Task::create(['name' => 'Call Acme']);
    $task->comment(body: 'First request.');

    simulateNextRequest();
    config(['comments.models.comment' => CustomComment::class]);

    expect($task->comment(body: 'Second request.'))->toBeInstanceOf(CustomComment::class);
});

it('carries no tenant from one request to the next', function (): void {
    $task = Task::create(['name' => 'Call Acme']);
    $task->comment(body: 'First request.', tenant: Workspace::create(['name' => 'Acme']));

    simulateNextRequest();
    $next = $task->comment(body: 'Second request.');

    expect($next->tenant_id)->toBeNull();
});
