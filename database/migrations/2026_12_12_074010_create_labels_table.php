<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('labels', function (Blueprint $table) {
            $table->id();
            $table->foreignId('account_id')->constrained()->cascadeOnDelete();
            $table->string('title');
            $table->string('color', 9)->default('#1f93ff');
            $table->string('description')->nullable();
            $table->timestamps();

            $table->unique(['account_id', 'title']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('labels');
    }
};
