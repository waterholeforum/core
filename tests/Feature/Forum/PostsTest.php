<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Waterhole\Actions\Follow;
use Waterhole\Actions\Ignore;
use Waterhole\Actions\Lock;
use Waterhole\Actions\MoveToChannel;
use Waterhole\Actions\Pin;
use Waterhole\Actions\TrashPost;
use Waterhole\Database\Seeders\GroupsSeeder;
use Waterhole\Layouts\ListLayout;
use Waterhole\Models\Channel;
use Waterhole\Models\Comment;
use Waterhole\Models\Enums\PinnedScope;
use Waterhole\Models\Page;
use Waterhole\Models\Post;
use Waterhole\Models\PostDraft;
use Waterhole\Models\User;
use Waterhole\Search\EngineInterface;
use Waterhole\Search\LikeSearchEngine;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(GroupsSeeder::class);
});

describe('create post', function () {
    test('chooses a channel before showing the form', function () {
        $page = Page::factory()->public()->create(['name' => 'Support']);
        $page->structure->update(['is_listed' => true]);
        $parent = Channel::factory()->readOnly()->create(['name' => 'Products']);
        $parent->structure->update([
            'parent_id' => $page->structure->id,
            'is_listed' => true,
        ]);
        $child = Channel::factory()->public()->create(['name' => 'Questions']);
        $child->structure->update([
            'parent_id' => $parent->structure->id,
            'is_listed' => true,
        ]);
        $unlisted = Channel::factory()->public()->create();
        $unlisted->structure->update(['is_listed' => false]);

        $this
            ->actingAs(User::factory()->create())
            ->get(route('waterhole.posts.create'))
            ->assertOk()
            ->assertSeeInOrder(['Support', 'Products', 'Questions'])
            ->assertDontSee('value="' . $parent->id . '"', false)
            ->assertSee('value="' . $child->id . '"', false)
            ->assertSee('value="' . $unlisted->id . '"', false)
            ->assertDontSee('name="title"', false);
    });

    test('shows post create form', function () {
        $channel = Channel::factory()->public()->create(['name' => 'General']);
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->get(route('waterhole.posts.create', ['channel_id' => $channel->id]))
            ->assertOk()
            ->assertSee('General')
            ->assertSee('name="title"', false)
            ->assertSee('name="body"', false);
    });

    test('creates post with valid input', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $response = $this->actingAs($user)->post(route('waterhole.posts.store'), [
            'channel_id' => $channel->id,
            'title' => 'New Post Title',
            'body' => 'Post body text.',
            'commit' => true,
        ]);

        $post = Post::where('title', 'New Post Title')->first();

        $response->assertRedirect($post->url);
        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'channel_id' => $channel->id,
            'user_id' => $user->id,
        ]);
    });

    test('validates required fields', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->from(route('waterhole.posts.create', ['channel_id' => $channel->id]))
            ->post(route('waterhole.posts.store'), [
                'channel_id' => $channel->id,
                'title' => '',
                'body' => '',
                'commit' => true,
            ])
            ->assertRedirect(route('waterhole.posts.create', ['channel_id' => $channel->id]))
            ->assertSessionHasErrors(['title', 'body']);
    });

    test('applies channel permission to create', function () {
        $channel = Channel::factory()->readOnly()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('waterhole.posts.store'), [
            'channel_id' => $channel->id,
            'title' => 'Unauthorized post',
            'body' => 'Should not be created.',
            'commit' => true,
        ])->assertForbidden();
    });

    test('shows similar posts with excerpt while creating a post', function () {
        configureSearchEngine(LikeSearchEngine::class);

        $channel = Channel::factory()->public()->create(['show_similar_posts' => true]);
        $child = Channel::factory()->public()->create();
        $child->structure->update(['parent_id' => $channel->structure->id]);
        $title = 'How do I test similar posts while creating?';

        Post::factory()->for($channel)->create([
            'title' => $title,
            'body' => 'This body excerpt should appear in the similar posts list.',
        ]);
        Post::factory()->for($child)->create(['title' => $title, 'body' => 'Sub-channel excerpt.']);

        $this
            ->actingAs(User::factory()->create())
            ->followingRedirects()
            ->post(route('waterhole.posts.store'), [
                'channel_id' => $channel->id,
                'title' => $title,
                'body' => 'Draft content',
            ])
            ->assertOk()
            ->assertSeeText($title)
            ->assertSeeText('This body excerpt should appear in the similar posts list.')
            ->assertSeeText('Sub-channel excerpt.');
    });
});

describe('related posts', function () {
    beforeEach(function () {
        configureSearchEngine(LikeSearchEngine::class);

        $this->channel = Channel::factory()->public()->create(['show_related_posts' => true]);
    });

    test('renders same-channel title and body matches with the channel excerpts', function () {
        $this->channel->update([
            'layout_config' => [ListLayout::class => ['show_excerpt' => true]],
        ]);
        $otherChannel = Channel::factory()->public()->create();
        $title = 'How should related discussions be selected?';

        $titleMatch = Post::factory()->for($this->channel)->create([
            'title' => $title,
            'body' => 'Title match excerpt.',
        ]);
        $bodyMatch = Post::factory()->for($this->channel)->create([
            'title' => 'A match found in the body',
            'body' => "Body match excerpt containing: $title",
        ]);
        Post::factory()->for($this->channel)->create([
            'title' => null,
            'body' => "Untitled match excerpt containing: $title",
        ]);
        Post::factory()->for($otherChannel)->create([
            'title' => $title,
            'body' => 'Other channel excerpt.',
        ]);
        $post = Post::factory()->for($this->channel)->create(['title' => $title]);

        $this
            ->get($post->url)
            ->assertOk()
            ->assertSeeInOrder(['id="composer"', 'Related Posts'], false)
            ->assertSeeText($titleMatch->title)
            ->assertSeeText('Title match excerpt.')
            ->assertSeeText($bodyMatch->title)
            ->assertSeeText('Body match excerpt containing:')
            ->assertDontSeeText('Untitled match excerpt')
            ->assertDontSeeText('Other channel excerpt.');
    });

    test('respects sub-channel settings and ignored channels', function () {
        $child = Channel::factory()->public()->create();
        $child->structure->update(['parent_id' => $this->channel->structure->id]);
        $match = Post::factory()->for($child)->create(['title' => 'Password reset instructions']);

        $this->channel->update(['include_subchannels' => false]);
        $post = Post::factory()->for($this->channel)->create(['title' => 'Password reset']);
        $this->get($post->url)->assertOk()->assertDontSeeText($match->title);

        $this->channel->update(['include_subchannels' => true]);
        $post = Post::factory()->for($this->channel)->create(['title' => 'Password reset help']);
        $this->get($post->url)->assertOk()->assertSeeText($match->title);

        $this->actingAs($user = User::factory()->create());
        $child->loadUserState($user)->ignore();
        $this->get($post->url)->assertOk()->assertDontSeeText($match->title);
    });

    test('renders only three results after excluding the current post', function () {
        $title = 'A title shared by several discussions';

        foreach (range(1, 4) as $number) {
            Post::factory()->for($this->channel)->create(['title' => "$title result $number"]);
        }

        $post = Post::factory()->for($this->channel)->create(['title' => $title]);

        $response = $this->get($post->url)->assertOk()->assertSeeText('Related Posts');

        expect(substr_count($response->getContent(), 'post-list-item card__row'))->toBe(3);
        $response->assertDontSeeText("$title result 1");
    });

    test('refreshes matches when the post moves channel', function () {
        $otherChannel = Channel::factory()->public()->create(['show_related_posts' => true]);
        $title = 'A related posts title that moves channel';
        $match = Post::factory()->for($this->channel)->create(['title' => "$title, first"]);
        $otherMatch = Post::factory()->for($otherChannel)->create(['title' => "$title, other"]);
        $post = Post::factory()->for($this->channel)->create(['title' => $title]);

        $this->get($post->url)->assertOk()->assertSeeText($match->title);

        $post->update(['channel_id' => $otherChannel->id]);

        $this
            ->get($post->fresh()->url)
            ->assertOk()
            ->assertSeeText($otherMatch->title)
            ->assertDontSeeText($match->title);
    });

    test('drops cached matches that have since been deleted', function () {
        $title = 'A related posts title that will be deleted';
        $match = Post::factory()->for($this->channel)->create(['title' => "$title, deleted"]);
        $post = Post::factory()->for($this->channel)->create(['title' => $title]);

        $this->get($post->url)->assertOk()->assertSeeText($match->title);

        $match->delete();

        $this->get($post->url)->assertOk()->assertDontSeeText('Related Posts');
    });

    test('renders the post when search fails', function () {
        Post::factory()->for($this->channel)->create(['title' => 'Related search topic']);
        $post = Post::factory()->for($this->channel)->create(['title' => 'Search topic']);

        $this
            ->mock(EngineInterface::class)
            ->shouldReceive('search')
            ->andThrow(new RuntimeException('Search is down'));

        $this
            ->get($post->url)
            ->assertOk()
            ->assertSeeText('Search topic')
            ->assertDontSeeText('Related Posts');
    });

    test('renders nothing without a related post to show', function (Post $post) {
        $this->get($post->url)->assertOk()->assertDontSeeText('Related Posts');
    })->with([
        'the current post is the only result' => fn() => Post::factory()
            ->for($this->channel)
            ->create(['title' => 'A uniquely matching discussion title']),
        'the post is untitled' => function () {
            Post::factory()->for($this->channel)->create(['title' => 'An unrelated title']);

            return Post::factory()->for($this->channel)->create(['title' => null]);
        },
        'the setting is disabled' => function () {
            $this->channel->update(['show_related_posts' => false]);
            Post::factory()->for($this->channel)->create(['title' => 'A matching title']);

            return Post::factory()->for($this->channel)->create(['title' => 'A matching title']);
        },
        'search is not configured' => function () {
            configureSearchEngine(null);
            Post::factory()->for($this->channel)->create(['title' => 'A matching title']);

            return Post::factory()->for($this->channel)->create(['title' => 'A matching title']);
        },
    ]);

    test('renders on later pages', function () {
        $title = 'A related posts title on a later page';
        Post::factory()->for($this->channel)->create(['title' => $title]);
        $post = Post::factory()->for($this->channel)->create(['title' => $title]);

        $this
            ->get($post->url . '?page=2')
            ->assertOk()
            ->assertSeeText('Related Posts');
    });
});

describe('post drafts', function () {
    test('saves post draft', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->from(route('waterhole.posts.create', ['channel_id' => $channel->id]))
            ->post(route('waterhole.draft'), [
                'channel_id' => $channel->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ])
            ->assertRedirect(route('waterhole.posts.create', ['channel_id' => $channel->id]));

        $draft = PostDraft::query()->where('user_id', $user->id)->first();

        expect($draft)->not->toBeNull();
        expect($draft->payload['title'])->toBe('Draft title');
        expect($draft->payload['body'])->toBe('Draft body');
    });

    test('does not save empty post draft', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        PostDraft::create([
            'user_id' => $user->id,
            'payload' => [
                'channel_id' => $channel->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ],
        ]);

        $this
            ->actingAs($user)
            ->from(route('waterhole.posts.create', ['channel_id' => $channel->id]))
            ->post(route('waterhole.draft'), [
                'channel_id' => $channel->id,
                'title' => '',
                'body' => '',
            ])
            ->assertRedirect(route('waterhole.posts.create', ['channel_id' => $channel->id]));

        $this->assertDatabaseMissing('post_drafts', ['user_id' => $user->id]);
    });

    test('discarding post draft redirects home and clears draft', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        PostDraft::create([
            'user_id' => $user->id,
            'payload' => [
                'channel_id' => $channel->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ],
        ]);

        $this
            ->actingAs($user)
            ->delete(route('waterhole.draft'))
            ->assertRedirect(route('waterhole.home'));

        $this->assertDatabaseMissing('post_drafts', ['user_id' => $user->id]);
    });

    test('publishing a post clears post draft', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        PostDraft::create([
            'user_id' => $user->id,
            'payload' => [
                'channel_id' => $channel->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ],
        ]);

        $this->actingAs($user)->post(route('waterhole.posts.store'), [
            'channel_id' => $channel->id,
            'title' => 'Published title',
            'body' => 'Published body',
            'commit' => true,
        ]);

        $this->assertDatabaseMissing('post_drafts', ['user_id' => $user->id]);
    });

    test('changing channel without submitting updates post draft payload', function () {
        $channelA = Channel::factory()->public()->create();
        $channelB = Channel::factory()->public()->create();
        $user = User::factory()->create();

        PostDraft::create([
            'user_id' => $user->id,
            'payload' => [
                'channel_id' => $channelA->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ],
        ]);

        $this
            ->actingAs($user)
            ->post(route('waterhole.posts.store'), [
                'channel_id' => $channelB->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ])
            ->assertRedirect(route('waterhole.posts.create', ['channel_id' => $channelB->id]));

        $draft = PostDraft::query()->where('user_id', $user->id)->firstOrFail();

        expect($draft->payload['channel_id'])->toBe($channelB->id);
    });

    test('changing channel without title or body clears post draft', function () {
        $channelA = Channel::factory()->public()->create();
        $channelB = Channel::factory()->public()->create();
        $user = User::factory()->create();

        PostDraft::create([
            'user_id' => $user->id,
            'payload' => [
                'channel_id' => $channelA->id,
                'title' => 'Draft title',
                'body' => 'Draft body',
            ],
        ]);

        $this
            ->actingAs($user)
            ->post(route('waterhole.posts.store'), [
                'channel_id' => $channelB->id,
                'title' => '',
                'body' => '',
            ])
            ->assertRedirect(route('waterhole.posts.create', ['channel_id' => $channelB->id]));

        $this->assertDatabaseMissing('post_drafts', ['user_id' => $user->id]);
    });
});

describe('edit post', function () {
    test('shows post edit form for author', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $post = Post::factory()->for($channel)->create(['user_id' => $user->id]);

        $this
            ->actingAs($user)
            ->get(route('waterhole.posts.edit', $post))
            ->assertOk()
            ->assertSee('value="' . e($post->title) . '"', false);
    });

    test('updates post with valid input', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $post = Post::factory()->for($channel)->create(['user_id' => $user->id]);

        $this->actingAs($user)->patch(route('waterhole.posts.update', $post), [
            'title' => 'Updated title',
            'body' => 'Updated body',
        ])->assertRedirect($post->fresh()->url);

        $this->assertDatabaseHas('posts', [
            'id' => $post->id,
            'title' => 'Updated title',
        ]);
    });

    test('only returns to internal URLs after update', function () {
        $user = User::factory()->create();
        $post = Post::factory()->for(Channel::factory()->public())->create([
            'user_id' => $user->id,
        ]);

        $this->actingAs($user)->patch(route('waterhole.posts.update', $post), [
            'title' => 'Updated title',
            'body' => 'Updated body',
            'return' => 'https://evil.test',
        ])->assertRedirect($post->fresh()->url);
    });

    test('denies post edit after time limit for non-moderators', function () {
        config(['waterhole.forum.edit_time_limit' => 10]);

        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $post = Post::factory()->for($channel)->create([
            'user_id' => $user->id,
            'created_at' => now()->subMinutes(20),
        ]);

        $this->actingAs($user)->get(route('waterhole.posts.edit', $post))->assertForbidden();
    });

    test('moderators can edit posts beyond time limit', function () {
        config(['waterhole.forum.edit_time_limit' => 10]);

        $channel = Channel::factory()->public()->create();

        $post = Post::factory()->for($channel)->create([
            'created_at' => now()->subMinutes(20),
        ]);

        $moderator = User::factory()->admin()->create();

        $this->actingAs($moderator)->get(route('waterhole.posts.edit', $post))->assertOk();
    });
});

describe('delete post', function () {
    test('author can soft-delete with permission', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $post = Post::factory()->for($channel)->create([
            'user_id' => $user->id,
            'comment_count' => 0,
        ]);

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => TrashPost::class,
            'return' => $post->url,
        ])->assertRedirect();

        expect($post->fresh()->trashed())->toBeTrue();
    });

    test('moderator can delete', function () {
        $channel = Channel::factory()->public()->create();
        $moderator = User::factory()->admin()->create();

        $post = Post::factory()->for($channel)->create(['comment_count' => 2]);

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => TrashPost::class,
            'return' => $post->url,
            'confirmed' => true,
        ])->assertRedirect();

        expect($post->fresh()->trashed())->toBeTrue();
    });

    test('delete confirmation only returns to internal URLs', function (string $return) {
        $channel = Channel::factory()->public()->create();
        $moderator = User::factory()->admin()->create();
        $post = Post::factory()->for($channel)->create();

        $params = [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => TrashPost::class,
            'return' => $return,
        ];

        $this
            ->actingAs($moderator)
            ->from($channel->url)
            ->get(route('waterhole.actions.create', $params))
            ->assertOk()
            ->assertDontSee($return, false);

        $this->post(
            route('waterhole.actions.store'),
            $params + ['confirmed' => true],
        )->assertRedirect($channel->url);
    })->with([
        'script' => 'javascript:alert(1)',
        'external' => 'https://evil.test',
        'backslash' => '/\\evil.test',
        'tab' => "/\t/evil.test",
    ]);

    test('deleted post hidden from feeds', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();
        $viewer = User::factory()->create();

        $post = Post::factory()->for($channel)->create([
            'user_id' => $user->id,
            'comment_count' => 0,
        ]);

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => TrashPost::class,
            'return' => $post->url,
        ]);

        $this
            ->actingAs($viewer)
            ->get(route('waterhole.home'))
            ->assertOk()
            ->assertDontSeeText($post->title);
    });
});

describe('pin and unpin post', function () {
    test('admin chooses where to pin a post', function () {
        $channel = Channel::factory()->public()->create(['name' => 'Announcements']);
        $post = Post::factory()->for($channel)->create();

        $this
            ->actingAs(User::factory()->admin()->create())
            ->get(route('waterhole.actions.create', [
                'actionable' => Post::class,
                'id' => $post->id,
                'action_class' => Pin::class,
            ]))
            ->assertOk()
            ->assertSeeText('Pin in')
            ->assertSeeText('Announcements')
            ->assertSee('class="channel-label"', false)
            ->assertSeeText('Pin Everywhere')
            ->assertSeeText('Keep this post at the top of Home and its channel.');
    });

    test('moderator can only pin a post in its channel and unpin it', function () {
        $channel = Channel::factory()->public()->create();
        $moderator = User::factory()->create();
        $channel->savePermissions([
            'group:1' => ['view' => true],
            "user:{$moderator->id}" => ['moderate' => true],
        ]);

        $post = Post::factory()->for($channel)->create();

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Pin::class,
            'pinned_scope' => PinnedScope::Global->value,
        ])->assertRedirect();

        expect($post->fresh()->pinned_scope)->toBe(PinnedScope::Channel);

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Pin::class,
        ])->assertRedirect();

        expect($post->fresh()->pinned_scope)->toBeNull();
    });

    test('admin can pin a post across the community', function () {
        $channel = Channel::factory()->public()->create();
        $admin = User::factory()->admin()->create();

        $post = Post::factory()->for($channel)->create([
            'title' => 'Global Pinned Post',
            'last_activity_at' => now()->subDay(),
        ]);
        Post::factory()->for($channel)->create([
            'title' => 'Newer Post',
            'last_activity_at' => now(),
        ]);

        $this->actingAs($admin)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Pin::class,
            'confirmed' => true,
            'pinned_scope' => PinnedScope::Global->value,
        ]);

        expect($post->fresh()->pinned_scope)->toBe(PinnedScope::Global);

        $response = $this
            ->get(route('waterhole.home'))
            ->assertOk()
            ->assertSeeInOrder(['Global Pinned Post', 'Newer Post'])
            ->assertSee('>Pinned</span>', false);

        expect(substr_count($response->getContent(), 'Global Pinned Post'))->toBe(1);
    });

    test('channel pins stay in their channel feed', function () {
        $channel = Channel::factory()->public()->create();

        $pinned = Post::factory()->for($channel)->create([
            'title' => 'Channel Pinned Post',
            'pinned_scope' => PinnedScope::Channel,
            'last_activity_at' => now()->subDay(),
        ]);
        Post::factory()->for($channel)->create([
            'title' => 'Newer Post',
            'last_activity_at' => now(),
        ]);

        $this
            ->get(route('waterhole.home'))
            ->assertOk()
            ->assertSeeInOrder(['Newer Post', 'Channel Pinned Post']);

        $response = $this
            ->get($channel->url)
            ->assertOk()
            ->assertSeeInOrder(['Channel Pinned Post', 'Newer Post']);

        expect(substr_count($response->getContent(), 'Channel Pinned Post'))->toBe(1);
    });
});

describe('follow and ignore post', function () {
    test('user can follow and unfollow post with same action', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($channel)->create();

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Follow::class,
        ])->assertRedirect();

        $this->assertDatabaseHas('post_user', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'notifications' => 'follow',
        ]);

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Follow::class,
        ])->assertRedirect();

        $this->assertDatabaseHas('post_user', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'notifications' => 'normal',
        ]);
    });

    test('user can ignore and unignore post with same action', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();
        $post = Post::factory()->for($channel)->create();

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Ignore::class,
        ])->assertRedirect();

        $this->assertDatabaseHas('post_user', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'notifications' => 'ignore',
        ]);

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Ignore::class,
        ])->assertRedirect();

        $this->assertDatabaseHas('post_user', [
            'post_id' => $post->id,
            'user_id' => $user->id,
            'notifications' => 'normal',
        ]);
    });
});

describe('lock and unlock post', function () {
    test('moderator can lock and unlock post with same action', function () {
        $channel = Channel::factory()->public()->create();
        $moderator = User::factory()->admin()->create();
        $post = Post::factory()->for($channel)->create();

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Lock::class,
        ])->assertRedirect();

        expect($post->fresh()->is_locked)->toBeTrue();

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => Lock::class,
        ])->assertRedirect();

        expect($post->fresh()->is_locked)->toBeFalse();
    });
});

describe('feed filters', function () {
    test('following filter shows followed posts', function () {
        $channel = Channel::factory()->public()->create();
        $user = User::factory()->create();

        $followed = Post::factory()->for($channel)->create(['title' => 'Followed post']);

        Post::factory()->for($channel)->create(['title' => 'Other post']);

        $this->actingAs($user);

        $followed->follow();

        $this
            ->get(route('waterhole.home', ['filter' => 'following']))
            ->assertOk()
            ->assertSeeText('Followed post')
            ->assertDontSeeText('Other post');
    });
});

describe('move post between channels', function () {
    test('moderator can move post between channels', function () {
        $channelA = Channel::factory()->public()->create();
        $channelB = Channel::factory()->public()->create();
        $moderator = User::factory()->admin()->create();

        $post = Post::factory()->for($channelA)->create();

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => MoveToChannel::class,
            'channel_id' => $channelB->id,
            'confirmed' => true,
        ])->assertRedirect();

        expect($post->fresh()->channel_id)->toBe($channelB->id);
    });

    test('post disappears from old channel feed and appears in new', function () {
        $channelA = Channel::factory()->public()->create();
        $channelB = Channel::factory()->public()->create();
        $moderator = User::factory()->admin()->create();

        $post = Post::factory()->for($channelA)->create(['title' => 'Moved Post']);

        $this->actingAs($moderator)->post(route('waterhole.actions.store'), [
            'actionable' => Post::class,
            'id' => $post->id,
            'action_class' => MoveToChannel::class,
            'channel_id' => $channelB->id,
            'confirmed' => true,
        ]);

        $this->get($channelA->url)->assertOk()->assertDontSeeText('Moved Post');

        $this->get($channelB->url)->assertOk()->assertSeeText('Moved Post');
    });
});

describe('post heading sidebar', function () {
    test('renders heading tabs for posts with at least two headings', function () {
        $channel = Channel::factory()->public()->create();
        $post = Post::factory()->for($channel)->create([
            'body' => "## First Heading\n\nSome text.\n\n### Second Heading\n\nMore text.",
        ]);

        Comment::factory()->for($post)->create();

        $this
            ->get(route('waterhole.posts.show', $post))
            ->assertOk()
            ->assertSee('href="#content-first-heading"', false)
            ->assertSee('href="#content-second-heading"', false)
            ->assertDontSee('## First Heading')
            ->assertDontSee('### Second Heading')
            ->assertSee('post-headings__tab--h3', false);
    });

    test('does not render heading tabs for a single heading', function () {
        $channel = Channel::factory()->public()->create();
        $post = Post::factory()->for($channel)->create([
            'body' => "## Only Heading\n\nSome text.",
        ]);

        Comment::factory()->for($post)->create();

        $this->get(route('waterhole.posts.show', $post))->assertOk()->assertDontSee(
            'href="#content-only-heading"',
            false,
        );
    });
});
