<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Waterhole\Actions\DeleteSelf;
use Waterhole\Models\User;

uses(RefreshDatabase::class);

describe('profile preferences', function () {
    test('saves a website and links to it on the profile', function () {
        $user = User::factory()->create();
        $website = 'https://example.com/about';

        $this->actingAs($user)->post(route('waterhole.preferences.profile'), [
            'show_online' => 1,
            'website' => $website,
        ])->assertSessionHasNoErrors();

        $this->get(route('waterhole.user.posts', $user))->assertSeeHtml('href="' . $website . '"');
    });

    test('rejects non-HTTP website URLs', function (string $website) {
        $this->actingAs(User::factory()->create())->post(route('waterhole.preferences.profile'), [
            'show_online' => 1,
            'website' => $website,
        ])->assertSessionHasErrors('website');
    })->with(['javascript://example.com', 'ftp://example.com']);

    test('rejects avatar uploads larger than configured max upload size', function () {
        config(['waterhole.uploads.max_upload_size' => 1]);

        $user = User::factory()->create();

        $this
            ->actingAs($user)
            ->from(route('waterhole.preferences.profile'))
            ->post(route('waterhole.preferences.profile'), [
                'show_online' => 1,
                'avatar' => UploadedFile::fake()->image('avatar.png')->size(2),
            ])
            ->assertRedirect(route('waterhole.preferences.profile'))
            ->assertSessionHasErrors('avatar');

        expect($user->fresh()->avatar)->toBeNull();
    });
});

describe('account preferences', function () {
    test('deleting your account redirects to the forum home', function () {
        User::factory()->create();
        $user = User::factory()->create();

        $this->actingAs($user)->post(route('waterhole.actions.store'), [
            'actionable' => User::class,
            'id' => $user->id,
            'action_class' => DeleteSelf::class,
            'confirmed' => true,
        ])->assertRedirect(route('waterhole.home'));

        $this->assertGuest();
        $this->assertModelMissing($user);
    });
});
