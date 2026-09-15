<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('destinations', function (Blueprint $table) {
            $table->id();
            $table->string('city', 100);
            $table->string('country', 100);
            $table->text('description')->nullable();
            $table->timestamps();
            $table->unique(['city', 'country']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('destinations');
    }
};
