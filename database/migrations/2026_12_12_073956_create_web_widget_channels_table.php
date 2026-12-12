<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('web_widget_channels', function (Blueprint $table) {
            $table->id();
            $table->string('website_url')->nullable();
            $table->string('website_token', 64)->unique();
            $table->string('widget_color', 9)->default('#2781F6');
            $table->string('welcome_title')->nullable();
            $table->string('welcome_tagline')->nullable();
            $table->string('reply_time')->default('in_a_few_minutes');
            $table->boolean('pre_chat_form_enabled')->default(false);
            $table->json('pre_chat_form_options')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('web_widget_channels');
    }
};
