<?php

use App\Models\User;
use Inertia\Testing\AssertableInertia as Assert;

test('home renders the Home inertia page with the public root view', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('public')
        ->assertInertia(fn (Assert $page) => $page->component('Home'));
});

test('public pages tell the theme whether the visitor is signed in', function () {
    $this->get(route('home'))->assertInertia(fn (Assert $page) => $page->where('authenticated', false));

    $this->actingAs(User::factory()->create())
        ->get(route('home'))
        ->assertInertia(fn (Assert $page) => $page->where('authenticated', true));
});
