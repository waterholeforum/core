<?php

declare(strict_types=1);

namespace Waterhole\Extend\Ui;

use Waterhole\Extend\Support\ComponentList;
use Waterhole\View\Components\CommentsLocked;
use Waterhole\View\Components\PostAnswer;
use Waterhole\View\Components\PostAttribution;
use Waterhole\View\Components\PostBreadcrumbs;
use Waterhole\View\Components\PostNotifications;
use Waterhole\View\Components\PostTagsSummary;
use Waterhole\View\Components\PostTitle;
use Waterhole\View\Components\RelatedPosts;

/**
 * Components rendered on the post show page.
 *
 * Use this extender to add, remove, or reorder components rendered in this
 * region of the UI.
 */
class PostPage
{
    public ComponentList $header;
    public ComponentList $sidebar;
    public ComponentList $middle;

    /**
     * Components rendered after the comments, on the last page of comments.
     */
    public ComponentList $bottom;

    /**
     * Components rendered at the end of the page, below the comment composer.
     */
    public ComponentList $footer;

    public function __construct()
    {
        $this->header = (new ComponentList())
            ->add(PostBreadcrumbs::class, 'channel')
            ->add(PostTagsSummary::class, 'tags')
            ->add(PostNotifications::class, 'notifications')
            ->add(PostAttribution::class, 'attribution')
            ->add(PostTitle::class, 'title');

        $this->sidebar = new ComponentList();

        $this->middle = (new ComponentList())->add(PostAnswer::class, 'answer');

        $this->bottom = (new ComponentList())->add(CommentsLocked::class, 'locked');

        $this->footer = (new ComponentList())->add(RelatedPosts::class, 'related-posts');
    }
}
