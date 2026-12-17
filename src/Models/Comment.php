<?php

declare(strict_types=1);

namespace Vimatech\Comments\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Carbon;
use Vimatech\Comments\Contracts\ProvidesCommentTenant;
use Vimatech\Comments\Events\CommentCreated;
use Vimatech\Comments\Events\CommentDeleted;
use Vimatech\Comments\Events\CommentForceDeleted;
use Vimatech\Comments\Events\CommentRestored;
use Vimatech\Comments\Events\CommentUpdated;
use Vimatech\Comments\Events\CommentVisibilityChanged;
use Vimatech\Comments\Exceptions\CommentAttributeIsFixed;
use Vimatech\Comments\Exceptions\CommentHasNoTenant;
use Vimatech\Comments\Exceptions\CommentTenantConflict;
use Vimatech\Comments\Exceptions\InvalidReply;
use Vimatech\Comments\Exceptions\MorphKeyTypeMismatch;
use Vimatech\Comments\Support\CommentBody;
use Vimatech\Comments\Support\CommentsConfig;
use Vimatech\Comments\Visibility;

/**
 * @property int $id
 * @property string|null $tenant_type
 * @property int|string|null $tenant_id
 * @property string $commentable_type
 * @property int|string $commentable_id
 * @property string|null $author_type
 * @property int|string|null $author_id
 * @property int|null $parent_id
 * @property Visibility $visibility
 * @property string $body
 * @property Carbon|null $edited_at
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 * @property Carbon|null $deleted_at
 * @property-read Model $commentable
 * @property-read Model|null $tenant
 * @property-read Model|null $author
 * @property-read Comment|null $parent
 *
 * @method static Builder<static> internal()
 * @method static Builder<static> public()
 * @method static Builder<static> forTenant(Model $tenant)
 * @method static Builder<static> forCommentable(Model $commentable)
 * @method static Builder<static> byAuthor(Model $author)
 * @method static Builder<static> roots()
 * @method static Builder<static> latestFirst()
 */
class Comment extends Model
{
    use SoftDeletes {
        forceDelete as private forceDeleteOne;
    }

    private const FIXED = [
        'commentable_type', 'commentable_id',
        'tenant_type', 'tenant_id',
        'author_type', 'author_id',
        'parent_id',
    ];

    private const INHERITED_FROM_ROOT = ['commentable_type', 'commentable_id', 'tenant_type', 'tenant_id'];

    private const MORPHS = ['commentable', 'tenant', 'author'];

    protected $fillable = ['body'];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'visibility' => Visibility::class,
            'edited_at' => 'datetime',
        ];
    }

    public function getTable(): string
    {
        return CommentsConfig::table();
    }

    // Registered in boot(), not booted(), so a subclass overriding booted() keeps every guard.
    protected static function boot(): void
    {
        parent::boot();

        static::creating(fn (Comment $comment) => $comment->prepareForCreate());
        static::updating(fn (Comment $comment) => $comment->prepareForUpdate());

        static::created(fn (Comment $comment) => event(new CommentCreated($comment)));
        static::updated(function (Comment $comment): void {
            if ($comment->wasChanged('body')) {
                event(new CommentUpdated($comment, (string) $comment->getOriginal('body')));
            }
        });
        static::deleted(function (Comment $comment): void {
            if (! $comment->isForceDeleting()) {
                event(new CommentDeleted($comment));
            }
        });
        static::restored(fn (Comment $comment) => event(new CommentRestored($comment)));
        static::forceDeleted(fn (Comment $comment) => event(new CommentForceDeleted($comment)));
    }

    public function reply(string $body, ?Model $author = null): static
    {
        if (! $this->exists) {
            throw InvalidReply::parentNotFound('unsaved');
        }

        return $this->getConnection()->transaction(function () use ($body, $author): static {
            $reply = $this->newInstance(['body' => $body]);
            $reply->parent_id = $this->getKey();

            if ($author !== null) {
                $reply->author()->associate($author);
            }

            $reply->save();

            return $reply;
        });
    }

    public function edit(string $body): void
    {
        $this->body = $body;
        $this->save();
    }

    public function changeVisibility(Visibility $visibility): void
    {
        if ($this->isReply()) {
            throw InvalidReply::visibilityOnReply();
        }

        $previous = $this->getConnection()->transaction(function () use ($visibility): ?Visibility {
            $current = $this->newQueryWithoutScopes()->whereKey($this->getKey())->lockForUpdate()->firstOrFail()->visibility;

            if ($current === $visibility) {
                return null;
            }

            $this->newQueryWithoutScopes()
                ->where(fn (Builder $thread) => $thread->whereKey($this->getKey())->orWhere('parent_id', $this->getKey()))
                ->update(['visibility' => $visibility->value]);

            return $current;
        });

        $this->refresh();

        if ($previous !== null) {
            event(new CommentVisibilityChanged($this, $previous));
        }
    }

    public function forceDelete(): ?bool
    {
        return $this->getConnection()->transaction(function (): ?bool {
            $this->replies()->withTrashed()->get()->each(fn (Comment $reply) => $reply->forceDeleteOne());

            return $this->forceDeleteOne();
        });
    }

    public function isReply(): bool
    {
        return $this->parent_id !== null;
    }

    /** @return MorphTo<Model, $this> */
    public function commentable(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function tenant(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return MorphTo<Model, $this> */
    public function author(): MorphTo
    {
        return $this->morphTo();
    }

    /** @return BelongsTo<static, $this> */
    public function parent(): BelongsTo
    {
        return $this->belongsTo(static::class, 'parent_id');
    }

    /** @return HasMany<static, $this> */
    public function replies(): HasMany
    {
        return $this->hasMany(static::class, 'parent_id');
    }

    /** @param Builder<static> $query */
    public function scopeInternal(Builder $query): void
    {
        $query->where($this->qualifyColumn('visibility'), Visibility::Internal->value);
    }

    /** @param Builder<static> $query */
    public function scopePublic(Builder $query): void
    {
        $query->where($this->qualifyColumn('visibility'), Visibility::Public->value);
    }

    /** @param Builder<static> $query */
    public function scopeForTenant(Builder $query, Model $tenant): void
    {
        $query->where($this->qualifyColumn('tenant_type'), $tenant->getMorphClass())
            ->where($this->qualifyColumn('tenant_id'), $tenant->getKey());
    }

    /** @param Builder<static> $query */
    public function scopeForCommentable(Builder $query, Model $commentable): void
    {
        $query->where($this->qualifyColumn('commentable_type'), $commentable->getMorphClass())
            ->where($this->qualifyColumn('commentable_id'), $commentable->getKey());
    }

    /** @param Builder<static> $query */
    public function scopeByAuthor(Builder $query, Model $author): void
    {
        $query->where($this->qualifyColumn('author_type'), $author->getMorphClass())
            ->where($this->qualifyColumn('author_id'), $author->getKey());
    }

    /** @param Builder<static> $query */
    public function scopeRoots(Builder $query): void
    {
        $query->whereNull($this->qualifyColumn('parent_id'));
    }

    /** @param Builder<static> $query */
    public function scopeLatestFirst(Builder $query): void
    {
        $query->orderByDesc($this->qualifyColumn('created_at'))->orderByDesc($this->qualifyColumn('id'));
    }

    private function prepareForCreate(): void
    {
        CommentBody::ensureValid($this->getAttribute('body'));

        if ($this->isReply()) {
            $this->attachToRoot();
        } else {
            $this->applyTenantOfCommentable();
        }

        if ($this->getAttribute('visibility') === null) {
            $this->visibility = Visibility::Internal;
        }

        $this->ensureMorphKeysMatchConfiguredType();

        if ($this->getAttribute('tenant_id') === null && CommentsConfig::requiresTenant()) {
            throw CommentHasNoTenant::make();
        }
    }

    private function attachToRoot(): void
    {
        $parent = $this->findWithTrashedForReply((int) $this->parent_id);
        $root = $parent->isReply() ? $this->findWithTrashedForReply((int) $parent->parent_id) : $parent;

        if ($parent->trashed() || $root->trashed()) {
            throw InvalidReply::toDeletedComment();
        }

        foreach (self::INHERITED_FROM_ROOT as $attribute) {
            $given = $this->getAttribute($attribute);

            if ($given !== null && (string) $given !== (string) $root->getAttribute($attribute)) {
                throw InvalidReply::differsFromRoot($attribute);
            }

            $this->setAttribute($attribute, $root->getAttribute($attribute));
        }

        $visibility = $this->getAttribute('visibility');

        if ($visibility !== null && $visibility !== $root->visibility) {
            throw InvalidReply::differsFromRoot('visibility');
        }

        $this->visibility = $root->visibility;
        $this->parent_id = $root->id;
    }

    private function applyTenantOfCommentable(): void
    {
        $commentable = $this->commentable;

        if (! $commentable instanceof ProvidesCommentTenant) {
            return;
        }

        $provided = $commentable->commentTenant();

        if ($provided === null) {
            return;
        }

        if ($this->getAttribute('tenant_id') === null) {
            $this->tenant()->associate($provided);

            return;
        }

        if ($this->tenant_type !== $provided->getMorphClass() || (string) $this->tenant_id !== (string) $provided->getKey()) {
            throw CommentTenantConflict::make();
        }
    }

    private function findWithTrashedForReply(int $id): static
    {
        $comment = $this->newQueryWithoutScopes()->whereKey($id)->sharedLock()->first();

        if ($comment === null) {
            throw InvalidReply::parentNotFound($id);
        }

        return $comment;
    }

    private function ensureMorphKeysMatchConfiguredType(): void
    {
        $keyType = CommentsConfig::morphKeyType();

        foreach (self::MORPHS as $morph) {
            $key = $this->getAttribute("{$morph}_id");

            if ($key !== null && ! $keyType->accepts($key)) {
                throw MorphKeyTypeMismatch::for($morph, $key, $keyType);
            }
        }
    }

    private function prepareForUpdate(): void
    {
        foreach (self::FIXED as $attribute) {
            if ($this->isDirty($attribute)) {
                throw CommentAttributeIsFixed::for($attribute);
            }
        }

        if ($this->isDirty('visibility')) {
            throw CommentAttributeIsFixed::visibility();
        }

        if ($this->isDirty('body')) {
            CommentBody::ensureValid($this->getAttribute('body'));
            $this->edited_at = $this->freshTimestamp();
        }
    }
}
