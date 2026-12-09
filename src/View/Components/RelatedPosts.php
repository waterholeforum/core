<?php

declare(strict_types=1);

namespace Waterhole\View\Components;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\Component;
use Waterhole\Extend\Query\PostFeedQuery;
use Waterhole\Models\Post;
use Waterhole\Search\EngineInterface;

class RelatedPosts extends Component
{
    /** @var Collection<int, Post> */
    public Collection $posts;

    public function __construct(
        public Post $post,
    ) {
        $this->posts = new Collection();

        if (
            !config('waterhole.system.search_engine')
            || !$post->channel->show_related_posts
            || !$post->title
        ) {
            return;
        }

        // Search results don't depend on who is searching, so cache the IDs of
        // matches in the post's channel across viewers and refresh them after
        // the response once stale. Spares make up for the current post and
        // any the viewer can't see, which loading the posts below leaves out.
        // A search failure is reported rather than breaking the post page,
        // and isn't cached, so the next view tries again.
        $ids = rescue(fn() => Cache::flexible(
            "waterhole.related-posts.$post->id.$post->channel_id." . sha1($post->title),
            [60 * 60, 60 * 60 * 24],
            fn() => array_column(
                resolve(EngineInterface::class)->search(
                    q: $post->title,
                    limit: 10,
                    channelIds: [$post->channel_id],
                    in: ['title', 'body'],
                    counts: false,
                )->hits,
                'postId',
            ),
        ), []);

        if (!($ids = array_diff($ids, [$post->id]))) {
            return;
        }

        $this->posts = resolve(PostFeedQuery::class)
            ->apply(
                Post::searchable()
                    ->whereNotNull('posts.title')
                    ->whereKey($ids)
                    ->where('posts.channel_id', $post->channel_id),
            )
            ->get()
            ->sortBy(fn(Post $related) => array_search($related->id, $ids))
            ->take(3);
    }

    public function shouldRender(): bool
    {
        return $this->posts->isNotEmpty();
    }

    public function render()
    {
        return $this->view('waterhole::components.related-posts');
    }
}
