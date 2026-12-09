<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Waterhole\Database\Seeders\GroupsSeeder;
use Waterhole\Filters\Oldest;
use Waterhole\Models\Channel;
use Waterhole\Models\Enums\PinnedScope;
use Waterhole\Models\Post;
use Waterhole\Models\Tag;
use Waterhole\Models\Taxonomy;
use Waterhole\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(GroupsSeeder::class);
});

describe('taxonomy visibility', function () {
    test('private channel not visible to guests', function () {
        $channel = Channel::factory()->create();

        $this->get($channel->url)->assertNotFound();
    });

    test('private channel visible to members with permission', function () {
        $channel = Channel::factory()->create();
        $channel->savePermissions([
            'group:2' => ['view' => true],
        ]);

        $user = User::factory()->create();

        $this->actingAs($user)->get($channel->url)->assertOk();
    });
});

describe('channel feeds', function () {
    test('channel feed shows posts with permissions applied', function () {
        $channel = Channel::factory()->public()->create();
        $viewer = User::factory()->create();

        Post::factory()->for($channel)->create([
            'title' => 'Visible channel post',
        ]);

        $hidden = Post::factory()->for($channel)->create([
            'title' => 'Hidden channel post',
            'user_id' => User::factory()->create()->id,
        ]);

        $hidden->update(['deleted_by' => $hidden->user_id]);
        $hidden->delete();

        $this
            ->actingAs($viewer)
            ->get($channel->url)
            ->assertOk()
            ->assertSeeText('Visible channel post')
            ->assertDontSeeText('Hidden channel post');
    });

    test('channel feed includes posts from visible sub-channels', function () {
        $parent = Channel::factory()->public()->create();
        $child = Channel::factory()->public()->create();
        $hidden = Channel::factory()->create();
        $child->structure->update(['parent_id' => $parent->structure->id]);
        $hidden->structure->update(['parent_id' => $parent->structure->id]);

        Post::factory()->for($parent)->create(['title' => 'Parent post']);
        Post::factory()->for($child)->create(['title' => 'Child post']);
        Post::factory()->for($hidden)->create(['title' => 'Hidden post']);

        $this
            ->get($parent->url)
            ->assertOk()
            ->assertSeeText(['Parent post', 'Child post'])
            ->assertDontSeeText('Hidden post')
            ->assertSee(
                'data-post-feed-channels-value="' . e(json_encode([$parent->id, $child->id])) . '"',
                false,
            );

        $this
            ->get(route('waterhole.rss.channel', ['channel' => $parent]))
            ->assertOk()
            ->assertSee(['Parent post', 'Child post'])
            ->assertDontSee('Hidden post');

        $parent->update(['include_subchannels' => false]);

        $this->get($parent->url)->assertSeeText('Parent post')->assertDontSeeText('Child post');

        $this
            ->get(route('waterhole.rss.channel', ['channel' => $parent]))
            ->assertSee('Parent post')
            ->assertDontSee('Child post');
    });

    test('channel feed pins only global pins from sub-channels', function () {
        $parent = Channel::factory()->public()->create();
        $child = Channel::factory()->public()->create();
        $child->structure->update(['parent_id' => $parent->structure->id]);
        Post::factory()->for($child)->create([
            'title' => 'Channel pin',
            'pinned_scope' => PinnedScope::Channel,
        ]);

        $this
            ->get($parent->url)
            ->assertDontSee('post-feed__pinned', false)
            ->assertSeeText('Channel pin');

        Post::factory()->for($child)->create([
            'title' => 'Global pin',
            'pinned_scope' => PinnedScope::Global,
        ]);

        $this->get($parent->url)->assertSee(['post-feed__pinned', 'Global pin'], false);
    });

    test('channel feed hides posts from ignored sub-channels', function () {
        $parent = Channel::factory()->public()->create();
        $child = Channel::factory()->public()->create();
        $child->structure->update(['parent_id' => $parent->structure->id]);
        Post::factory()->for($child)->create(['title' => 'Child post']);
        $this->actingAs($user = User::factory()->create());
        $child->loadUserState($user)->ignore();

        $this->get($parent->url)->assertOk()->assertDontSeeText('Child post');
    });

    test('channel feed honors configured filters', function () {
        $channel = Channel::factory()->public()->create();
        $channel->update(['filters' => [Oldest::class]]);

        Post::factory()->for($channel)->create([
            'title' => 'Older post',
            'created_at' => now()->subDay(),
            'last_activity_at' => now()->subDay(),
        ]);

        Post::factory()->for($channel)->create([
            'title' => 'Newer post',
            'created_at' => now(),
            'last_activity_at' => now(),
        ]);

        $this->get($channel->url)->assertOk()->assertSeeInOrder(['Older post', 'Newer post']);
    });

    test('filters by tags', function () {
        $channel = Channel::factory()->public()->create();
        $topics = Taxonomy::create(['name' => 'Topics']);
        $types = Taxonomy::create(['name' => 'Types']);
        foreach ([$topics, $types] as $taxonomy) {
            $taxonomy->savePermissions(['group:1' => ['view' => true]]);
        }
        $channel->taxonomies()->attach([$topics->id, $types->id]);
        $alpha = Tag::create(['taxonomy_id' => $topics->id, 'name' => 'Alpha']);
        $beta = Tag::create(['taxonomy_id' => $topics->id, 'name' => 'Beta']);
        $guide = Tag::create(['taxonomy_id' => $types->id, 'name' => 'Guide']);

        $matchingA = Post::factory()->for($channel)->create(['title' => 'Alpha guide']);
        $matchingA->tags()->attach([$alpha->id, $guide->id]);
        $matchingB = Post::factory()->for($channel)->create(['title' => 'Beta guide']);
        $matchingB->tags()->attach([$beta->id, $guide->id]);
        $wrongType = Post::factory()->for($channel)->create(['title' => 'Alpha only']);
        $wrongType->tags()->attach($alpha);
        $child = Channel::factory()->public()->create();
        $child->structure->update(['parent_id' => $channel->structure->id]);
        $child->taxonomies()->attach([$topics->id, $types->id]);
        Post::factory()
            ->for($child)
            ->create(['title' => 'Child guide'])
            ->tags()
            ->attach([$alpha->id, $guide->id]);

        $this
            ->get(route('waterhole.channels.show', [
                'channel' => $channel,
                'tags' => [
                    $topics->id => [$alpha->id, $beta->id],
                    $types->id => [$guide->id],
                ],
            ]))
            ->assertOk()
            ->assertSeeText('Alpha guide')
            ->assertSeeText('Beta guide')
            ->assertSeeText('Child guide')
            ->assertDontSeeText('Alpha only');
    });

    test('offers to clear filters when none match', function () {
        $channel = Channel::factory()->public()->create();
        $topics = Taxonomy::create(['name' => 'Topics']);
        $topics->savePermissions(['group:1' => ['view' => true]]);
        $channel->taxonomies()->attach($topics);
        $alpha = Tag::create(['taxonomy_id' => $topics->id, 'name' => 'Alpha']);
        Post::factory()->for($channel)->create();

        $this
            ->get(route('waterhole.channels.show', [
                'channel' => $channel,
                'filter' => 'newest',
                'tags' => [$topics->id => [$alpha->id]],
            ]))
            ->assertOk()
            ->assertSeeText(['No Matching Posts', 'Clear Filters'])
            ->assertSee('href="' . $channel->url . '?filter=newest"', false);
    });

    test('rejects invalid tag filters', function () {
        $channel = Channel::factory()->public()->create();
        $taxonomy = Taxonomy::create(['name' => 'Topics']);
        $otherTaxonomy = Taxonomy::create(['name' => 'Other']);
        foreach ([$taxonomy, $otherTaxonomy] as $item) {
            $item->savePermissions(['group:1' => ['view' => true]]);
        }
        $channel->taxonomies()->attach($taxonomy);
        $otherTag = Tag::create(['taxonomy_id' => $otherTaxonomy->id, 'name' => 'Other tag']);

        $this->get(route('waterhole.channels.show', [
            'channel' => $channel,
            'tags' => [$otherTaxonomy->id => [$otherTag->id]],
        ]))->assertNotFound();

        $this->get(route('waterhole.channels.show', [
            'channel' => $channel,
            'tags' => [$taxonomy->id => [$otherTag->id]],
        ]))->assertNotFound();
    });
});
