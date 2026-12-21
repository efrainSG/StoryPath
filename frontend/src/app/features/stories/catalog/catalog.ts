import { Component, inject, OnInit, signal } from '@angular/core';
import { HttpErrorResponse } from '@angular/common/http';

import { StoryService } from '../../../core/services/story.service';
import { Story } from '../../../core/models/story.model';
import { PaginatedResponse } from '../../../core/models/paginated-response.model';

import { RouterLink } from '@angular/router';

@Component({
  selector: 'app-catalog',
  imports: [RouterLink],
  templateUrl: './catalog.html',
  styleUrl: './catalog.scss',
})
export class Catalog implements OnInit {
  private readonly storyService = inject(StoryService);

  readonly stories = signal<Story[]>([]);
  readonly isLoading = signal(false);
  readonly errorMessage = signal<string | null>(null);

  readonly currentPage = signal(1);
  readonly lastPage = signal(1);

  ngOnInit(): void {
    this.loadStories();
  }

  loadStories(page: number = 1): void {
    this.isLoading.set(true);
    this.errorMessage.set(null);

    this.storyService.getStories(page).subscribe({
      next: (response: PaginatedResponse<Story>) => {
        this.stories.set(response.data);
        this.currentPage.set(response.current_page);
        this.lastPage.set(response.last_page);
        this.isLoading.set(false);
      },
      error: (error: HttpErrorResponse) => {
        console.error('Error al cargar el catálogo:', error);

        this.errorMessage.set(
          'No fue posible cargar las historias. Inténtalo nuevamente.',
        );

        this.isLoading.set(false);
      },
    });
  }

  goToPreviousPage(): void {
    if (this.currentPage() > 1) {
      this.loadStories(this.currentPage() - 1);
    }
  }

  goToNextPage(): void {
    if (this.currentPage() < this.lastPage()) {
      this.loadStories(this.currentPage() + 1);
    }
  }
}
