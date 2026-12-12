<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contacts', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('name')->default('');
            $table->string('email')->nullable();
            $table->string('phone_number', 32)->nullable();
            $table->string('identifier')->nullable();
            $table->string('avatar_path')->nullable();
            $table->json('additional_attributes')->nullable();
            $table->json('custom_attributes')->nullable();
            $table->timestamp('last_activity_at')->nullable();
            $table->boolean('blocked')->default(false);
            $table->timestamps();

            $table->unique(['account_id', 'email']);
            $table->unique(['account_id', 'identifier']);
            $table->unique(['account_id', 'phone_number']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contacts');
    }
};
