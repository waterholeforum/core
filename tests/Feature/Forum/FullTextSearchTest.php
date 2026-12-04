<?php

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Waterhole\Database\Seeders\GroupsSeeder;
use Waterhole\Models\Channel;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;
use Waterhole\Search\FullTextSearchEngine;

// MySQL's full-text indexes only see committed rows, so truncate the database
// between tests instead of wrapping each one in a transaction.
uses(DatabaseTruncation::class);

// Make the next test that uses transactions start from a fresh database.
afterAll(fn() => RefreshDatabaseState::$migrated = false);

beforeEach(function () {
    if (!in_array(DB::connection()->getDriverName(), ['mysql', 'mariadb', 'pgsql'])) {
        $this->markTestSkipped('Full-text search requires MySQL/MariaDB/PostgreSQL.');
    }

    $this->seed(GroupsSeeder::class);

    configureSearchEngine(FullTextSearchEngine::class);

    $this->channel = Channel::factory()->public()->create();

    // MySQL ignores words that appear in every row, so add posts that don't match.
    Post::factory()
        ->for($this->channel)
        ->count(2)
        ->create(['title' => 'Filler', 'body' => 'Filler']);
});

describe('full-text search', function () {
    test('search ranks posts by relevance', function () {
        Post::factory()->for($this->channel)->create([
            'title' => 'Alpha waterhole',
            'body' => 'Waterhole',
        ]);
        Post::factory()->for($this->channel)->create([
            'title' => null,
            'body' => 'Bravo waterhole and another waterhole',
        ]);
        Post::factory()->for($this->channel)->create([
            'title' => 'Charlie',
            'body' => 'One waterhole',
        ]);

        $this
            ->get('/search?q=waterhole')
            ->assertOk()
            ->assertSeeTextInOrder(['Alpha', 'Bravo', 'Charlie'])
            ->assertDontSeeText('Filler');
    });

    test('search ignores comments hidden from the user', function () {
        $post = Post::factory()->for($this->channel)->create(['title' => 'Visible post']);

        // MySQL ignores words that appear in every row, so add a comment that doesn't match.
        Comment::factory()->for($post)->create(['body' => 'Filler']);
        Comment::factory()->for($post)->createQuietly([
            'body' => 'Unapproved waterhole',
            'is_approved' => false,
        ]);
        Comment::factory()->for($post)->create([
            'body' => 'Deleted waterhole',
            'deleted_at' => now(),
        ]);

        $this->get('/search?q=waterhole')->assertOk()->assertDontSeeText('Visible post');
    });
});
