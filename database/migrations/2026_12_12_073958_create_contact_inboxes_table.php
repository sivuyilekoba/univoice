<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contact_inboxes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contact_id')->constrained()->cascadeOnDelete();
            $table->foreignId('inbox_id')->constrained()->cascadeOnDelete();
            $table->string('source_id');
            $table->boolean('hmac_verified')->default(false);
            $table->timestamps();

            $table->unique(['inbox_id', 'source_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('contact_inboxes');
    }
};
