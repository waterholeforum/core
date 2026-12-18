<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Waterhole\Actions\React;
use Waterhole\Database\Seeders\DefaultSeeder;
use Waterhole\Layouts\ListLayout;
use Waterhole\Models\Channel;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;
use Waterhole\Models\ReactionSet;
use Waterhole\Models\ReactionType;
use Waterhole\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(DefaultSeeder::class);
});

function submitReaction(Post|Comment $item, mixed $typeId)
{
    return test()->postJson(route('waterhole.actions.store'), [
        'actionable' => $item::class,
        'id' => $item->id,
        'action_class' => React::class,
        'reaction_type_id' => $typeId,
    ]);
}

describe('react', function () {
    test('toggles types independently', function () {
        $post = Post::factory()->for(Channel::factory()->public())->create();
        [$like, $love] = ReactionSet::defaultPosts()->reactionTypes;
        $this->actingAs(User::factory()->create());

        submitReaction($post, $like->id)->assertRedirect();
        submitReaction($post, $love->id)->assertRedirect();
        expect($post->refresh()->score)->toBe($like->score + $love->score);

        submitReaction($post, (string) $like->id)->assertRedirect();
        expect($post->reactions()->sole()->reaction_type_id)
            ->toBe($love->id)
            ->and($post->refresh()->score)
            ->toBe($love->score);
    });

    test('replaces and clears only your selection', function () {
        $set = ReactionSet::defaultPosts();
        $set->update(['allow_multiple' => false]);
        [$like, $love] = $set->reactionTypes;
        $post = Post::factory()->for(Channel::factory()->public())->create();
        $this->actingAs($other = User::factory()->create());
        submitReaction($post, $like->id)->assertRedirect();

        $this->actingAs($user = User::factory()->create());
        submitReaction($post, $like->id)->assertRedirect();
        submitReaction($post, $love->id)->assertRedirect();

        expect($post->reactions()->whereBelongsTo($user)->sole()->reaction_type_id)
            ->toBe($love->id)
            ->and($post->refresh()->score)
            ->toBe($like->score + $love->score);

        submitReaction($post, (string) $love->id)->assertRedirect();
        expect($post->reactions()->sole()->user_id)
            ->toBe($other->id)
            ->and($post->refresh()->score)
            ->toBe($like->score);
    });

    test('uses separate post and comment sets', function () {
        $emoji = ReactionSet::defaultPosts()->reactionTypes->first();
        $vote = ReactionType::where('name', __('waterhole::install.reaction-type-upvote'))->sole();
        $channel = Channel::factory()
            ->public()
            ->create(['comments_reaction_set_id' => $vote->reaction_set_id]);
        $post = Post::factory()->for($channel)->create();
        $comment = Comment::factory()->for($post)->create();
        $this->actingAs(User::factory()->create());

        submitReaction($post, $vote->id)->assertJsonValidationErrors('reaction_type_id');
        submitReaction($comment, $vote->id)->assertRedirect();
        submitReaction($comment, $emoji->id)->assertJsonValidationErrors('reaction_type_id');

        expect($post->reactions()->count())->toBe(0);
        expect($comment->reactions()->sole()->reaction_type_id)->toBe($vote->id);
        expect($comment->refresh()->score)->toBe($vote->score);
    });

    test('guests cannot react', function () {
        $post = Post::factory()->for(Channel::factory()->public())->create();

        submitReaction($post, ReactionType::firstOrFail()->id)->assertForbidden();
    });

    test('disabled reactions are forbidden', function () {
        $channel = Channel::factory()
            ->public()
            ->create([
                'posts_reactions_enabled' => false,
                'comments_reactions_enabled' => false,
            ]);
        $post = Post::factory()->for($channel)->create();
        $comment = Comment::factory()->for($post)->create();
        $this->actingAs(User::factory()->create());

        $typeId = ReactionSet::defaultPosts()->reactionTypes->first()->id;
        submitReaction($post, $typeId)->assertForbidden();
        submitReaction($comment, $typeId)->assertForbidden();
        $this->assertDatabaseCount('reactions', 0);
    });

    test('validates the reaction type', function ($typeId) {
        $post = Post::factory()->for(Channel::factory()->public())->create();
        $this->actingAs(User::factory()->create());

        submitReaction($post, $typeId)->assertJsonValidationErrors('reaction_type_id');
        expect($post->reactions()->count())->toBe(0);
    })->with([null, true]);

    test('returns to the post for a stale reaction', function () {
        $channel = Channel::factory()->public()->create();
        $post = Post::factory()->for($channel)->create();
        $type = ReactionSet::defaultPosts()->reactionTypes->first();
        $channel->update(['posts_reaction_set_id' => ReactionSet::create(['name' => 'New'])->id]);

        $this
            ->actingAs(User::factory()->create())
            ->from($post->url)
            ->post(route('waterhole.actions.store'), [
                'actionable' => Post::class,
                'id' => $post->id,
                'action_class' => React::class,
                'reaction_type_id' => $type->id,
            ])
            ->assertRedirect($post->url)
            ->assertSessionHasErrors('reaction_type_id');

        expect($post->reactions()->count())->toBe(0);
    });
});

describe('reaction counts', function () {
    test('counts both users by type', function (string $model) {
        $post = Post::factory()->for(Channel::factory()->public())->create();
        $item = $model === Post::class ? $post : Comment::factory()->for($post)->create();
        $type = ReactionType::firstOrFail();

        foreach (User::factory()->count(2)->create() as $user) {
            $this->actingAs($user);
            submitReaction($item, $type->id)->assertRedirect();
        }

        $count = $item->reactionCounts()->sole();
        expect($count->id)
            ->toBe($type->id)
            ->and($count->count)
            ->toBe(2)
            ->and((bool) $count->user_reacted)
            ->toBeTrue();
    })->with(['post' => Post::class, 'comment' => Comment::class]);
});

describe('post list reaction', function () {
    test('replaces the avatar with the first reaction when enabled', function () {
        $channel = Channel::factory()->public()->create();
        Post::factory()->for($channel)->create();
        [$like, $love] = ReactionSet::defaultPosts()->reactionTypes;
        $this->actingAs(User::factory()->create());
        $button = fn(ReactionType $type) => "name=\"reaction_type_id\" value=\"$type->id\"";

        $this->get($channel->url)->assertOk()->assertDontSee($button($like), false);

        $channel->update(['layout_config' => [ListLayout::class => ['show_reaction' => true]]]);

        $this
            ->get($channel->url)
            ->assertOk()
            ->assertSee($button($like), false)
            ->assertDontSee($button($love), false);
    });
});
