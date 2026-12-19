<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('story_decisions', function (Blueprint $table) {
            $table->id();

            $table->unsignedBigInteger('story_version_id');
            $table->unsignedBigInteger('source_scene_id');
            $table->unsignedBigInteger('target_scene_id');

            $table->string('text');
            $table->unsignedInteger('position');

            $table->timestamps();

            $table->foreign(
                ['story_version_id', 'source_scene_id'],
                'story_decisions_source_scene_foreign'
            )
                ->references(['story_version_id', 'id'])
                ->on('story_scenes')
                ->restrictOnDelete();

            $table->foreign(
                ['story_version_id', 'target_scene_id'],
                'story_decisions_target_scene_foreign'
            )
                ->references(['story_version_id', 'id'])
                ->on('story_scenes')
                ->restrictOnDelete();

            $table->unique(
                ['source_scene_id', 'position'],
                'story_decisions_source_position_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('story_decisions');
    }
};