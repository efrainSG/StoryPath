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
                'currentPublishedVersion',
                'author:id,name',
            ])
            ->firstOrFail();

        return response()->json($story);
    }
}
