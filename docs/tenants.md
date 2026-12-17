# Tenants

How to give a comment a tenant and how to require one.

A tenant is the model a comment belongs to in a multi-tenant app, such as a workspace or a team. It is optional.

Pass it each time with `tenant:`, or let the commented model give it by implementing `ProvidesCommentTenant`:

```php
use Vimatech\Comments\Contracts\ProvidesCommentTenant;

class Project extends Model implements ProvidesCommentTenant
{
    use HasComments;

    public function commentTenant(): ?Model
    {
        return $this->workspace;
    }
}
```

The tenant from `commentTenant()` is used on every write, including `$project->comments()->create([...])`. If you also pass a different tenant, `CommentTenantConflict` is thrown.

That check only exists when the commented model provides a tenant. If it does not implement `ProvidesCommentTenant`, or `commentTenant()` returns null, the tenant you pass is stored as it is. The package cannot tell whether it is the right one, so check it in your own code.

To refuse any comment without a tenant, set `require_tenant` to `true`. Such a comment throws `CommentHasNoTenant`.

