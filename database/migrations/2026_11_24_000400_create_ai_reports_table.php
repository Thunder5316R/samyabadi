<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ai_reports', function (Blueprint $t) {
            $t->id();
            $t->string('status', 16)->default('needs_review')->index(); // needs_review|insufficient|approved|rejected|failed
            $t->string('headline', 200)->nullable();
            $t->string('summary', 400)->nullable();
            $t->json('body')->nullable();               // array of paragraphs
            $t->json('key_facts')->nullable();
            $t->json('sources')->nullable();            // name, url, headline, published_at, facts
            $t->json('single_source_claims')->nullable();
            $t->json('conflicts')->nullable();
            $t->json('unverified_claims')->nullable();
            $t->json('warnings')->nullable();
            $t->string('confidence', 12)->nullable();   // high|medium|low|insufficient
            $t->string('confidence_reason', 500)->nullable();
            $t->string('suggested_category', 40)->nullable();
            $t->json('copy_check')->nullable();
            $t->string('error', 500)->nullable();
            $t->string('model', 60)->nullable();
            $t->unsignedInteger('input_tokens')->default(0);
            $t->unsignedInteger('output_tokens')->default(0);
            $t->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $t->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamp('reviewed_at')->nullable();
            $t->string('review_note', 500)->nullable();
            $t->foreignId('post_id')->nullable()->constrained('posts')->nullOnDelete();
            $t->timestamps();
        });
        Schema::create('ai_report_items', function (Blueprint $t) {
            $t->foreignId('report_id')->constrained('ai_reports')->cascadeOnDelete();
            $t->foreignId('item_id')->constrained('ai_discovered_items')->cascadeOnDelete();
            $t->primary(['report_id', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ai_report_items');
        Schema::dropIfExists('ai_reports');
    }
};
