<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoryScene extends Model
{
    protected $fillable = [
        'story_version_id',
        'scene_key',
        'title',
        'content',
    ];

    public function storyVersion(): BelongsTo
    {
        return $this->belongsTo(StoryVersion::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(StoryDecision::class, 'source_scene_id')
            ->orderBy('position');
    }
}