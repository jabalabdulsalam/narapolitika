<?php

use App\Livewire\Dashboard\Editorial\Index;
use App\Models\EditorialGroup;
use App\Models\EditorialMember;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('admins can add a group and a member linked to a user account', function () {
    $journalist = User::factory()->reporter()->create(['name' => 'Rina Wartawan']);

    $component = Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('createGroup')
        ->set('groupName', 'Redaksi')
        ->call('saveGroup')
        ->assertHasNoErrors();

    $group = EditorialGroup::sole();

    $component->call('createMember', $group->id)
        ->set('memberUserId', (string) $journalist->id)
        ->assertSet('memberName', 'Rina Wartawan')
        ->set('memberPosition', 'Pemimpin Redaksi')
        ->call('saveMember')
        ->assertHasNoErrors();

    expect(EditorialMember::sole())
        ->group_id->toBe($group->id)
        ->user_id->toBe($journalist->id)
        ->position->toBe('Pemimpin Redaksi');
});

test('member name and position are required', function () {
    $group = EditorialGroup::factory()->create();

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('createMember', $group->id)
        ->call('saveMember')
        ->assertHasErrors(['memberName' => 'required', 'memberPosition' => 'required']);
});

test('members can be reordered within their group', function () {
    $group = EditorialGroup::factory()->create();
    $first = EditorialMember::factory()->for($group, 'group')->create(['sort_order' => 0]);
    $second = EditorialMember::factory()->for($group, 'group')->create(['sort_order' => 1]);

    Livewire::actingAs($this->admin)->test(Index::class)->call('moveMember', $second->id, -1);

    expect([$second->fresh()->sort_order, $first->fresh()->sort_order])->toBe([0, 1]);
});

test('deleting a group removes its members', function () {
    $group = EditorialGroup::factory()->create();
    EditorialMember::factory()->for($group, 'group')->count(2)->create();

    Livewire::actingAs($this->admin)->test(Index::class)->call('deleteGroup', $group->id);

    expect(EditorialGroup::count())->toBe(0)->and(EditorialMember::count())->toBe(0);
});
