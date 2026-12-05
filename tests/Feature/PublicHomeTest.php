<?php

use Inertia\Testing\AssertableInertia as Assert;

test('home renders the Home inertia page with the public root view', function () {
    $this->get(route('home'))
        ->assertOk()
        ->assertViewIs('public')
        ->assertInertia(fn (Assert $page) => $page->component('Home'));
});
