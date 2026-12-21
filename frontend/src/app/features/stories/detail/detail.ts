import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, Router, RouterLink } from '@angular/router';
import { HttpErrorResponse } from '@angular/common/http';

import { StoryService } from '../../../core/services/story.service';
import { Story } from '../../../core/models/story.model';

@Component({
  selector: 'app-detail',
  imports: [RouterLink],
  templateUrl: './detail.html',
  styleUrl: './detail.scss',
})
export class Detail implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly storyService = inject(StoryService);

  readonly story = signal<Story | null>(null);
  readonly isLoading = signal(false);
  readonly errorMessage = signal<string | null>(null);

  private readonly router = inject(Router);

  ngOnInit(): void {
    const slug = this.route.snapshot.paramMap.get('slug');

    if (!slug) {
      this.errorMessage.set('No se especificó una historia.');
      return;
    }

    this.loadStory(slug);
  }

  startReading(): void {
    const story = this.story();

    const initialSceneKey =
      story?.current_published_version.initial_scene?.scene_key;

    if (!story || !initialSceneKey) {
      return;
    }

    this.router.navigate([
      '/stories',
      story.slug,
      'read',
      initialSceneKey,
    ]);
  }

  private loadStory(slug: string): void {
    this.isLoading.set(true);
    this.errorMessage.set(null);

    this.storyService.getStoryBySlug(slug).subscribe({
      next: (story: Story) => {
        this.story.set(story);
        this.isLoading.set(false);
      },
      error: (error: HttpErrorResponse) => {
        console.error('Error al cargar la historia:', error);

        this.errorMessage.set(
          error.status === 404
            ? 'Esta historia no está disponible.'
            : 'No fue posible cargar la historia. Inténtalo nuevamente.',
        );

        this.isLoading.set(false);
      },
    });
  }
}
