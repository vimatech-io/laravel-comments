<?php

declare(strict_types=1);

use Illuminate\Support\Carbon;
use Vimatech\Comments\Models\Comment;
use Vimatech\Comments\Tests\Fixtures\Task;
use Vimatech\Comments\Tests\Fixtures\User;
use Vimatech\Comments\Tests\Fixtures\Workspace;

beforeEach(function (): void {
    $this->task = Task::create(['name' => 'Call Acme']);
    $this->otherTask = Task::create(['name' => 'Call Globex']);
    $this->workspace = Workspace::create(['name' => 'Acme']);
    $this->author = User::create(['name' => 'John']);
});

it('filters by tenant', function (): void {
    $mine = $this->task->comment(body: 'Mine', tenant: $this->workspace);
    $this->task->comment(body: 'Elsewhere', tenant: Workspace::create(['name' => 'Globex']));
    $this->task->comment(body: 'No tenant');

    expect(Comment::forTenant($this->workspace)->sole()->is($mine))->toBeTrue();
});

it('filters by commented model', function (): void {
    $mine = $this->task->comment(body: 'Mine');
    $this->otherTask->comment(body: 'Other');

    expect(Comment::forCommentable($this->task)->sole()->is($mine))->toBeTrue();
});

it('filters by author', function (): void {
    $mine = $this->task->comment(body: 'Mine', author: $this->author);
    $this->task->comment(body: 'Someone else', author: User::create(['name' => 'Jane']));
    $this->task->comment(body: 'System');

    expect(Comment::byAuthor($this->author)->sole()->is($mine))->toBeTrue();
});

it('keeps only root comments', function (): void {
    $root = $this->task->comment(body: 'Root');
    $root->reply(body: 'Reply');

    expect(Comment::roots()->sole()->is($root))->toBeTrue();
});

it('orders the newest first, then by id within the same second', function (): void {
    Carbon::setTestNow('2026-03-01 10:00:00');
    $older = $this->task->comment(body: 'Older');
    Carbon::setTestNow('2026-03-01 11:00:00');
    $first = $this->task->comment(body: 'Same second, first');
    $second = $this->task->comment(body: 'Same second, second');

    expect(Comment::latestFirst()->pluck('id')->all())->toBe([$second->id, $first->id, $older->id]);
});
