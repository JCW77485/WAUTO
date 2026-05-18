<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tenants', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('slug')->unique();
            $table->enum('plan_level', ['Basic', 'Pro'])->default('Basic');
            $table->json('api_config');
            $table->timestamps();
        });

        Schema::create('customers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('sender_id');
            $table->enum('platform', ['WA', 'FB', 'IG']);
            $table->enum('preferred_lang', ['en', 'ms', 'zh'])->nullable();
            $table->string('last_trigger_key')->nullable();
            $table->json('meta')->nullable();
            $table->timestamps();

            $table->unique(['tenant_id', 'sender_id', 'platform']);
        });

        Schema::create('bot_flows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained()->onDelete('cascade');
            $table->string('trigger_key');
            $table->json('content');
            $table->json('options')->nullable();
            $table->string('waba_template_id')->nullable();
            $table->boolean('is_root_menu')->default(false);
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('bot_flows');
        Schema::dropIfExists('customers');
        Schema::dropIfExists('tenants');
    }
};
