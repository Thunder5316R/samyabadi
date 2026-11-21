<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('trusted_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('token_hash', 64)->unique();
            $t->string('name')->nullable();
            $t->string('ip', 45)->nullable();
            $t->timestamp('expires_at')->index();
            $t->timestamp('last_used_at')->nullable();
            $t->timestamps();
        });

        // Append-only: the model refuses updates and deletes.
        Schema::create('security_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('event', 60)->index();
            $t->string('severity', 8)->default('info');
            $t->string('ip', 45)->nullable();
            $t->string('user_agent', 255)->nullable();
            $t->json('meta')->nullable();
            $t->timestamp('created_at')->useCurrent()->index();
        });

        Schema::create('places', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('places')->cascadeOnDelete();
            $t->string('level', 10)->index(); // division | district | upazila
            $t->string('name');
            $t->string('slug')->index();
            $t->unique(['parent_id', 'name']);
        });

        Schema::create('categories', function (Blueprint $t) {
            $t->id();
            $t->foreignId('parent_id')->nullable()->constrained('categories')->restrictOnDelete();
            $t->string('name');
            $t->string('slug')->unique();
            $t->unsignedInteger('position')->default(0);
            $t->boolean('show_on_home')->default(true);
            $t->timestamps();
        });

        Schema::create('posts', function (Blueprint $t) {
            $t->id();
            $t->foreignId('category_id')->constrained()->restrictOnDelete();
            $t->foreignId('subcategory_id')->nullable()->constrained('categories')->nullOnDelete();
            $t->foreignId('place_id')->nullable()->constrained('places')->nullOnDelete();
            $t->foreignId('author_id')->constrained('users')->restrictOnDelete();
            $t->foreignId('editor_id')->nullable()->constrained('users')->nullOnDelete();
            $t->string('kicker', 40)->nullable();
            $t->string('title', 160);
            $t->string('summary', 300)->nullable();
            $t->longText('body')->nullable();
            $t->string('byline', 120)->nullable();
            $t->string('image_path')->nullable();
            $t->string('image_caption', 200)->nullable();
            $t->string('image_credit', 100)->nullable();
            $t->string('status', 12)->default('draft')->index(); // draft|review|returned|scheduled|published
            $t->string('review_note', 500)->nullable();
            $t->timestamp('published_at')->nullable()->index();
            $t->timestamp('scheduled_at')->nullable()->index();
            $t->boolean('is_breaking')->default(false);
            $t->timestamp('breaking_until')->nullable();
            $t->unsignedTinyInteger('pin_slot')->nullable(); // 0 = lead, 1..3 = top stories
            $t->timestamp('pinned_until')->nullable();
            $t->unsignedBigInteger('views')->default(0);
            $t->string('meta_title', 160)->nullable();
            $t->timestamps();
            $t->softDeletes();
            $t->index(['status', 'published_at']);
        });

        Schema::create('post_revisions', function (Blueprint $t) {
            $t->id();
            $t->foreignId('post_id')->constrained()->cascadeOnDelete();
            $t->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $t->string('note', 120)->nullable();
            $t->json('snapshot');
            $t->timestamp('created_at')->useCurrent();
        });
    }

    public function down(): void
    {
        foreach (['post_revisions', 'posts', 'categories', 'places', 'security_logs', 'trusted_devices'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
