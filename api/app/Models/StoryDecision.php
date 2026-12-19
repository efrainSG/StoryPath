<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class StoryDecision extends Model
{
    protected $fillable = [
        'story_version_id',
        'source_scene_id',
        'target_scene_id',
        'text',
        'position',
    ];

    protected function casts(): array
    {
        return [
            'position' => 'integer',
        ];
    }

    public function sourceScene(): BelongsTo
    {
        return $this->belongsTo(StoryScene::class, 'source_scene_id');
    }

    public function targetScene(): BelongsTo
    {
        return $this->belongsTo(StoryScene::class, 'target_scene_id');
    }

    public function storyVersion(): BelongsTo
    {
        return $this->belongsTo(StoryVersion::class);
    }
}