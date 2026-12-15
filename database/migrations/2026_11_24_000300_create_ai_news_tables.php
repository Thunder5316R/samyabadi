<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_sources', function (Blueprint $t) {
            $t->id();
            $t->string('name', 80);
            $t->string('homepage_url', 255);
            $t->string('feed_url', 500)->nullable();      // RSS/Atom feed or news sitemap
            $t->boolean('is_active')->default(false);
            $t->timestamp('terms_confirmed_at')->nullable(); // an admin confirmed the site's terms allow this use
            $t->foreignId('terms_confirmed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->string('terms_note', 500)->nullable();
            $t->timestamp('last_test_at')->nullable();
            $t->string('last_test_status', 12)->nullable(); // pass|warn|fail
            $t->json('last_test_report')->nullable();
            $t->timestamp('last_discovered_at')->nullable();
            $t->string('last_discover_status', 255)->nullable();
            $t->timestamps();
        });

        Schema::create('ai_discovered_items', function (Blueprint $t) {
            $t->id();
            $t->foreignId('source_id')->constrained('ai_sources')->cascadeOnDelete();
            $t->char('url_hash', 64)->unique();
            $t->string('url', 1000);
            $t->string('title', 300);
            $t->string('summary', 600)->nullable();
            $t->timestamp('published_at')->nullable();
            $t->string('author', 160)->nullable();
            $t->string('image_url', 1000)->nullable();
            // Research material only: never shown on the public site, deleted after the retention period.
            $t->longText('extracted_text')->nullable();
            $t->string('extract_method', 20)->nullable();
            $t->timestamp('extracted_at')->nullable();
            $t->string('status', 12)->default('new')->index(); // new|ignored|used
            $t->timestamps();
            $t->index(['source_id', 'published_at']);
        });

        $now = now();
        foreach ([['প্রথম আলো', 'https://www.prothomalo.com'], ['যমুনা টিভি', 'https://jamuna.tv'], ['ইনডিপেনডেন্ট টেলিভিশন', 'https://www.itvbd.com']] as [$name, $url]) {
            DB::table('ai_sources')->insert(['name' => $name, 'homepage_url' => $url, 'created_at' => $now, 'updated_at' => $now]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_discovered_items');
        Schema::dropIfExists('ai_sources');
    }
};
