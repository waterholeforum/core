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
        $channel = $post->channel;

        // Infinite scroll frames discard everything outside them.
        if (
            request()->hasHeader('Turbo-Frame')
            || !config('waterhole.system.search_engine')
            || !$channel->show_related_posts
            || !$post->title
        ) {
            return;
        }

        // Matches are shared by every viewer, so search every sub-channel and
        // leave out hidden and ignored ones when loading the posts. A search failure
        // is reported rather than breaking the post page, and isn't cached,
        // so the next view tries again.
        $ids = rescue(fn() => Cache::flexible(
            "waterhole.related-posts.$post->id." . sha1("$channel->id:$post->title"),
            [60 * 60, 60 * 60 * 24],
            fn() => array_column(
                resolve(EngineInterface::class)->search(
                    q: $post->title,
                    limit: 10,
                    channelIds: $channel->feedChannelIds(forEveryone: true),
                    in: ['title', 'body'],
                    counts: false,
                )->hits,
                'postId',
            ),
        ), []);

        if (!($ids = array_diff($ids, [$post->id]))) {
            return;
        }

        $query = resolve(PostFeedQuery::class)->apply(
            Post::searchable()
                ->whereNotNull('posts.title')
                ->whereKey($ids)
                ->whereIntegerInRaw('posts.channel_id', $channel->feedChannelIds()),
        );

        // Only eager load the posts that will be shown.
        $ids = array_slice(
            array_values(array_intersect(
                $ids,
                $query->clone()->select('posts.id')->pluck('id')->all(),
            )),
            0,
            3,
        );

        $this->posts = $query
            ->whereKey($ids)
            ->get()
            ->sortBy(fn(Post $related) => array_search($related->id, $ids));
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
