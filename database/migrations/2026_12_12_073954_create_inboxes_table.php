<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inboxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('channel_type');
            $table->unsignedBigInteger('channel_id');
            $table->boolean('enable_auto_assignment')->default(true);
            $table->boolean('greeting_enabled')->default(false);
            $table->text('greeting_message')->nullable();
            $table->string('timezone')->default('UTC');
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['channel_type', 'channel_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inboxes');
    }
};
