<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('messages', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inbox_id')->constrained()->cascadeOnDelete();
            $table->foreignId('conversation_id')->constrained()->cascadeOnDelete();
            $table->string('sender_type')->nullable();
            $table->unsignedBigInteger('sender_id')->nullable();
            $table->string('message_type')->default('incoming');
            $table->string('content_type')->default('text');
            $table->boolean('private')->default(false);
            $table->text('content')->nullable();
            $table->json('content_attributes')->nullable();
            $table->string('status')->nullable();
            $table->string('source_id')->nullable();
            $table->timestamps();

            $table->index(['conversation_id', 'created_at']);
            $table->index(['sender_type', 'sender_id']);
            $table->unique(['inbox_id', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('messages');
    }
};
