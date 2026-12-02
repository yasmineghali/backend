<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reviews', function (Blueprint $table) {
            $table->id();
            $table->string('author', 100);
            $table->string('author_title', 150)->nullable();
            $table->unsignedTinyInteger('rating');

            // French is required, other languages fall back to it.
            $table->text('text_fr');
            $table->text('text_en')->nullable();
            $table->text('text_de')->nullable();

            $table->string('source', 30)->default('google');
            $table->string('source_url', 500)->nullable();
            $table->date('reviewed_at')->nullable();

            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reviews');
    }
};
