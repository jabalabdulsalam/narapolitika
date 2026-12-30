<?php

use App\Livewire\Dashboard\Ads\Index;
use App\Models\Ad;
use App\Models\Media;
use App\Models\User;
use Livewire\Livewire;

beforeEach(function () {
    $this->admin = User::factory()->admin()->create();
});

test('an ad needs an image or HTML code', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Spanduk')
        ->call('save')
        ->assertHasErrors(['mediaId', 'htmlCode'])
        ->assertSee('Pilih gambar iklan atau isi kode HTML.');

    expect(Ad::count())->toBe(0);
});

test('admins can create an image ad with a schedule', function () {
    $media = Media::factory()->create();

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Spanduk Sidebar')
        ->set('position', 'sidebar')
        ->set('mediaId', $media->id)
        ->set('targetUrl', 'https://pengiklan.example')
        ->set('startsAt', '2027-01-01T00:00')
        ->set('endsAt', '2027-01-31T23:59')
        ->call('save')
        ->assertHasNoErrors();

    expect(Ad::sole())
        ->media_id->toBe($media->id)
        ->starts_at->format('Y-m-d H:i')->toBe('2027-01-01 00:00')
        ->ends_at->format('Y-m-d H:i')->toBe('2027-01-31 23:59');
});

test('the end of the schedule must come after the start', function () {
    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->call('create')
        ->set('name', 'Spanduk')
        ->set('htmlCode', '<div>iklan</div>')
        ->set('startsAt', '2027-02-01T00:00')
        ->set('endsAt', '2027-01-01T00:00')
        ->call('save')
        ->assertHasErrors(['endsAt' => 'after']);
});

test('the ad list shows status from the active flag and the run dates', function () {
    Ad::factory()->create(['name' => 'Iklan Lewat', 'is_active' => true, 'ends_at' => now()->subDay()]);
    Ad::factory()->create(['name' => 'Iklan Nanti', 'is_active' => true, 'starts_at' => now()->addDay()]);
    Ad::factory()->create(['name' => 'Iklan Mati', 'is_active' => false]);
    Ad::factory()->create(['name' => 'Iklan Tayang', 'is_active' => true, 'starts_at' => null, 'ends_at' => null]);

    Livewire::actingAs($this->admin)
        ->test(Index::class)
        ->assertSeeInOrder(['Iklan Lewat', 'Kedaluwarsa'])
        ->assertSeeInOrder(['Iklan Nanti', 'Terjadwal'])
        ->assertSeeInOrder(['Iklan Mati', 'Nonaktif'])
        ->assertSeeInOrder(['Iklan Tayang', 'Aktif']);
});
