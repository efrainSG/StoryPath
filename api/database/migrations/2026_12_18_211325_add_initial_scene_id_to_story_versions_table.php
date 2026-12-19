<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('story_versions', function (Blueprint $table) {
            $table->unsignedBigInteger('initial_scene_id')
                ->nullable()
                ->after('published_at');

            $table->foreign(
                ['id', 'initial_scene_id'],
                'story_versions_initial_scene_foreign'
            )
                ->references(['story_version_id', 'id'])
                ->on('story_scenes')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('story_versions', function (Blueprint $table) {
            $table->dropForeign('story_versions_initial_scene_foreign');
            $table->dropColumn('initial_scene_id');
        });
    }
};