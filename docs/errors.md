# Errors

Every exception the package throws and when.

Every exception of the package extends `Vimatech\Comments\Exceptions\CommentsException`. These rules apply to every write that goes through the `Comment` model's events.

| Exception | Thrown when |
|---|---|
| `InvalidCommentBody` | The body is empty, blank, not UTF-8, holds a NUL byte, or is too long |
| `InvalidReply` | The parent does not exist or is deleted, a reply differs from its root, or `changeVisibility()` is called on a reply |
| `CommentAttributeIsFixed` | The commented model, tenant, author, parent or visibility is changed through `save()` |
| `CommentHasNoTenant` | `require_tenant` is on and the comment has no tenant |
| `CommentTenantConflict` | The tenant given differs from the one `commentTenant()` returns |
| `MorphKeyTypeMismatch` | A model's key does not match `morph_key_type` |
| `UnsavedModel` | The commented model, the author or the tenant has no key, on a write or in `forTenant()`, `forCommentable()` or `byAuthor()` |
| `InvalidCommentsConfiguration` | A value in `config/comments.php` is invalid |

