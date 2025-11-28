<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        if (!Schema::hasTable('review_images')) {
        Schema::create('review_images', function (Blueprint $table) {
            $table->id();
            $table->unsignedInteger('review_id');
            $table->string('path');
            $table->string('thumb_path')->nullable();
            $table->timestamps();

            $table->foreign('review_id')
                ->references('id')
                ->on('reviews')
                ->onDelete('cascade');
        });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('review_images');
    }
};
