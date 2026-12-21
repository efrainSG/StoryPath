<?php

namespace App\Http\Controllers;

use App\Models\Story;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class StoryController extends Controller
{
    public function index(): JsonResponse
    {
        $stories = Story::query()
            ->where('status', Story::STATUS_PUBLISHED)
            ->whereHas('currentPublishedVersion', function ($query) {
                $query->where('status', 'published');
            })
            ->with([
                'currentPublishedVersion',
                'author:id,name',
            ])
            ->orderByDesc('updated_at')
            ->paginate(12);

        return response()->json($stories);
    }

    public function show(string $slug): JsonResponse
    {
        $story = Story::query()
            ->where('slug', $slug)
            ->where('status', Story::STATUS_PUBLISHED)
            ->whereHas('currentPublishedVersion', function ($query) {
                $query->where('status', 'published');
            })
            ->with([
                'currentPublishedVersion.initialScene',
                'author:id,name',
            ])
            ->firstOrFail();

        return response()->json($story);
    }

    public function scene(string $slug, string $sceneKey): JsonResponse
    {
        $story = Story::query()
            ->where('slug', $slug)
            ->where('status', Story::STATUS_PUBLISHED)
            ->whereHas('currentPublishedVersion', function ($query) {
                $query->where('status', 'published');
            })
            ->with('currentPublishedVersion')
            ->firstOrFail();

        $scene = $story->currentPublishedVersion
            ->scenes()
            ->where('scene_key', $sceneKey)
            ->with([
                'decisions.targetScene:id,scene_key',
            ])
            ->firstOrFail();

        return response()->json([
            'id' => $scene->id,
            'scene_key' => $scene->scene_key,
            'title' => $scene->title,
            'content' => $scene->content,
            'decisions' => $scene->decisions->map(function ($decision) {
                return [
                    'id' => $decision->id,
                    'text' => $decision->text,
                    'position' => $decision->position,
                    'target_scene_key' => $decision->targetScene->scene_key,
                ];
            })->values(),
        ]);
    }
}
