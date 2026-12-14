<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->foreign(
                ['id', 'current_published_version_id'],
                'stories_current_version_foreign'
            )
                ->references(['story_id', 'id'])
                ->on('story_versions')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('stories', function (Blueprint $table) {
            $table->dropForeign('stories_current_version_foreign');
        });
    }
};