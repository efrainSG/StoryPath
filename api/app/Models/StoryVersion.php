<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoryVersion extends Model
{
    public const STATUS_DRAFT = 'draft';
    public const STATUS_PUBLISHED = 'published';

    protected $fillable = [
        'story_id',
        'version_number',
        'title',
        'synopsis',
        'cover_image_path',
        'status',
        'published_at',
        'initial_scene_id',
    ];

    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function story(): BelongsTo
    {
        return $this->belongsTo(Story::class);
    }

    public function scenes(): HasMany
    {
        return $this->hasMany(StoryScene::class);
    }

    public function decisions(): HasMany
    {
        return $this->hasMany(StoryDecision::class);
    }

    public function initialScene(): BelongsTo
    {
        return $this->belongsTo(StoryScene::class, 'initial_scene_id');
    }
}