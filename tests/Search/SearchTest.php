<?php

use App\Models\Article;
use Database\Seeders\SettingSeeder;
use Inertia\Testing\AssertableInertia as Assert;

beforeEach(function () {
    $this->seed(SettingSeeder::class);
});

test('search finds published articles and hides the rest', function () {
    Article::factory()->published()->create(['title' => 'Banjir rob melanda pesisir']);
    Article::factory()->draft()->create(['title' => 'Banjir draf rahasia']);
    Article::factory()->published()->create(['title' => 'Pemilu daerah']);

    $this->get(route('search', ['q' => 'banjir']))->assertInertia(fn (Assert $page) => $page
        ->component('Search')
        ->where('articles.total', 1)
        ->where('articles.items.0.title', 'Banjir rob melanda pesisir'));
});

test('search ignores boolean operators in the query', function () {
    Article::factory()->published()->create(['title' => 'Banjir rob']);

    $this->get(route('search', ['q' => '+banjir -rob*"']))->assertOk()->assertInertia(fn (Assert $page) => $page->where('articles.total', 1));
});

test('short queries fall back to matching titles', function () {
    Article::factory()->published()->create(['title' => 'Harga BBM naik']);
    Article::factory()->published()->create(['title' => 'Pemilu daerah']);

    $this->get(route('search', ['q' => 'BBM ok']))->assertInertia(fn (Assert $page) => $page->where('articles.total', 0));
    $this->get(route('search', ['q' => 'BB']))->assertInertia(fn (Assert $page) => $page
        ->where('articles.total', 1)
        ->where('articles.items.0.title', 'Harga BBM naik'));
});
