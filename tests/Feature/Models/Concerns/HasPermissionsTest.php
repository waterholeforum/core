<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Waterhole\Database\Seeders\GroupsSeeder;
use Waterhole\Models\Channel;
use Waterhole\Models\Group;
use Waterhole\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(GroupsSeeder::class);
});

describe('usersWithAbility', function () {
    test('includes users granted the ability directly or through a group', function () {
        $channel = Channel::factory()->create();
        $group = Group::create(['name' => 'Moderators']);
        $groupModerator = User::factory()->create();
        $groupModerator->groups()->attach($group);
        $userModerator = User::factory()->create();
        User::factory()->create();

        $channel->savePermissions([
            'group:2' => ['view' => true],
            "group:{$group->id}" => ['moderate' => true],
            "user:{$userModerator->id}" => ['moderate' => true],
        ]);

        expect($channel->usersWithAbility('moderate')->modelKeys())->toEqualCanonicalizing([
            $groupModerator->id,
            $userModerator->id,
        ]);
    });
});
