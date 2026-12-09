@php
    $imageUpload = $post->attachments->first(fn ($upload) => $upload->type && str_starts_with($upload->type, 'image/'));
    $ogImage = $imageUpload ? Storage::disk('public')->url('uploads/' . $imageUpload->filename) : null;
    $lastLink = ($comments->lastPage() === 1 ? $post->url : $comments->url($comments->lastPage())) . '#bottom';
@endphp

<x-waterhole::forum-layout
    :title="$post->title"
    :active-node="$post->channel->structure"
    show-sidebar
    :seo="[
        'description' => $post->body_text,
        'url' => $post->url,
        'type' => 'article',
        'image' => $ogImage,
        'noindex' => ! $post->channel->isListed(),
        'schema' => false,
    ]"
>
    <div
        class="post-page section container with-sidebar"
        data-controller="post-page"
        data-post-page-id-value="{{ $post->id }}"
        itemscope
        itemtype="https://schema.org/DiscussionForumPosting"
        itemid="{{ $post->url }}"
        {{ new Illuminate\View\ComponentAttributeBag(resolve(\Waterhole\Extend\Ui\PostAttributes::class)->build($post)) }}
    >
        <meta itemprop="commentCount" content="{{ $post->comment_count }}" />
        <span
            itemprop="isPartOf"
            itemscope
            itemtype="https://schema.org/CollectionPage"
            hidden
        >
            <meta itemprop="name" content="{{ $post->channel->name }}" />
            <link itemprop="url" href="{{ $post->channel->url }}" />
        </span>

        <div class="stack gap-xl measure">
            <div
                data-post-page-target="post"
                @if (!$comments->onFirstPage()) hidden @endif
            >
                <x-waterhole::post-full :post="$post" />
            </div>

            <section class="post-page__comments stack gap-md">
                @if ($comments->count())
                    <h2
                        class="h4"
                        id="comments"
                        data-post-page-target="commentsHeading"
                        @if (!$comments->onFirstPage()) hidden @endif
                    >
                        {{ __('waterhole::forum.post-comments-heading', ['count' => $post->comment_count]) }}
                    </h2>
                @endif

                <x-waterhole::infinite-scroll
                    :paginator="$comments"
                    divider
                    endless
                    class="post-page__comments-list comment-list card card--full"
                >
                    @foreach ($comments as $i => $comment)
                        @if ($lastReadAt && $comment->created_at > $lastReadAt)
                            @once
                                <div
                                    class="divider color-activity"
                                    id="unread"
                                    tabindex="-1"
                                >
                                    {{ __('waterhole::forum.comments-unread-heading') }}
                                </div>
                            @endonce
                        @endif

                        @php
                            $timeGap = null;

                            if ($previousCommentCreatedAt) {
                                $interval = $previousCommentCreatedAt->diff($comment->created_at);

                                if ($comment->created_at->greaterThan($previousCommentCreatedAt->copy()->addDays(4))) {
                                    if ($interval->y) {
                                        $timeGap = ['count' => $interval->y, 'unit' => 'year'];
                                    } elseif ($interval->m) {
                                        $timeGap = ['count' => $interval->m, 'unit' => 'month'];
                                    } else {
                                        $timeGap = ['count' => $interval->days, 'unit' => 'day'];
                                    }
                                }
                            }
                        @endphp

                        @if ($timeGap)
                            <div
                                class="card__row time-gap row gap-xxs justify-center color-muted text-xs py-md px-lg"
                            >
                                @icon('tabler-clock')
                                {{ __('waterhole::forum.comments-time-gap-heading', $timeGap) }}
                            </div>
                        @endif

                        @if (! $comments->hasMorePages() && $loop->last)
                            <div id="bottom" tabindex="-1"></div>
                        @endif

                        <x-waterhole::comment-frame
                            :comment="$comment"
                            class="card__row"
                            with-structured-data
                        />

                        @php($previousCommentCreatedAt = $comment->created_at)
                    @endforeach
                </x-waterhole::infinite-scroll>
            </section>

            @if (! $comments->hasMorePages())
                @components(resolve(\Waterhole\Extend\Ui\PostPage::class)->bottom, compact('post'))
            @endif

            <x-waterhole::composer :post="$post" />

            @components(resolve(\Waterhole\Extend\Ui\PostPage::class)->footer, compact('post'))
        </div>

        <div
            class="sidebar sidebar--sticky sidebar--bottom overflow-visible stack gap-y-lg gap-x-sm"
            data-controller="watch-sticky"
        >
            <x-waterhole::post-sidebar :post="$post" />

            <div
                @class([
                    'post-page__links stack gap-lg',
                    'sidebar__expanded' => ! $comments->total(),
                ])
                data-post-page-target="commentsLinks"
                @if (! $comments->total() && $headings->count() <= 1) hidden @endif
            >
                @if ($comments->total())
                    <div class="tabs tabs--vertical gap-xxs">
                        <a href="#comments" class="tab">
                            @icon('tabler-message-circle-2')
                            <span class="sidebar__collapsed">
                                {{ $comments->total() }}
                            </span>
                            <span class="sidebar__expanded">
                                {{ __('waterhole::forum.post-comments-link', ['count' => $comments->total()]) }}
                            </span>
                        </a>

                        <a
                            {{-- Exclude ?page=1 from the URL so that the page isn't needlessly reloaded. --}}
                            href="{{ $lastLink }}"
                            class="tab sidebar__expanded"
                            data-shortcut-trigger="selection.last"
                        >
                            @icon('tabler-chevrons-down')
                            {{ __('waterhole::system.pagination-last-link') }}
                        </a>
                    </div>
                @endif

                @if ($headings->count() > 1)
                    <div
                        class="post-headings tabs tabs--vertical gap-xxs sidebar__expanded"
                    >
                        <div
                            class="post-headings__tabs scrollable-y stack"
                            data-controller="scrollspy watch-scroll"
                        >
                            @foreach ($headings as $heading)
                                <a
                                    href="#{{ $heading['id'] }}"
                                    @class([
                                        'tab weight-normal text-xxs',
                                        'post-headings__tab--h3' => $heading['level'] === 'h3',
                                    ])
                                >
                                    <span>
                                        {{ Waterhole\emojify($heading['text']) }}
                                    </span>
                                </a>
                            @endforeach
                        </div>
                    </div>
                @endif
            </div>

            @if ($comments->total())
                <ui-popup
                    class="collapsible-nav stack"
                    data-post-page-target="commentsPagination"
                    data-shortcut-hidden
                    hidden
                >
                    <button
                        class="btn btn--transparent btn--narrow btn--start text-xs"
                    >
                        {{ __('waterhole::system.page-number-prefix') }}
                        <span data-post-page-target="currentPage">
                            {{ $comments->currentPage() }}
                        </span>
                        @icon('tabler-selector', ['class' => 'icon--narrow'])
                    </button>

                    <div hidden class="drawer drawer--right overflow-hidden">
                        <nav
                            class="comments-pagination tabs tabs--vertical gap-sm"
                        >
                            <a
                                class="tab"
                                href="{{ $post->url }}#top"
                                data-shortcut-trigger="selection.first"
                            >
                                @icon('tabler-chevrons-up', ['class' => 'icon--narrow'])
                                {{ __('waterhole::forum.original-post-link') }}
                            </a>

                            <div
                                class="scrollable-y stack comments-pagination__pages"
                                data-controller="scrollspy watch-scroll"
                                data-scrollspy-selector-value=".comments-pagination__page-link"
                            >
                                @for ($page = 1; $page <= $comments->lastPage(); $page++)
                                    @php($pageHighlightedComments = $highlightedCommentsByPage->get($page, collect()))

                                    <div
                                        class="comments-pagination__page stack shrink"
                                    >
                                        <a
                                            class="tab comments-pagination__page-link justify-between"
                                            {{-- Exclude ?page=1 from the URL so that the page isn't needlessly reloaded. --}}
                                            href="{{ $page === 1 ? $post->url : $comments->url($page) }}#page_{{ $page }}"
                                            data-page-number="{{ $page }}"
                                            @if ($page == $comments->currentPage()) aria-current="page" @endif
                                        >
                                            <span class="row gap-xs">
                                                {{ $page }}
                                                @if ($pageHighlightedComments->isNotEmpty())
                                                    <span>
                                                        @icon('tabler-star-filled', ['class' => 'highlighted-icon'])
                                                        <ui-tooltip>
                                                            {{ __('waterhole::forum.highlighted-comments-tooltip', ['count' => $pageHighlightedComments->count()]) }}
                                                        </ui-tooltip>
                                                    </span>
                                                @endif
                                            </span>
                                        </a>

                                        @if ($pageHighlightedComments->isNotEmpty())
                                            <div
                                                class="comments-pagination__highlights tabs tabs--vertical"
                                                data-controller="scrollspy"
                                                data-scrollspy-persist-value="false"
                                                @if ($page != $comments->currentPage()) hidden @endif
                                            >
                                                @foreach ($pageHighlightedComments as $highlightedComment)
                                                    <a
                                                        href="{{ $highlightedComment->post_url }}"
                                                        class="tab align-start color-muted text-xxxs px-xs"
                                                    >
                                                        @icon('tabler-star-filled', ['class' => 'highlighted-icon'])
                                                        <span
                                                            class="weight-normal line-clamp-3"
                                                        >
                                                            <strong>
                                                                {{ Waterhole\username($highlightedComment->user) }}
                                                            </strong>
                                                            {{ Waterhole\emojify(Str::limit($highlightedComment->body_text, 60)) }}
                                                        </span>
                                                    </a>
                                                @endforeach
                                            </div>
                                        @endif
                                    </div>
                                @endfor
                            </div>

                            <a
                                class="tab"
                                href="{{ $lastLink }}"
                                data-shortcut-trigger="selection.last"
                            >
                                @icon('tabler-chevrons-down', ['class' => 'icon--narrow'])
                                {{ __('waterhole::system.pagination-last-link') }}
                            </a>
                        </nav>
                    </div>
                </ui-popup>
            @endif
        </div>
    </div>

    <x-turbo::stream-from
        :source="$post"
        :type="$post->channel->isPublic() ? 'channel' : 'private'"
    />

    <div class="safari-tint-sentinel" aria-hidden="true"></div>
</x-waterhole::forum-layout>
