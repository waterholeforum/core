<?php

declare(strict_types=1);

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Waterhole\Actions\Delete;
use Waterhole\Database\Seeders\GroupsSeeder;
use Waterhole\Models\Channel;
use Waterhole\Models\Group;
use Waterhole\Models\Page;
use Waterhole\Models\User;

uses(RefreshDatabase::class);

beforeEach(function () {
    $this->seed(GroupsSeeder::class);
});

function cpGroupsAdmin(): User
{
    return User::factory()->admin()->create();
}

describe('cp groups', function () {
    test('create group', function () {
        $this
            ->actingAs(cpGroupsAdmin())
            ->post(route('waterhole.cp.groups.store'), [
                'name' => 'CP Group',
                'icon' => ['type' => null],
                'is_public' => 0,
                'auto_assign' => 0,
                'rules' => [
                    'requires_approval' => 0,
                    'remove_after_approval' => 0,
                ],
            ])
            ->assertRedirect(route('waterhole.cp.groups.index'));

        $this->assertDatabaseHas('groups', ['name' => 'CP Group']);
    });

    test('update group', function () {
        $group = Group::create(['name' => 'Old Name']);

        $this
            ->actingAs(cpGroupsAdmin())
            ->put(route('waterhole.cp.groups.update', $group), [
                'name' => 'New Name',
                'icon' => ['type' => null],
                'is_public' => 0,
                'auto_assign' => 0,
                'rules' => [
                    'requires_approval' => 0,
                    'remove_after_approval' => 0,
                ],
            ])
            ->assertRedirect(route('waterhole.cp.groups.index'));

        $this->assertDatabaseHas('groups', ['id' => $group->id, 'name' => 'New Name']);
    });

    test('stores uploaded icons as resized images', function () {
        Storage::fake(config('waterhole.uploads.disk'));
        $group = Group::create(['name' => 'Group']);

        $this->actingAs(cpGroupsAdmin())->put(route('waterhole.cp.groups.update', $group), [
            'name' => 'Group',
            'icon' => [
                'type' => 'file',
                'file' => UploadedFile::fake()->image('icon.jpg', 200, 200),
            ],
            'is_public' => 0,
            'auto_assign' => 0,
            'rules' => [
                'requires_approval' => 0,
                'remove_after_approval' => 0,
            ],
        ]);

        $icon = $group->fresh()->icon_file;

        expect($icon)->toEndWith('.png');
        expect(Storage::disk(config('waterhole.uploads.disk'))->files('icons'))->toBe([
            "icons/$icon",
        ]);
    });

    test('update admin group', function () {
        $group = Group::admin();

        $this
            ->actingAs(cpGroupsAdmin())
            ->put(route('waterhole.cp.groups.update', $group), [
                'name' => $group->name,
                'icon' => ['type' => null],
                'is_public' => 0,
                'color' => 'abc',
            ])
            ->assertRedirect(route('waterhole.cp.groups.index'));

        $this->assertDatabaseHas('groups', [
            'id' => $group->id,
            'color' => 'abc',
            'auto_assign' => 0,
        ]);
    });

    test('delete group', function () {
        $group = Group::create(['name' => 'Delete Group']);

        $this->actingAs(cpGroupsAdmin())->post(route('waterhole.actions.store'), [
            'actionable' => Group::class,
            'id' => $group->id,
            'action_class' => Delete::class,
            'confirmed' => true,
        ])->assertRedirect();

        $this->assertDatabaseMissing('groups', ['id' => $group->id]);
    });

    test('cannot delete built-in group', function () {
        $this->actingAs(cpGroupsAdmin())->post(route('waterhole.actions.store'), [
            'actionable' => Group::class,
            'id' => Group::GUEST_ID,
            'action_class' => Delete::class,
            'confirmed' => true,
        ])->assertForbidden();
    });

    test('updates group permissions', function () {
        $group = Group::create(['name' => 'Permissions Group']);

        $this
            ->actingAs(cpGroupsAdmin())
            ->put(route('waterhole.cp.groups.update', $group), [
                'name' => 'Permissions Group',
                'icon' => ['type' => null],
                'is_public' => 0,
                'auto_assign' => 0,
                'rules' => [
                    'requires_approval' => 0,
                    'remove_after_approval' => 0,
                ],
                'permissions' => [
                    'user' => ['suspend' => true],
                ],
            ])
            ->assertRedirect(route('waterhole.cp.groups.index'));

        $this->assertDatabaseHas('permissions', [
            'recipient_type' => $group->getMorphClass(),
            'recipient_id' => $group->id,
            'scope_type' => 'user',
            'ability' => 'suspend',
        ]);
    });

    test('does not keep structure permissions beneath a restricted parent', function () {
        $group = Group::create(['name' => 'Permissions Group']);
        $parent = Page::factory()->create();
        $child = Channel::factory()->create();
        $parentNode = $parent->structure()->withoutGlobalScopes()->firstOrFail();
        $childNode = $child->structure()->withoutGlobalScopes()->firstOrFail();
        $childNode->update(['parent_id' => $parentNode->id]);
        $structureType = $parentNode->getMorphClass();

        $this
            ->actingAs(cpGroupsAdmin())
            ->put(route('waterhole.cp.groups.update', $group), [
                'name' => $group->name,
                'icon' => ['type' => null],
                'is_public' => 0,
                'auto_assign' => 0,
                'rules' => [
                    'requires_approval' => 0,
                    'remove_after_approval' => 0,
                ],
                'permissions' => [
                    "$structureType:{$parentNode->id}" => ['view' => false],
                    "$structureType:{$childNode->id}" => ['view' => true],
                ],
            ])
            ->assertSessionHasNoErrors();

        expect($group->permissions()->exists())->toBeFalse();
    });
});
