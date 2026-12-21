<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;
use App\Models\Story;
use App\Models\StoryVersion;
use App\Models\User;
use App\Models\StoryScene;
use App\Models\StoryDecision;

class StoryCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_can_view_empty_story_catalog(): void
    {
        $response = $this->getJson('/api/v1/stories');

        $response
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0)
            ->assertJsonPath('per_page', 12);
    }

    public function test_draft_stories_are_not_visible_in_catalog(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-en-borrador',
            'status' => Story::STATUS_DRAFT,
        ]);

        StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Historia en borrador',
            'status' => StoryVersion::STATUS_DRAFT,
        ]);

        $response = $this->getJson('/api/v1/stories');

        $response
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0);
    }

    public function test_archived_stories_are_not_visible_in_catalog(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-archivada',
            'status' => Story::STATUS_ARCHIVED,
        ]);

        $version = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Historia archivada',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $story->current_published_version_id = $version->id;
        $story->save();

        $response = $this->getJson('/api/v1/stories');

        $response
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0);
    }

    public function test_published_stories_are_visible_in_catalog(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'el-viaje-que-no-pedi',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        $version = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'El viaje que no pedí',
            'synopsis' => 'Una aventura comienza cuando menos se espera.',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $story->current_published_version_id = $version->id;
        $story->save();

        $response = $this->getJson('/api/v1/stories');

        $response
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('data.0.slug', 'el-viaje-que-no-pedi')
            ->assertJsonPath('data.0.current_published_version.title', 'El viaje que no pedí')
            ->assertJsonPath('data.0.author.name', $author->name);
    }

    public function test_stories_with_unpublished_current_version_are_not_visible(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-version-pendiente',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        $version = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 2,
            'title' => 'Nueva versión pendiente',
            'status' => StoryVersion::STATUS_DRAFT,
        ]);

        $story->current_published_version_id = $version->id;
        $story->save();

        $response = $this->getJson('/api/v1/stories');

        $response
            ->assertOk()
            ->assertJsonPath('data', [])
            ->assertJsonPath('total', 0);
    }

    public function test_catalog_displays_only_current_published_version(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-versionada',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Título original',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now()->subMonth(),
        ]);

        $currentVersion = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 2,
            'title' => 'Título actualizado',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $story->current_published_version_id = $currentVersion->id;
        $story->save();

        $response = $this->getJson('/api/v1/stories');

        $response
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath(
                'data.0.current_published_version.title',
                'Título actualizado'
            );
    }

    public function test_catalog_is_paginated_with_twelve_stories_per_page(): void
    {
        $author = User::factory()->create();

        for ($i = 1; $i <= 13; $i++) {
            $story = Story::create([
                'author_id' => $author->id,
                'slug' => "historia-{$i}",
                'status' => Story::STATUS_PUBLISHED,
            ]);

            $version = StoryVersion::create([
                'story_id' => $story->id,
                'version_number' => 1,
                'title' => "Historia {$i}",
                'status' => StoryVersion::STATUS_PUBLISHED,
                'published_at' => now(),
            ]);

            $story->current_published_version_id = $version->id;
            $story->save();
        }

        $firstPage = $this->getJson('/api/v1/stories');

        $firstPage
            ->assertOk()
            ->assertJsonCount(12, 'data')
            ->assertJsonPath('total', 13)
            ->assertJsonPath('per_page', 12)
            ->assertJsonPath('current_page', 1);

        $secondPage = $this->getJson('/api/v1/stories?page=2');

        $secondPage
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('total', 13)
            ->assertJsonPath('current_page', 2);
    }
    //-----------------

    public function test_guest_can_view_published_story_detail(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-publicada',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        $version = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Historia publicada',
            'synopsis' => 'Una historia de prueba.',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $story->current_published_version_id = $version->id;
        $story->save();

        $response = $this->getJson('/api/v1/stories/historia-publicada');

        $response
            ->assertOk()
            ->assertJsonPath('slug', 'historia-publicada')
            ->assertJsonPath('current_published_version.title', 'Historia publicada')
            ->assertJsonPath('author.name', $author->name);
    }

    public function test_nonexistent_story_detail_returns_not_found(): void
    {
        $response = $this->getJson('/api/v1/stories/no-existe');

        $response->assertNotFound();
    }

    public function test_draft_story_detail_returns_not_found(): void
    {
        $author = User::factory()->create();

        Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-privada',
            'status' => Story::STATUS_DRAFT,
        ]);

        $response = $this->getJson('/api/v1/stories/historia-privada');

        $response->assertNotFound();
    }

    public function test_story_detail_displays_only_current_published_version(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-versionada',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Título original',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now()->subMonth(),
        ]);

        $currentVersion = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 2,
            'title' => 'Título vigente',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $story->current_published_version_id = $currentVersion->id;
        $story->save();

        $response = $this->getJson('/api/v1/stories/historia-versionada');

        $response
            ->assertOk()
            ->assertJsonPath(
                'current_published_version.title',
                'Título vigente'
            )
            ->assertJsonMissing([
                'title' => 'Título original',
            ]);
    }

    public function test_guest_can_view_published_story_scene_with_decisions(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-interactiva',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        $version = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Historia interactiva',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        $sourceScene = StoryScene::create([
            'story_version_id' => $version->id,
            'scene_key' => 'inicio',
            'title' => 'El comienzo',
            'content' => 'Te encuentras frente a un camino desconocido.',
        ]);

        $targetScene = StoryScene::create([
            'story_version_id' => $version->id,
            'scene_key' => 'el-cruce',
            'title' => 'El cruce',
            'content' => 'El camino se divide en dos.',
        ]);

        StoryDecision::create([
            'story_version_id' => $version->id,
            'source_scene_id' => $sourceScene->id,
            'target_scene_id' => $targetScene->id,
            'text' => 'Continuar por el sendero desconocido.',
            'position' => 1,
        ]);

        $story->current_published_version_id = $version->id;
        $story->save();

        $response = $this->getJson(
            '/api/v1/stories/historia-interactiva/scenes/inicio'
        );

        $response
            ->assertOk()
            ->assertJsonPath('scene_key', 'inicio')
            ->assertJsonPath('title', 'El comienzo')
            ->assertJsonPath(
                'content',
                'Te encuentras frente a un camino desconocido.'
            )
            ->assertJsonPath('decisions.0.text', 'Continuar por el sendero desconocido.')
            ->assertJsonPath('decisions.0.position', 1)
            ->assertJsonPath('decisions.0.target_scene_key', 'el-cruce');
    }

    public function test_nonexistent_story_scene_returns_not_found(): void
    {
        $response = $this->getJson(
            '/api/v1/stories/historia-inexistente/scenes/inicio'
        );

        $response->assertNotFound();
    }

    public function test_scene_from_previous_version_returns_not_found(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-versionada',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        $oldVersion = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Versión anterior',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now()->subMonth(),
        ]);

        StoryScene::create([
            'story_version_id' => $oldVersion->id,
            'scene_key' => 'escena-anterior',
            'title' => 'Escena anterior',
            'content' => 'Esta escena pertenece a la versión anterior.',
        ]);

        $currentVersion = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 2,
            'title' => 'Versión vigente',
            'status' => StoryVersion::STATUS_PUBLISHED,
            'published_at' => now(),
        ]);

        StoryScene::create([
            'story_version_id' => $currentVersion->id,
            'scene_key' => 'inicio',
            'title' => 'Inicio actual',
            'content' => 'Esta es la versión vigente.',
        ]);

        $story->current_published_version_id = $currentVersion->id;
        $story->save();

        $response = $this->getJson(
            '/api/v1/stories/historia-versionada/scenes/escena-anterior'
        );

        $response->assertNotFound();
    }

    public function test_scene_from_unpublished_current_version_returns_not_found(): void
    {
        $author = User::factory()->create();

        $story = Story::create([
            'author_id' => $author->id,
            'slug' => 'historia-con-version-pendiente',
            'status' => Story::STATUS_PUBLISHED,
        ]);

        $version = StoryVersion::create([
            'story_id' => $story->id,
            'version_number' => 1,
            'title' => 'Versión pendiente',
            'status' => StoryVersion::STATUS_DRAFT,
        ]);

        $scene = StoryScene::create([
            'story_version_id' => $version->id,
            'scene_key' => 'inicio',
            'title' => 'Escena pendiente',
            'content' => 'Este contenido todavía no debe ser visible.',
        ]);

        $story->current_published_version_id = $version->id;
        $story->save();

        $response = $this->getJson(
            '/api/v1/stories/historia-con-version-pendiente/scenes/inicio'
        );

        $response->assertNotFound();
    }

}
