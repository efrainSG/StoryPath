<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_scenes', function (Blueprint $table) {
            $table->id();

            $table->foreignId('story_version_id')
                ->constrained('story_versions')
                ->restrictOnDelete();

            $table->string('scene_key', 100);
            $table->string('title')->nullable();
            $table->longText('content');

            $table->timestamps();

            $table->unique(
                ['story_version_id', 'scene_key'],
                'story_scenes_version_key_unique'
            );

            $table->unique(
                ['story_version_id', 'id'],
                'story_scenes_version_id_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_scenes');
    }
};