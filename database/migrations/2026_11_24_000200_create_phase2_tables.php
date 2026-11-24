<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $t) {
            $t->string('key', 60)->primary();
            $t->text('value')->nullable();      // secrets are stored encrypted (see Setting::SECRET)
            $t->timestamp('updated_at')->nullable();
        });

        Schema::create('ad_slots', function (Blueprint $t) {
            $t->id();
            $t->string('key', 30)->unique();      // header | sidebar | in_article | home_grid
            $t->string('name');
            $t->string('size', 40);
            $t->string('type', 10)->default('image'); // image | adsense
            $t->string('image_path')->nullable();
            $t->string('link_url', 500)->nullable();
            $t->string('adsense_client', 40)->nullable(); // ca-pub-XXXXXXXXXXXXXXXX
            $t->string('adsense_slot', 20)->nullable();   // digits only
            $t->boolean('is_active')->default(false);
            $t->timestamp('starts_at')->nullable();
            $t->timestamp('ends_at')->nullable();
            $t->timestamps();
        });

        Schema::create('epapers', function (Blueprint $t) {
            $t->id();
            $t->date('edition_date')->unique();
            $t->string('pdf_path');
            $t->unsignedInteger('size_bytes');
            $t->foreignId('uploaded_by')->nullable()->constrained('users')->nullOnDelete();
            $t->timestamps();
        });

        Schema::create('webhooks', function (Blueprint $t) {
            $t->id();
            $t->string('url', 500);
            $t->text('secret');                    // encrypted
            $t->json('events');
            $t->boolean('is_active')->default(true);
            $t->unsignedSmallInteger('last_status')->nullable();
            $t->timestamp('last_delivery_at')->nullable();
            $t->timestamps();
        });

        Schema::table('posts', function (Blueprint $t) {
            $t->string('photocard_path')->nullable();
            $t->string('facebook_post_id', 80)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('posts', fn (Blueprint $t) => $t->dropColumn(['photocard_path', 'facebook_post_id']));
        foreach (['webhooks', 'epapers', 'ad_slots', 'settings'] as $t) {
            Schema::dropIfExists($t);
        }
    }
};
