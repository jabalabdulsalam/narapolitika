<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('magazine_issues', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->string('slug')->unique();
            $table->date('week_start')->unique();
            $table->timestamp('published_at')->nullable()->index();
            $table->timestamps();
        });

        Schema::create('article_magazine_issue', function (Blueprint $table) {
            $table->foreignId('magazine_issue_id')->constrained()->cascadeOnDelete();
            $table->foreignId('article_id')->constrained()->cascadeOnDelete();
            $table->unsignedSmallInteger('position');
            $table->primary(['magazine_issue_id', 'article_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('article_magazine_issue');
        Schema::dropIfExists('magazine_issues');
    }
};
