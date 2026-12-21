<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_versions', function (Blueprint $table) {
            $table->id();

            $table->foreignId('story_id')
                ->constrained('stories')
                ->restrictOnDelete();

            $table->unsignedInteger('version_number');

            $table->string('title', 255);
            $table->text('synopsis')->nullable();
            $table->string('cover_image_path', 500)->nullable();

            $table->string('status', 20)->default('draft');

            $table->timestamp('published_at')->nullable();

            $table->timestamps();

            $table->unique(
                ['story_id', 'version_number'],
                'story_versions_story_version_unique'
            );

            $table->unique(
                ['story_id', 'id'],
                'story_versions_story_id_id_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_versions');
    }
};