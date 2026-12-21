import { Component, inject, OnInit, signal } from '@angular/core';
import { ActivatedRoute, Router } from '@angular/router';
import { HttpErrorResponse } from '@angular/common/http';

import { StoryService } from '../../core/services/story.service';
import { StoryScene } from '../../core/models/story.model';

@Component({
  selector: 'app-reader',
  imports: [],
  templateUrl: './reader.html',
  styleUrl: './reader.scss',
})
export class Reader implements OnInit {
  private readonly route = inject(ActivatedRoute);
  private readonly router = inject(Router);
  private readonly storyService = inject(StoryService);

  readonly scene = signal<StoryScene | null>(null);
  readonly isLoading = signal(false);
  readonly errorMessage = signal<string | null>(null);

  private slug = '';
  private sceneKey = '';

  ngOnInit(): void {
    this.route.paramMap.subscribe((params) => {
      this.slug = params.get('slug') ?? '';
      this.sceneKey = params.get('sceneKey') ?? '';

      this.loadScene();
    });
  }

  loadScene(): void {
    this.isLoading.set(true);
    this.errorMessage.set(null);

    this.storyService.getScene(this.slug, this.sceneKey).subscribe({
      next: (scene: StoryScene) => {
        this.scene.set(scene);
        this.isLoading.set(false);
      },
      error: (error: HttpErrorResponse) => {
        console.error('Error al cargar la escena:', error);

        this.scene.set(null);
        this.errorMessage.set(
          'No fue posible cargar esta escena. Inténtalo nuevamente.',
        );

        this.isLoading.set(false);
      },
    });
  }

  selectDecision(targetSceneKey: string): void {
    this.router.navigate([
      '/stories',
      this.slug,
      'read',
      targetSceneKey,
    ]);
  }
}