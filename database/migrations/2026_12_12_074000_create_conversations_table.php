<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('conversations', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inbox_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignId('contact_inbox_id')->nullable()->constrained()->nullOnDelete();
            $table->foreignId('assignee_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('team_id')->nullable()->index();
            $table->string('status')->default('open');
            $table->string('priority')->default('medium');
            $table->uuid('uuid')->unique();
            $table->unsignedInteger('display_id');
            $table->timestamp('last_activity_at');
            $table->timestamp('last_message_at')->nullable();
            $table->timestamp('first_reply_created_at')->nullable();
            $table->timestamp('waiting_since')->nullable();
            $table->timestamp('snoozed_until')->nullable();
            $table->timestamp('status_changed_at')->nullable();
            $table->json('additional_attributes')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'display_id']);
            $table->index(['account_id', 'status', 'last_activity_at']);
            $table->index(['assignee_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('conversations');
    }
};
