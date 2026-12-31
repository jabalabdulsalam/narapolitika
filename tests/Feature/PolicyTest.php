<?php

use App\Models\Ad;
use App\Models\Article;
use App\Models\Category;
use App\Models\ContactMessage;
use App\Models\EditorialGroup;
use App\Models\EditorialMember;
use App\Models\HomepageSection;
use App\Models\Media;
use App\Models\Menu;
use App\Models\Page;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Support\Facades\Gate;

describe('articles', function () {
    test('authors can edit and submit their own draft or rejected articles', function (string $state) {
        $author = User::factory()->reporter()->create();
        $article = Article::factory()->{$state}()->for($author, 'author')->create();

        foreach (['view', 'update', 'submit'] as $ability) {
            expect($author->can($ability, $article))->toBeTrue("{$ability} on {$state}");
        }
    })->with(['draft', 'rejected']);

    test('authors can delete only their own drafts', function (string $state) {
        $author = User::factory()->reporter()->create();
        $article = Article::factory()->{$state}()->for($author, 'author')->create();

        expect($author->can('delete', $article))->toBe($state === 'draft');
    })->with(['draft', 'rejected', 'pending', 'scheduled', 'published', 'archived']);

    test('authors cannot modify their own articles once pending, scheduled, published, or archived', function (string $state) {
        $author = User::factory()->reporter()->create();
        $article = Article::factory()->{$state}()->for($author, 'author')->create();

        expect($author->can('view', $article))->toBeTrue();

        foreach (['update', 'delete', 'submit'] as $ability) {
            expect($author->can($ability, $article))->toBeFalse("{$ability} on {$state}");
        }
    })->with(['pending', 'scheduled', 'published', 'archived']);

    test('authors cannot access articles written by someone else', function (string $state) {
        $author = User::factory()->reporter()->create();
        $article = Article::factory()->{$state}()->create();

        foreach (['view', 'update', 'delete', 'submit'] as $ability) {
            expect($author->can($ability, $article))->toBeFalse("{$ability} on {$state}");
        }
    })->with(['draft', 'pending', 'published']);

    test('admins can modify any article in any status', function (string $state) {
        $admin = User::factory()->admin()->create();
        $article = Article::factory()->{$state}()->create();

        foreach (['view', 'update', 'delete', 'submit', 'restore', 'forceDelete'] as $ability) {
            expect($admin->can($ability, $article))->toBeTrue("{$ability} on {$state}");
        }
    })->with(['draft', 'pending', 'scheduled', 'published', 'rejected', 'archived']);

    test('only admins can review articles', function () {
        expect(User::factory()->admin()->create()->can('review', Article::class))->toBeTrue()
            ->and(User::factory()->reporter()->create()->can('review', Article::class))->toBeFalse();
    });

    test('everyone can create articles and open the article list', function (string $state) {
        $user = User::factory()->{$state}()->create();

        expect($user->can('create', Article::class))->toBeTrue()
            ->and($user->can('viewAny', Article::class))->toBeTrue();
    })->with(['admin', 'reporter']);
});

describe('admin only resources', function () {
    test('authors are denied every ability and admins are allowed', function (string $modelClass) {
        $model = $modelClass::factory()->create();
        $admin = User::factory()->admin()->create();
        $author = User::factory()->reporter()->create();

        foreach (['viewAny', 'create'] as $ability) {
            expect($admin->can($ability, $modelClass))->toBeTrue()
                ->and($author->can($ability, $modelClass))->toBeFalse();
        }

        foreach (['view', 'update', 'delete'] as $ability) {
            expect($admin->can($ability, $model))->toBeTrue()
                ->and($author->can($ability, $model))->toBeFalse();
        }
    })->with([
        Category::class,
        Page::class,
        EditorialGroup::class,
        EditorialMember::class,
        Menu::class,
        HomepageSection::class,
        Ad::class,
        ContactMessage::class,
    ]);

    test('authors cannot manage users and admins cannot delete themselves', function () {
        $admin = User::factory()->admin()->create();
        $author = User::factory()->reporter()->create();

        expect($author->can('viewAny', User::class))->toBeFalse()
            ->and($author->can('update', $admin))->toBeFalse()
            ->and($author->can('delete', $admin))->toBeFalse()
            ->and($admin->can('delete', $author))->toBeTrue()
            ->and($admin->can('delete', $admin))->toBeFalse();
    });

    test('settings, headlines, and global statistics gates are admin only', function (string $gate) {
        expect(Gate::forUser(User::factory()->admin()->create())->allows($gate))->toBeTrue()
            ->and(Gate::forUser(User::factory()->reporter()->create())->allows($gate))->toBeFalse();
    })->with(['manage-settings', 'manage-headlines', 'view-all-statistics']);
});

describe('tags', function () {
    test('authors can create tags but only admins can manage them', function () {
        $admin = User::factory()->admin()->create();
        $author = User::factory()->reporter()->create();
        $tag = Tag::factory()->create();

        expect($author->can('create', Tag::class))->toBeTrue()
            ->and($author->can('viewAny', Tag::class))->toBeFalse()
            ->and($author->can('update', $tag))->toBeFalse()
            ->and($author->can('delete', $tag))->toBeFalse()
            ->and($admin->can('viewAny', Tag::class))->toBeTrue()
            ->and($admin->can('update', $tag))->toBeTrue()
            ->and($admin->can('delete', $tag))->toBeTrue();
    });
});

describe('media', function () {
    test('authors can manage only their own media while admins can manage all', function () {
        $admin = User::factory()->admin()->create();
        $author = User::factory()->reporter()->create();
        $own = Media::factory()->for($author)->create();
        $others = Media::factory()->create();

        foreach (['view', 'update', 'delete'] as $ability) {
            expect($author->can($ability, $own))->toBeTrue()
                ->and($author->can($ability, $others))->toBeFalse()
                ->and($admin->can($ability, $others))->toBeTrue();
        }

        expect($author->can('create', Media::class))->toBeTrue();
    });
});
