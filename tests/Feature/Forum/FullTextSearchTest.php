<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\DatabaseTruncation;
use Illuminate\Foundation\Testing\RefreshDatabaseState;
use Illuminate\Support\Facades\DB;
use Waterhole\Database\Seeders\GroupsSeeder;
use Waterhole\Models\Channel;
use Waterhole\Models\Comment;
use Waterhole\Models\Post;
use Waterhole\Models\User;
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

    test('search matches any word, ranking posts that match more words first', function () {
        Post::factory()->for($this->channel)->create(['title' => 'Reset password']);
        Post::factory()->for($this->channel)->create(['title' => 'Reset password mobile']);
        Post::factory()->for($this->channel)->create(['title' => 'Mobile layout']);

        $this
            ->get('/search?q=' . urlencode('reset password mobile'))
            ->assertOk()
            ->assertSeeTextInOrder(['Reset password mobile', 'Reset password', 'Mobile layout'])
            ->assertDontSeeText('Filler');
    });

    test('PostgreSQL preserves punctuation in search terms', function () {
        if (DB::connection()->getDriverName() !== 'pgsql') {
            $this->markTestSkipped('Requires PostgreSQL.');
        }

        $posts = Post::factory()->for($this->channel);
        $posts->create(['title' => 'Release notes', 'body' => 'example.com 1.2.3']);
        $posts->create(['title' => 'Contact details', 'body' => 'user@waterhole.test']);
        $posts->create(['title' => 'Partial match', 'body' => 'example']);

        $this
            ->get('/search?q=' . urlencode('example.com 1.2.3 user@waterhole.test'))
            ->assertOk()
            ->assertSeeTextInOrder(['Release notes', 'Contact details'])
            ->assertDontSeeText('Partial match');
    });

    test('search ignores comments awaiting approval or deleted, even for admins', function () {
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

        $this
            ->actingAs(User::factory()->admin()->create())
            ->get('/search?q=waterhole')
            ->assertOk()
            ->assertDontSeeText('Visible post');
    });
});
