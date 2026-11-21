<?php

namespace App\Policies;

use App\Enums\PostStatus;
use App\Models\Post;
use App\Models\User;

class PostPolicy
{
    public function viewAny(User $u): bool { return $u->is_active; }

    public function view(User $u, Post $p): bool { return $u->canEdit() || $p->author_id === $u->id; }

    public function create(User $u): bool { return $u->is_active; }

    /** Reporters may only touch their own posts while they are still drafts or returned. */
    public function update(User $u, Post $p): bool
    {
        if ($u->canEdit()) {
            return true;
        }

        return $p->author_id === $u->id && in_array($p->status, [PostStatus::Draft, PostStatus::Returned], true);
    }

    public function submit(User $u, Post $p): bool
    {
        return $p->author_id === $u->id && in_array($p->status, [PostStatus::Draft, PostStatus::Returned], true);
    }

    public function publish(User $u, Post $p): bool { return $u->canEdit(); }

    public function delete(User $u, Post $p): bool
    {
        return $u->isAdmin() || ($u->canEdit() && $p->status !== PostStatus::Published) || ($p->author_id === $u->id && $p->status === PostStatus::Draft);
    }

    public function restoreRevision(User $u, Post $p): bool { return $u->canEdit(); }
}
