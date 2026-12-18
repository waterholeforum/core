<?php

declare(strict_types=1);

namespace Waterhole\View\Components;

use Illuminate\Support\Collection;
use Waterhole\Models\Post;

class PostListItemReaction extends Reactions
{
    public function __construct(Post $post)
    {
        parent::__construct($post);

        $this->reactionTypes = Collection::make([$post->listReactionType()])->filter();
    }

    public function shouldRender(): bool
    {
        return $this->reactionTypes->isNotEmpty();
    }

    public function canPick(): bool
    {
        return false;
    }
}
