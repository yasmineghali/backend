<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('projects', function (Blueprint $table) {
            $table->id();
            $table->string('image')->nullable();

            foreach (['fr', 'en', 'de'] as $locale) {
                // French is required, other languages fall back to it.
                $optional = $locale !== 'fr';

                $table->string("category_{$locale}")->nullable();
                $table->string("title_{$locale}")->nullable($optional);
                $table->text("description_{$locale}")->nullable($optional);
                $table->string("image_alt_{$locale}")->nullable();
                $table->string("link_{$locale}", 500)->nullable();
            }

            $table->unsignedInteger('sort_order')->default(0)->index();
            $table->boolean('is_published')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('projects');
    }
};
